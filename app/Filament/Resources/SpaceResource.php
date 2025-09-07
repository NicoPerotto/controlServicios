<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SpaceResource\Pages;
use App\Filament\Resources\SpaceResource\RelationManagers;
use App\Models\Service;
use App\Models\Space;
use App\Filament\Services\GeocodingService;
use Closure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SpaceResource extends Resource
{
    protected static ?string $model = Space::class;
    protected static ?string $label = 'Espacio';
    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';
    protected static ?string $navigationGroup = 'Espacios y Servicios';
    protected static ?int $navigationSort = 3;



    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('detail')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('location')
                    ->label('Dirección')
                    ->maxLength(255)
                    ->required()
                    ->live(onBlur: true) // Hace que el campo sea reactivo al perder el foco
                    ->afterStateUpdated(function (Set $set, $state) {
                        // Instancia el servicio y geocodifica la dirección
                        $geocodingService = new GeocodingService();
                        $fullAddress = $state . ', Río Cuarto, Córdoba';
                        $coordinates = $geocodingService->geocodeAddress($fullAddress);

                        if ($coordinates) {
                            $set('lat', $coordinates['latitude']);
                            $set('lng', $coordinates['longitude']);
                        } else {
                            // Opcional: limpiar los campos si la geocodificación falla o notificar al usuario
                            $set('lat', null);
                            $set('lat', null);
                        }
                    }),
                Forms\Components\TextInput::make('lat')
                    ->numeric()
                    ->readOnly(),
                Forms\Components\TextInput::make('lng')
                    ->numeric()
                    ->readOnly(),
                Forms\Components\Select::make('space_category_id')
                    ->label('Categoría')
                    ->relationship('spaceCategory', 'name')
                    ->default(1)
                    ->required(),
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
                            2 => '⚠️ No se podrán generar Servicios con este Espacio, pero los activos seguirán vigentes',
                            3 => '⚠️ El Espacio se deshabilitará y ya no podrá ser modificado',
                        };
                    })
                    ->rule(static function (Forms\Get $get, Forms\Components\Component $component): Closure {
                        return static function (string $attribute, $value, Closure $fail) use ($get, $component) {
                            if ($value == 3) {
                            // Obtener los hijos(team_id != null) activos (status == 1)
                                $hasServiceActive = Service::where('space_id', $get('id'))->where('status', 1)->exists();
                                if ($hasServiceActive) $fail('No se puede cambiar a Inactivo porque existen servicios relacionados activos.');

                            }
                        };
                    }),
                ])
                ->disabled(fn($record) => $record && $record->status == 3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('detail')
                    ->label('Detalle')
                    ->searchable(),
                Tables\Columns\TextColumn::make('location')
                    ->label('Dirección')
                    ->searchable(),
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
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->label(fn($record) => $record->status ==  3?'Ver':'Editar')
                    ->icon( fn ($record) => $record->status == 3? 'heroicon-o-eye':'heroicon-o-pencil-square'),
                 Tables\Actions\Action::make('geocode')
                    ->label('Geolocalizar')
                    ->icon('heroicon-o-map-pin')
                    ->color('info')
                    ->visible(fn ($record): bool => is_null($record->lat) || is_null($record->lng))
                    ->action(function (Space $record) {
                        $geocodingService = new GeocodingService();
                        $fullAddress = $record->location . ', Río Cuarto, Córdoba';
                        $coordinates = $geocodingService->geocodeAddress($fullAddress);

                        if ($coordinates) {
                            $record->update([
                                'lat' => $coordinates['latitude'],
                                'lng' => $coordinates['longitude'],
                            ]);
                            Notification::make()
                                ->title('Geolocalizado con éxito')
                                ->body("El espacio '{$record->detail}' ha sido geolocalizado.")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('Error al geolocalizar')
                                ->body("No se pudieron obtener coordenadas para '{$record->detail}'.")
                                ->danger()
                                ->send();
                        }
                    })
            ])
            ->bulkActions([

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
            'index' => Pages\ListSpaces::route('/'),
            'create' => Pages\CreateSpace::route('/create'),
            'edit' => Pages\EditSpace::route('/{record}/edit'),
        ];
    }
}
