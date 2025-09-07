<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ServiceTypeResource\Pages;
use App\Filament\Resources\ServiceTypeResource\RelationManagers;
use App\Models\Service;
use App\Models\ServiceType;
use Closure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Set;
use Illuminate\Support\Str;
use Filament\Tables\Columns\TextColumn;


class ServiceTypeResource extends Resource
{
    protected static ?string $model = ServiceType::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';
    protected static ?string $label = 'Tipos de Servicio';
    protected static ?string $navigationGroup = 'Espacios y Servicios';
    protected static ?int $navigationSort = 1;



    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nombre')
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug',Str::slug($state)))
                    ->required()
                    ->maxLength(255),
                Forms\Components\Hidden::make('slug')
                    ->disabled()
                    ->dehydrated()
                    ->required()
                    ->rule(static function (Forms\Get $get, Forms\Components\Component $component): Closure {
                        return static function (string $attribute, $value, Closure $fail) use ($get, $component) {
                            $existingSlug = ServiceType::where('slug', $get('slug'))
                                ->first();

                            if ($existingSlug && $existingSlug->getKey() !== $component->getRecord()?->getKey()) {
                                $fail("Este servicio ya existe.");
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
                    ->disabled(fn($record)=>!isset($record))
                    ->default(1)
                    ->reactive()
                    ->helperText(function (Forms\Components\Component $component) {
                        return match (intval($component->getState())) {
                            1 => '',
                            2 => '⚠️ No se podrán generar Servicios con este Tipo de Servicio, pero los activos seguirán vigentes',
                            3 => '⚠️ El Tipo de Servicio se deshabilitará y ya no podrá ser modificado',
                        };
                    })
                    ->rule(static function (Forms\Get $get, Forms\Components\Component $component): Closure {
                        return static function (string $attribute, $value, Closure $fail) use ($get, $component) {
                            if ($value == 3) {
                            // Obtener los hijos(team_id != null) activos (status == 1)
                                $hasServiceActive = Service::where('service_type_id', $get('id'))->where('status', 1)->exists();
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
                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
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
                ->icon( fn ($record) => $record->status == 3? 'heroicon-o-eye':'heroicon-o-pencil-square')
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
            'index' => Pages\ListServiceTypes::route('/'),
            'create' => Pages\CreateServiceType::route('/create'),
            'edit' => Pages\EditServiceType::route('/{record}/edit'),
        ];
    }
}
