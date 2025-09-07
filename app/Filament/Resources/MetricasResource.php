<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MetricasResource\Pages;
use App\Models\Task;
use App\Models\Team;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class MetricasResource extends Resource
{
    protected static ?string $model = Team::class;
    protected static ?string $label = 'Metricas';
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?string $navigationGroup = 'Administración';
    protected static ?int $navigationSort = 3;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->orderByRaw('status = 1 DESC') ;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                //
            ]);
    }
    
public static ?string $desde = null;
public static ?string $hasta = null;

    public static function table(Table $table): Table
    {

        return $table
        ->headerActions([
            Action::make('filtrar')
                ->label('Establecer Periodo')
                ->form([
                    DatePicker::make('desde')->label('Desde')->reactive(),
                    DatePicker::make('hasta')->label('Hasta')->reactive(),
                ])
                ->action(function (array $data) {
                    session(['desde' => $data['desde'], 'hasta' => $data['hasta']]);
                }),
        ])
        

            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Estatus')
                    ->formatStateUsing(function ($state) {
                        return match ($state) {
                            1 => 'Activo',
                            2 => 'Pausa',
                            3 => 'Inactivo',
                            default => 'Desconocido',
                        };
                    })
                    ->color(function ($state) {
                        return match ($state) {
                            1 => 'success',
                            2 => 'warning',
                            3 => 'danger',
                            default => 'gray',
                        };
                    }), 
                
                Tables\Columns\TextColumn::make('actived_task')
                    ->label('Tareas')
                    ->getStateUsing(fn($record)=> Self:: teamMetrics($record)),
                    Tables\Columns\TextColumn::make('users.name')
                    ->label('Supervisor'),
                      
            ])
            ->filters([
                
            ])
            ->actions([
            ])
            ->bulkActions([
                
            ]);
    }

    public static function teamMetrics($record): HtmlString {
        $desde = session('desde');
        $hasta = session('hasta');
    
        $teamIds = [$record->id];
    
        $tasksQuery = Task::whereHas('assignment', function ($query) use ($teamIds) {
            $query->whereIn('team_id', $teamIds);
        });
    
        // Aplicar filtros si existen
        if ($desde) {
            $tasksQuery->whereDate('created_at', '>=', $desde);
        }
        if ($hasta) {
            $tasksQuery->whereDate('created_at', '<=', $hasta);
        }
    
        $tasks = $tasksQuery->get();
    
        // Procesamiento
        $assignedTasksCount = $tasks->where('status', 1)->count();
        $rejectedTasksCount = $tasks->where('status', 4)->count();
        $totalRealicedTask = $tasks->whereIn('status', [3,4])->count();
        $expires = $tasks->whereNotNull('to_expire')->where('to_expire', '<', 0)->count();
    
        if ($totalRealicedTask > 0) {
            $calification = 1 - round($rejectedTasksCount / $totalRealicedTask, 2);
            $calification *= (1 - round($expires / $totalRealicedTask, 2));
        } else {
            $calification = 0;
        }
    
        return new HtmlString(
            "Asignadas: {$assignedTasksCount} <br>" .
            "Total Realizadas: {$totalRealicedTask} <br>" .
            "Fuera de término: {$expires} <br>" .
            "Rechazadas: {$rejectedTasksCount} <br>" .
            "<p class='font-bold'>Calificación: " . ($calification * 100) . "% </p>"
        );
    }
    

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMetricas::route('/'),
            //'create' => Pages\CreateMetricas::route('/create'),
            //'edit' => Pages\EditMetricas::route('/{record}/edit'),
        ];
    }
}
