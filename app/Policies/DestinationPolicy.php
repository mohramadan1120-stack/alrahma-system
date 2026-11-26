<?php

namespace App\Policies;

use App\Models\Destination;
use App\Models\User;

class DestinationPolicy
{
    private const PERMISSION = 'manage destinations';

    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    public function update(User $user, Destination $destination): bool
    {
        return $this->canManage($user);
    }

    public function delete(User $user, Destination $destination): bool
    {
        return $this->canManage($user);
    }

    private function canManage(User $user): bool
    {
        return $user->hasPermissionTo(self::PERMISSION);
    }
}
