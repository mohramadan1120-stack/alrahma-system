<?php

namespace App\Policies;

use App\Models\User;

/**
 * Authorization rules for managing staff accounts (admin only).
 * There is no "delete": accounts own bookings and payments, so they are deactivated instead.
 */
class UserPolicy
{
    /** Name of the Spatie permission that unlocks user management. */
    private const PERMISSION = 'manage users';

    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo(self::PERMISSION);
    }

    public function create(User $user): bool
    {
        return $user->hasPermissionTo(self::PERMISSION);
    }

    public function update(User $user, User $target): bool
    {
        return $user->hasPermissionTo(self::PERMISSION);
    }

    /** Activate/deactivate an account. Nobody may lock themselves out. */
    public function toggleActive(User $user, User $target): bool
    {
        return $user->hasPermissionTo(self::PERMISSION) && ! $user->is($target);
    }
}
