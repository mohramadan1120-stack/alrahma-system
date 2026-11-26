<?php

namespace App\Services;

use App\Enums\ServiceOption;
use App\Enums\TripStatus;
use App\Models\Booking;
use App\Models\SavedQuote;
use App\Models\Trip;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Business logic for saved quotes: pricing one and converting it into a booking.
 */
class QuoteService
{
    /** Assumption: a quote can be turned into a booking for 7 days after it was made. */
    public const VALIDITY_DAYS = 7;

    public function __construct(
        private PriceCalculator $calculator,
        private BookingService $bookings,
    ) {}

    /**
     * Price the request and save it. Nothing is reserved.
     */
    public function create(array $data, User $employee): SavedQuote
    {
        $trip = Trip::findOrFail($data['trip_id']);

        if ($trip->status !== TripStatus::Open) {
            throw ValidationException::withMessages([
                'trip_id' => 'A quote can only be made for an open trip.',
            ]);
        }

        $breakfast = (bool) ($data['with_breakfast'] ?? false);

        $prices = $this->calculator->calculate(
            $trip,
            (int) $data['seats'],
            ServiceOption::from($data['transport_type']),
            ServiceOption::from($data['room_type']),
            $breakfast,
        );

        return SavedQuote::create([
            'customer_id' => $data['customer_id'],
            'trip_id' => $trip->id,
            'created_by' => $employee->id,
            'seats' => (int) $data['seats'],
            'transport_type' => $data['transport_type'],
            'room_type' => $data['room_type'],
            'with_breakfast' => $breakfast,
            'total_amount' => $prices['total_amount'],
            'valid_until' => today()->addDays(self::VALIDITY_DAYS),
        ]);
    }

    /**
     * Turn a valid quote into a pending booking, at TODAY's prices.
     */
    public function convert(SavedQuote $quote, User $employee): Booking
    {
        return DB::transaction(function () use ($quote, $employee) {
            // Lock the quote: two clicks on "Convert" cannot create two bookings
            $quote = SavedQuote::whereKey($quote->id)->lockForUpdate()->firstOrFail();

            if ($quote->isConverted()) {
                throw ValidationException::withMessages(['quote' => 'This quote was already converted into a booking.']);
            }

            if ($quote->isExpired()) {
                throw ValidationException::withMessages(['quote' => 'This quote has expired.']);
            }

            $booking = $this->bookings->create([
                'trip_id' => $quote->trip_id,
                'customer_id' => $quote->customer_id,
                'seats' => $quote->seats,
                'transport_type' => $quote->transport_type->value,
                'room_type' => $quote->room_type->value,
                'with_breakfast' => $quote->with_breakfast,
                'notes' => 'Created from a saved quote.',
            ], $employee);

            $quote->update(['booking_id' => $booking->id]);

            return $booking;
        });
    }
}
