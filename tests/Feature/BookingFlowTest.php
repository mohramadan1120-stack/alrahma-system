<?php

use App\Enums\BookingStatus;
use App\Enums\TripStatus;
use App\Models\Commission;
use App\Models\Setting;
use App\Services\BookingService;
use App\Services\PaymentService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

/*
 * Prices of the helper trip: seat 1000, air 500, double room 100, breakfast 50.
 * A 2-seat booking therefore costs (1000 + 500 + 100 + 50) x 2 = 3300
 * (seats 2000 + extras 1300).
 */

beforeEach(function () {
    // The test database is empty, so the roles must be created first
    $this->seed(RolesAndPermissionsSeeder::class);

    $this->employee = makeUser('sales_employee');
    $this->customer = makeCustomer();
    $this->trip = makeTrip(capacity: 4);

    $this->bookingService = app(BookingService::class);
    $this->paymentService = app(PaymentService::class);
});

it('prices a booking per seat and keeps the amounts as a snapshot', function () {
    $booking = $this->bookingService->create(bookingPayload($this->trip, $this->customer, seats: 2), $this->employee);

    expect((float) $booking->trip_price)->toBe(2000.0);
    expect((float) $booking->extras_price)->toBe(1300.0);
    expect((float) $booking->total_amount)->toBe(3300.0);
    expect($booking->status)->toBe(BookingStatus::Pending);

    // A later price change must not touch an existing booking
    $this->trip->update(['base_price' => 2000]);

    expect((float) $booking->fresh()->total_amount)->toBe(3300.0);
});

it('rejects a booking that asks for more seats than are free', function () {
    expect(fn() => $this->bookingService->create(bookingPayload($this->trip, $this->customer, seats: 5), $this->employee))
        ->toThrow(ValidationException::class);

    expect($this->trip->bookings()->count())->toBe(0);
});

it('marks the trip full when the last seat is booked and reopens it after a cancellation', function () {
    $booking = $this->bookingService->create(bookingPayload($this->trip, $this->customer, seats: 4), $this->employee);

    expect($this->trip->fresh()->status)->toBe(TripStatus::Full);

    $this->bookingService->cancel($booking);

    expect($this->trip->fresh()->status)->toBe(TripStatus::Open);
    expect($this->trip->fresh()->availableSeats())->toBe(4);
});

it('rejects a payment larger than the remaining balance', function () {
    $booking = $this->bookingService->create(bookingPayload($this->trip, $this->customer, seats: 2), $this->employee);

    expect(fn() => $this->paymentService->record($booking, ['amount' => 4000, 'method' => 'cash'], $this->employee))
        ->toThrow(ValidationException::class);

    expect($booking->payments()->count())->toBe(0);
});

it('confirms the booking and creates the commission once it is fully paid', function () {
    $booking = $this->bookingService->create(bookingPayload($this->trip, $this->customer, seats: 2), $this->employee);

    // Partial payment: still pending, no commission yet
    $this->paymentService->record($booking, ['amount' => 1000, 'method' => 'cash'], $this->employee);

    expect($booking->fresh()->status)->toBe(BookingStatus::Pending);
    expect(Commission::count())->toBe(0);

    // The rest: confirmed, and the employee earns the default rates (5% of seats + 10% of extras)
    $this->paymentService->record($booking, ['amount' => 2300, 'method' => 'card'], $this->employee);

    $booking = $booking->fresh();

    expect($booking->status)->toBe(BookingStatus::Confirmed);
    expect($booking->commission)->not->toBeNull();
    expect((float) $booking->commission->total_commission)->toBe(230.0);
    expect($booking->commission->employee_id)->toBe($this->employee->id);
});

it('stores the commission rates that were in force when the booking was confirmed', function () {
    Setting::write('commission_trip_rate', '10');

    $booking = $this->bookingService->create(bookingPayload($this->trip, $this->customer, seats: 2), $this->employee);
    $this->paymentService->record($booking, ['amount' => 3300, 'method' => 'cash'], $this->employee);

    // The admin lowers the rate afterwards: the existing commission must not change
    Setting::write('commission_trip_rate', '1');

    // 10% of 2000 + 10% of 1300
    expect((float) $booking->fresh()->commission->total_commission)->toBe(330.0);
});

it('does not cancel a confirmed booking', function () {
    $booking = $this->bookingService->create(bookingPayload($this->trip, $this->customer, seats: 1), $this->employee);
    $this->paymentService->record($booking, ['amount' => 1650, 'method' => 'cash'], $this->employee);

    expect(fn() => $this->bookingService->cancel($booking->fresh()))
        ->toThrow(ValidationException::class);

    expect($booking->fresh()->status)->toBe(BookingStatus::Confirmed);
});
