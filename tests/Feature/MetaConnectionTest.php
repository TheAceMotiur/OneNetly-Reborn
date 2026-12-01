<?php

use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Support\Facades\Http;

function configureMetaApp(): void
{
    app(SettingsService::class)->setMany([
        'facebook_app_id' => 'app-123',
        'facebook_app_secret' => 'secret-123',
    ]);
}

test('the connect button redirects to the meta sign-in dialog', function () {
    configureMetaApp();

    $user = User::factory()->create(['email_verified_at' => now()]);

    $response = $this->actingAs($user)->get(route('meta.connect'));

    $response->assertRedirect();

    expect((string) $response->headers->get('Location'))
        ->toContain('facebook.com/v21.0/dialog/oauth')
        ->toContain('client_id=app-123')
        ->toContain('pages_messaging');
});

test('the callback stores the page and its instagram account', function () {
    configureMetaApp();

    Http::fake([
        'graph.facebook.com/*/oauth/access_token*' => Http::response(['access_token' => 'long-token']),
        'graph.facebook.com/*/me/accounts*' => Http::response([
            'data' => [[
                'id' => 'page-1',
                'name' => 'OneNetly Kitchen',
                'access_token' => 'page-token',
                'instagram_business_account' => ['id' => 'ig-1', 'username' => 'onenetly'],
            ]],
        ]),
    ]);

    $user = User::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($user)
        ->withSession([
            'meta_oauth_state' => 'state-1',
            'meta_oauth_redirect' => route('meta.callback'),
        ])
        ->get(route('meta.callback', ['code' => 'code-1', 'state' => 'state-1']))
        ->assertRedirect(route('dashboard'));

    $user->refresh();

    expect($user->facebook_page_id)->toBe('page-1')
        ->and($user->facebook_page_name)->toBe('OneNetly Kitchen')
        ->and($user->facebook_page_access_token)->toBe('page-token')
        ->and($user->instagram_account_id)->toBe('ig-1')
        ->and($user->instagram_username)->toBe('onenetly')
        ->and($user->instagram_access_token)->toBe('page-token');
});

test('a mismatched oauth state is rejected', function () {
    configureMetaApp();
    Http::fake();

    $user = User::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($user)
        ->withSession(['meta_oauth_state' => 'state-1'])
        ->get(route('meta.callback', ['code' => 'code-1', 'state' => 'other']))
        ->assertRedirect(route('dashboard'));

    expect($user->refresh()->facebook_page_id)->toBeNull();

    Http::assertNothingSent();
});

test('an account with several pages chooses which one to connect', function () {
    configureMetaApp();

    Http::fake([
        'graph.facebook.com/*/oauth/access_token*' => Http::response(['access_token' => 'long-token']),
        'graph.facebook.com/*/me/accounts*' => Http::response([
            'data' => [
                ['id' => 'page-1', 'name' => 'First Page', 'access_token' => 'token-1'],
                ['id' => 'page-2', 'name' => 'Second Page', 'access_token' => 'token-2'],
            ],
        ]),
    ]);

    $user = User::factory()->create(['email_verified_at' => now()]);

    $this->actingAs($user)
        ->withSession([
            'meta_oauth_state' => 'state-1',
            'meta_oauth_redirect' => route('meta.callback'),
        ])
        ->get(route('meta.callback', ['code' => 'code-1', 'state' => 'state-1']))
        ->assertRedirect(route('meta.choose'));

    $this->actingAs($user)
        ->get(route('meta.choose'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('connect/Meta')->has('pages', 2));

    $this->actingAs($user)
        ->post(route('meta.select'), ['page_id' => 'page-2'])
        ->assertRedirect(route('dashboard'));

    $user->refresh();

    expect($user->facebook_page_id)->toBe('page-2')
        ->and($user->facebook_page_access_token)->toBe('token-2');
});
