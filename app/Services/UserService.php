<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Business logic for staff accounts: create, edit and activate/deactivate.
 *
 * Receives data that has ALREADY been validated by UserRequest.
 */
class UserService
{
    /**
     * Create a staff account with its role.
     */
    public function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                // Hashed automatically by the "hashed" cast of the User model
                'password' => $data['password'],
                'is_active' => $data['is_active'],
            ]);

            $user->assignRole($data['role']);

            return $user;
        });
    }

    /**
     * Edit an account. Nobody can change their OWN role or status here,
     * so the last administrator can never be locked out by a slip.
     */
    public function update(User $user, array $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor) {
            $fields = Arr::only($data, ['name', 'email', 'phone']);

            if (! empty($data['password'])) {
                $fields['password'] = $data['password'];
            }

            if (! $user->is($actor)) {
                $fields['is_active'] = $data['is_active'];
                $user->syncRoles($data['role']);
            }

            $user->update($fields);

            return $user;
        });
    }

    /**
     * Flip an account between active and inactive.
     */
    public function toggleActive(User $user): User
    {
        $user->update(['is_active' => ! $user->is_active]);

        return $user;
    }
}
