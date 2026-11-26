<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the four roles and their permissions.
 * Safe to run repeatedly: existing rows are kept and role permissions are re-synced.
 */
class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Spatie caches permissions; forget the old copy before changing them
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'manage users',
            'manage settings',
            'manage destinations',
            'view trips',
            'create trips',
            'edit trips',
            'close trips',
            'manage customers',
            'view bookings',
            'view own bookings',
            'create bookings',
            'cancel bookings',
            'view payments',
            'create payments',
            'view own payments',
            'view commissions',
            'view own commissions',
            'manage quotes',
            'view evaluations',
            'submit evaluations',
            'send evaluations',
            'view reports',
        ];

        foreach ($permissions as $name) {
            Permission::findOrCreate($name, 'web');
        }

        // Admin: everything, including any permission added in the future
        Role::findOrCreate('admin', 'web')->syncPermissions(Permission::all());

        Role::findOrCreate('sales_manager', 'web')->syncPermissions([
            'manage destinations',
            'view trips',
            'create trips',
            'edit trips',
            'close trips',
            'manage customers',
            'view bookings',
            'cancel bookings',
            'view payments',
            'view commissions',
            'view evaluations',
            'send evaluations',
            'view reports',
        ]);

        Role::findOrCreate('sales_employee', 'web')->syncPermissions([
            'view trips',
            'manage customers',
            'view bookings',
            'create bookings',
            'view payments',
            'create payments',
            'view own commissions',
            'manage quotes',
            'send evaluations',
        ]);

        Role::findOrCreate('customer', 'web')->syncPermissions([
            'view own bookings',
            'view own payments',
            'submit evaluations',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
