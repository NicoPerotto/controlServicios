<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\SpaceCategory;
use Illuminate\Support\Str; // Para generar slugs

class SpaceCategorySeeder extends Seeder
{
    public function run()
    {
        $categories = [
            ['name' => 'Asfalto', 'slug' => Str::slug('Asfalto')],
            ['name' => 'Hormigon', 'slug' => Str::slug('Hormigon')],
            ['name' => 'Adoquines', 'slug' => Str::slug('Adoquines')],
            ['name' => 'Tierra', 'slug' => Str::slug('Tierra')]

        ];

        foreach ($categories as $category) {
            SpaceCategory::create($category);
        }
    }
}
