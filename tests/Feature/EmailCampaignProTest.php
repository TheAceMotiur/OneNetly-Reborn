<?php

use App\Mail\SubscriberBroadcast;
use App\Models\EmailCampaign;
use App\Models\EmailCampaignEvent;
use App\Models\Profile;
use App\Models\Subscriber;
use App\Services\EmailCampaignSender;
use App\Services\EmailTracking;
use Illuminate\Support\Facades\Mail;

test('scheduled campaigns are sent by the scheduled command', function () {
    Mail::fake();

    $profile = Profile::factory()->create();
    Subscriber::factory()->for($profile)->create(['email' => 'guest@example.com']);

    $campaign = EmailCampaign::factory()->for($profile)->create([
        'status' => EmailCampaign::STATUS_SCHEDULED,
        'scheduled_at' => now()->subMinute(),
        'sent_count' => 0,
    ]);

    $this->artisan('email:send-scheduled')->assertSuccessful();

    Mail::assertSent(SubscriberBroadcast::class, fn (SubscriberBroadcast $mail) => $mail->hasTo('guest@example.com'));

    expect($campaign->refresh()->status)->toBe(EmailCampaign::STATUS_SENT)
        ->and($campaign->sent_count)->toBe(1)
        ->and($campaign->scheduled_at)->toBeNull();
});

test('campaigns only reach the selected audience segment', function () {
    Mail::fake();

    $profile = Profile::factory()->create();
    Subscriber::factory()->for($profile)->create(['email' => 'order@example.com', 'source' => 'order']);
    Subscriber::factory()->for($profile)->create(['email' => 'page@example.com', 'source' => 'public_page']);

    $campaign = EmailCampaign::factory()->for($profile)->create([
        'audience_source' => 'order',
        'body' => 'Only for customers.',
    ]);

    app(EmailCampaignSender::class)->send($campaign);

    Mail::assertSent(SubscriberBroadcast::class, fn (SubscriberBroadcast $mail) => $mail->hasTo('order@example.com'));
    Mail::assertNotSent(SubscriberBroadcast::class, fn (SubscriberBroadcast $mail) => $mail->hasTo('page@example.com'));

    expect($campaign->refresh()->sent_count)->toBe(1);
});

test('a campaign splits the audience between two subject lines', function () {
    Mail::fake();

    $profile = Profile::factory()->create();
    $campaign = EmailCampaign::factory()->for($profile)->create([
        'subject' => 'Subject A',
        'subject_b' => 'Subject B',
        'ab_split' => 50,
        'body' => 'Hello there.',
    ]);

    $emails = [];
    $variants = [];

    for ($i = 0; $i < 40 && count(array_unique($variants)) < 2; $i++) {
        $email = "split{$i}@example.com";
        $variant = $campaign->variantFor($email);

        if (! in_array($variant, $variants, true)) {
            $emails[] = $email;
            $variants[] = $variant;
        }
    }

    expect(array_unique($variants))->toHaveCount(2);

    foreach ($emails as $email) {
        Subscriber::factory()->for($profile)->create(['email' => $email]);
    }

    app(EmailCampaignSender::class)->send($campaign);

    $subjects = [];

    Mail::assertSent(SubscriberBroadcast::class, function (SubscriberBroadcast $mail) use (&$subjects): bool {
        $subjects[] = $mail->subjectLine;

        return true;
    });

    expect($subjects)->toContain('Subject A')->toContain('Subject B');
});

test('opens and clicks are recorded once per subscriber through signed links', function () {
    Mail::fake();

    $profile = Profile::factory()->create();
    $subscriber = Subscriber::factory()->for($profile)->create(['email' => 'reader@example.com']);
    $campaign = EmailCampaign::factory()->for($profile)->create(['subject' => 'Tracked', 'body' => 'Read more at https://example.com/offer.']);

    $tracking = app(EmailTracking::class);
    $openUrl = $tracking->openUrl($campaign, $subscriber, 'a');
    $clickUrl = $tracking->clickUrl($campaign, $subscriber, 'https://example.com/offer', 'a');

    $this->get($openUrl)->assertOk()->assertHeader('Content-Type', 'image/gif');
    $this->get($openUrl)->assertOk();
    $this->get($clickUrl)->assertRedirect('https://example.com/offer');
    $this->get($clickUrl)->assertRedirect('https://example.com/offer');

    $campaign->refresh();

    expect($campaign->unique_opens)->toBe(1)
        ->and($campaign->opens)->toBe(1)
        ->and($campaign->unique_clicks)->toBe(1)
        ->and($campaign->clicks)->toBe(1);

    expect(EmailCampaignEvent::query()->where('email_campaign_id', $campaign->id)->count())->toBe(2);
});

test('tracking links reject tampering', function () {
    $profile = Profile::factory()->create();
    $subscriber = Subscriber::factory()->for($profile)->create();
    $campaign = EmailCampaign::factory()->for($profile)->create();

    $url = app(EmailTracking::class)->openUrl($campaign, $subscriber, 'a');

    $this->get($url.'&extra=1')->assertForbidden();
});

test('a tracking link cannot be used with another page subscriber', function () {
    $profile = Profile::factory()->create();
    $other = Profile::factory()->create();
    $subscriber = Subscriber::factory()->for($other)->create();
    $campaign = EmailCampaign::factory()->for($profile)->create();

    $url = app(EmailTracking::class)->openUrl($campaign, $subscriber, 'a');

    $this->get($url)->assertNotFound();
});
