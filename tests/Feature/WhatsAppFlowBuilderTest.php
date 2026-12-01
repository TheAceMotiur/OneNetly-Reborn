<?php

use App\Enums\PurchaseStatus;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Purchase;
use App\Models\User;
use App\Models\WhatsAppFlow;
use App\Models\WhatsAppFlowSession;
use App\Services\SettingsService;
use App\Services\WhatsAppFlowRunner;
use Illuminate\Support\Facades\Http;

/**
 * @param  array<string, mixed>  $attributes
 */
function flowBuilderProfile(array $attributes = []): Profile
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

test('a condition takes the matched branch', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::sequence()
            ->push(['messages' => [['id' => 'wamid.greet']]])
            ->push(['messages' => [['id' => 'wamid.menu']]]),
    ]);

    $profile = flowBuilderProfile();

    $flow = WhatsAppFlow::factory()->for($profile)->create([
        'trigger_keyword' => 'start',
        'steps' => [
            ['id' => 'greet', 'type' => WhatsAppFlow::STEP_MESSAGE, 'body' => 'Welcome to the kitchen.'],
            [
                'id' => 'ask',
                'type' => WhatsAppFlow::STEP_CONDITION,
                'field' => WhatsAppFlow::CONDITION_MESSAGE,
                'value' => 'menu',
                'when_matched' => 'send-menu',
                'when_not' => WhatsAppFlow::END,
            ],
            ['id' => 'send-menu', 'type' => WhatsAppFlow::STEP_MESSAGE, 'body' => 'Here is the menu.'],
        ],
    ]);

    app(WhatsAppFlowRunner::class)->enroll($profile, '15551234567', 'Ada', $flow, 'Can I see the menu?');

    $this->artisan('whatsapp:run-flows')->assertSuccessful();

    expect($flow->sessions()->first()?->status)->toBe(WhatsAppFlowSession::STATUS_COMPLETED);

    Http::assertSentCount(2);
    Http::assertSent(fn ($request) => str_contains((string) $request['text']['body'], 'Welcome'));
    Http::assertSent(fn ($request) => $request['text']['body'] === 'Here is the menu.');
});

test('an unmatched condition follows the otherwise target', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::sequence()
            ->push(['messages' => [['id' => 'wamid.greet-2']]])
            ->push(['messages' => [['id' => 'wamid.otherwise']]]),
    ]);

    $profile = flowBuilderProfile();

    $flow = WhatsAppFlow::factory()->for($profile)->create([
        'trigger_keyword' => 'start',
        'steps' => [
            ['id' => 'greet', 'type' => WhatsAppFlow::STEP_MESSAGE, 'body' => 'Welcome to the kitchen.'],
            [
                'id' => 'ask',
                'type' => WhatsAppFlow::STEP_CONDITION,
                'field' => WhatsAppFlow::CONDITION_MESSAGE,
                'value' => 'menu',
                'when_matched' => WhatsAppFlow::END,
                'when_not' => 'fallback',
            ],
            ['id' => 'fallback', 'type' => WhatsAppFlow::STEP_MESSAGE, 'body' => 'A teammate will reply shortly.'],
        ],
    ]);

    app(WhatsAppFlowRunner::class)->enroll($profile, '15551234567', 'Ada', $flow, 'What time do you open?');

    $this->artisan('whatsapp:run-flows')->assertSuccessful();

    expect($flow->sessions()->first()?->status)->toBe(WhatsAppFlowSession::STATUS_COMPLETED);

    Http::assertSentCount(2);
    Http::assertSent(fn ($request) => $request['text']['body'] === 'A teammate will reply shortly.');
});

test('a new contact trigger starts the flow without a keyword', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.welcome']]]),
    ]);

    app(SettingsService::class)->set('whatsapp_app_secret', 'app-secret');

    $profile = flowBuilderProfile();

    $flow = WhatsAppFlow::factory()->for($profile)->create([
        'trigger_type' => WhatsAppFlow::TRIGGER_NEW_CONTACT,
        'trigger_keyword' => '',
        'steps' => [['id' => 'hi', 'type' => WhatsAppFlow::STEP_MESSAGE, 'body' => 'Welcome to OneNetly Kitchen.']],
    ]);

    $payload = (string) json_encode([
        'entry' => [[
            'changes' => [[
                'value' => [
                    'metadata' => ['phone_number_id' => '1234567890'],
                    'contacts' => [['profile' => ['name' => 'Ada']]],
                    'messages' => [[
                        'from' => '15551234567',
                        'id' => 'wamid.new-contact',
                        'type' => 'text',
                        'text' => ['body' => 'Hello there'],
                    ]],
                ],
            ]],
        ]],
    ]);

    $this->call('POST', '/webhooks/whatsapp', [], [], [], [
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $payload, 'app-secret'),
        'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertOk();

    expect($flow->sessions()->count())->toBe(1);

    $this->artisan('whatsapp:run-flows')->assertSuccessful();

    Http::assertSent(fn ($request) => str_contains((string) $request['text']['body'], 'Welcome to OneNetly Kitchen.'));
});

test('the builder saves step ids and the new contact trigger', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = flowBuilderProfile(['user_id' => $owner->id]);

    $this->actingAs($owner->refresh())
        ->post(route('whatsapp.flows.store', ['restaurant' => $profile->username]), [
            'name' => 'First hello',
            'trigger_type' => WhatsAppFlow::TRIGGER_NEW_CONTACT,
            'description' => 'Greets everyone who writes in for the first time.',
            'steps' => [
                ['id' => 'hello', 'type' => WhatsAppFlow::STEP_MESSAGE, 'body' => 'Hi {name}!'],
                [
                    'id' => 'branch',
                    'type' => WhatsAppFlow::STEP_CONDITION,
                    'field' => WhatsAppFlow::CONDITION_MESSAGE,
                    'value' => 'book',
                    'when_matched' => 'hello',
                    'when_not' => WhatsAppFlow::END,
                ],
            ],
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $flow = $profile->whatsappFlows()->first();

    expect($flow?->trigger_type)->toBe(WhatsAppFlow::TRIGGER_NEW_CONTACT)
        ->and($flow?->steps[0]['id'])->toBe('hello')
        ->and($flow?->steps[1]['when_matched'])->toBe('hello');
});

test('a branch cannot point at a step that does not exist', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = flowBuilderProfile(['user_id' => $owner->id]);

    $this->actingAs($owner->refresh())
        ->post(route('whatsapp.flows.store', ['restaurant' => $profile->username]), [
            'name' => 'Broken branch',
            'trigger_type' => WhatsAppFlow::TRIGGER_KEYWORD,
            'trigger_keyword' => 'menu',
            'steps' => [
                ['id' => 'ask', 'type' => WhatsAppFlow::STEP_CONDITION, 'field' => WhatsAppFlow::CONDITION_MESSAGE, 'value' => 'menu', 'when_matched' => 'missing', 'when_not' => ''],
            ],
        ])
        ->assertSessionHasErrors('steps');

    expect($profile->whatsappFlows()->count())->toBe(0);
});
