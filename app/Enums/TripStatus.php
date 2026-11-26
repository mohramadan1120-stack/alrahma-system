<?php

namespace App\Enums;

/**
 * Lifecycle states of a trip.
 *
 *  Open   - seats are still available for booking
 *  Full   - every seat is taken (set automatically by the booking logic)
 *  Closed - the trip is finished or cancelled: no more bookings or edits
 */
enum TripStatus: string
{
    case Open = 'open';
    case Full = 'full';
    case Closed = 'closed';

    // Text shown to users.
    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Full => 'Full',
            self::Closed => 'Closed',
        };
    }

    //  Bootstrap color name used by the status badge.
    public function color(): string
    {
        return match ($this) {
            self::Open => 'success',
            self::Full => 'warning',
            self::Closed => 'secondary',
        };
    }
}
