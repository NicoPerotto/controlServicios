<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\MaintenanceFrequency;

class MaintenanceFrequencySeeder extends Seeder
{
    public function run()
    {
        $frequencies = [
            ['title' => 'Todos los días', 'days_interval' => 1],
            ['title' => 'Cada 7 días', 'days_interval' => 7],
            ['title' => 'Cada 10 días', 'days_interval' => 10],
            ['title' => 'Cada 15 días', 'days_interval' => 15],
            ['title' => 'Cada 30 días', 'days_interval' => 30],
            ['title' => 'Cada 60 días', 'days_interval' => 60],
            ['title' => 'Cada 90 días', 'days_interval' => 90],
        ];

        foreach ($frequencies as $frequency) {
            MaintenanceFrequency::create($frequency);
        }
    }
}

