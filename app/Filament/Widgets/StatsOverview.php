<?php

namespace App\Filament\Widgets;

use App\Models\Assignment;
use App\Models\Task;
use App\Models\Team;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class StatsOverview extends BaseWidget
{


    protected function getStats(): array
    {
        // Obtener todas las tareas relevantes de una sola vez
        $tasks = Task::get();
        $teams = Team::get();

        // Filtrar y procesar en PHP
        $assignedTasksCount = $tasks->where('status', 1)->count();
        $certifTasksCount = $tasks->where('status', 2)->count();
        $activeTeams = $teams->where('status', 1)->count();


 

        
        return [
            Stat::make('Tareas Activas', $assignedTasksCount),
            Stat::make('En Certificación', $certifTasksCount),
            Stat::make('Organizaciones Activas', $activeTeams),
        ];
    }
}
