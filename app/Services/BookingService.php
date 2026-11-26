<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\ServiceOption;
use App\Enums\TripStatus;
use App\Models\Booking;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Business logic for bookings: creating, confirming and cancelling.
 *
 * Receives data that has ALREADY been validated by BookingRequest,
 * and enforces the rules that depend on the database state
 * (seat availability, trip status, prices).
 */
class BookingService
{
    public function __construct(
        private DocumentNumber $numbers,
        private CommissionService $commissions,
        private PriceCalculator $calculator,
    ) {}

    /**
     * Create a pending booking. Seats are reserved immediately.
     */
    public function create(array $data, User $employee): Booking
    {
        return DB::transaction(function () use ($data, $employee) {
            // Lock the trip row: simultaneous bookings of the same trip queue up here,
            // so the seat check below can never be fooled by a parallel request (overbooking)
            $trip = Trip::whereKey($data['trip_id'])->lockForUpdate()->firstOrFail();

            $seats = (int) $data['seats'];
            $this->assertBookable($trip, $seats);

            $breakfast = (bool) ($data['with_breakfast'] ?? false);

            $prices = $this->calculator->calculate(
                $trip,
                $seats,
                ServiceOption::from($data['transport_type']),
                ServiceOption::from($data['room_type']),
                $breakfast,
            );

            $booking = Booking::create([
                'booking_number' => $this->numbers->next(Booking::class, 'booking_number', 'BK'),
                'trip_id' => $trip->id,
                'customer_id' => $data['customer_id'],
                'created_by' => $employee->id,
                'seats' => $seats,
                'transport_type' => $data['transport_type'],
                'room_type' => $data['room_type'],
                'with_breakfast' => $breakfast,
                ...$prices,
                'status' => BookingStatus::Pending,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->refreshTripStatus($trip);

            return $booking;
        });
    }

    /**
     * Confirm a fully paid booking and pay out the employee's commission.
     * Called by PaymentService inside its own transaction.
     */
    public function confirm(Booking $booking): void
    {
        $booking->update([
            'status' => BookingStatus::Confirmed,
            'confirmed_at' => now(),
        ]);

        $this->commissions->createFor($booking);
    }

    /**
     * Cancel a pending booking and release its seats.
     */
    public function cancel(Booking $booking): Booking
    {
        return DB::transaction(function () use ($booking) {
            // Same lock order as create() (trip first, then booking) to avoid deadlocks
            $trip = Trip::whereKey($booking->trip_id)->lockForUpdate()->firstOrFail();
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($booking->status !== BookingStatus::Pending) {
                throw ValidationException::withMessages([
                    'booking' => 'Only pending bookings can be cancelled.',
                ]);
            }

            $booking->update([
                'status' => BookingStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            $this->refreshTripStatus($trip);

            return $booking;
        });
    }

    /**
     * Put the trip in "full" when no seat is left, and back to "open" when seats are freed.
     * Closed trips are never touched.
     */
    private function refreshTripStatus(Trip $trip): void
    {
        if ($trip->status === TripStatus::Closed) {
            return;
        }

        $trip->update([
            'status' => $trip->availableSeats() === 0 ? TripStatus::Full : TripStatus::Open,
        ]);
    }

    /**
     * Reject the booking when the trip cannot take it.
     * ValidationException shows the message next to the form field as a normal validation error.
     */
    private function assertBookable(Trip $trip, int $seats): void
    {
        if ($trip->status !== TripStatus::Open) {
            throw ValidationException::withMessages([
                'trip_id' => 'This trip is not open for booking.',
            ]);
        }

        if ($trip->start_date->lt(today())) {
            throw ValidationException::withMessages([
                'trip_id' => 'This trip has already started.',
            ]);
        }

        $available = $trip->availableSeats();

        if ($seats > $available) {
            throw ValidationException::withMessages([
                'seats' => "Only {$available} seat(s) left on this trip.",
            ]);
        }
    }
}
