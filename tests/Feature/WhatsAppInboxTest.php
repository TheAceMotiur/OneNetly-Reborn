<?php

use App\Enums\PurchaseStatus;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Purchase;
use App\Models\User;
use App\Models\WhatsAppCampaign;
use App\Models\WhatsAppCampaignRecipient;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppConversationNote;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppSavedReply;
use App\Models\WhatsAppTag;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Http;

/**
 * @param  array<string, mixed>  $attributes
 */
function whatsappInboxProfile(array $attributes = []): Profile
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

/**
 * @param  array<string, mixed>  $value
 */
function whatsappInboxWebhook(string $phoneNumberId, array $value): array
{
    return [
        'entry' => [[
            'changes' => [[
                'value' => [
                    'metadata' => ['phone_number_id' => $phoneNumberId],
                    ...$value,
                ],
            ]],
        ]],
    ];
}

test('an inbound message opens a conversation and counts it as unread', function () {
    Http::fake();

    app(SettingsService::class)->set('whatsapp_app_secret', 'app-secret');

    $profile = whatsappInboxProfile();

    $payload = json_encode(whatsappInboxWebhook('1234567890', [
        'contacts' => [['profile' => ['name' => 'Ada']]],
        'messages' => [[
            'from' => '15551234567',
            'id' => 'wamid.inbox',
            'type' => 'text',
            'text' => ['body' => 'Is a table free tonight?'],
        ]],
    ]));

    $this->call('POST', '/webhooks/whatsapp', [], [], [], [
        'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', (string) $payload, 'app-secret'),
        'CONTENT_TYPE' => 'application/json',
    ], $payload)->assertOk();

    $conversation = WhatsAppConversation::query()
        ->where('profile_id', $profile->id)
        ->where('contact_phone', '15551234567')
        ->first();

    expect($conversation)->not->toBeNull()
        ->and($conversation?->contact_name)->toBe('Ada')
        ->and($conversation?->unread_count)->toBe(1)
        ->and($conversation?->status)->toBe(WhatsAppConversation::STATUS_OPEN);
});

test('an owner can change status, priority, assignment and tags', function () {
    Http::fake();

    $owner = User::factory()->withAllTools()->create();
    $profile = whatsappInboxProfile(['user_id' => $owner->id]);
    $teammate = User::factory()->create();
    $profile->members()->attach($teammate->id, ['role' => 'manager']);

    $conversation = WhatsAppConversation::factory()->for($profile)->create([
        'contact_phone' => '15551234567',
    ]);
    $tag = WhatsAppTag::factory()->for($profile)->create(['name' => 'VIP']);

    $this->actingAs($owner->refresh())
        ->patch(route('whatsapp.conversations.update', [
            'restaurant' => $profile->username,
            'conversation' => $conversation->id,
        ]), [
            'status' => WhatsAppConversation::STATUS_PENDING,
            'priority' => WhatsAppConversation::PRIORITY_HIGH,
            'assigned_to' => $teammate->id,
            'tag_ids' => [$tag->id],
        ])
        ->assertRedirect();

    $conversation->refresh();

    expect($conversation->status)->toBe(WhatsAppConversation::STATUS_PENDING)
        ->and($conversation->priority)->toBe(WhatsAppConversation::PRIORITY_HIGH)
        ->and($conversation->assigned_to)->toBe($teammate->id)
        ->and($conversation->tags()->pluck('whatsapp_tags.id')->all())->toBe([$tag->id]);
});

test('a conversation from another workspace cannot be changed', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = whatsappInboxProfile(['user_id' => $owner->id]);
    $other = WhatsAppConversation::factory()->create();

    $this->actingAs($owner->refresh())
        ->patch(route('whatsapp.conversations.update', [
            'restaurant' => $profile->username,
            'conversation' => $other->id,
        ]), ['status' => WhatsAppConversation::STATUS_RESOLVED])
        ->assertNotFound();
});

test('teammates can leave notes on a conversation', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = whatsappInboxProfile(['user_id' => $owner->id]);
    $conversation = WhatsAppConversation::factory()->for($profile)->create();

    $this->actingAs($owner->refresh())
        ->post(route('whatsapp.conversations.notes.store', [
            'restaurant' => $profile->username,
            'conversation' => $conversation->id,
        ]), ['body' => 'Called back, wants the corner table.'])
        ->assertRedirect();

    $note = WhatsAppConversationNote::query()->first();

    expect($note?->body)->toBe('Called back, wants the corner table.')
        ->and($note?->user_id)->toBe($owner->id)
        ->and($note?->whatsapp_conversation_id)->toBe($conversation->id);
});

test('owners can manage tags and saved replies', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = whatsappInboxProfile(['user_id' => $owner->id]);

    $this->actingAs($owner->refresh())
        ->post(route('whatsapp.tags.store', ['restaurant' => $profile->username]), ['name' => 'Delivery'])
        ->assertRedirect();

    $tag = WhatsAppTag::query()->where('name', 'Delivery')->first();

    expect($tag?->profile_id)->toBe($profile->id);

    $this->actingAs($owner)
        ->post(route('whatsapp.saved-replies.store', ['restaurant' => $profile->username]), [
            'title' => 'Opening hours',
            'body' => 'We open at 11:00 every day.',
        ])
        ->assertRedirect();

    $reply = WhatsAppSavedReply::query()->where('title', 'Opening hours')->first();

    expect($reply?->body)->toBe('We open at 11:00 every day.');

    $this->actingAs($owner)
        ->delete(route('whatsapp.tags.destroy', [
            'restaurant' => $profile->username,
            'tag' => $tag?->id,
        ]))
        ->assertRedirect();

    expect(WhatsAppTag::query()->whereKey($tag?->id)->exists())->toBeFalse();
});

test('a failed message can be retried from the inbox', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.retry']]]),
    ]);

    $owner = User::factory()->withAllTools()->create();
    $profile = whatsappInboxProfile(['user_id' => $owner->id]);

    $message = WhatsAppMessage::factory()->for($profile)->create([
        'contact_phone' => '15551234567',
        'direction' => 'outbound',
        'status' => 'failed',
        'body' => 'See you at 7pm.',
    ]);

    $this->actingAs($owner->refresh())
        ->post(route('whatsapp.messages.retry', [
            'restaurant' => $profile->username,
            'message' => $message->id,
        ]))
        ->assertRedirect();

    expect(WhatsAppMessage::query()->where('external_id', 'wamid.retry')->exists())->toBeTrue();

    $this->actingAs($owner)
        ->patch(route('whatsapp.messages.update', [
            'restaurant' => $profile->username,
            'message' => $message->id,
        ]), ['is_starred' => true])
        ->assertRedirect();

    expect($message->refresh()->is_starred)->toBeTrue();
});

test('scheduled campaigns are sent when their time arrives', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.scheduled']]]),
    ]);

    $profile = whatsappInboxProfile();

    WhatsAppContact::factory()->for($profile)->create([
        'phone' => '15550000009',
        'name' => 'Ada',
        'opted_in' => true,
    ]);

    $campaign = WhatsAppCampaign::factory()->for($profile)->create([
        'message' => 'Hi {name}, your table is ready.',
        'status' => WhatsAppCampaign::STATUS_SCHEDULED,
        'scheduled_at' => now()->subMinute(),
    ]);

    $this->artisan('whatsapp:send-scheduled-campaigns')->assertSuccessful();

    $campaign->refresh();

    expect($campaign->status)->toBe(WhatsAppCampaign::STATUS_SENT)
        ->and($campaign->sent_count)->toBe(1)
        ->and($campaign->recipients()->count())->toBe(1)
        ->and($campaign->recipients()->first()?->status)->toBe(WhatsAppCampaignRecipient::STATUS_SENT);
});

test('future campaigns are left scheduled', function () {
    Http::fake();

    $profile = whatsappInboxProfile();

    $campaign = WhatsAppCampaign::factory()->for($profile)->create([
        'status' => WhatsAppCampaign::STATUS_SCHEDULED,
        'scheduled_at' => now()->addHour(),
    ]);

    $this->artisan('whatsapp:send-scheduled-campaigns')->assertSuccessful();

    expect($campaign->refresh()->status)->toBe(WhatsAppCampaign::STATUS_SCHEDULED);
});
