<?php

use App\Enums\PurchaseStatus;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Purchase;
use App\Models\User;
use App\Models\WhatsAppConversation;
use App\Models\WhatsAppMessage;
use App\Services\FacebookNotifier;
use App\Services\InstagramNotifier;
use Illuminate\Support\Facades\Http;

/**
 * A workspace connected to WhatsApp, Instagram and a Facebook Page.
 *
 * @param  array<string, mixed>  $attributes
 */
function unifiedInboxProfile(array $attributes = []): Profile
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
        'whatsapp_access_token' => 'whatsapp-token',
        'instagram_enabled' => true,
        'instagram_account_id' => '17841400000000000',
        'instagram_access_token' => 'instagram-token',
        'instagram_username' => 'onenetly',
        'facebook_enabled' => true,
        'facebook_page_id' => '998877665544',
        'facebook_page_access_token' => 'facebook-token',
        'facebook_page_name' => 'OneNetly',
    ]);

    foreach (['whatsapp', 'instagram', 'facebook'] as $tool) {
        Purchase::factory()
            ->for($owner)
            ->create([
                'plan_id' => Plan::factory()->tool($tool)->create()->id,
                'status' => PurchaseStatus::Completed,
            ]);
    }

    return $profile;
}

test('an inbound instagram dm opens a unified conversation on its own channel', function () {
    Http::fake();

    $profile = unifiedInboxProfile();

    app(InstagramNotifier::class)->handleMessenger($profile, [
        'sender' => ['id' => '1784999888777'],
        'message' => ['mid' => 'ig-mid-1', 'text' => 'Do you deliver?'],
    ]);

    $conversation = WhatsAppConversation::query()
        ->where('profile_id', $profile->id)
        ->where('channel', 'instagram')
        ->first();

    expect($conversation)->not->toBeNull()
        ->and($conversation->contact_handle)->toBe('1784999888777')
        ->and($conversation->unread_count)->toBe(1);

    $message = WhatsAppMessage::query()
        ->where('profile_id', $profile->id)
        ->where('channel', 'instagram')
        ->where('direction', 'inbound')
        ->first();

    expect($message?->body)->toBe('Do you deliver?');
});

test('an inbound messenger dm lands in the same inbox', function () {
    Http::fake();

    $profile = unifiedInboxProfile();

    app(FacebookNotifier::class)->handleMessenger($profile, [
        'sender' => ['id' => '6155000111222'],
        'message' => ['mid' => 'fb-mid-1', 'text' => 'Is the shop open?'],
    ]);

    expect(
        WhatsAppConversation::query()
            ->where('profile_id', $profile->id)
            ->where('channel', 'facebook')
            ->where('contact_handle', '6155000111222')
            ->exists(),
    )->toBeTrue();

    expect(
        WhatsAppMessage::query()
            ->where('profile_id', $profile->id)
            ->where('channel', 'facebook')
            ->where('body', 'Is the shop open?')
            ->exists(),
    )->toBeTrue();
});

test('replying to an instagram thread sends through the graph api', function () {
    Http::fake();

    $profile = unifiedInboxProfile();

    $this->actingAs($profile->user)
        ->post('/whatsapp/inbox', [
            'channel' => 'instagram',
            'phone' => '1784999888777',
            'body' => 'Yes, we deliver until 10pm.',
        ])
        ->assertRedirect();

    Http::assertSent(fn ($request): bool => $request->url() === 'https://graph.facebook.com/v21.0/17841400000000000/messages'
        && $request->data()['recipient']['id'] === '1784999888777');

    $message = WhatsAppMessage::query()
        ->where('profile_id', $profile->id)
        ->where('channel', 'instagram')
        ->where('direction', 'outbound')
        ->first();

    expect($message?->body)->toBe('Yes, we deliver until 10pm.')
        ->and($message?->status)->toBe('sent');
});

test('replying to a messenger thread sends through the page', function () {
    Http::fake();

    $profile = unifiedInboxProfile();

    $this->actingAs($profile->user)
        ->post('/whatsapp/inbox', [
            'channel' => 'facebook',
            'phone' => '6155000111222',
            'body' => 'We are open now.',
        ])
        ->assertRedirect();

    Http::assertSent(fn ($request): bool => $request->url() === 'https://graph.facebook.com/v21.0/998877665544/messages'
        && $request->data()['recipient']['id'] === '6155000111222');
});

test('a whatsapp reply still goes through the whatsapp number', function () {
    Http::fake();

    $profile = unifiedInboxProfile();

    $this->actingAs($profile->user)
        ->post('/whatsapp/inbox', [
            'channel' => 'whatsapp',
            'phone' => '15551234567',
            'body' => 'Thanks for your order.',
        ])
        ->assertRedirect();

    Http::assertSent(fn ($request): bool => str_contains($request->url(), '/1234567890/messages'));

    expect(
        WhatsAppMessage::query()
            ->where('profile_id', $profile->id)
            ->where('channel', 'whatsapp')
            ->where('direction', 'outbound')
            ->exists(),
    )->toBeTrue();
});

test('a channel without credentials cannot send', function () {
    Http::fake();

    $profile = unifiedInboxProfile();

    $profile->user->update(['instagram_access_token' => null]);

    $this->actingAs($profile->user->refresh())
        ->post('/whatsapp/inbox', [
            'channel' => 'instagram',
            'phone' => '1784999888777',
            'body' => 'Hello?',
        ])
        ->assertRedirect();

    Http::assertNothingSent();

    expect(
        WhatsAppMessage::query()
            ->where('profile_id', $profile->id)
            ->where('channel', 'instagram')
            ->exists(),
    )->toBeFalse();
});

test('the inbox lists every channel with its own counts', function () {
    $profile = unifiedInboxProfile();

    WhatsAppConversation::factory()->create([
        'profile_id' => $profile->id,
        'channel' => 'instagram',
        'contact_handle' => '1784999888777',
        'contact_phone' => '1784999888777',
        'unread_count' => 2,
    ]);

    $this->actingAs($profile->user)
        ->get('/whatsapp')
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('whatsapp/Index')
            ->has('channels', 3)
            ->where('channels.0.value', 'whatsapp')
            ->where('channels.2.value', 'facebook')
            ->where('channels.1.conversations', 1)
            ->where('channels.1.unread', 2)
        );
});
