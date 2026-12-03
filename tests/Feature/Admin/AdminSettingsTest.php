<?php

use App\Models\Plan;
use App\Models\Profile;
use App\Models\Purchase;
use App\Models\User;
use App\Services\MailConfiguration;
use App\Services\SettingsService;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function settingsPayload(array $overrides = []): array
{
    return array_merge([
        'site_name' => 'OneNetly',
        'support_email' => 'help@onenetly.com',
        'footer_text' => 'One link for everything you do online.',
        'meta_description' => 'A bio link platform for creators.',
        'legal_name' => '',
        'legal_address' => '',
        'legal_phone' => '',
        'commercial_registration' => '',
        'ecommerce_license' => '',
        'default_locale' => 'en',
        'language_arabic_enabled' => true,
        'language_bengali_enabled' => true,
        'language_spanish_enabled' => true,
        'payments_enabled' => true,
        'payment_note' => 'Include your account email in the PayPal note.',
        'custom_domains_enabled' => true,
        'analytics_enabled' => true,
        'adsense_enabled' => false,
        'adsense_client' => '',
        'mail_host' => '',
        'mail_port' => 587,
        'mail_encryption' => 'tls',
        'mail_username' => '',
        'mail_password' => '',
        'mail_from_name' => 'OneNetly',
        'mail_from_address' => 'hello@onenetly.com',
    ], $overrides);
}

test('non admins cannot manage settings', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.settings.edit'))
        ->assertForbidden();

    $this->actingAs($user)
        ->patch(route('admin.settings.update'), settingsPayload())
        ->assertForbidden();
});

test('admins can view settings', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/settings/Index')
            ->where('activeGroup', 'general')
            ->where('settings.site_name', 'OneNetly')
            ->has('groups.general')
            ->has('groups.payments')
            ->has('groups.features')
            ->has('groups.ads')
            ->has('groups.languages')
            ->has('groups.email'));
});

test('each settings group has its own admin page', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->get(route('admin.settings.group', ['group' => 'ai']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('admin/settings/Index')
            ->where('activeGroup', 'ai')
            ->has('groups.ai'));

    $this->actingAs($admin)
        ->get(route('admin.settings.group', ['group' => 'missing']))
        ->assertNotFound();

    $this->actingAs(User::factory()->create())
        ->get(route('admin.settings.group', ['group' => 'ai']))
        ->assertForbidden();
});

test('admins can update settings', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), settingsPayload([
            'site_name' => 'LinkHub',
            'payments_enabled' => false,
            'custom_domains_enabled' => false,
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $settings = app(SettingsService::class);

    expect($settings->get('site_name'))->toBe('LinkHub')
        ->and($settings->bool('payments_enabled'))->toBeFalse()
        ->and($settings->bool('custom_domains_enabled'))->toBeFalse()
        ->and($settings->get('site_name'))->toBe('LinkHub');

    $this->assertDatabaseHas('settings', [
        'key' => 'site_name',
        'value' => 'LinkHub',
    ]);
});

test('ai settings save the limits and never expose the rotation keys', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    aiKey('google-secret', ['gemini-2.5-flash']);

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), settingsPayload([
            'ai_enabled' => true,
            'ai_daily_limit' => 25,
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $settings = app(SettingsService::class);

    expect($settings->bool('ai_enabled'))->toBeTrue()
        ->and($settings->get('ai_daily_limit'))->toBe(25);

    $stored = DB::table('ai_credentials')->value('api_key');

    expect($stored)->toBeString()
        ->and($stored)->not->toBe('google-secret');

    $this->actingAs($admin)
        ->get(route('admin.settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('groups.ai')
            ->has('aiCredentials', 1)
            ->where('aiCredentials.0.masked_key', '••••cret')
            ->where('aiCredentials.0.models', ['gemini-2.5-flash'])
            ->missing('aiCredentials.0.api_key'));
});

test('settings are validated', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), settingsPayload([
            'site_name' => '',
            'mail_from_address' => 'not-an-email',
            'paddle_environment' => 'moon',
        ]))
        ->assertSessionHasErrors([
            'site_name',
            'mail_from_address',
            'paddle_environment',
        ]);
});

test('admins can publish the seller details used on the legal pages', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), settingsPayload([
            'legal_name' => 'OneNetly Trading LLC',
            'legal_address' => 'West Bay, Doha, Qatar',
            'legal_phone' => '+974 4000 0000',
            'commercial_registration' => '123456',
            'ecommerce_license' => 'EC-2026-0001',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $settings = app(SettingsService::class);

    expect($settings->get('legal_name'))->toBe('OneNetly Trading LLC')
        ->and($settings->get('legal_address'))->toBe('West Bay, Doha, Qatar')
        ->and($settings->get('legal_phone'))->toBe('+974 4000 0000')
        ->and($settings->get('commercial_registration'))->toBe('123456')
        ->and($settings->get('ecommerce_license'))->toBe('EC-2026-0001');
});

test('the site name is shared across pages', function () {
    app(SettingsService::class)->set('site_name', 'LinkHub');

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('name', 'LinkHub'));
});

test('the browser tab title uses the configured site name', function () {
    app(SettingsService::class)->set('site_name', 'LinkHub');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('<title>LinkHub</title>', false)
        ->assertDontSee('OneNetly')
        ->assertInertia(fn (Assert $page) => $page->where('name', 'LinkHub'));
});

test('smtp settings switch mail to the phpmailer driver', function () {
    app(SettingsService::class)->setMany([
        'mail_host' => 'smtp.mailprovider.com',
        'mail_port' => 465,
        'mail_encryption' => 'ssl',
        'mail_username' => 'mailer@onenetly.com',
        'mail_password' => 'smtp-secret',
    ]);

    app(MailConfiguration::class)->apply(app(SettingsService::class));

    expect(config('mail.default'))->toBe('phpmailer')
        ->and(config('mail.mailers.phpmailer.host'))->toBe('smtp.mailprovider.com')
        ->and(config('mail.mailers.phpmailer.port'))->toBe(465)
        ->and(config('mail.mailers.phpmailer.encryption'))->toBe('ssl')
        ->and(config('mail.mailers.phpmailer.username'))->toBe('mailer@onenetly.com')
        ->and(config('mail.mailers.phpmailer.password'))->toBe('smtp-secret');
});

test('smtp settings without a host keep the environment mailer', function () {
    app(SettingsService::class)->setMany([
        'mail_host' => '',
        'mail_password' => 'smtp-secret',
    ]);

    app(MailConfiguration::class)->apply(app(SettingsService::class));

    expect(config('mail.default'))->not->toBe('phpmailer');
});

test('the smtp password is encrypted and never exposed', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), settingsPayload([
            'mail_host' => 'smtp.mailprovider.com',
            'mail_username' => 'mailer@onenetly.com',
            'mail_password' => 'super-secret',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $stored = DB::table('settings')->where('key', 'mail_password')->value('value');

    expect($stored)->toBeString()
        ->and($stored)->not->toBe('super-secret')
        ->and(app(SettingsService::class)->get('mail_password'))->toBe('super-secret');

    $this->actingAs($admin)
        ->get(route('admin.settings.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('settings.mail_password', '')
            ->where('mailPasswordSet', true));
});

test('saving settings with a blank smtp password keeps the stored password', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    app(SettingsService::class)->set('mail_password', 'super-secret');

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), settingsPayload([
            'mail_host' => 'smtp.mailprovider.com',
            'mail_password' => '',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(app(SettingsService::class)->get('mail_password'))->toBe('super-secret');
});

test('disabling payments blocks checkout', function () {
    app(SettingsService::class)->set('payments_enabled', false);

    $user = User::factory()->create();
    $plan = Plan::factory()->create(['price' => '9.99']);

    $this->actingAs($user)
        ->post(route('purchase.store'), ['plan_id' => $plan->id])
        ->assertRedirect(route('pricing.index'));

    expect(Purchase::count())->toBe(0);
});

test('disabling analytics hides the user analytics dashboard', function () {
    $user = User::factory()->create();
    $plan = Plan::factory()->create(['has_analytics' => true]);
    Purchase::factory()->for($user)->create(['plan_id' => $plan->id]);

    app(SettingsService::class)->set('analytics_enabled', false);

    $this->actingAs($user)
        ->get(route('analytics'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('analytics/Index')
            ->where('analyticsEnabled', false)
            ->where('canViewAnalytics', false));
});

test('disabling custom domains stops serving them', function () {
    Profile::factory()->create([
        'custom_domain' => 'shop.example.com',
        'is_published' => true,
    ]);

    app(SettingsService::class)->set('custom_domains_enabled', false);

    $this->get('http://shop.example.com/')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Welcome'));
});

test('custom domains cannot be saved while the feature is disabled', function () {
    $user = User::factory()->create();
    $plan = Plan::factory()->create(['has_custom_domain' => true]);
    Purchase::factory()->for($user)->create(['plan_id' => $plan->id]);
    $profile = Profile::factory()->for($user)->create(['username' => 'domain-owner']);

    app(SettingsService::class)->set('custom_domains_enabled', false);

    $this->actingAs($user)->patch(route('bio.update'), [
        'username' => $profile->username,
        'display_name' => 'Domain Tester',
        'theme' => 'indigo',
        'template' => 'classic',
        'is_published' => true,
        'custom_domain' => 'blocked.example.com',
    ])->assertRedirect(route('bio.edit'));

    expect($profile->refresh()->custom_domain)->toBeNull();
});

test('disabling custom domains locks the bio page field', function () {
    $user = User::factory()->create();
    $plan = Plan::factory()->create(['has_custom_domain' => true]);
    Purchase::factory()->for($user)->create(['plan_id' => $plan->id]);

    app(SettingsService::class)->set('custom_domains_enabled', false);

    $this->actingAs($user)
        ->get(route('bio.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('customDomainsEnabled', false)
            ->where('canUseCustomDomain', false));
});

/**
 * Turn Auto ads on with a valid publisher ID.
 */
function enableAdSense(): void
{
    app(SettingsService::class)->setMany([
        'adsense_enabled' => true,
        'adsense_client' => 'ca-pub-1234567890123456',
    ]);
}

test('the AdSense loader is printed only when Auto ads are configured', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('pagead2.googlesyndication.com', false);

    app(SettingsService::class)->set('adsense_enabled', true);

    $this->get(route('home'))
        ->assertOk()
        ->assertDontSee('pagead2.googlesyndication.com', false);

    app(SettingsService::class)->set('adsense_client', 'ca-pub-1234567890123456');

    $this->get(route('home'))
        ->assertOk()
        ->assertSee(
            'pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-1234567890123456',
            false,
        );
});

test('guests and free users receive the AdSense loader', function () {
    enableAdSense();

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('pagead2.googlesyndication.com', false);

    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertOk()
        ->assertSee('pagead2.googlesyndication.com', false);
});

test('subscribers never receive the AdSense loader', function () {
    enableAdSense();

    $subscriber = User::factory()->create();
    $plan = Plan::factory()->create(['plan_type' => 'pro']);
    Purchase::factory()->for($subscriber)->create(['plan_id' => $plan->id]);

    $this->actingAs($subscriber)
        ->get(route('home'))
        ->assertOk()
        ->assertDontSee('pagead2.googlesyndication.com', false);
});

test('public pages of subscribers stay ad free', function () {
    enableAdSense();

    $subscriber = User::factory()->create();
    $plan = Plan::factory()->create(['plan_type' => 'pro']);
    Purchase::factory()->for($subscriber)->create(['plan_id' => $plan->id]);
    $subscribedProfile = Profile::factory()->for($subscriber)->create();

    $this->get(route('bio.show', $subscribedProfile->username))
        ->assertOk()
        ->assertDontSee('pagead2.googlesyndication.com', false);

    $freeProfile = Profile::factory()->create();

    $this->get(route('bio.show', $freeProfile->username))
        ->assertOk()
        ->assertSee('pagead2.googlesyndication.com', false);
});

test('ads stay off the signed-in workspace and public pages keep them', function () {
    enableAdSense();

    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('bio.edit'))
        ->assertOk()
        ->assertDontSee('pagead2.googlesyndication.com', false);

    $this->actingAs($user)
        ->get(route('pricing.index'))
        ->assertOk()
        ->assertSee('pagead2.googlesyndication.com', false);
});

test('ads.txt authorises the configured publisher', function () {
    enableAdSense();

    $this->get(route('ads.txt'))
        ->assertOk()
        ->assertSee('google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0', false);
});

test('a pasted AdSense snippet is normalised to its publisher ID', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), settingsPayload([
            'adsense_enabled' => true,
            'adsense_client' => '<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-1234567890123456" crossorigin="anonymous"></script>',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(setting('adsense_client'))->toBe('ca-pub-1234567890123456');
});

test('an unusable AdSense publisher ID is rejected', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), settingsPayload([
            'adsense_client' => 'pub-123',
        ]))
        ->assertSessionHasErrors('adsense_client');

    expect(setting('adsense_client'))->toBe('');
});

test('payment gateway credentials are saved and never exposed', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), settingsPayload([
            'stripe_enabled' => true,
            'stripe_secret_key' => 'sk_test_abc',
            'stripe_webhook_secret' => 'whsec_abc',
            'paddle_enabled' => true,
            'paddle_api_key' => 'pdl_sdbx_abc',
            'paddle_webhook_secret' => 'pdl_ntfset_abc',
            'paddle_environment' => 'sandbox',
            'paddle_client_token' => 'test_client_abc',
            'square_enabled' => true,
            'square_access_token' => 'sq_token',
            'square_location_id' => 'LOC1',
            'square_environment' => 'sandbox',
            'square_webhook_signature_key' => 'sq_sig',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $settings = app(SettingsService::class);

    expect($settings->bool('stripe_enabled'))->toBeTrue()
        ->and($settings->get('stripe_secret_key'))->toBe('sk_test_abc')
        ->and($settings->get('paddle_api_key'))->toBe('pdl_sdbx_abc')
        ->and($settings->get('paddle_client_token'))->toBe('test_client_abc');

    // Saved secrets are never sent back to the browser.
    $this->actingAs($admin)
        ->get(route('admin.settings.group', ['group' => 'payments']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('settings.stripe_secret_key', '')
            ->where('settings.paddle_api_key', '')
            ->where('settings.square_access_token', '')
            ->where('stripeSecretSet', true)
            ->where('paddleApiKeySet', true));

    // Leaving a secret blank keeps the saved value.
    $this->actingAs($admin)
        ->patch(route('admin.settings.update'), settingsPayload([
            'stripe_enabled' => true,
            'stripe_secret_key' => '',
            'paddle_enabled' => true,
            'paddle_api_key' => '',
            'paddle_environment' => 'sandbox',
        ]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(app(SettingsService::class)->get('stripe_secret_key'))->toBe('sk_test_abc')
        ->and(app(SettingsService::class)->get('paddle_api_key'))->toBe('pdl_sdbx_abc');
});

test('webhook verify tokens are shown so they can be copied into Meta', function () {
    $admin = User::factory()->create(['is_admin' => true]);

    app(SettingsService::class)->setMany([
        'whatsapp_verify_token' => 'wa-verify-123',
        'whatsapp_app_secret' => 'wa-app-secret',
        'facebook_verify_token' => 'fb-verify-123',
        'instagram_verify_token' => 'ig-verify-123',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.settings.group', ['group' => 'whatsapp']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('whatsappVerifyToken', 'wa-verify-123')
            ->where('whatsappVerifyTokenSet', true)
            ->where('facebookVerifyToken', 'fb-verify-123')
            ->where('instagramVerifyToken', 'ig-verify-123')
            ->where('settings.whatsapp_verify_token', '')
            ->where('settings.whatsapp_app_secret', ''));
});
