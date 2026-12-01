<?php

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Http;

test('only admins can test payment gateways', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('admin.settings.test-payment'), ['provider' => 'stripe'])
        ->assertForbidden();
});

test('a stripe key is checked against the balance endpoint', function () {
    app(SettingsService::class)->setMany(['stripe_secret_key' => 'sk_test_123']);

    Http::fake([
        'api.stripe.com/v1/balance' => Http::response(['available' => []]),
    ]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->post(route('admin.settings.test-payment'), ['provider' => 'stripe'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(json_encode(session('inertia.flash_data')))->toContain('test mode');
    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer sk_test_123'));
});

test('a rejected paddle key reports the api error', function () {
    app(SettingsService::class)->setMany([
        'paddle_api_key' => 'pdl_bad',
        'paddle_environment' => 'sandbox',
    ]);

    Http::fake([
        'sandbox-api.paddle.com/transactions*' => Http::response([
            'error' => ['code' => 'unauthorized', 'detail' => 'Invalid API key'],
        ], 401),
    ]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->post(route('admin.settings.test-payment'), ['provider' => 'paddle'])
        ->assertRedirect();

    expect(json_encode(session('inertia.flash_data')))->toContain('Invalid API key');
});

test('a square token and location are checked together', function () {
    app(SettingsService::class)->setMany([
        'square_access_token' => 'sq_token',
        'square_location_id' => 'LOC1',
        'square_environment' => 'sandbox',
    ]);

    Http::fake([
        'connect.squareupsandbox.com/v2/locations/LOC1' => Http::response([
            'location' => ['name' => 'Doha Mall'],
        ]),
    ]);

    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->post(route('admin.settings.test-payment'), ['provider' => 'square'])
        ->assertRedirect();

    expect(json_encode(session('inertia.flash_data')))->toContain('Doha Mall');
});

test('payment gateway tests require a known provider', function () {
    $this->actingAs(User::factory()->create(['is_admin' => true]))
        ->post(route('admin.settings.test-payment'), ['provider' => 'bitcoin'])
        ->assertSessionHasErrors('provider');
});
