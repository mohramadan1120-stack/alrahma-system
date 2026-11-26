<?php

namespace App\Services;

use App\Enums\BookingStatus;
use App\Enums\ServiceOption;
use App\Enums\TripStatus;
use App\Models\Customer;
use App\Models\Trip;

/**
 * Dropdown data shared by the new-booking and new-quote forms.
 */
class BookingFormOptions
{
    /**
     * Only trips that can still be booked, and every customer.
     *
     * @return array{trips: \Illuminate\Support\Collection, customers: \Illuminate\Support\Collection, transports: array, rooms: array}
     */
    public function get(): array
    {
        $trips = Trip::where('status', TripStatus::Open->value)
            ->whereDate('start_date', '>=', today())
            ->with('destination')
            ->withSum(
                ['bookings as booked_seats' => fn($query) => $query->where('status', '!=', BookingStatus::Cancelled->value)],
                'seats'
            )
            ->orderBy('start_date')
            ->get()
            ->filter(fn(Trip $trip) => $trip->capacity - ($trip->booked_seats ?? 0) > 0)
            ->mapWithKeys(fn(Trip $trip) => [
                $trip->id => sprintf(
                    '%s - %s (%s) - %d seats left',
                    $trip->code,
                    $trip->destination->name,
                    $trip->start_date->format('d M Y'),
                    $trip->capacity - ($trip->booked_seats ?? 0),
                ),
            ]);

        $customers = Customer::orderBy('full_name')
            ->get()
            ->mapWithKeys(fn(Customer $customer) => [
                $customer->id => "{$customer->full_name} ({$customer->phone})",
            ]);

        return [
            'trips' => $trips,
            'customers' => $customers,
            'transports' => ServiceOption::transportOptions(),
            'rooms' => ServiceOption::roomOptions(),
        ];
    }
}
