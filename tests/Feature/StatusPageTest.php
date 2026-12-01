<?php

test('the public status page reports the platform checks', function () {
    $this->get(route('status'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Status')
            ->where('status', 'operational')
            ->has('checks', 4)
            ->has('channels'));
});
