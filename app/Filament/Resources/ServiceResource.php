<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ServiceResource\Pages;
use App\Filament\Resources\ServiceResource\RelationManagers;
use App\Models\Assignment;
use App\Models\Service;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

use Filament\Tables\Filters\SelectFilter;

use App\Models\ServiceType;
use App\Models\Space;

use Closure;


class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    public static ?string $label = 'Servicio';
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'Espacios y Servicios';
    protected static ?int $navigationSort = 4;


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Relación con "ServiceType"
                Forms\Components\Select::make('service_type_id')
                    ->label('Tipo de Servicio')
                    ->options(ServiceType::where('status',1)->pluck('name', 'id'))
                    ->reactive() // Hace que el campo sea reactivo
                    ->afterStateUpdated(function ($state, callable $get, callable $set) {
                        static::generateDescription($get, $set);
                    })
                    ->required()
                    ->searchable() // Permite buscar entre los tipos de servicios
                    , 
                
                // Relación con "Space"
                Forms\Components\Select::make('space_id')
                    ->label('Espacio')
                    // determinar espacios que no tengan el tipo de servicio ya asignado a otro servicio
                    ->options(function (callable $get) {
                        $serviceTypeId = $get('service_type_id');
                        return Space::where('status',1)->whereDoesntHave('services', function ($query) use ($serviceTypeId) {
                            $query ->where('service_type_id', $serviceTypeId);
                        })->orWhere('id', $get('space_id')) // Incluye el espacio actual si está en edición
                        ->pluck('detail', 'id');
                    })
                    ->reactive() // Hace que el campo sea reactivo
                    ->afterStateUpdated(function ($state, callable $get, callable $set) {
                        static::generateDescription($get, $set);
                    })
                    ->searchable()
                    ->required()
                    ,

                Forms\Components\Textarea::make('description')
                    ->label('Descripción del Servicio')
                    ->columnSpanFull()
                    ->readonly()
                    // ->disabled() 
                    ->rule(static function (Forms\Get $get, Forms\Components\Component $component): Closure {

                        return static function (string $attribute, $value, Closure $fail) use ($get, $component) {
                            $existingService = Service::where('service_type_id', $get('service_type_id'))
                                ->where('space_id', $get('space_id'))
                                ->first();

                            if ($existingService && $existingService->getKey() !== $component->getRecord()?->getKey()) {
                                $fail("La combinación de Tipo de Servicio y Espacio ya existe.");
                            }
                        };
                    }),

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
                    ->disabled(fn($record)=>!isset($record))
                    ->reactive()
                    ->helperText(function (Forms\Components\Component $component) {
                        return match (intval($component->getState())) {
                            1 => '',
                            2 => '⚠️ No se podrán generar Asignaciones con este Servicio, pero las activas seguirán vigentes',
                            3 => '⚠️ El Servico se deshabilitará y ya no podrá ser modificado',
                        };
                    })
                    ->rule(static function (Forms\Get $get, Forms\Components\Component $component): Closure {
                        return static function (string $attribute, $value, Closure $fail) use ($get, $component) {
                            if ($value == 3) {
                            // Obtener los hijos(team_id != null) activos (status == 1)
                                $hasAssignmentActive = Assignment::where('service_id', $get('id'))->where('status', 1)->exists();
                                if ($hasAssignmentActive) $fail('No se puede cambiar a Inactivo porque existen asignaciones relacionados activos.');

                            }
                        };
                    }),
                
                ])
                ->disabled(fn($record) => $record && $record->status == 3);
    }

    public static function generateDescription(callable $get, callable $set)
    {
        // Obtener los valores de cada campo individualmente
        $serviceTypeId = $get('service_type_id');
        $spaceId = $get('space_id');

        // Obtener los textos correspondientes para cada valor seleccionado
        $serviceType = ServiceType::find($serviceTypeId)?->name ?? '';
        $space = Space::find($spaceId)?->detail ?? '';

        // Generar la descripción
        $description = "Servicio de {$serviceType} en {$space}.";

        // Actualizar el campo de descripción con el valor generado
        $set('description', $description);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([

                // Columna para mostrar la descripción del servicio
                Tables\Columns\TextColumn::make('description')
                    ->label('Descripción')
                    ->sortable()
                    ->searchable(),
                
                // Columna para mostrar el nombre del tipo de servicio
                Tables\Columns\TextColumn::make('serviceType.name')
                    ->label('Tipo de Servicio')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable()
                    ->searchable()
                    ,

                // Columna para mostrar el detalle del espacio
                Tables\Columns\TextColumn::make('space.detail')
                    ->label('Espacio')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable()
                    ->searchable()
                    ,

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
                    })
                    ->sortable()
                    ->searchable(), 

            
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Fecha de Creación')    
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable()
                    ,

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Ultima Actualización') 
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->sortable()
                    ,
            ])
            ->filters([
                SelectFilter::make('service_type_id')
                    ->label('Tipo de Servicio')
                    ->options(ServiceType::pluck('name', 'id')->toArray()),
                    SelectFilter::make('status')
                    ->label('Estado')
                    ->options([
                        1 => 'Activo',
                        2 => 'Pausa',
                        3 => 'Inactivo',
                    ])
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                ->label(fn($record) => $record->status ==  3?'Ver':'Editar')
                ->icon( fn ($record) => $record->status == 3? 'heroicon-o-eye':'heroicon-o-pencil-square')
            ])
            ->bulkActions([ ]);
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
            'index' => Pages\ListServices::route('/'),
            'create' => Pages\CreateService::route('/create'),
            'edit' => Pages\EditService::route('/{record}/edit'),
        ];
    }
}
