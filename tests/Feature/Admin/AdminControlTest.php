<?php

use App\Enums\PurchaseStatus;
use App\Models\ContactMessage;
use App\Models\Plan;
use App\Models\Profile;
use App\Models\Purchase;
use App\Models\User;
use App\Models\Widget;
use App\Services\SettingsService;
use Inertia\Testing\AssertableInertia as Assert;

test('admins can view a customer workspace and return to their own account', function () {
    $admin = User::factory()->create(['is_admin' => true, 'name' => 'Owner']);
    $user = User::factory()->create(['name' => 'Customer']);

    $this->actingAs($admin)
        ->post(route('admin.users.impersonate', $user))
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('impersonator_id', $admin->id);

    $this->assertAuthenticatedAs($user->fresh());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('impersonation.admin_name', 'Owner')
            ->where('impersonation.stop_url', route('impersonation.stop')));

    $this->post(route('impersonation.stop'))
        ->assertRedirect(route('admin.users.index'));

    $this->assertAuthenticatedAs($admin->fresh());
});

test('administrators cannot be viewed as another user', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $other = User::factory()->create(['is_admin' => true]);

    $this->actingAs($admin)
        ->post(route('admin.users.impersonate', $other))
        ->assertForbidden();

    $this->assertAuthenticatedAs($admin->fresh());
    expect(session('impersonator_id'))->toBeNull();
});

test('non admin users cannot start or stop impersonation', function () {
    $user = User::factory()->create();
    $other = User::factory()->create();

    $this->actingAs($user)
        ->post(route('admin.users.impersonate', $other))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('impersonation.stop'))
        ->assertForbidden();
});

test('admins can search and filter the user directory', function () {
    $admin = User::factory()->create(['is_admin' => true, 'email' => 'owner@example.com']);
    $subscriber = User::factory()->create(['name' => 'Paying Customer']);
    $free = User::factory()->create(['name' => 'Free Customer']);

    $plan = Plan::factory()->create(['plan_type' => 'pro']);
    Purchase::factory()->for($subscriber)->create([
        'plan_id' => $plan->id,
        'status' => PurchaseStatus::Completed,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['filter' => 'paid']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.filter', 'paid')
            ->where('users.total', 1)
            ->where('users.data.0.email', $subscriber->email)
            ->where('counts.paid', 1)
            ->where('counts.free', 2));

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['search' => 'Free Customer']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('users.total', 1)
            ->where('users.data.0.email', $free->email));
});

test('the admin dashboard reports revenue, subscribers and attention items', function () {
    $admin = User::factory()->create(['is_admin' => true]);
    $customer = User::factory()->create(['email_verified_at' => null]);

    $plan = Plan::factory()->create(['plan_type' => 'pro', 'currency' => 'QAR']);
    Purchase::factory()->for($customer)->create([
        'plan_id' => $plan->id,
        'status' => PurchaseStatus::Completed,
        'amount' => 10,
        'currency' => 'QAR',
        'expires_at' => now()->addDays(3),
    ]);
    Purchase::factory()->for($customer)->pending()->create([
        'plan_id' => $plan->id,
        'currency' => 'QAR',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('stats.activeSubscribers', 1)
            ->where('stats.expiringSubscriptions', 1)
            ->where('attention.pendingPurchases', 1)
            ->where('attention.unverifiedUsers', 1)
            ->has('recentPurchases', 2)
            ->where('revenue.0.currency', 'QAR')
            ->where('revenue.0.total', 10));
});

test('the platform notice reaches signed-in users only when enabled', function () {
    $user = User::factory()->create();

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('announcement', null));

    app(SettingsService::class)->setMany([
        'announcement_enabled' => true,
        'announcement_message' => 'Maintenance tonight from 2 to 3 AM.',
        'announcement_tone' => 'warning',
    ]);

    $this->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('announcement', null));

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('announcement.message', 'Maintenance tonight from 2 to 3 AM.')
            ->where('announcement.tone', 'warning'));
});

test('the workspace shares attention counts for the sidebar badges', function () {
    $user = User::factory()->create();
    $profile = Profile::forUser($user);

    ContactMessage::factory()->for($profile)->create(['read_at' => null]);
    Widget::factory()->for($user)->ofType('announcement-bar')->create([
        'config' => ['behaviour_paused' => true],
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('alerts.inbox', 1)
            ->where('alerts.widgets_paused', 1)
            ->where('alerts.automations_failed', 0));
});
