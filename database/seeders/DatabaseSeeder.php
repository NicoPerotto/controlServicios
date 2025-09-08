<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();
        $this->call(RolesSeeder::class);
        $this->call(UserSeeder::class);
        //$this->call(TeamTypeSeeder::class);
        //$this->call(TeamSeeder::class);
        //$this->call(SpaceCategorySeeder::class);
        //$this->call(SpaceSeeder::class);
        //$this->call(MaintenanceFrequencySeeder::class);
        //$this->call(ServiceTypeSeeder::class);
    }
}
