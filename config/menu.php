<?php

/**
 * Sidebar menu. Each item is shown only when its route exists AND the user holds
 * at least one of the listed permissions (null = every signed-in user).
 */
return [
    ['label' => 'Dashboard',         'route' => 'dashboard',               'permission' => null],
    ['label' => 'Destinations',      'route' => 'destinations.index',      'permission' => 'manage destinations'],
    ['label' => 'Departure centers', 'route' => 'departure-centers.index', 'permission' => 'manage destinations'],
    ['label' => 'Trips',             'route' => 'trips.index',             'permission' => 'view trips'],
    ['label' => 'Customers',         'route' => 'customers.index',         'permission' => 'manage customers'],
    ['label' => 'Quotes',            'route' => 'quotes.index',            'permission' => 'manage quotes'],
    ['label' => 'Bookings',          'route' => 'bookings.index',          'permission' => ['view bookings', 'view own bookings']],
    ['label' => 'Payments',          'route' => 'payments.index',          'permission' => ['view payments', 'view own payments']],
    ['label' => 'Commissions',       'route' => 'commissions.index',       'permission' => ['view commissions', 'view own commissions']],
    ['label' => 'Evaluations',       'route' => 'evaluations.index',       'permission' => 'view evaluations'],
    ['label' => 'Reports',           'route' => 'reports.index',           'permission' => 'view reports'],
    ['label' => 'Users',             'route' => 'users.index',             'permission' => 'manage users'],
    ['label' => 'Settings',          'route' => 'settings.index',          'permission' => 'manage settings'],
];
