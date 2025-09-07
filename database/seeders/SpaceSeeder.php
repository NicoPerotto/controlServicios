<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use App\Models\Space;

class SpaceSeeder extends Seeder
{
    public function run()
    {
        $spaces = [
            [
                'detail' => 'Plaza Roca',
                'location' => 'Calle Buenos Aires 1200, Río Cuarto, Córdoba',
                'lat' => -33.122280, 
                'lng' => -64.349310,
                'space_category_id' => 1 // ID de la categoría de "Espacios Públicos"
            ],
            [
                'detail' => 'Rosedal Parque Sarmiento',
                'location' => 'Av. Sarmiento 950, Río Cuarto, Córdoba',
                'lat' => -33.124920, 
                'lng' => -64.349530,
                'space_category_id' => 1 // ID de la categoría de "Espacios Públicos"
            ],
            [
                'detail' => 'Terreno Baldío Achalay',
                'location' => 'Barrio Achalay 450, Río Cuarto, Córdoba',
                'lat' => -33.130500, 
                'lng' => -64.346770,
                'space_category_id' => 2 // ID de la categoría de "Espacios Privados"
            ],
            [
                'detail' => 'Frente al Club Banda Norte',
                'location' => 'Calle Banda Norte 700, Río Cuarto, Córdoba',
                'lat' => -33.119420, 
                'lng' => -64.340280,
                'space_category_id' => 2 // ID de la categoría de "Espacios Privados"
            ],
            [
                'detail' => 'Plaza Olmos',
                'location' => 'Calle Olmos 800, Río Cuarto, Córdoba',
                'lat' => -33.118920, 
                'lng' => -64.351230,
                'space_category_id' => 1 // ID de la categoría de "Espacios Públicos"
            ]
        ];

        foreach ($spaces as $space) {
            Space::create($space);
        }
    }
}

