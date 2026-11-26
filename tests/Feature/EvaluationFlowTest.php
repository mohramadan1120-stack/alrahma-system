<?php

use App\Services\BookingService;
use App\Services\EvaluationService;
use App\Services\PaymentService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $employee = makeUser('sales_employee');
    $trip = makeTrip();

    // One seat costs 1000 + 500 + 100 + 50 = 1650; paying it confirms the booking
    $booking = app(BookingService::class)->create(bookingPayload($trip, makeCustomer(), seats: 1), $employee);
    app(PaymentService::class)->record($booking, ['amount' => 1650, 'method' => 'cash'], $employee);

    // Bookings cannot be made for past trips, so the trip "ends" only after the booking exists
    $trip->update(['start_date' => now()->subWeeks(3), 'end_date' => now()->subWeeks(2)]);

    $this->booking = $booking->fresh();
});

it('creates a secret link for a finished confirmed booking, once only', function () {
    $service = app(EvaluationService::class);

    $evaluation = $service->request($this->booking);

    expect($evaluation->token)->toHaveLength(64);
    expect($evaluation->isSubmitted())->toBeFalse();

    expect(fn() => $service->request($this->booking))->toThrow(ValidationException::class);
});

it('lets the customer answer through the public link only once', function () {
    $evaluation = app(EvaluationService::class)->request($this->booking);
    $url = route('evaluations.public.show', $evaluation->token);

    $this->get($url)->assertOk()->assertSee('Rate your trip');

    $this->post(route('evaluations.public.submit', $evaluation->token), ['rating' => 5, 'comment' => 'Great trip'])
        ->assertRedirect($url);

    expect($evaluation->fresh()->rating)->toBe(5);

    // A second answer is refused and the first one is kept
    $this->post(route('evaluations.public.submit', $evaluation->token), ['rating' => 1])
        ->assertSessionHasErrors('evaluation');

    expect($evaluation->fresh()->rating)->toBe(5);
});

it('answers 404 for an unknown token', function () {
    $this->get(route('evaluations.public.show', 'not-a-real-token'))->assertNotFound();
});

it('rejects a rating outside 1 to 5', function () {
    $evaluation = app(EvaluationService::class)->request($this->booking);

    $this->post(route('evaluations.public.submit', $evaluation->token), ['rating' => 9])
        ->assertSessionHasErrors('rating');

    expect($evaluation->fresh()->isSubmitted())->toBeFalse();
});
