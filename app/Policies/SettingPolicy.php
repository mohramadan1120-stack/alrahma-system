<?php

namespace App\Policies;

use App\Models\User;

/**
 * Authorization rules for system settings (admin only).
 */
class SettingPolicy
{
    /** May the user view and change the system settings? */
    public function manage(User $user): bool
    {
        return $user->hasPermissionTo('manage settings');
    }
}
