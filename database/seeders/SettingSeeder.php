<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Default system settings. The scenario does not state commission rates,
 * so these are documented assumptions the admin can change from the Settings page.
 */
class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'commission_trip_rate' => '5',      // % of the trip price
            'commission_extras_rate' => '10',   // % of the extra services price
        ];

        foreach ($defaults as $key => $value) {
            // Existing values are kept, so re-seeding never overwrites the admin's choices
            Setting::firstOrCreate(['setting_key' => $key], ['value' => $value]);
        }
    }
}
