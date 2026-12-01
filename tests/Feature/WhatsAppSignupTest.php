<?php

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Http;

function configureWhatsAppSignup(): void
{
    app(SettingsService::class)->setMany([
        'facebook_app_id' => 'app-1',
        'facebook_app_secret' => 'secret-1',
        'whatsapp_config_id' => 'config-1',
    ]);
}

test('the embedded signup stores the selected whatsapp number', function () {
    configureWhatsAppSignup();

    Http::fake([
        'graph.facebook.com/*oauth/access_token*' => Http::response(['access_token' => 'wa-token']),
        'graph.facebook.com/*/5550001*' => Http::response([
            'display_phone_number' => '+974 5550 0001',
            'verified_name' => 'OneNetly',
        ]),
    ]);

    $user = User::factory()->withAllTools()->create();

    $this->actingAs($user)
        ->post(route('whatsapp.embedded-signup'), [
            'code' => 'code-1',
            'waba_id' => 'waba-1',
            'phone_number_id' => '5550001',
        ])
        ->assertRedirect();

    $user->refresh();

    expect($user->whatsapp_phone_number_id)->toBe('5550001')
        ->and($user->whatsapp_business_account_id)->toBe('waba-1')
        ->and($user->whatsapp_access_token)->toBe('wa-token')
        ->and($user->whatsapp_display_number)->toBe('+974 5550 0001')
        ->and($user->whatsapp_enabled)->toBeTrue();
});

test('the embedded signup refuses to run without the meta app settings', function () {
    $user = User::factory()->withAllTools()->create();

    $this->actingAs($user)
        ->post(route('whatsapp.embedded-signup'), [
            'code' => 'code-1',
            'waba_id' => 'waba-1',
            'phone_number_id' => '5550001',
        ])
        ->assertRedirect();

    expect($user->refresh()->whatsapp_phone_number_id)->toBeNull();

    Http::assertNothingSent();
});
