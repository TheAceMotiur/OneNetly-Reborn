<?php

use App\Models\Order;
use App\Models\Profile;
use App\Models\User;

test('the data page shows what will be exported', function () {
    $user = User::factory()->create(['email_verified_at' => now()]);
    Profile::factory()->for($user)->create();

    $this->actingAs($user)
        ->get(route('data.edit'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('settings/Data')
            ->where('summary.profiles', 1)
            ->has('export_url'));
});

test('customers can download their data as json', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'password' => 'password',
    ]);

    $profile = Profile::factory()->for($user)->create(['username' => 'export-me']);
    $profile->links()->create(['title' => 'Menu', 'url' => 'https://example.com/menu']);

    $response = $this->actingAs($user)->get(route('data.export'));

    $response->assertOk();

    expect((string) $response->headers->get('content-type'))->toContain('application/json')
        ->and((string) $response->headers->get('content-disposition'))->toContain('attachment');

    $payload = $response->json();

    expect($payload['account']['email'])->toBe($user->email)
        ->and($payload['profiles'][0]['profile']['username'])->toBe('export-me')
        ->and($payload['profiles'][0]['links'][0]['title'])->toBe('Menu')
        ->and((string) $response->getContent())->not->toContain('page-token');
});

test('deleting an account anonymises orders and blocks the login', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'password' => 'password',
    ]);

    $profile = Profile::factory()->for($user)->restaurant()->create();
    $order = Order::factory()->for($profile)->create([
        'customer_name' => 'Ada',
        'customer_phone' => '+97455512345',
    ]);

    $this->actingAs($user)
        ->delete(route('data.destroy'), ['password' => 'password', 'confirm' => 'DELETE'])
        ->assertRedirect('/');

    $order->refresh();

    expect(User::find($user->id))->toBeNull()
        ->and($order->customer_name)->toBe('Deleted customer')
        ->and($order->customer_phone)->toBe('');
});

test('the typed confirmation is required to delete an account', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'password' => 'password',
    ]);

    $this->actingAs($user)
        ->delete(route('data.destroy'), ['password' => 'password', 'confirm' => 'yes'])
        ->assertSessionHasErrors('confirm');

    expect(User::find($user->id))->not->toBeNull();
});
