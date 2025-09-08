<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TaskResource\Pages;
use App\Filament\Services\CertificationFormSchema;
use App\Models\Assignment;
use App\Models\Task;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
 

use Illuminate\Database\Eloquent\Builder;


class TaskResource extends Resource
{
    protected static ?string $model = Task::class;
   // protected static ?string $label = 'Tareas Activas';
    protected static ?string $pluralLabel = 'Tareas Activas';

    
    protected static ?string $navigationIcon = 'heroicon-o-document';
    protected static ?string $navigationGroup = 'Tareas';
    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
       return 'Tareas Activas'; //. (Task::where('status', 1));//->where('expired_at', '<', now())->exists()?'⚠️':'');
    }


    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('status', 1) ;// Solo registros con status activo o certificando           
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
            Tables\Columns\TextColumn::make('danger')
            ->label('')
            ->getStateUsing(fn($record)=> $record->expired_at < Carbon::now()?'⚠️':''),
            Tables\Columns\TextColumn::make('assignment.service.serviceType.name')
            ->label('Servicio')
            ->searchable()
            ->sortable(),
            Tables\Columns\TextColumn::make('assignment.service.space.detail')
            ->label('Espacio')
            ->searchable()
            ->sortable(),
            Tables\Columns\TextColumn::make('assignment.team.name')
            ->label('Organización')
            ->searchable()
            ->sortable(),
            Tables\Columns\TextColumn::make('assignment.frequency.title')
            ->label('Frecuencia')
            ->sortable(),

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
            ])
            ->filters([

            ])

            ->actions([
        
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
