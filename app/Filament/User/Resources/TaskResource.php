<?php

namespace App\Filament\User\Resources;

use App\Filament\User\Resources\TaskResource\Pages;
use App\Models\Assignment;
use App\Models\Task;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Database\Eloquent\Builder;

use App\Filament\User\Services\UserCertificationFormSchema;
use Filament\Actions\StaticAction;
use Filament\Notifications\Notification;

class TaskResource extends Resource
{
    protected static ?string $model = Task::class;
    protected static ?string $label = 'Tareas Activas';
    protected static ?string $navigationIcon = 'heroicon-o-document-text';
    protected static ?string $navigationGroup = 'Tareas';
    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        $teamIds = Auth::user()->teams->pluck('id')->toArray();
    
        return parent::getEloquentQuery()
            ->whereHas('assignment', function (Builder $query) use ($teamIds) {
                $query->whereIn('team_id', $teamIds); // Filtra por los equipos del usuario
            })
            ->whereIn('status', [1, 2]) // Solo registros con status activo o certificando
            ->orderByRaw('status = 1 DESC'); // Ordena los registros con status = 1 primero (si es necesario)
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('assignment_id')
                    ->required()
                    ->numeric(),
                Forms\Components\DateTimePicker::make('started_at')
                    ->required(),
                Forms\Components\DateTimePicker::make('expired_at')
                    ->required(),
                Forms\Components\DateTimePicker::make('closed_at'),
                Forms\Components\TextInput::make('passed_days')
                    ->numeric(),
                Forms\Components\TextInput::make('status')
                    ->required()
                    ->numeric()
                    ->default(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('assignment_id')
                ->label('Tarea')
                ->getStateUsing(function ($record) {
                    $assignment = Assignment::find($record->assignment_id);
                    return $assignment-> name; // Devuelve el nombre de la asignacion
                })
                ->wrap(),
                Tables\Columns\TextColumn::make('started_at')
                ->label('Fecha de Inicio')
                ->dateTime('D d M y')
                ->sortable(),
                Tables\Columns\TextColumn::make('expired_at')
                ->label('Fecha límite')
                ->dateTime('D d M y')
                ->sortable(),
                Tables\Columns\TextColumn::make('to_expire')
                    ->label('Finaliza en')
                    ->getStateUsing(function ($record) {
                        // Devuelve el campo to_expire o lo calcula si no existe (Todavia Activo)
                        if (Carbon::parse($record->started_at) > now()) {
                            return 'Tarea Futura';
                        }else{
                            $to_expire =  $record-> to_expire? $record-> to_expire : (int)(now()->diffInDays(Carbon::parse($record->expired_at))); 
                            if ($to_expire > 0) {
                                return 'Faltan '. $to_expire . ' días';
                            } else if($to_expire < 0){
                                return  'Excedido por '. abs($to_expire). ' días';
                            }else{
                                return 'Fecha limite';
                            }
                        }
                    })
                    ->wrap()
                    ->color(function ($record) {
                        if (Carbon::parse($record->started_at) > now()) {
                            return 'gray';
                        }else{
                            $to_expire =  $record-> to_expire? $record-> to_expire : (int)(now()->diffInDays(Carbon::parse($record->expired_at))); 
                            if ($to_expire > 0) {
                                return 'success';
                            } else if($to_expire < 0){
                                return  'danger';
                            }else{
                                return 'warning';
                            }
                        }
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                ->formatStateUsing(function ($state) {
                    return match ($state) {
                        1 => 'Activo',
                        2 => 'Certificar',
                        3 => 'Aprobado',
                        4 => 'Rechazado',
                        5 => 'Pausado',
                        6 => 'Inactivo',
                    };
                })
                ->color(function ($state) {
                    return match ($state) {
                        1 => 'info',
                        2 => 'warning',
                        3 => 'success',
                        4 => 'danger',
                        5 => 'warning',
                        6 => 'gray',
                    };
                })
                ->sortable(),
            ])
            ->filters([
                //
            ])

            ->actions([
                Tables\Actions\Action::make('ver_certificacion')
                    ->label(fn ($record): string=> $record->status == 1? 'Nueva Certificación': 'Certificación')
                    ->icon( fn ($record): string=> $record->status == 1? 'heroicon-o-plus':'heroicon-o-document-text')
                    ->modalHeading('Certificación') // Título del modal
                    ->form(fn ($record): array => $record->status == 1?UserCertificationFormSchema::getLittle($record) :UserCertificationFormSchema::get($record))
                    ->action(function (array $data, $record) {
                        UserCertificationFormSchema::manage($record , $data);
                        if($record->status == 1 && $data['send'])UserCertificationFormSchema::handleNewTask($record);
                   
                    })
                    ->modalSubmitAction(fn ($record, StaticAction $action) =>  $record->status == 1? $action->label('Confirmar'):false)
                    ->closeModalByClickingAway(false)
                    ->hidden(fn ($record)=> Carbon::parse($record->started_at) > now()),
            
            ])
            ->bulkActions([

            ])

            ;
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
            'index' => Pages\ListTasks::route('/'),
            'create' => Pages\CreateTask::route('/create'),
            //'edit' => Pages\EditTask::route('/{record}/edit'),
        ];
    }
}
