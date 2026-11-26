<?php

namespace App\Enums;

/**
 * Lifecycle of a booking.
 *
 *  Pending   - seats are reserved, waiting for full payment
 *  Confirmed - fully paid (set automatically by PaymentService)
 *  Cancelled - cancelled while pending; its seats are released
 */
enum BookingStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Cancelled = 'cancelled';

    /** Text shown to users. */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending payment',
            self::Confirmed => 'Confirmed',
            self::Cancelled => 'Cancelled',
        };
    }

    /** Bootstrap color name used by the status badge. */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'success',
            self::Cancelled => 'danger',
        };
    }
}
