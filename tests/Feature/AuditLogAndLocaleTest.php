<?php

use App\Models\AuditLog;
use App\Models\Profile;
use App\Models\User;
use App\Services\SettingsService;
use Inertia\Testing\AssertableInertia as Assert;

test('team changes are recorded in the restaurant activity log', function () {
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $profile = Profile::factory()->restaurant()->for($owner)->create();

    $this->actingAs($owner)
        ->post(route('restaurant.team.store', $profile), [
            'email' => $member->email,
            'role' => 'manager',
        ])
        ->assertRedirect();

    $log = AuditLog::query()->where('action', 'team.added')->sole();

    expect($log->profile_id)->toBe($profile->id)
        ->and($log->user_id)->toBe($owner->id)
        ->and($log->description)->toContain($member->name);

    $this->actingAs($owner)
        ->get(route('restaurant.activity', $profile))
        ->assertInertia(fn (Assert $page) => $page
            ->component('activity/Index')
            ->has('logs', 1)
            ->where('logs.0.action', 'team.added')
            ->where('logs.0.user', $owner->name));

    $this->actingAs(User::factory()->create())
        ->get(route('restaurant.activity', $profile))
        ->assertForbidden();
});

test('menu and reservation changes land in the activity log', function () {
    $owner = User::factory()->create();
    $profile = Profile::factory()->restaurant()->for($owner)->create();

    $category = $profile->menuCategories()->create([
        'name' => 'Mains',
        'position' => 0,
        'is_active' => true,
    ]);

    $this->actingAs($owner)
        ->post(route('restaurant.menu.items.store', [$profile, $category]), [
            'name' => 'Tomato soup',
            'price' => '6.00',
        ])
        ->assertRedirect();

    expect(AuditLog::query()->where('action', 'menu.item_created')->exists())->toBeTrue();

    $reservation = $profile->reservations()->create([
        'name' => 'Ada',
        'phone' => '+15550001111',
        'party_size' => 2,
        'reservation_date' => now()->addDay()->toDateString(),
        'reservation_time' => '19:00',
        'status' => 'pending',
    ]);

    $this->actingAs($owner)
        ->patch(route('restaurant.reservations.update', [$profile, $reservation]), [
            'status' => 'confirmed',
        ])
        ->assertRedirect();

    expect(AuditLog::query()->where('action', 'reservation.status')->exists())->toBeTrue();
});

test('a user language preference is applied to the interface', function () {
    $user = User::factory()->create(['locale' => 'es']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'es'));
});

test('a supported language query parameter applies for the session', function () {
    $this->get(route('pricing.index', ['lang' => 'bn']))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'bn'));

    expect(session('locale'))->toBe('bn');
});

test('an unsupported language query parameter is ignored', function () {
    $this->get(route('pricing.index', ['lang' => 'zz']))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));
});

test('the profile settings page saves the language preference', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'locale' => 'ar',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($user->refresh()->locale)->toBe('ar');
});

test('the language switcher overrides a saved preference', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->actingAs($user)
        ->get(route('pricing.index', ['lang' => 'ar']))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'ar'));

    expect($user->refresh()->locale)->toBe('ar');
});

test('english, arabic, bengali and spanish are the interface languages', function () {
    expect(array_keys((array) config('app.supported_locales')))
        ->toBe(['en', 'ar', 'bn', 'es']);
});

test('admins choose which languages the interface offers', function () {
    app(SettingsService::class)->setMany([
        'default_locale' => 'bn',
        'language_arabic_enabled' => false,
        'language_spanish_enabled' => false,
    ]);

    $this->get(route('pricing.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('locale', 'bn')
            ->where('locales', ['en' => 'English', 'bn' => 'বাংলা']));
});

test('a language the admin disabled cannot be requested', function () {
    app(SettingsService::class)->set('language_arabic_enabled', false);

    $this->get(route('pricing.index', ['lang' => 'ar']))
        ->assertInertia(fn (Assert $page) => $page->where('locale', 'en'));

    expect(session('locale'))->toBeNull();
});

test('arabic pages render from right to left', function () {
    $this->get(route('pricing.index', ['lang' => 'ar']))
        ->assertOk()
        ->assertSee('dir="rtl"', false);
});

test('english pages render from left to right', function () {
    $this->get(route('pricing.index', ['lang' => 'en']))
        ->assertOk()
        ->assertSee('dir="ltr"', false);
});
