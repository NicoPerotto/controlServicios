<?php

namespace App\Filament\Resources\MetricasResource\Pages;

use App\Filament\Resources\MetricasResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditMetricas extends EditRecord
{
    protected static string $resource = MetricasResource::class;

    protected function getHeaderActions(): array
    {
        return [
           // Actions\DeleteAction::make(),
        ];
    }
}
