<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RolesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Roles que se van a crear
        $roles = ['Administrador', 'Auditor', 'Supervisor'];

        // Crear cada rol si no existe
        foreach ($roles as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $this->command->info('Roles creados exitosamente: ' . implode(', ', $roles));
    }
}