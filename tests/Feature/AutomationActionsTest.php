<?php

use App\Mail\AutomationLeadNotification;
use App\Models\Profile;
use App\Models\User;
use App\Models\WhatsAppContact;
use App\Models\WhatsAppDeal;
use App\Services\AutomationLogger;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

test('successful automations capture a crm lead on any channel', function () {
    $profile = Profile::factory()->create(['automation_lead_capture' => true]);

    app(AutomationLogger::class)->record($profile, 'instagram', 'keyword', 'sent', [
        'trigger' => 'inbound_message',
        'contact' => '+1 (555) 123-4567',
        'contact_name' => 'Ada Lovelace',
    ]);

    $contact = WhatsAppContact::query()
        ->where('profile_id', $profile->id)
        ->where('phone', '15551234567')
        ->first();

    expect($contact)->not->toBeNull()
        ->and($contact->name)->toBe('Ada Lovelace')
        ->and($contact->source)->toBe('instagram');

    expect(WhatsAppDeal::query()
        ->where('profile_id', $profile->id)
        ->where('contact_phone', '15551234567')
        ->where('title', 'New lead from Instagram')
        ->exists())->toBeTrue();
});

test('duplicate automation runs do not duplicate the lead', function () {
    $profile = Profile::factory()->create(['automation_lead_capture' => true]);
    $logger = app(AutomationLogger::class);
    $context = ['trigger' => 'comment', 'contact' => '+15551234567'];

    $logger->record($profile, 'facebook', 'comment', 'sent', $context);
    $logger->record($profile, 'facebook', 'comment', 'sent', $context);

    expect(WhatsAppContact::query()->where('profile_id', $profile->id)->count())->toBe(1)
        ->and(WhatsAppDeal::query()->where('profile_id', $profile->id)->count())->toBe(1);
});

test('the owner is emailed about automation activity when enabled', function () {
    Mail::fake();

    $owner = User::factory()->create();
    $profile = Profile::factory()->for($owner)->create(['automation_notify_email' => true]);

    app(AutomationLogger::class)->record($profile, 'whatsapp', 'keyword', 'sent', [
        'trigger' => 'inbound_message',
        'contact' => '15551234567',
        'detail' => 'Asked about the weekend menu.',
    ]);

    Mail::assertSent(AutomationLeadNotification::class, fn (AutomationLeadNotification $mail) => $mail->hasTo($owner->email));
});

test('automation runs are posted to the configured webhook', function () {
    Http::fake();

    $profile = Profile::factory()->create([
        'automation_webhook_url' => 'https://example.com/hooks/automation',
    ]);

    app(AutomationLogger::class)->record($profile, 'twitter', 'keyword', 'sent', [
        'trigger' => 'mention',
        'contact' => 'ada',
    ]);

    Http::assertSent(fn ($request) => $request->url() === 'https://example.com/hooks/automation'
        && $request['tool'] === 'twitter'
        && $request['event'] === 'automation.sent'
        && $request->hasHeader('X-Automation-Signature'));
});

test('skipped automations do not trigger actions', function () {
    Http::fake();
    Mail::fake();

    $profile = Profile::factory()->create([
        'automation_lead_capture' => true,
        'automation_notify_email' => true,
        'automation_webhook_url' => 'https://example.com/hooks/automation',
    ]);

    app(AutomationLogger::class)->record($profile, 'instagram', 'keyword', 'skipped', [
        'trigger' => 'inbound_message',
        'contact' => '+15551234567',
    ]);

    Http::assertNothingSent();
    Mail::assertNothingSent();
    expect(WhatsAppContact::query()->where('profile_id', $profile->id)->exists())->toBeFalse();
});

test('owners can save automation actions from settings', function () {
    $owner = User::factory()->create();
    $profile = Profile::factory()->for($owner)->create();

    $this->actingAs($owner)
        ->put(route('automations.update'), [
            'lead_capture' => true,
            'notify_email' => true,
            'webhook_url' => 'https://example.com/hooks/new',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $profile->refresh();

    expect($profile->automation_lead_capture)->toBeTrue()
        ->and($profile->automation_notify_email)->toBeTrue()
        ->and($profile->automation_webhook_url)->toBe('https://example.com/hooks/new');

    $this->actingAs($owner)
        ->get(route('automations.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('settings/Automations')
            ->where('settings.lead_capture', true));
});
