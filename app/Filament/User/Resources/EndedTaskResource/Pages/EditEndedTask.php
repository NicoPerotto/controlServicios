<?php

namespace App\Filament\User\Resources\EndedTaskResource\Pages;

use App\Filament\User\Resources\EndedTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditEndedTask extends EditRecord
{
    protected static string $resource = EndedTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            //Actions\DeleteAction::make(),
        ];
    }
}
