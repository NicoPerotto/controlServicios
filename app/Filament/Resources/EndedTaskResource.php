<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EndedTaskResource\Pages;

use Illuminate\Database\Eloquent\Builder;

use App\Filament\Services\CertificationFormSchema;
use App\Models\Assignment;
use App\Models\Task;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class EndedTaskResource extends Resource
{
    protected static ?string $model = Task::class;
    protected static ?string $label = 'Tareas Finalizadas';
    protected static ?string $navigationIcon = 'heroicon-o-document-check';
    protected static ?string $navigationGroup = 'Tareas';
    protected static ?int $navigationSort = 4;



    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->whereIn('status', [3, 4]) // Solo registros con status activo o certificando
            ->orderByRaw('status = 3 DESC') // Prioriza las tareas con status = 2
            ->orderBy('started_at', 'desc'); // Luego, ordena por fecha de inicio (más recientes primero)
            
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
               // Forms\Components\DateTimePicker::make('expired_at')
                //    ->required(),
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
            Tables\Columns\TextColumn::make('assignment.name')
            ->label('Tarea')
            ->wrap(),
            Tables\Columns\TextColumn::make('started_at')
            ->label('Fecha de Inicio')
            ->dateTime('D d M y')
            ->sortable(),
            Tables\Columns\TextColumn::make('expired_at')
            ->label('Fecha límite')
            ->dateTime('D d M y')
            ->toggleable(isToggledHiddenByDefault: true)
            ->sortable(),
            Tables\Columns\TextColumn::make('to_expire')
                ->label('Finalizado')
                ->getStateUsing(function ($record) {
                    // Devuelve el campo to_expire o lo calcula si no existe (Todavia Activo)
                    if (Carbon::parse($record->started_at) > now()) {
                        return 'Tarea Futura';
                    }else{
                        $to_expire =  $record-> to_expire? $record-> to_expire : (int)(now()->diffInDays(Carbon::parse($record->expired_at))); 
                        if ($to_expire > 0) {
                            return $to_expire . ' días antes';
                        } else if($to_expire < 0){
                            return  abs($to_expire). ' días después';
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
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        3 => 'Aprobado',
                        4 => 'Rechazado',
                    ]),
            ])

            ->actions([
                Tables\Actions\Action::make('ver_certificacion')
                    ->label('Certificación')
                    ->icon( 'heroicon-o-document-text')
                    ->modalHeading('Certificación') // Título del modal
                    ->form(fn ($record): array => CertificationFormSchema::get($record))
                    ->hidden(fn ($record)=> in_array($record->status,[5,6]))
                    ->action(function (array $data, $record) {
                        CertificationFormSchema::manage($record , $data);
                        if($record->status != 1) $record->update(['status' => $data['audit']]);
                    }),
        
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
            'index' => Pages\ListEndedTasks::route('/'),
            //'create' => Pages\CreateEndedTask::route('/create'),
            //'edit' => Pages\EditEndedTask::route('/{record}/edit'),
        ];
    }
}
