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
use Filament\Forms\Get;
use Filament\Forms\Set;
use Illuminate\Support\Str;


class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    public static ?string $label = 'Servicio';
    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'Administración';
    protected static ?int $navigationSort = 3;


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nombre')
                    ->afterStateUpdated(fn (Set $set, Get $get) => static::slugger($set,$get))
                    ->unique(ignoreRecord:true)
                    ->validationMessages(['unique' => 'Ese Servicio ya está registrado!.'])
                    ->required()
                    ->maxLength(255),
                Forms\Components\Hidden::make('slug')
                    ->disabled()
                    ->dehydrated()
                    ->required()
                    ->unique(ignoreRecord:true),
                Forms\Components\Textarea::make('description')
                    ->label('Descripción del Servicio')
                    ->columnSpanFull(),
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


    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // Columna para mostrar el nombre del tipo de servicio
                Tables\Columns\TextColumn::make('name')
                    ->label('Servicio')
                    ->sortable()
                    ->searchable(),
                // Columna para mostrar la descripción del servicio
                Tables\Columns\TextColumn::make('description')
                    ->label('Descripción')
                    ->sortable()
                    ->wrap(20),
            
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

    public static function slugger(Set $set, Get $get): void
    {
        $set('slug', Str::slug( $get('name')));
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
