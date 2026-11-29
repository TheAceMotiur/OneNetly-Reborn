<?php

use App\Services\SettingsService;
use Inertia\Testing\AssertableInertia as Assert;

test('the refund and cancellation policy is public', function () {
    $this->get(route('pages.refunds'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('refunds/Index')
            ->where('title', 'Refund and Cancellation Policy'));
});

test('the legal pages carry the configured seller details', function () {
    app(SettingsService::class)->setMany([
        'legal_name' => 'OneNetly Trading LLC',
        'legal_address' => 'West Bay, Doha, Qatar',
        'ecommerce_license' => 'EC-2026-0001',
    ]);

    foreach (['pages.terms', 'pages.privacy', 'pages.refunds'] as $route) {
        $this->get(route($route))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('settings.legal_name', 'OneNetly Trading LLC')
                ->where('settings.legal_address', 'West Bay, Doha, Qatar')
                ->where('settings.ecommerce_license', 'EC-2026-0001'));
    }
});
