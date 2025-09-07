<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TeamResource\Pages;
use App\Filament\Resources\TeamResource\RelationManagers;
use App\Models\Assignment;
use App\Models\Team;
use App\Models\TeamType;
use Closure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Illuminate\Support\Str;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Relationship;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class TeamResource extends Resource
{
    protected static ?string $model = Team::class;
    protected static ?string $label = 'Organización';
    protected static ?string $pluralLabel = 'Organizaciones';
    protected static ?string $navigationIcon = 'heroicon-o-building-library';
    protected static ?string $navigationGroup = 'Administración';
    protected static ?int $navigationSort = 2;

    public static array $CONTACTS = 
        [
            'address' => ['name' => 'Dirección','type_value' => 'text'],
            'phone' => ['name' => 'Teléfono','type_value' => 'tel'],
            'whatsapp' => ['name' => 'Whatsapp','type_value' => 'tel'],
            'schedules' => ['name' => 'Horario','type_value' => 'schedules'],
            'email' => ['name' => 'E-mail','type_value' => 'email'],
            'web' => ['name' => 'Página Web','type_value' => 'url'],
            'facebook' => ['name' => 'Facebook','type_value' => 'url'],
            'twitter' => ['name' => 'Twitter','type_value' => 'url'],
            'instagram' => ['name' => 'Instagram','type_value' => 'url'],
            'linkedin' => ['name' => 'LinkedIn','type_value' => 'url'],
        ];

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nombre')
                    ->afterStateUpdated(fn (Set $set, Get $get) => static::slugger($set,$get))
                    ->unique(ignoreRecord:true)
                    ->validationMessages(['unique' => 'Ese Equipo ya está registrado!.'])
                    ->required()
                    ->maxLength(255),
                Forms\Components\Hidden::make('slug')
                    ->disabled()
                    ->dehydrated()
                    ->required()
                    ->unique(ignoreRecord:true),
                    Forms\Components\Repeater::make('contact')
                        ->label('Información de Contacto')
                        ->schema([
                                Forms\Components\Select::make('type')
                                ->label('Tipo')
                                ->options(collect(static::$CONTACTS)->mapWithKeys(fn($item, $key) => [$key => $item['name']]))
                                ->default(fn () => array_key_first(static::$CONTACTS))
                                ->live()
                                ->required(),
                                Forms\Components\TextInput::make('value')
                                ->label('Valor')
                                ->required()
                                ->columnSpan(2)
                                ->mask(fn (Get $get) => data_get(static::$CONTACTS, "{$get('type')}.type_value") === 'schedules' ? '99:99 - 99:99' : null)
                                ->placeholder(fn (Get $get) => data_get(static::$CONTACTS, "{$get('type')}.type_value") === 'schedules' ? '00:00 - 23:59' : null)
                                ->email(fn (Get $get) => data_get(static::$CONTACTS, "{$get('type')}.type_value") === 'email')
                                ->tel(fn (Get $get) => data_get(static::$CONTACTS, "{$get('type')}.type_value") === 'tel')
                                ->url(fn (Get $get) => data_get(static::$CONTACTS, "{$get('type')}.type_value") === 'url')
                        ])
                        ->grid(2)
                        ->columns(3)
                        ->mutateDehydratedStateUsing(function (array $state): array {
                            $order = array_keys(static::$CONTACTS);
                            usort($state, function ($a, $b) use ($order) {
                                $aIndex = array_search($a['type'], $order);
                                $bIndex = array_search($b['type'], $order);

                                return $aIndex <=> $bIndex;
                            });

                            return $state;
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
                    ->reactive()
                    ->helperText(function (Forms\Components\Component $component) {
                            return match (intval($component->getState())) {
                                1 => '',
                                2 => '⚠️ No se podrán generara Asignaciones con esta Organización, pero las activas seguirán vigentes',
                                3 => '⚠️ La Organización se deshabilitará y ya no podrá ser modificada',
                            };
                        })
                    ->rule(static function (Forms\Get $get, Forms\Components\Component $component): Closure {
                        return static function (string $attribute, $value, Closure $fail) use ($get, $component) {
                            if ($value == 3) {
                                $hasAssignmentActive = Assignment::where('team_id', $get('id'))->where('status', 1)->exists();
                                if ($hasAssignmentActive) $fail('No se puede cambiar a Inactivo porque existen asignaciones activas.');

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
                    ->searchable()
                    ->sortable(),
               /* Tables\Columns\TextColumn::make('team_id')
                    ->label('Padre')
                    ->getStateUsing(function ($record) {
                        $team = Team::find($record->team_id);
                        return $team ? $team->name : null; // Devuelve null explícitamente si no hay un equipo
                    })
                    ->sortable(),*/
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

            ])
            ->filters([
                //
                Tables\Filters\SelectFilter::make('status')
                ->label('Estatus')
                ->options([
                    1 => 'Activo',
                    2 => 'Pausa',
                    3 => 'Inactivo'
                ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                ->label(fn($record) => $record->status ==  3?'Ver':'Editar')
                ->icon( fn ($record) => $record->status == 3? 'heroicon-o-eye':'heroicon-o-pencil-square')
            ])
            ->bulkActions([

            ])
            ->defaultSort('team_id');
            
    }

    public static function slugger(Set $set, Get $get): void
    {
        $set('slug', Str::slug( $get('name')));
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
            'index' => Pages\ListTeams::route('/'),
            'create' => Pages\CreateTeam::route('/create'),
            'edit' => Pages\EditTeam::route('/{record}/edit'),
        ];
    }
}
