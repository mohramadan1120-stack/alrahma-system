<?php

namespace App\Services;

use App\Enums\ServiceOption;
use App\Models\Trip;
use Illuminate\Validation\ValidationException;

/**
 * Prices a seat reservation from the trip's price list.
 * Shared by bookings and saved quotes, so both always agree on the total.
 */
class PriceCalculator
{
    /**
     * Every price is per seat: total = (seat price + chosen extras) x seats.
     *
     * @return array{trip_price: float, extras_price: float, total_amount: float}
     */
    public function calculate(
        Trip $trip,
        int $seats,
        ServiceOption $transport,
        ServiceOption $room,
        bool $breakfast,
    ): array {
        // ['air' => 800.0, 'single' => 300.0, ...] loaded with one query
        $servicePrices = $trip->servicePrices
            ->mapWithKeys(fn($price) => [$price->service_option->value => (float) $price->price]);

        $chosen = [$transport, $room];

        if ($breakfast) {
            $chosen[] = ServiceOption::Breakfast;
        }

        $extrasPerSeat = 0.0;

        foreach ($chosen as $option) {
            if (! isset($servicePrices[$option->value])) {
                throw ValidationException::withMessages([
                    'trip_id' => "{$option->label()} is not priced for this trip.",
                ]);
            }

            $extrasPerSeat += $servicePrices[$option->value];
        }

        $tripPrice = round((float) $trip->base_price * $seats, 2);
        $extrasPrice = round($extrasPerSeat * $seats, 2);

        return [
            'trip_price' => $tripPrice,
            'extras_price' => $extrasPrice,
            'total_amount' => round($tripPrice + $extrasPrice, 2),
        ];
    }
}
