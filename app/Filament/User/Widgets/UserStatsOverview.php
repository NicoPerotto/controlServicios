<?php

namespace App\Filament\User\Widgets;

use App\Filament\User\Services\Helpers;
use App\Models\Assignment;
use App\Models\Task;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class UserStatsOverview extends BaseWidget
{
    protected static ?int $sort = 2; // Define el orden del widget

    public static function canView(): bool
    {
        return !Helpers::isMobile();
    }

    protected function getStats(): array
    {
        $teamIds = Auth::user()->teams->pluck('id')->toArray();

        // Obtener todas las tareas relevantes de una sola vez
        $tasks = Task::whereHas('assignment', function ($query) use ($teamIds) {
            $query->whereIn('team_id', $teamIds);
        })->get();

        // Filtrar y procesar en PHP
        $activeTasks = $tasks->where('status', 1);
        $assignedTasksCount = $activeTasks->count();
        $certifTasksCount = $tasks->where('status', 2)->count();
        $acceptedTasksCount = $tasks->where('status', 3)->count();
        $rejectedTasksCount = $tasks->where('status', 4)->count();
        $toExpireEarly = $activeTasks->where('expired_at', '<', Carbon::now()->addDays(2))->count();
        


 

        
        return [
            Stat::make('Tareas Activas', $assignedTasksCount),
            Stat::make('Tareas por Vencer', $toExpireEarly),
            Stat::make('En Certificación', $certifTasksCount),
            Stat::make('Aceptada:Rechazadas', $acceptedTasksCount.':'.$rejectedTasksCount),
        ];
    }
}
