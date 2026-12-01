<?php

use App\Models\AiCredential;
use App\Services\SettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * One Google AI Studio key in the assistant rotation.
 *
 * @param  list<string>  $models
 */
function aiKey(
    string $apiKey = 'google-key',
    array $models = ['gemini-2.5-flash'],
    int $position = 0,
    ?string $label = null,
): AiCredential {
    return AiCredential::query()->create([
        'provider' => 'google',
        'label' => $label,
        'model' => $models[0] ?? null,
        'models' => $models,
        'api_key' => $apiKey,
        'position' => $position,
    ]);
}

/**
 * Configure a fake PayPal Business app and its Orders v2 responses.
 */
function fakePayPalBusinessCheckout(): void
{
    app(SettingsService::class)->setMany([
        'payments_enabled' => true,
        'paypal_client_id' => 'client-1',
        'paypal_client_secret' => 'secret-1',
        'paypal_environment' => 'sandbox',
    ]);

    Http::fake([
        'api-m.sandbox.paypal.com/v1/oauth2/token' => Http::response([
            'access_token' => 'A21AA-test',
        ]),
        'api-m.sandbox.paypal.com/v1/catalogs/products' => Http::response([
            'id' => 'PRD-1',
        ]),
        'api-m.sandbox.paypal.com/v1/billing/plans' => Http::response([
            'id' => 'P-1',
        ]),
        'api-m.sandbox.paypal.com/v1/billing/subscriptions' => Http::response([
            'id' => 'I-SUB1',
            'status' => 'APPROVAL_PENDING',
            'links' => [
                ['rel' => 'approve', 'href' => 'https://www.sandbox.paypal.com/billing/subscriptions/I-SUB1'],
            ],
        ]),
        'api-m.sandbox.paypal.com/v2/checkout/orders' => Http::response([
            'id' => 'ORDER1',
            'status' => 'CREATED',
            'links' => [
                ['rel' => 'payer-action', 'href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER1'],
            ],
        ]),
    ]);
}
