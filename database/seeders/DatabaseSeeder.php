<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesAndPermissionsSeeder::class);
        $this->call(DestinationSeeder::class);
        $this->call(SettingSeeder::class);

        $accounts = [
            ['name' => 'System Admin',   'email' => 'admin@alrahma.test',    'role' => 'admin'],
            ['name' => 'Sales Manager',  'email' => 'manager@alrahma.test',  'role' => 'sales_manager'],
            ['name' => 'Sales Employee', 'email' => 'employee@alrahma.test', 'role' => 'sales_employee'],
            ['name' => 'Test Customer',  'email' => 'customer@alrahma.test', 'role' => 'customer'],
        ];

        foreach ($accounts as $account) {
            $user = User::firstOrCreate(
                ['email' => $account['email']],
                ['name' => $account['name'], 'password' => 'password'],
            );

            $user->syncRoles($account['role']);

            if ($account['role'] === 'customer') {
                Customer::firstOrCreate(
                    ['user_id' => $user->id],
                    ['full_name' => $user->name, 'phone' => '+97455555555'],
                );
            }
        }
    }
}
