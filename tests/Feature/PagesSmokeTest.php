<?php

use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

// [role, route name, expected HTTP status]
dataset('list pages', [
    'admin: payments' => ['admin', 'payments.index', 200],
    'admin: commissions' => ['admin', 'commissions.index', 200],
    'admin: evaluations' => ['admin', 'evaluations.index', 200],
    'admin: bookings' => ['admin', 'bookings.index', 200],

    'manager: payments' => ['sales_manager', 'payments.index', 200],
    'manager: commissions' => ['sales_manager', 'commissions.index', 200],
    'manager: evaluations' => ['sales_manager', 'evaluations.index', 200],
    'manager: bookings' => ['sales_manager', 'bookings.index', 200],

    'employee: payments' => ['sales_employee', 'payments.index', 200],
    'employee: commissions (own)' => ['sales_employee', 'commissions.index', 200],
    'employee: bookings' => ['sales_employee', 'bookings.index', 200],
    'employee: evaluations (forbidden)' => ['sales_employee', 'evaluations.index', 403],

    'customer: payments' => ['customer', 'payments.index', 200],
    'customer: bookings' => ['customer', 'bookings.index', 200],
    'customer: commissions (forbidden)' => ['customer', 'commissions.index', 403],
    'customer: evaluations (forbidden)' => ['customer', 'evaluations.index', 403],
]);

it('answers each list page with the expected status', function (string $role, string $routeName, int $status) {
    $this->actingAs(makeUser($role))
        ->get(route($routeName))
        ->assertStatus($status);
})->with('list pages');

it('sends visitors who are not signed in to the login page', function () {
    $this->get(route('payments.index'))->assertRedirect(route('login'));
    $this->get(route('commissions.index'))->assertRedirect(route('login'));
    $this->get(route('evaluations.index'))->assertRedirect(route('login'));
});
