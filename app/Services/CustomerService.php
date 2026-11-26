<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Business logic for customers: adding, editing and deleting,
 * including the optional login account that belongs to a customer.
 *
 * Receives data that has ALREADY been validated by CustomerRequest.
 */
class CustomerService
{
    /**
     * Add a customer, optionally with a login account (role: customer).
     */
    public function create(array $data): Customer
    {
        // One transaction: the account and the customer are saved together or not at all
        return DB::transaction(function () use ($data) {
            $user = null;

            if (! empty($data['create_account'])) {
                $user = User::create([
                    'name' => $data['full_name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    // Hashed automatically by the "hashed" cast of the User model
                    'password' => $data['password'],
                ]);

                $user->assignRole('customer');
            }

            return Customer::create([
                'user_id' => $user?->id,
                'full_name' => $data['full_name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
            ]);
        });
    }

    /**
     * Edit a customer and keep the linked account's name and phone in sync.
     */
    public function update(Customer $customer, array $data): Customer
    {
        return DB::transaction(function () use ($customer, $data) {
            $fields = Arr::only($data, ['full_name', 'phone', 'email', 'address']);

            // The email of a customer with an account is the account's login: not editable here
            if ($customer->user_id) {
                unset($fields['email']);
            }

            $customer->update($fields);

            $customer->user?->update([
                'name' => $customer->full_name,
                'phone' => $customer->phone,
            ]);

            return $customer;
        });
    }

    /**
     * Delete a customer together with the login account that existed only for them.
     * The caller must make sure the customer has no bookings.
     */
    public function delete(Customer $customer): void
    {
        DB::transaction(function () use ($customer) {
            $user = $customer->user;

            $customer->delete();

            // Delete the account after the customer: customers.user_id points to users
            $user?->delete();
        });
    }
}
