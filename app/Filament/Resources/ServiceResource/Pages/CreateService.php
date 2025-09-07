<?php

namespace App\Filament\Resources\ServiceResource\Pages;

use App\Filament\Resources\ServiceResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateService extends CreateRecord
{
    protected static string $resource = ServiceResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }

    // Cambiar el texto de los breadcrumbs
    public function getBreadcrumbs(): array
    {
        return [
            url('/admin') => 'Dashboard', // Cambia 'Dashboard' si es necesario
            $this->getResource()::getUrl('index') => 'Servicios', // Cambia 'Servicios' si es necesario
            'crear' => 'Crear Servicio', // Cambia 'Crear Servicio' al texto que desees
        ];
    }
}
