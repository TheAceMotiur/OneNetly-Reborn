<?php

use App\Models\Order;
use App\Models\Profile;
use App\Models\Reservation;
use App\Models\User;

test('deleting an account removes the login and anonymises past orders', function () {
    $owner = User::factory()->create(['password' => 'password']);
    $profile = Profile::factory()->for($owner)->restaurant()->create();
    $order = Order::factory()->for($profile)->create([
        'customer_name' => 'Ada',
        'customer_phone' => '+97455512345',
        'customer_email' => 'ada@example.com',
    ]);

    $this->actingAs($owner)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect('/');

    $order->refresh();

    expect(User::find($owner->id))->toBeNull()
        ->and($order->customer_name)->toBe('Deleted customer')
        ->and($order->customer_phone)->toBe('')
        ->and($order->customer_email)->toBeNull()
        ->and(Profile::find($profile->id)?->is_published)->toBeFalse();
});

test('admins cannot delete a page that has orders', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $profile = Profile::factory()->restaurant()->create();
    Order::factory()->for($profile)->create();

    $this->actingAs($admin)
        ->delete(route('admin.profiles.destroy', $profile))
        ->assertRedirect();

    expect(Profile::find($profile->id))->not->toBeNull();
});

test('deleting an account anonymises past restaurant bookings', function () {
    $owner = User::factory()->create(['password' => 'password']);
    $profile = Profile::factory()->for($owner)->restaurant()->create();
    $reservation = Reservation::factory()->for($profile)->create([
        'name' => 'Ada',
        'phone' => '+97455512345',
    ]);

    $this->actingAs($owner)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect('/');

    $reservation->refresh();

    expect(User::find($owner->id))->toBeNull()
        ->and($reservation->name)->toBe('Deleted customer')
        ->and($reservation->phone)->toBe('');
});

test('accounts without orders can still be deleted', function () {
    $user = User::factory()->create(['password' => 'password']);
    Profile::factory()->for($user)->create();

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password']);

    expect(User::find($user->id))->toBeNull();
});
