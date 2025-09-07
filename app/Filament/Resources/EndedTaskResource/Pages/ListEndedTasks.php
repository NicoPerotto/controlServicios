<?php

namespace App\Filament\Resources\EndedTaskResource\Pages;

use App\Filament\Resources\EndedTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListEndedTasks extends ListRecords
{
    protected static string $resource = EndedTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
           
        ];
    }
}
