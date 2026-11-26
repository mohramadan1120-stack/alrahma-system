<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;

/**
 * Authorization rules for bookings.
 *
 * Staff (permission "view bookings") see every booking;
 * a customer ("view own bookings") sees only the bookings of their own customer record.
 * There is deliberately no "update"/"delete" rule: bookings are cancelled, never edited.
 */
class BookingPolicy
{
    /** May the user open the bookings list? (the list itself is filtered by Booking::visibleTo) */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['view bookings', 'view own bookings']);
    }

    /** May the user open this booking? */
    public function view(User $user, Booking $booking): bool
    {
        if ($user->hasPermissionTo('view bookings')) {
            return true;
        }

        // Ownership rule: a customer only sees their own booking
        return $user->hasPermissionTo('view own bookings')
            && $booking->customer->user_id === $user->id;
    }

    /** May the user create a booking? */
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create bookings');
    }

    /** May the user cancel this booking? Only pending bookings can be cancelled. */
    public function cancel(User $user, Booking $booking): bool
    {
        return $user->hasPermissionTo('cancel bookings')
            && $booking->status === BookingStatus::Pending;
    }
}
