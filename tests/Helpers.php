<?php

use App\Models\Customer;
use App\Models\DepartureCenter;
use App\Models\Destination;
use App\Models\Trip;
use App\Models\User;
use App\Services\TripService;
use Illuminate\Support\Str;

/**
 * Helper functions shared by the feature tests.
 * Every helper builds only what the test needs, through the same services the application uses.
 */

/** A user holding the given role (the roles must already be seeded). */
function makeUser(string $role): User
{
    // is_active is set explicitly: a factory-made model does not read the database default back,
    // and EnsureUserIsActive would treat the missing value as "inactive" and sign the user out
    $user = User::factory()->create(['is_active' => true]);
    $user->assignRole($role);

    return $user;
}

/** A customer record, optionally linked to a login account. */
function makeCustomer(?User $account = null): Customer
{
    return Customer::create([
        'user_id' => $account?->id,
        'full_name' => 'Customer ' . Str::random(4),
        'phone' => '+97455512345',
    ]);
}

/**
 * An open trip next month with known prices:
 * seat 1000, land 0, air 500, single 200, double 100, breakfast 50.
 */
function makeTrip(int $capacity = 10): Trip
{
    $destination = Destination::create([
        'name' => 'Bursa ' . Str::random(4),
        'name_ar' => 'بورصة',
        'duration_weeks' => 1,
    ]);

    $center = DepartureCenter::create([
        'name' => 'Center ' . Str::random(4),
        'city' => 'Istanbul',
    ]);

    return app(TripService::class)->create([
        'destination_id' => $destination->id,
        'departure_center_id' => $center->id,
        'type' => 'standard',
        'start_date' => now()->addMonth()->toDateString(),
        'capacity' => $capacity,
        'base_price' => 1000,
        'price_land' => 0,
        'price_air' => 500,
        'price_single' => 200,
        'price_double' => 100,
        'price_breakfast' => 50,
    ], makeUser('sales_manager'));
}

/** The form data of a booking: air, double room, with breakfast. */
function bookingPayload(Trip $trip, Customer $customer, int $seats = 2): array
{
    return [
        'trip_id' => $trip->id,
        'customer_id' => $customer->id,
        'seats' => $seats,
        'transport_type' => 'air',
        'room_type' => 'double',
        'with_breakfast' => true,
    ];
}
