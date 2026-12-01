<?php

use App\Models\Link;
use App\Models\Profile;
use App\Models\User;

test('a link appends its saved utm tags when a visitor opens it', function () {
    $profile = Profile::factory()->create(['is_published' => true]);
    $link = Link::factory()->for($profile)->create([
        'url' => 'https://example.com/offer?ref=bio',
        'utm_source' => 'instagram',
        'utm_medium' => 'social',
        'utm_campaign' => 'spring',
    ]);

    $this->withHeader('User-Agent', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)')
        ->get(route('links.redirect', $link))
        ->assertRedirect('https://example.com/offer?ref=bio&utm_source=instagram&utm_medium=social&utm_campaign=spring');
});

test('a link disappears and stops redirecting once its click limit is reached', function () {
    $profile = Profile::factory()->create(['is_published' => true]);
    $link = Link::factory()->for($profile)->create([
        'url' => 'https://example.com/limited',
        'click_limit' => 1,
        'clicks' => 1,
        'is_active' => true,
    ]);

    $this->get(route('links.redirect', $link))->assertNotFound();

    $this->get(route('bio.show', $profile->username))
        ->assertInertia(fn ($page) => $page->component('bio/Show')->has('links', 0));
});

test('featured links are flagged for the public page', function () {
    $profile = Profile::factory()->create(['is_published' => true]);
    Link::factory()->for($profile)->create(['title' => 'Spotlight', 'is_featured' => true]);
    Link::factory()->for($profile)->create(['title' => 'Normal', 'is_featured' => false]);

    $this->get(route('bio.show', $profile->username))
        ->assertInertia(fn ($page) => $page
            ->component('bio/Show')
            ->has('links', 2)
            ->where('links.0.is_featured', true)
            ->where('links.1.is_featured', false));
});

test('a countdown block stores its end date and is exposed publicly', function () {
    $owner = User::factory()->create();
    $profile = Profile::factory()->for($owner)->create([
        'business_type' => 'personal',
        'is_published' => true,
    ]);

    $this->actingAs($owner)
        ->post(route('bio.blocks.store'), [
            'type' => 'countdown',
            'content' => 'Doors open in',
            'ends_at' => now()->addDays(3)->toDateTimeString(),
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $block = $profile->blocks()->sole();

    expect($block->type)->toBe('countdown')
        ->and($block->ends_at)->not->toBeNull();

    $this->get(route('bio.show', $profile->username))
        ->assertInertia(fn ($page) => $page
            ->component('bio/Show')
            ->where('blocks.0.type', 'countdown')
            ->where('blocks.0.content', 'Doors open in')
            ->whereNot('blocks.0.ends_at', null));
});

test('a countdown block requires an end date', function () {
    $owner = User::factory()->create();

    $this->actingAs($owner)
        ->post(route('bio.blocks.store'), [
            'type' => 'countdown',
            'content' => 'Doors open in',
        ])
        ->assertSessionHasErrors('ends_at');
});
