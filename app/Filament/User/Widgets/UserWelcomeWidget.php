<?php

namespace App\Filament\User\Widgets;

use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class UserWelcomeWidget extends Widget
{
    protected static ?int $sort = 1; // Define el orden del widget
    protected int | string | array $columnSpan = 'full'; // Ocupa todo el ancho
    protected static string $view = 'welcome-widget';

    public function getViewData(): array
    {
        $user = Auth::user();
        $organizations = $user->teams->pluck('name')->toArray(); // Obtener IDs de organizaciones

        return [
            'userName' => $user->name,
            'organizations' => $organizations,
        ];
    }
}
