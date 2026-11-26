<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

/**
 * Authorization rules for managing customers.
 * Every action requires the "manage customers" permission (admin, sales manager, sales employee).
 * Customers themselves never manage this module.
 */
class CustomerPolicy
{
    // Name of the Spatie permission that unlocks every action below. 
    private const PERMISSION = 'manage customers';

    // May the user see the list of customers? 
    public function viewAny(User $user): bool
    {
        return $this->canManage($user);
    }

    // May the user add a customer? 
    public function create(User $user): bool
    {
        return $this->canManage($user);
    }

    // May the user edit this customer? 
    public function update(User $user, Customer $customer): bool
    {
        return $this->canManage($user);
    }

    // May the user delete this customer? (Customers with bookings are blocked by the controller.) 
    public function delete(User $user, Customer $customer): bool
    {
        return $this->canManage($user);
    }

    // Shared check, kept in one place so the rule can change once. 
    private function canManage(User $user): bool
    {
        return $user->hasPermissionTo(self::PERMISSION);
    }
}
