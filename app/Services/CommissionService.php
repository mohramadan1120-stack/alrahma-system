<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Commission;
use App\Models\Setting;

/**
 * Calculates the sales commission of a booking from the configured rates.
 */
class CommissionService
{
    /**
     * Create the commission of a confirmed booking (once only).
     * The rates in force right now are stored with the record.
     */
    public function createFor(Booking $booking): Commission
    {
        $tripRate = (float) Setting::read('commission_trip_rate', '5');
        $extrasRate = (float) Setting::read('commission_extras_rate', '10');

        $tripCommission = round((float) $booking->trip_price * $tripRate / 100, 2);
        $extrasCommission = round((float) $booking->extras_price * $extrasRate / 100, 2);

        // firstOrCreate: calling this twice for the same booking can never pay the employee twice
        return Commission::firstOrCreate(
            ['booking_id' => $booking->id],
            [
                'employee_id' => $booking->created_by,
                'trip_rate' => $tripRate,
                'extras_rate' => $extrasRate,
                'trip_commission' => $tripCommission,
                'extras_commission' => $extrasCommission,
                'total_commission' => round($tripCommission + $extrasCommission, 2),
            ],
        );
    }
}
