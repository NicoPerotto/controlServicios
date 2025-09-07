<?php

namespace App\Filament\Resources\ToCertificateTaskResource\Pages;

use App\Filament\Resources\ToCertificateTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditToCertificateTask extends EditRecord
{
    protected static string $resource = ToCertificateTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
