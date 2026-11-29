<?php

use App\Models\Profile;
use App\Models\Resume;
use App\Models\ShortLink;
use App\Models\User;
use App\Models\Widget;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the dashboard summarises the workspace and its tools', function () {
    $user = User::factory()->create();

    Resume::factory()->for($user)->published()->create();
    Widget::factory()->for($user)->ofType('announcement-bar')->create(['config' => ['behaviour_paused' => true]]);
    ShortLink::factory()->for($user)->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->where('workspace.resumes', 1)
            ->where('workspace.resumes_public', 1)
            ->where('workspace.widgets', 1)
            ->where('workspace.widgets_paused', 1)
            ->where('workspace.short_links', 1)
            ->where('plan.name', 'Free')
            ->where('plan.tools', [])
            ->has('checklist.steps', 8)
            ->has('activity', 0));
});

test('the dashboard checklist tracks the steps the user completed', function () {
    $user = User::factory()->create();

    Profile::forUser($user)->update([
        'bio' => 'Product designer based in Doha.',
        'is_published' => true,
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('checklist.score', 25)
            ->where('checklist.steps', function ($steps): bool {
                $steps = collect($steps);

                return $steps->firstWhere('key', 'bio')['done'] === true
                    && $steps->firstWhere('key', 'avatar')['done'] === false
                    && $steps->firstWhere('key', 'publish')['done'] === true;
            }));
});
