<?php

use App\Enums\PurchaseStatus;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Purchase;
use App\Models\User;
use App\Models\WhatsAppApiKey;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppDeal;
use App\Models\WhatsAppFlow;
use App\Models\WhatsAppFlowSession;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTag;
use App\Models\WhatsAppTemplate;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Http;

/**
 * @param  array<string, mixed>  $attributes
 */
function whatsappCrmProfile(array $attributes = []): Profile
{
    $profile = Profile::factory()->create([
        'business_type' => Profile::RESTAURANT_TYPE,
        'is_published' => true,
        ...$attributes,
    ]);

    $owner = User::query()->findOrFail($profile->user_id);

    $owner->update([
        'whatsapp_enabled' => true,
        'whatsapp_display_number' => '+15550001111',
        'whatsapp_phone_number_id' => '1234567890',
        'whatsapp_access_token' => 'test-token',
    ]);

    Purchase::factory()
        ->for($owner)
        ->create([
            'plan_id' => Plan::factory()->tool('whatsapp')->create()->id,
            'status' => PurchaseStatus::Completed,
        ]);

    return $profile;
}

test('owners can save and delete message templates', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = whatsappCrmProfile(['user_id' => $owner->id]);

    $this->actingAs($owner->refresh())
        ->post(route('whatsapp.templates.store', ['restaurant' => $profile->username]), [
            'name' => 'weekend_offer',
            'category' => 'marketing',
            'language' => 'en_US',
            'body' => 'Hi {{1}}, 20% off this weekend.',
        ])
        ->assertRedirect();

    $template = WhatsAppTemplate::query()->where('name', 'weekend_offer')->first();

    expect($template?->profile_id)->toBe($profile->id)
        ->and($template?->status)->toBe('approved');

    $this->actingAs($owner)
        ->delete(route('whatsapp.templates.destroy', [
            'restaurant' => $profile->username,
            'template' => $template?->id,
        ]))
        ->assertRedirect();

    expect(WhatsAppTemplate::query()->whereKey($template?->id)->exists())->toBeFalse();
});

test('a flow starts on a keyword and sends its first step', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.flow']]]),
    ]);

    app(SettingsService::class)->set('whatsapp_app_secret', 'app-secret');

    $profile = whatsappCrmProfile();

    $flow = WhatsAppFlow::factory()->for($profile)->create([
        'trigger_keyword' => 'book',
        'steps' => [
            ['type' => WhatsAppFlow::STEP_MESSAGE, 'body' => 'Hi {name}, let us book your table.'],
        ],
    ]);

    $payload = json_encode([
        'entry' => [[
            'changes' => [[
                'value' => [
                    'metadata' => ['phone_number_id' => '1234567890'],
                    'contacts' => [['profile' => ['name' => 'Ada']]],
                    'messages' => [[
                        'from' => '15551234567',
                        'id' => 'wamid.inbound',
                        'type' => 'text',
                        'text' => ['body' => 'I want to book a table'],
                    ]],
                ],
            ]],
        ]],
    ]);

    $this->call('POST', '/webhooks/whatsapp', [], [], [], [
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', (string) $payload, 'app-secret'),
        'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertOk();

    expect($flow->sessions()->count())->toBe(1);

    $this->artisan('whatsapp:run-flows')->assertSuccessful();

    $session = $flow->sessions()->first();

    expect($session?->status)->toBe(WhatsAppFlowSession::STATUS_COMPLETED)
        ->and(WhatsAppMessage::query()->where('external_id', 'wamid.flow')->exists())->toBeTrue();

    Http::assertSent(fn ($request) => str_contains((string) $request['text']['body'], 'Hi Ada'));
});

test('a wait step pauses the flow until its next run time', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.wait']]]),
    ]);

    $profile = whatsappCrmProfile();

    $flow = WhatsAppFlow::factory()->for($profile)->create([
        'steps' => [
            ['type' => WhatsAppFlow::STEP_MESSAGE, 'body' => 'First message'],
            ['type' => WhatsAppFlow::STEP_DELAY, 'minutes' => 30],
            ['type' => WhatsAppFlow::STEP_TAG, 'name' => 'Follow up'],
        ],
    ]);

    $session = $flow->sessions()->create([
        'profile_id' => $profile->id,
        'contact_phone' => '15551234567',
        'current_step' => 0,
        'status' => WhatsAppFlowSession::STATUS_ACTIVE,
        'next_run_at' => now(),
    ]);

    $this->artisan('whatsapp:run-flows')->assertSuccessful();

    $session->refresh();

    expect($session->status)->toBe(WhatsAppFlowSession::STATUS_ACTIVE)
        ->and($session->current_step)->toBe(2)
        ->and($session->next_run_at?->isFuture())->toBeTrue();

    $session->update(['next_run_at' => now()->subMinute()]);

    $this->artisan('whatsapp:run-flows')->assertSuccessful();

    $session->refresh();

    expect($session->status)->toBe(WhatsAppFlowSession::STATUS_COMPLETED)
        ->and($session->current_step)->toBe(3)
        ->and(WhatsAppTag::query()->where('name', 'Follow up')->exists())->toBeTrue()
        ->and(WhatsAppConversation::query()->where('contact_phone', '15551234567')->exists())->toBeTrue();
});

test('owners can create deals and move them between stages', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = whatsappCrmProfile(['user_id' => $owner->id]);

    $this->actingAs($owner->refresh())
        ->post(route('whatsapp.deals.store', ['restaurant' => $profile->username]), [
            'title' => 'Company dinner',
            'contact_name' => 'Ada',
            'contact_phone' => '15551234567',
            'value' => 450,
        ])
        ->assertRedirect();

    $deal = WhatsAppDeal::query()->where('title', 'Company dinner')->first();

    expect($deal?->stage)->toBe('new');

    $this->actingAs($owner)
        ->patch(route('whatsapp.deals.update', [
            'restaurant' => $profile->username,
            'deal' => $deal?->id,
        ]), ['stage' => 'won'])
        ->assertRedirect();

    expect($deal?->refresh()->stage)->toBe('won')
        ->and($deal?->closed_at)->not->toBeNull();
});

test('deal tasks can be added and completed', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = whatsappCrmProfile(['user_id' => $owner->id]);
    $deal = WhatsAppDeal::factory()->for($profile)->create();

    $this->actingAs($owner->refresh())
        ->post(route('whatsapp.deals.tasks.store', [
            'restaurant' => $profile->username,
            'deal' => $deal->id,
        ]), ['title' => 'Call back tomorrow'])
        ->assertRedirect();

    $task = $deal->tasks()->first();

    expect($task?->title)->toBe('Call back tomorrow');

    $this->actingAs($owner)
        ->patch(route('whatsapp.deals.tasks.toggle', [
            'restaurant' => $profile->username,
            'deal' => $deal->id,
            'task' => $task?->id,
        ]))
        ->assertRedirect();

    expect($task?->refresh()->completed_at)->not->toBeNull();
});

test('the public api sends messages with a valid key', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.api']]]),
    ]);

    $profile = whatsappCrmProfile();
    $issued = WhatsAppApiKey::issue($profile, 'Website');

    $this->postJson('/api/whatsapp/messages', [
        'phone' => '15551234567',
        'body' => 'Your table is ready.',
    ], ['Authorization' => 'Bearer '.$issued['token']])
        ->assertCreated()
        ->assertJsonPath('data.external_id', 'wamid.api');

    expect($issued['key']->refresh()->last_used_at)->not->toBeNull();
});

test('the public api rejects a missing or wrong key', function () {
    $this->getJson('/api/whatsapp/contacts')->assertUnauthorized();

    $this->getJson('/api/whatsapp/contacts', ['Authorization' => 'Bearer wa_wrong'])
        ->assertUnauthorized();
});

test('the public api lists workspace contacts and deals', function () {
    $profile = whatsappCrmProfile();
    $issued = WhatsAppApiKey::issue($profile, 'Reporting');

    WhatsAppContact::factory()->for($profile)->create([
        'phone' => '15550000077',
        'name' => 'Ada',
    ]);
    WhatsAppDeal::factory()->for($profile)->create(['title' => 'Big booking']);

    $headers = ['Authorization' => 'Bearer '.$issued['token']];

    $this->getJson('/api/whatsapp/contacts', $headers)
        ->assertOk()
        ->assertJsonFragment(['phone' => '15550000077']);

    $this->getJson('/api/whatsapp/deals', $headers)
        ->assertOk()
        ->assertJsonFragment(['title' => 'Big booking']);
});

test('an api key only reaches the endpoints its scopes allow', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.scoped']]]),
    ]);

    $profile = whatsappCrmProfile();
    $issued = WhatsAppApiKey::issue($profile, 'Reporting', [WhatsAppApiKey::SCOPE_CONTACTS_READ]);

    $headers = ['Authorization' => 'Bearer '.$issued['token']];

    $this->getJson('/api/whatsapp/contacts', $headers)->assertOk();

    $this->postJson('/api/whatsapp/messages', [
        'phone' => '15551234567',
        'body' => 'Your table is ready.',
    ], $headers)->assertForbidden();

    $this->getJson('/api/whatsapp/deals', $headers)->assertForbidden();
});
