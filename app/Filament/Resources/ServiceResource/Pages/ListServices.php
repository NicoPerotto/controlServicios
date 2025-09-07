<?php

namespace App\Filament\Resources\ServiceResource\Pages;

use App\Filament\Resources\ServiceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListServices extends ListRecords
{
    protected static string $resource = ServiceResource::class;

    // Sobrescribe el método getTitle para cambiar el título principal
    public function getTitle(): string
    {
        return 'Listado de Servicios'; // Cambia el título aquí
    }

    // Cambiar el texto de los breadcrumbs
    public function getBreadcrumbs(): array
    {
        return [
            url('/admin') => 'Dashboard', // Cambia la URL y el texto si es necesario
            $this->getResource()::getUrl('index') => 'Servicios', // Cambia 'Servicios' al texto que desees
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
