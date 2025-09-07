<?php

namespace App\Filament\Resources\ServiceResource\Pages;

use App\Filament\Resources\ServiceResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditService extends EditRecord
{
    protected static string $resource = ServiceResource::class;

    // Cambiar el texto de los breadcrumbs
    public function getBreadcrumbs(): array
    {
        return [
            url('/admin') => 'Dashboard', // Cambia 'Dashboard' si es necesario
            $this->getResource()::getUrl('index') => 'Servicios', // Cambia 'Servicios' si es necesario
            'edit' => 'Editar Servicio', // Cambia 'Crear Servicio' al texto que desees
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
