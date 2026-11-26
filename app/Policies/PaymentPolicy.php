<?php

namespace App\Policies;

use App\Models\User;

/**
 * Authorization rules for payments.
 * Payments are financial history: they can be recorded and viewed, never edited or deleted.
 *
 * hasAnyPermission() answers "false" (instead of throwing) when a permission
 * does not exist yet, so a missing seed can never crash a page.
 */
class PaymentPolicy
{
    /** May the user open the payments list? (filtered by Payment::visibleTo) */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['view payments', 'view own payments']);
    }

    /** May the user record a payment? */
    public function create(User $user): bool
    {
        return $user->hasAnyPermission(['create payments']);
    }
}
