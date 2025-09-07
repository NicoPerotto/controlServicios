<?php

namespace App\Filament\Resources\AssignmentResource\Pages;

use App\Filament\Resources\AssignmentResource;
use App\Filament\Services\AssignmentFormSchema;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

use App\Models\Team;
use Carbon\Carbon;

class EditAssignment extends EditRecord
{
    protected static string $resource = AssignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //Actions\DeleteAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        AssignmentFormSchema::taskStatusChange($this->record);
    }

}
