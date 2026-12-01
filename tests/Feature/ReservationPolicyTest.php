<?php

use App\Models\Profile;
use App\Models\Reservation;
use Illuminate\Support\Carbon;

afterEach(function () {
    Carbon::setTestNow();
});

function reservationPolicyProfile(): Profile
{
    return Profile::factory()->restaurant()->create([
        'is_published' => true,
        'reservation_slot_capacity' => 0,
        'reservation_max_party' => 8,
        'reservation_min_notice_hours' => 4,
        'reservation_max_days_ahead' => 10,
        'reservation_slot_interval_minutes' => 30,
        'reservation_blackout_dates' => ['2026-12-10'],
    ]);
}

test('bookings must respect the notice period and booking horizon', function () {
    Carbon::setTestNow('2026-12-01 10:00:00');

    $profile = reservationPolicyProfile();

    $booking = [
        'name' => 'Ada',
        'phone' => '+15550001111',
        'party_size' => 2,
        'reservation_date' => '2026-12-05',
        'reservation_time' => '19:00',
    ];

    $this->post(route('restaurant.reservation', $profile->username), $booking)
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $this->post(route('restaurant.reservation', $profile->username), [
        ...$booking,
        'reservation_date' => '2026-12-01',
        'reservation_time' => '12:00',
    ])->assertSessionHasErrors('reservation_time');

    $this->post(route('restaurant.reservation', $profile->username), [
        ...$booking,
        'reservation_date' => '2026-12-20',
    ])->assertSessionHasErrors('reservation_date');

    expect(Reservation::query()->count())->toBe(1);
});

test('blackout dates and off-grid times are rejected', function () {
    Carbon::setTestNow('2026-12-01 10:00:00');

    $profile = reservationPolicyProfile();

    $booking = [
        'name' => 'Ada',
        'phone' => '+15550001111',
        'party_size' => 2,
        'reservation_date' => '2026-12-05',
        'reservation_time' => '19:00',
    ];

    $this->post(route('restaurant.reservation', $profile->username), [
        ...$booking,
        'reservation_date' => '2026-12-10',
    ])->assertSessionHasErrors('reservation_date');

    $this->post(route('restaurant.reservation', $profile->username), [
        ...$booking,
        'reservation_time' => '19:15',
    ])->assertSessionHasErrors('reservation_time');

    $this->post(route('restaurant.reservation', $profile->username), [
        ...$booking,
        'reservation_time' => '19:30',
    ])->assertSessionHasNoErrors();
});

test('staff can assign a table to a booking', function () {
    $profile = reservationPolicyProfile();
    $reservation = Reservation::factory()->for($profile)->create(['status' => Reservation::STATUS_PENDING]);

    $this->actingAs($profile->user)
        ->patch(route('restaurant.reservations.update', [$profile, $reservation]), [
            'status' => Reservation::STATUS_CONFIRMED,
            'table_number' => '12',
        ])
        ->assertRedirect();

    $reservation->refresh();

    expect($reservation->status)->toBe(Reservation::STATUS_CONFIRMED)
        ->and($reservation->table_number)->toBe('12');
});
