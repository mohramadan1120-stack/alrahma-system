<?php

namespace App\Policies;

use App\Models\User;

/**
 * Authorization rules for commissions.
 * Managers/admins see all; employees see their own (filtered by Commission::visibleTo).
 * Customers hold neither permission, so they can never see commissions.
 */
class CommissionPolicy
{
    /** May the user open the commissions list? */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['view commissions', 'view own commissions']);
    }
}
