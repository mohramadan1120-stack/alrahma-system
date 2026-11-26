<?php

namespace App\Policies;

use App\Enums\TripStatus;
use App\Models\Trip;
use App\Models\User;

//  Authorization rules for trips.
//  Unlike destinations, some rules here depend on the trip itself:
//  a closed trip is history and can no longer be edited or closed again.
//  There is deliberately no "delete" rule: trips carry bookings and payments,
//  so they are closed instead of deleted. Missing rules are denied by default.

class TripPolicy
{
    // May the user see the list of trips? (managers, employees, admins) 
    public function viewAny(User $user): bool
    {
        return $user->hasPermissionTo('view trips');
    }

    // May the user open a new trip? 
    public function create(User $user): bool
    {
        return $user->hasPermissionTo('create trips');
    }

    // May the user edit this trip? Closed trips are frozen.
    public function update(User $user, Trip $trip): bool
    {
        return $user->hasPermissionTo('edit trips')
            && $trip->status !== TripStatus::Closed;
    }

    // May the user close this trip? Only once.
    public function close(User $user, Trip $trip): bool
    {
        return $user->hasPermissionTo('close trips')
            && $trip->status !== TripStatus::Closed;
    }
}
