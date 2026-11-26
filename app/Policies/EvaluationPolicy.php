<?php

namespace App\Policies;

use App\Models\User;

/**
 * Authorization rules for evaluations (staff side only).
 * The customer's public page is protected by the secret token instead of a login.
 */
class EvaluationPolicy
{
    /** May the user read the evaluation results? (managers and admins) */
    public function viewAny(User $user): bool
    {
        return $user->hasAnyPermission(['view evaluations']);
    }

    /** May the user generate an evaluation link? (managers, employees and admins) */
    public function create(User $user): bool
    {
        return $user->hasAnyPermission(['send evaluations']);
    }
}
