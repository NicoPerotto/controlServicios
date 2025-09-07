<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash; // Para encriptar la contraseña
use Carbon\Carbon; // Para obtener la fecha y hora actual
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Crear usuarios con roles asignados
        $admin = User::create([
            'name' => 'Innovación',
            'email' => 'innovacion@riocuarto.gob.ar',
            'email_verified_at' => Carbon::now(),
            'password' => Hash::make('P@ssw0rd'), // Clave encriptada
        ]);
        $admin->assignRole('Administrador'); // Asignar rol de Administrador
       
        $auditor = User::create([
            'name' => 'Estandar Auditor',
            'email' => 'auditor@auditor.com',
            'email_verified_at' => Carbon::now(),
            'password' => Hash::make('auditor'), // Clave encriptada
        ]);
        $auditor->assignRole('Auditor'); // Asignar rol de Auditor

        $supervisor = User::create([
            'name' => 'Estandar Supervisor',
            'email' => 'supervisor@supervisor.com',
            'email_verified_at' => Carbon::now(),
            'password' => Hash::make('supervisor'), // Clave encriptada
        ]);
        $supervisor->assignRole('Supervisor'); // Asignar rol de Supervisor
    }
}