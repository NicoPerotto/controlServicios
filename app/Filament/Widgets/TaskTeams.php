<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\AssignmentResource;
use App\Filament\Services\AssignmentFormSchema;
use App\Models\Assignment;
use App\Models\Task;
use App\Models\Team;
use Filament\Actions\Action;
use Filament\Tables;
use Filament\Tables\Actions\CreateAction;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;


class TaskTeams extends BaseWidget
{

    protected static ?string $heading = 'Organizaciones'; // Cambia el encabezado aquí

    public function table(Table $table): Table
    {

        $query = Team::query()->where('status',1);
        return $table
            ->query($query) // Usamos los resultados de la consulta
            ->defaultPaginationPageOption(5)
            ->columns([
                Tables\Columns\TextColumn::make('name')
                ->label('Organización'),                 
                Tables\Columns\TextColumn::make('assignTasks')
                ->label('Tareas')
                ->getStateUsing(function ($record) {
                    return  Assignment::where('team_id', $record->id)->where('status',1)->count();
                })
            ])
            ->actions([
                Tables\Actions\Action::make('add_assignment')
                    ->label('Asignar Tarea')
                    ->icon( 'heroicon-o-plus')
                    ->modalHeading('Certificación') // Título del modal
                    ->form(fn ($record): array => AssignmentFormSchema::get($record))
                    ->action(function (array $data, $record) {
                        $assign= AssignmentFormSchema::manage($record , $data);
                        AssignmentFormSchema::taskCreate($assign);
                        if($record->status != 1) $record->update(['status' => $data['audit']]);
                    }),
                Tables\Actions\Action::make('see_assignments')
                            ->label('Ver Tareas')
                            ->icon('heroicon-o-eye')
                            ->url(fn ($record): string => AssignmentResource::getUrl(name:'index').'?tableFilters[team_id][value]='.$record->id ),
            ]);
    }
}
