<?php

namespace App\Policies;

use App\Models\DepartureCenter;
use App\Models\User;


//   Authorization rules for departure centers.

//   Centers are managed by the same staff who manage destinations,
//   so both modules share the "manage destinations" permission.

class DepartureCenterPolicy
{
    //  Name of the Spatie permission that unlocks every action below.
    private const PERMISSION = 'manage destinations';

    //  May the user see the list of centers?
    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    //  May the user add a new center?
    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    //  May the user edit this center?
    public function update(User $user, DepartureCenter $departureCenter): bool
    {
        return $this->canManage($user);
    }

    //  May the user delete this center?
    public function delete(User $user, DepartureCenter $departureCenter): bool
    {
        return $this->canManage($user);
    }

    //  Shared check, kept in one place so the rule can change once.
    private function canManage(User $user): bool
    {
        return $user->hasPermissionTo(self::PERMISSION);
    }
}
