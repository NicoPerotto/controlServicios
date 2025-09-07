<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\ServiceType;
use Illuminate\Support\Str; // Para generar slugs

class ServiceTypeSeeder extends Seeder
{
    public function run()
    {
        $serviceTypes = [
            ['name' => 'Bacheo', 'slug' => Str::slug('Bacheo')],
        ];

        foreach ($serviceTypes as $serviceType) {
            ServiceType::create($serviceType);
        }
    }
}

