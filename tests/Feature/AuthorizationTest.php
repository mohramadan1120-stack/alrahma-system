<?php

use App\Services\BookingService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

it('lets a customer open only their own booking', function () {
    $owner = makeUser('customer');
    $ownerCustomer = makeCustomer($owner);

    $intruder = makeUser('customer');
    makeCustomer($intruder);

    $booking = app(BookingService::class)->create(
        bookingPayload(makeTrip(), $ownerCustomer),
        makeUser('sales_employee'),
    );

    $this->actingAs($owner)->get(route('bookings.show', $booking))->assertOk();
    $this->actingAs($intruder)->get(route('bookings.show', $booking))->assertForbidden();
});

it('never shows commissions to customers', function () {
    $this->actingAs(makeUser('customer'))
        ->get(route('commissions.index'))
        ->assertForbidden();
});

it('does not let a sales employee open trips', function () {
    $employee = makeUser('sales_employee');

    $this->actingAs($employee)->get(route('trips.create'))->assertForbidden();
    $this->actingAs($employee)->post(route('trips.store'), [])->assertForbidden();
});

it('does not let a customer record a payment', function () {
    $customerUser = makeUser('customer');
    $customer = makeCustomer($customerUser);

    $booking = app(BookingService::class)->create(
        bookingPayload(makeTrip(), $customer),
        makeUser('sales_employee'),
    );

    $this->actingAs($customerUser)
        ->post(route('bookings.payments.store', $booking), ['amount' => 100, 'method' => 'cash'])
        ->assertForbidden();
});

it('refuses to sign in a deactivated account', function () {
    $user = makeUser('sales_employee');
    $user->update(['is_active' => false]);

    $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});
