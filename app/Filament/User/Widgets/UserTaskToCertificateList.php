<?php

namespace App\Filament\User\Widgets;

use App\Models\Assignment;

use App\Models\Task;
use Carbon\Carbon;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Auth;

use App\Filament\User\Services\CertificationFormSchema;

class UserTaskToCertificateList extends BaseWidget
{
        protected static ?string $heading = 'Tareas por Certificar'; // Cambia el encabezado aquí
        protected static ?int $sort = 4; // Define el orden del widget


        public function table(Table $table): Table
        {
            // Obtener IDs de equipos del usuario autenticado
 
                $teamIds = Auth::user()->teams->pluck('id')->toArray();
                $assignmentIds =  Assignment::whereIn('team_id',  $teamIds)->pluck('id')->toArray();;
                $tasks = Task::whereIn('assignment_id', $assignmentIds)->where('status',2)->orderBy('expired_at');

    
            // Consulta para obtener todos los equipos relacionados a esos IDs
            return $table
                ->query($tasks) // Usamos los resultados de la consulta
                ->defaultPaginationPageOption(5)
                ->columns([
                    Tables\Columns\TextColumn::make('assignment.service.description')
                    ->label('Tarea')
                    ->wrap(),
                    Tables\Columns\TextColumn::make('closed_at')
                    ->label('Finalizado')
                    ->dateTime('D d M y')
                    ->sortable(),
                ]);
        }
}
