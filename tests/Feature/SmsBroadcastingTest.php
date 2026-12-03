<?php

use App\Models\ContactOptOut;
use App\Models\Order;
use App\Models\Profile;
use App\Models\Reservation;
use App\Models\SmsCampaign;
use App\Models\SmsContact;
use App\Models\SmsMessage;
use App\Models\User;
use App\Services\SettingsService;
use App\Services\Sms\SmsAudience;
use App\Services\Sms\SmsCampaignSender;
use App\Services\Sms\SmsGateway;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;

/**
 * An owner and the profile their workspace routes use.
 *
 * @return array{0: User, 1: Profile}
 */
function smsOwner(): array
{
    $owner = User::factory()->create();
    $profile = Profile::factory()->create(['user_id' => $owner->id]);

    return [$owner, $profile];
}

/**
 * Turn SMS on with working Twilio credentials unless a test overrides them.
 *
 * @param  array<string, mixed>  $overrides
 */
function smsSettings(array $overrides = []): void
{
    app(SettingsService::class)->setMany([
        'sms_enabled' => true,
        'sms_provider' => 'twilio',
        'sms_from' => '+15550009999',
        'twilio_account_sid' => 'AC123',
        'twilio_auth_token' => 'twilio-token',
        ...$overrides,
    ]);
}

test('the gateway sends through twilio and records the provider id', function () {
    smsSettings();
    Http::fake([
        'api.twilio.com/*' => Http::response(['sid' => 'SM123']),
    ]);

    [, $profile] = smsOwner();

    $message = app(SmsGateway::class)->send($profile, '(555) 123-4567', 'Hello there');

    expect($message)->not->toBeNull()
        ->and($message->provider)->toBe('twilio')
        ->and($message->external_id)->toBe('SM123')
        ->and($message->status)->toBe('queued')
        ->and($message->recipient)->toBe('5551234567');

    Http::assertSent(fn ($request): bool => $request->url() === 'https://api.twilio.com/2010-04-01/Accounts/AC123/Messages.json'
        && $request['To'] === '5551234567'
        && $request['From'] === '+15550009999'
        && $request['Body'] === 'Hello there'
        && $request->hasHeader('Authorization'));
});

test('a rejected sms is stored as failed with the provider error', function () {
    smsSettings();
    Http::fake([
        'api.twilio.com/*' => Http::response(['message' => 'Invalid From number'], 400),
    ]);

    [, $profile] = smsOwner();

    $message = app(SmsGateway::class)->send($profile, '+15551230000', 'Hello');

    expect($message->status)->toBe('failed')
        ->and($message->error)->toContain('Invalid From number');
});

test('the vonage driver reports its own message id', function () {
    smsSettings([
        'sms_provider' => 'vonage',
        'vonage_api_key' => 'vonage-key',
        'vonage_api_secret' => 'vonage-secret',
        'sms_from' => 'Onetly',
    ]);
    Http::fake([
        'rest.nexmo.com/*' => Http::response(['messages' => [['status' => '0', 'message-id' => 'VON-1']]]),
    ]);

    [, $profile] = smsOwner();

    $message = app(SmsGateway::class)->send($profile, '+15551230000', 'Hi');

    expect($message->provider)->toBe('vonage')
        ->and($message->external_id)->toBe('VON-1')
        ->and($message->status)->toBe('queued');

    Http::assertSent(fn ($request): bool => $request['from'] === 'Onetly'
        && $request['api_key'] === 'vonage-key');
});

test('campaigns only text opted-in contacts who have not blocked sms', function () {
    smsSettings();
    Http::fake([
        'api.twilio.com/*' => Http::response(['sid' => 'SM-CAMPAIGN']),
    ]);

    [, $profile] = smsOwner();

    SmsContact::factory()->for($profile)->create([
        'phone' => '+15551110001',
        'name' => 'Ada',
    ]);
    SmsContact::factory()->for($profile)->create([
        'phone' => '+15551110002',
        'opted_in' => false,
    ]);
    SmsContact::factory()->for($profile)->create(['phone' => '+15551110003']);
    ContactOptOut::record($profile, 'sms', '+15551110003');

    $campaign = SmsCampaign::factory()->for($profile)->create([
        'message' => 'Hi {name}, welcome to {restaurant}.',
    ]);

    $sent = app(SmsCampaignSender::class)->send($campaign);

    expect($sent->status)->toBe(SmsCampaign::STATUS_SENT)
        ->and($sent->sent_count)->toBe(1)
        ->and($sent->failed_count)->toBe(0)
        ->and($sent->skipped_count)->toBe(1);

    expect($sent->recipients()->pluck('status')->sort()->values()->all())
        ->toBe(['sent', 'skipped']);

    Http::assertSentCount(1);
    Http::assertSent(fn ($request): bool => str_starts_with($request['Body'], 'Hi Ada, welcome to '));
});

test('csv imports normalise numbers, dedupe and honour the consent column', function () {
    [$owner, $profile] = smsOwner();

    $csv = "phone,name,tags,opt_in\n"
        ."+1 (555) 111-0001,Ada,\"vip, lunch\",yes\n"
        ."+1 555 111 0001,Ada again,vip,no\n"
        ."not-a-number,,,\n"
        ."+15551110002,Bob,,no\n";

    $file = UploadedFile::fake()->createWithContent('contacts.csv', $csv);

    $this->actingAs($owner)
        ->post(route('sms.contacts.import'), ['file' => $file])
        ->assertRedirect();

    $contacts = SmsContact::query()->where('profile_id', $profile->id)->get();

    expect($contacts)->toHaveCount(2);

    $ada = $contacts->firstWhere('phone', '15551110001');
    $bob = $contacts->firstWhere('phone', '15551110002');

    expect($ada->name)->toBe('Ada')
        ->and($ada->tags)->toContain('vip', 'lunch')
        ->and($ada->opted_in)->toBeTrue()
        ->and($ada->source)->toBe(SmsContact::SOURCE_CSV)
        ->and($bob->opted_in)->toBeFalse();
});

test('order and booking numbers are imported without marketing consent', function () {
    [, $profile] = smsOwner();

    Order::factory()->for($profile)->create(['customer_phone' => '+1 555 777 0001']);
    Reservation::factory()->for($profile)->create(['phone' => '+1 555 777 0002', 'name' => 'Grace']);

    $audience = app(SmsAudience::class);

    $stats = $audience->syncFromOrdersAndBookings($profile);
    $preview = $audience->preview($profile);

    expect($stats['created'])->toBe(2)
        ->and($preview['total'])->toBe(2)
        ->and($preview['reachable'])->toBe(0)
        ->and(SmsContact::query()->where('profile_id', $profile->id)->where('source', SmsContact::SOURCE_BOOKING)->value('name'))
        ->toBe('Grace');
});

test('the audience preview counts consent for a tag segment', function () {
    [, $profile] = smsOwner();

    SmsContact::factory()->for($profile)->create(['tags' => ['vip'], 'opted_in' => true]);
    SmsContact::factory()->for($profile)->create(['tags' => ['vip'], 'opted_in' => false]);
    SmsContact::factory()->for($profile)->create(['tags' => ['lunch'], 'opted_in' => true]);

    $preview = app(SmsAudience::class)->preview($profile, SmsCampaign::AUDIENCE_TAG, 'vip');

    expect($preview['total'])->toBe(2)
        ->and($preview['opted_in'])->toBe(1)
        ->and($preview['reachable'])->toBe(1);
});

test('a scheduled campaign sends once when it becomes due', function () {
    smsSettings();
    Http::fake([
        'api.twilio.com/*' => Http::response(['sid' => 'SM-SCHEDULED']),
    ]);

    [, $profile] = smsOwner();

    SmsContact::factory()->for($profile)->create(['phone' => '+15551112222']);

    $campaign = SmsCampaign::factory()->for($profile)->scheduled(now()->subMinute()->toDateTimeString())->create();

    $this->artisan('sms:send-campaigns')->assertSuccessful();
    $this->artisan('sms:send-campaigns')->assertSuccessful();

    expect($campaign->refresh()->status)->toBe(SmsCampaign::STATUS_SENT)
        ->and($campaign->sent_count)->toBe(1)
        ->and(SmsMessage::query()->count())->toBe(1);
});

test('owners cannot send a campaign that belongs to another page', function () {
    smsSettings();
    [$owner] = smsOwner();
    $other = SmsCampaign::factory()->create();

    $this->actingAs($owner)
        ->post(route('sms.campaigns.send', $other))
        ->assertNotFound();
});

test('the sms dashboard renders for the workspace owner', function () {
    [$owner] = smsOwner();

    $this->actingAs($owner)
        ->get(route('sms.index'))
        ->assertOk();
});
