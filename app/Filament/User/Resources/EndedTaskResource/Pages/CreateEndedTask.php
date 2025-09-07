<?php

namespace App\Filament\User\Resources\EndedTaskResource\Pages;

use App\Filament\User\Resources\EndedTaskResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateEndedTask extends CreateRecord
{
    protected static string $resource = EndedTaskResource::class;
}
