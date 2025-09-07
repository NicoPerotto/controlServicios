<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\Team;
use Illuminate\Support\Str; // Para generar slugs

class TeamSeeder extends Seeder
{
    public function run()
    {
        // Equipos principales (sin padre)
        $parentTeams = [
            ['name' => 'Vecinal Bimaco', 'slug' => Str::slug('Vecinal Bimaco'), 'team_type_id' => 1],
            ['name' => 'Cooperativa Los Álamos', 'slug' => Str::slug('Cooperativa Los Álamos'), 'team_type_id' => 2],
            ['name' => 'Vecinal Achalay', 'slug' => Str::slug('Vecinal Achalay'), 'team_type_id' => 1],
        ];

        foreach ($parentTeams as $team) {
            Team::create($team);
        }
/*
        // Equipos hijos (relacionados con equipos padres)
        $childTeams = [
            ['name' => 'Desmalezado VB', 'slug' => Str::slug('Desmalezado VB'), 'team_type_id' => 1, 'team_id' => 1], // Relacionado con "Vecinal Bimaco"
            ['name' => 'Desmalezado CA', 'slug' => Str::slug('Desmalezado CA'), 'team_type_id' => 2, 'team_id' => 2], // Relacionado con "Cooperativa Los Álamos"
            ['name' => 'Desmalezado', 'slug' => Str::slug('Desmalezado'), 'team_type_id' => 1, 'team_id' => 3], // Relacionado con "Vecinal Achalay"
            ['name' => 'Mantenimiento de Juegos', 'slug' => Str::slug('Mantenimiento de Juegos'), 'team_type_id' => 1, 'team_id' => 3], // Relacionado con "Vecinal Achalay"
        ];

        foreach ($childTeams as $team) {
            Team::create($team);
        }*/
    }
}

