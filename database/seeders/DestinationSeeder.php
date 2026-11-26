<?php

namespace Database\Seeders;

use App\Models\Destination;
use Illuminate\Database\Seeder;

class DestinationSeeder extends Seeder
{
    public function run(): void
    {
        $destinations = [
            ['name' => 'Bursa',              'name_ar' => 'بورصة',            'duration_weeks' => 1],
            ['name' => 'Princes Islands',    'name_ar' => 'جزر الأميرات',     'duration_weeks' => 1],
            ['name' => 'Yalova',             'name_ar' => 'يلوا',             'duration_weeks' => 1],
            ['name' => 'Fethiye & Marmaris', 'name_ar' => 'فتحية ومرمريس',    'duration_weeks' => 2],
            ['name' => 'Cappadocia',         'name_ar' => 'كابادوكيا',        'duration_weeks' => 2],
            ['name' => 'Sapanca & Masukiye', 'name_ar' => 'صبنجة والمعشوقية', 'duration_weeks' => 1],
        ];

        foreach ($destinations as $destination) {
            Destination::firstOrCreate(['name' => $destination['name']], $destination);
        }
    }
}
