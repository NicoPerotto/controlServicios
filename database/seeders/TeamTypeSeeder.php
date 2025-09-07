<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str; // Para generar slugs

use App\Models\TeamType;

class TeamTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $teamTypes = [
            ['name' => 'Vecinal', 'slug' => Str::slug('Vecinal')],
            ['name' => 'Cooperativa', 'slug' => Str::slug('Cooperativa')],
            ['name' => 'Otro', 'slug' => Str::slug('Otro')],
        ];

        foreach ($teamTypes as $type) {
            TeamType::create($type);
        }
    }
}




