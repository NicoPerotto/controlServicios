<?php

namespace App\Filament\Services;

use Illuminate\Support\Facades\Http;

class GeocodingService
{
    /**
     * Geocodifica una dirección dada y devuelve las coordenadas.
     *
     * @param string $address La dirección a geocodificar.
     * @return array|null Un array con 'latitude' y 'longitude' o null si falla.
     */
    public function geocodeAddress(string $address): ?array
    {
        $response = Http::withHeaders([
            'User-Agent' => 'MapaDesmalezado/1.0 (contact@example.com)' // Ajusta esto
        ])->get('https://nominatim.openstreetmap.org/search', [
            'q' => $address,
            'format' => 'json',
            'limit' => 1,
            'addressdetails' => 1
        ]);

        if ($response->successful() && !empty($response->json())) {
            $data = $response->json()[0];
            return [
                'latitude' => $data['lat'],
                'longitude' => $data['lon'],
            ];
        }

        return null;
    }
}