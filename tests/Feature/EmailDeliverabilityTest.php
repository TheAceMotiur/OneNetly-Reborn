<?php

use App\Mail\SubscriberBroadcast;
use App\Mail\SubscriberConfirmation;
use App\Models\EmailCampaign;
use App\Models\Profile;
use App\Models\Subscriber;
use App\Models\User;
use App\Services\EmailCampaignSender;
use App\Services\EmailDelivery;
use App\Services\EmailSequenceEnroller;
use Illuminate\Support\Facades\Mail;

test('campaigns can target subscribers by tag', function () {
    Mail::fake();

    $profile = Profile::factory()->create();
    Subscriber::factory()->for($profile)->create(['email' => 'vip@example.com', 'tags' => ['vip']]);
    Subscriber::factory()->for($profile)->create(['email' => 'other@example.com', 'tags' => ['news']]);
    Subscriber::factory()->for($profile)->create(['email' => 'untagged@example.com']);

    $campaign = EmailCampaign::factory()->for($profile)->create([
        'audience_source' => 'tags',
        'segment_tags' => ['vip'],
        'body' => 'A VIP offer.',
    ]);

    app(EmailCampaignSender::class)->send($campaign);

    Mail::assertSent(SubscriberBroadcast::class, fn (SubscriberBroadcast $mail) => $mail->hasTo('vip@example.com'));
    Mail::assertNotSent(SubscriberBroadcast::class, fn (SubscriberBroadcast $mail) => $mail->hasTo('other@example.com'));
    Mail::assertNotSent(SubscriberBroadcast::class, fn (SubscriberBroadcast $mail) => $mail->hasTo('untagged@example.com'));

    expect($campaign->refresh()->sent_count)->toBe(1);
});

test('public signups stay pending until the double opt-in link is used', function () {
    Mail::fake();

    $owner = User::factory()->withAllTools()->create([
        'email_marketing_enabled' => true,
        'email_double_opt_in' => true,
    ]);

    $profile = Profile::factory()->for($owner)->create([
        'business_type' => 'personal',
        'is_published' => true,
    ]);

    $this->post(route('subscribe', $profile->username), ['email' => 'new@example.com'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $subscriber = $profile->subscribers()->where('email', 'new@example.com')->sole();

    expect($subscriber->status)->toBe(Subscriber::STATUS_PENDING)
        ->and($subscriber->confirmed_at)->toBeNull()
        ->and($subscriber->confirmation_token)->not->toBeNull();

    Mail::assertSent(SubscriberConfirmation::class, fn (SubscriberConfirmation $mail) => $mail->hasTo('new@example.com'));
    Mail::assertNotSent(SubscriberBroadcast::class);

    $this->get(route('subscribers.confirm', $subscriber->confirmation_token))
        ->assertRedirect(route('bio.show', $profile->username));

    $subscriber->refresh();

    expect($subscriber->status)->toBe(Subscriber::STATUS_CONFIRMED)
        ->and($subscriber->confirmed_at)->not->toBeNull()
        ->and($subscriber->confirmation_token)->toBeNull();

    Mail::assertSent(SubscriberBroadcast::class, fn (SubscriberBroadcast $mail) => $mail->hasTo('new@example.com'));
});

test('pending and bounced subscribers are skipped by campaigns', function () {
    Mail::fake();

    $profile = Profile::factory()->create();
    Subscriber::factory()->for($profile)->create(['email' => 'pending@example.com', 'status' => Subscriber::STATUS_PENDING]);
    Subscriber::factory()->for($profile)->create([
        'email' => 'bounced@example.com',
        'status' => Subscriber::STATUS_BOUNCED,
        'bounced_at' => now(),
    ]);
    Subscriber::factory()->for($profile)->create(['email' => 'ok@example.com']);

    $campaign = EmailCampaign::factory()->for($profile)->create(['body' => 'Hello.']);

    app(EmailCampaignSender::class)->send($campaign);

    Mail::assertSent(SubscriberBroadcast::class, fn (SubscriberBroadcast $mail) => $mail->hasTo('ok@example.com'));
    Mail::assertNotSent(SubscriberBroadcast::class, fn (SubscriberBroadcast $mail) => $mail->hasTo('pending@example.com'));
    Mail::assertNotSent(SubscriberBroadcast::class, fn (SubscriberBroadcast $mail) => $mail->hasTo('bounced@example.com'));

    expect($campaign->refresh()->sent_count)->toBe(1);
});

test('drip sequences send each step on schedule and complete', function () {
    Mail::fake();

    $profile = Profile::factory()->create();
    $subscriber = Subscriber::factory()->for($profile)->create(['email' => 'drip@example.com']);

    $sequence = $profile->emailSequences()->create(['name' => 'Welcome drip', 'is_active' => true]);
    $sequence->steps()->create([
        'position' => 0,
        'delay_hours' => 0,
        'subject' => 'Step one',
        'body' => 'First email.',
    ]);
    $sequence->steps()->create([
        'position' => 1,
        'delay_hours' => 24,
        'subject' => 'Step two',
        'body' => 'Second email.',
    ]);

    app(EmailSequenceEnroller::class)->enroll($subscriber);

    $enrollment = $sequence->enrollments()->where('subscriber_id', $subscriber->id)->sole();

    expect($enrollment->status)->toBe('active')
        ->and($enrollment->next_send_at)->not->toBeNull();

    $this->artisan('email:run-sequences')->assertSuccessful();

    Mail::assertSent(SubscriberBroadcast::class, fn (SubscriberBroadcast $mail) => $mail->subjectLine === 'Step one');

    $enrollment->refresh();

    expect($enrollment->current_step)->toBe(1)
        ->and($enrollment->status)->toBe('active')
        ->and($enrollment->next_send_at->isFuture())->toBeTrue();

    $this->travel(25)->hours();
    $this->artisan('email:run-sequences')->assertSuccessful();

    Mail::assertSent(SubscriberBroadcast::class, fn (SubscriberBroadcast $mail) => $mail->subjectLine === 'Step two');

    $enrollment->refresh();

    expect($enrollment->status)->toBe('completed')
        ->and($enrollment->next_send_at)->toBeNull();
});

test('repeated delivery failures suppress the address', function () {
    Mail::fake();

    $profile = Profile::factory()->create();
    $subscriber = Subscriber::factory()->for($profile)->create(['email' => 'broken@example.com']);
    $delivery = app(EmailDelivery::class);

    $delivery->failed($subscriber, new RuntimeException('550 mailbox unavailable'));
    $subscriber->refresh();

    expect($subscriber->delivery_failures)->toBe(1)
        ->and($subscriber->status)->toBe(Subscriber::STATUS_CONFIRMED);

    $delivery->failed($subscriber, new RuntimeException('550 mailbox unavailable'));
    $subscriber->refresh();

    expect($subscriber->status)->toBe(Subscriber::STATUS_BOUNCED)
        ->and($subscriber->bounced_at)->not->toBeNull();

    $campaign = EmailCampaign::factory()->for($profile)->create(['body' => 'Hello.']);
    app(EmailCampaignSender::class)->send($campaign);

    Mail::assertNothingSent();
});

test('subscriber tags are normalised and saved', function () {
    $owner = User::factory()->withAllTools()->create();
    $profile = Profile::factory()->for($owner)->create();
    $subscriber = Subscriber::factory()->for($profile)->create();

    $this->actingAs($owner)
        ->patch(route('email-marketing.subscribers.update', [
            'restaurant' => $profile->username,
            'subscriber' => $subscriber->id,
        ]), [
            'tags' => 'VIP, vip, Wholesale,',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($subscriber->refresh()->tags)->toBe(['vip', 'wholesale']);
});
