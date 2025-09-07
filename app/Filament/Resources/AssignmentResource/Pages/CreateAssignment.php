<?php

namespace App\Filament\Resources\AssignmentResource\Pages;

use App\Filament\Resources\AssignmentResource;
use App\Filament\Services\AssignmentFormSchema;
use App\Models\MaintenanceFrequency;
use App\Models\Task;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateAssignment extends CreateRecord
{
    protected static string $resource = AssignmentResource::class;

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('index');
    }


    protected function afterCreate(): void
    {
        // Este método se ejecuta después de que el Assignment haya sido creado exitosamente
        AssignmentFormSchema::taskCreate($this->record);
    }
}
