<?php

use App\Enums\PurchaseStatus;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Purchase;
use App\Models\User;
use App\Models\WhatsAppCampaign;
use App\Models\WhatsAppCampaignRecipient;
use App\Models\WhatsAppCampaignVariant;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Models\WhatsAppTrackedLink;
use App\Services\WhatsAppCampaignSender;
use Illuminate\Support\Facades\Http;

/**
 * @param  array<string, mixed>  $attributes
 */
function whatsappVariantProfile(array $attributes = []): Profile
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
        'whatsapp_business_account_id' => '987654321',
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

test('a campaign sends one of its variants and records which one', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.variant']]]),
    ]);

    $profile = whatsappVariantProfile();

    WhatsAppContact::factory()->for($profile)->create([
        'phone' => '15550000111',
        'name' => 'Ada',
        'opted_in' => true,
    ]);

    $campaign = WhatsAppCampaign::factory()->for($profile)->create([
        'message' => 'Fallback message',
        'status' => 'draft',
    ]);

    WhatsAppCampaignVariant::query()->create([
        'whatsapp_campaign_id' => $campaign->id,
        'label' => 'A',
        'body' => 'Hi {name}, variant A.',
        'weight' => 100,
    ]);

    $campaign = app(WhatsAppCampaignSender::class)->send($campaign);

    $recipient = $campaign->recipients()->first();

    expect($recipient?->variant_label)->toBe('A')
        ->and($recipient?->status)->toBe(WhatsAppCampaignRecipient::STATUS_SENT);

    Http::assertSent(fn ($request) => str_contains((string) $request['text']['body'], 'variant A'));
});

test('campaign links are rewritten to tracked redirects', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.link']]]),
    ]);

    $profile = whatsappVariantProfile();

    WhatsAppContact::factory()->for($profile)->create([
        'phone' => '15550000112',
        'opted_in' => true,
    ]);

    $campaign = WhatsAppCampaign::factory()->for($profile)->create([
        'message' => 'Menu: https://example.com/menu',
        'status' => 'draft',
    ]);

    app(WhatsAppCampaignSender::class)->send($campaign);

    $link = WhatsAppTrackedLink::query()->first();

    expect($link?->target_url)->toBe('https://example.com/menu');

    Http::assertSent(fn ($request) => str_contains((string) $request['text']['body'], '/w/'.$link?->token));
});

test('clicking a tracked link counts the click and redirects', function () {
    $profile = whatsappVariantProfile();

    $link = WhatsAppTrackedLink::forUrl($profile, 'https://example.com/offer');

    $this->get(route('whatsapp.track', ['link' => $link->token]))
        ->assertRedirect('https://example.com/offer');

    expect($link->refresh()->clicks)->toBe(1);
});

test('the daily limit stops a campaign early', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.limit']]]),
    ]);

    $profile = whatsappVariantProfile();
    $profile->user->update(['whatsapp_daily_limit' => 1]);

    foreach (['15550000201', '15550000202', '15550000203'] as $phone) {
        WhatsAppContact::factory()->for($profile)->create([
            'phone' => $phone,
            'opted_in' => true,
        ]);
    }

    $campaign = WhatsAppCampaign::factory()->for($profile)->create([
        'message' => 'Hi {name}, weekend offer.',
        'status' => 'draft',
    ]);

    app(WhatsAppCampaignSender::class)->send($campaign);

    expect(WhatsAppMessage::query()->where('direction', 'outbound')->count())->toBe(1);
    Http::assertSentCount(1);
});

test('owners can set the daily limit', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = whatsappVariantProfile(['user_id' => $owner->id]);

    $this->actingAs($owner->refresh())
        ->put(route('whatsapp.budget.update', ['restaurant' => $profile->username]), [
            'whatsapp_daily_limit' => 250,
        ])
        ->assertRedirect();

    expect($owner->refresh()->whatsapp_daily_limit)->toBe(250);
});

test('templates are synced from the business account', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'data' => [[
                'name' => 'weekend_offer',
                'status' => 'APPROVED',
                'category' => 'MARKETING',
                'language' => 'en_US',
                'components' => [
                    ['type' => 'BODY', 'text' => 'Hi {{1}}, 20% off.'],
                ],
            ]],
        ]),
    ]);

    $owner = User::factory()->withAllTools()->create();
    $profile = whatsappVariantProfile(['user_id' => $owner->id]);

    $this->actingAs($owner->refresh())
        ->post(route('whatsapp.templates.sync', ['restaurant' => $profile->username]))
        ->assertRedirect();

    $template = WhatsAppTemplate::query()->where('name', 'weekend_offer')->first();

    expect($template?->status)->toBe('approved')
        ->and($template?->category)->toBe('marketing')
        ->and($template?->body)->toBe('Hi {{1}}, 20% off.');
});

test('owners can add and delete campaign variants', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = whatsappVariantProfile(['user_id' => $owner->id]);
    $campaign = WhatsAppCampaign::factory()->for($profile)->create();

    $this->actingAs($owner->refresh())
        ->post(route('whatsapp.campaigns.variants.store', [
            'restaurant' => $profile->username,
            'campaign' => $campaign->id,
        ]), [
            'label' => 'B',
            'body' => 'Hi {name}, variant B.',
            'weight' => 40,
        ])
        ->assertRedirect();

    $variant = $campaign->variants()->first();

    expect($variant?->weight)->toBe(40);

    $this->actingAs($owner)
        ->delete(route('whatsapp.campaigns.variants.destroy', [
            'restaurant' => $profile->username,
            'campaign' => $campaign->id,
            'variant' => $variant?->id,
        ]))
        ->assertRedirect();

    expect(WhatsAppCampaignVariant::query()->whereKey($variant?->id)->exists())->toBeFalse();
});
