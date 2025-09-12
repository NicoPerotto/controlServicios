<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AssignmentResource\Pages;
use App\Filament\Resources\AssignmentResource\RelationManagers;
use Filament\Forms\Form;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Filters\SelectFilter;

use App\Models\Assignment;
use App\Models\Team;
use App\Models\Service;
use Carbon\Carbon;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\Component;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Illuminate\Support\Str;


class AssignmentResource extends Resource
{
    protected static ?string $model = Assignment::class;
    protected static ?string $label = 'Asignaciones';
    protected static ?string $navigationIcon = 'heroicon-o-arrow-down-on-square-stack';
    protected static ?string $navigationGroup = 'Administración';
    protected static ?int $navigationSort = 4;
    


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
            Forms\Components\TextInput::make('name')
                    ->label('Nombre')
                    ->unique(ignoreRecord:true)
                    ->validationMessages(['unique' => 'Ese Equipo ya está registrado!.'])
                    ->required()
                    ->maxLength(255)
                    ->readOnly()
                    ->columnSpanFull(),
                Forms\Components\Hidden::make('slug')
                    ->disabled()
                    ->dehydrated()
                    ->required()
                    ->unique(ignoreRecord:true),
            Forms\Components\Select::make('team_id')
                ->label('Organizacion')
                ->preload()
                ->relationship('team', 'name', fn ($query) => $query->where('status', 1))
                ->disabled(fn (callable $get,$record) => $get('id') !== null ||  $record) // Desactivar campo si es vista edicion
                ->reactive() 
                ->afterStateUpdated(function ($state, callable $get, callable $set) {
                // $set('child_id', null); // Limpiar la selección de equipo hijo cuando cambia el padre
                    static::generateNameSlug($get, $set);
                })
                ->searchable()
                ->required(), 

            Forms\Components\Select::make('service_id')
                ->label('Servicio')
                ->preload()
                ->relationship('service', 'name', fn ($query) => $query->where('status', 1))
                ->disabled(fn (callable $get) => $get('id') !== null) // Desactivar campo si es vista edicion
                ->reactive() 
                ->afterStateUpdated(function ($state, callable $get, callable $set) {
                    static::generateNameSlug($get, $set);
                })
                ->searchable()
                ->required(),

            Forms\Components\Section::make('Rango de tiempo')
                ->schema([
                Forms\Components\DatePicker::make('assigned_at')
                    ->label('')
                    ->default(Carbon::now()) // Establece la fecha actual como valor predeterminado
                    ->minDate(fn($record)=> $record?0:Carbon::now()->startOfDay())
                    ->readOnly(fn($record)=> $record? true : false)
                    ->required()
                    ->prefix('Desde: '),

                Forms\Components\DatePicker::make('unassigned_at')
                    ->label('')
                    ->reactive()
                    ->nullable()
                    ->minDate(Carbon::now()->addDays(1))
                    ->prefix('Hasta: '),

                Forms\Components\Actions::make([
                    Action::make('null')
                    ->label('Permanente')
                        ->action(function (Set $set) {
                            $set('unassigned_at', null);
                        })
                        ])
                ])
                ->columns(3),
                //->disabled($record->status && $record->status == 3),
            Forms\Components\ToggleButtons::make('status')
                ->label('Estatus')
                ->options([
                    1 => 'Activo',
                    2 => 'Pausa',
                    3 => 'Inactivo'
                ])
                ->colors([
                    1 => 'success',
                    2 => 'warning',
                    3 => 'danger',
                ])
                ->grouped()
                ->default(1)
                ->reactive()
                ->helperText(function (Component $component) {
                    return match (intval($component->getState())) {
                        1 => '',
                        2 => '⚠️ La tarea se pondrá en pausa y no estará disponible para entregar hasta que sea activada nuevamente',
                        3 => '⚠️ La tarea y la asignación  se deshabilitarán y ya no podrá ser modificadas',
                    };
                }) 
                ->hidden(fn (callable $get) => $get('id') === null) // Ocultar campo si estamos en la creación
                ->required(),    
        ]);
    }

    public static function generateNameSlug(callable $get, callable $set)
    {
        // Obtener los valores de cada campo individualmente
        $serviceId = $get('service_id');
        $teamId =  $get('team_id');
        // Obtener los textos correspondientes para cada valor seleccionado
        $service = Service::find($serviceId)?->name ?? '';
        $team = Team::find($teamId)?->name ?? '';

        // Generar la descripción
        $name = "{$service} por {$team}.";

        // Actualizar el campo de descripción con el valor generado
        $set('name', $name);
        $set('slug', Str::slug( $name));

    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                
                Tables\Columns\TextColumn::make('service.name')
                    ->label('Servicio')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('team.name')
                    ->label('Equipo')
                    ->sortable()
                    ->searchable(),

                    Tables\Columns\TextColumn::make('status')
                    ->label('Estatus')
                    ->formatStateUsing(function ($state,$record) { //En EditResource Pausa o Inactiva la Tarea 
                       // $record-> unassigned_at && (Carbon::parse($record-> unassigned_at) < now())? $state=2:null;
                        return match ($state) {
                            1 => 'Activo',
                            2 => 'Pausa',
                            3 => 'Inactivo',
                            default => 'Desconocido',
                        };
                    })
                    ->color(function ($state,$record) {
                      //  $record-> unassigned_at && (Carbon::parse($record-> unassigned_at) < now())? $state=2:null;
                        return match ($state) {
                            1 => 'success',
                            2 => 'warning',
                            3 => 'danger',
                            default => 'gray',
                        };
                    })
                    ->sortable()
                    ->searchable(), 
                Tables\Columns\TextColumn::make('assigned_at')
                    ->label('Fecha Asignado')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ,

                Tables\Columns\TextColumn::make('unassigned_at')
                    ->label('Fecha Revocado')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ,

            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        '1' => 'Activo',
                        '2' => 'Pausa',
                        '3' => 'Inactivo',
                    ]),
                    SelectFilter::make('team_id')
                    ->label('Organización')
                    ->options(function () {
                        return Team::all()->pluck('name', 'id'); // Obtener opciones para el filtro
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                ->label(fn($record) => $record->status ==  3?'Ver':'Editar')
                ->icon( fn ($record) => $record->status == 3? 'heroicon-o-eye':'heroicon-o-pencil-square')
            ])
            ->bulkActions([
                /*Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),*/
            ]);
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
            'index' => Pages\ListAssignments::route('/'),
            'create' => Pages\CreateAssignment::route('/create'),
            'edit' => Pages\EditAssignment::route('/{record}/edit'),
        ];
    }
}
