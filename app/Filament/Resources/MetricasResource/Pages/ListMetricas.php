<?php

namespace App\Filament\Resources\MetricasResource\Pages;

use App\Filament\Resources\MetricasResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListMetricas extends ListRecords
{
    protected static string $resource = MetricasResource::class;

    protected function getHeaderActions(): array
    {
        return [
           Actions\Action::make('viewMap')
                ->label('Ver Mapa')
                ->url('/mapa')
                ->icon('heroicon-o-map'),
           
        ];
    }
}
