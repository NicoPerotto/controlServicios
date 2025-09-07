<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Resources\UserResource\RelationManagers;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use App\Filament\Resources\UserResource\RelationManagers\TeamRelationManager;
use App\Models\Team;
use Filament\Forms\Components\Tabs\Tab;
use Illuminate\Support\Facades\Auth;
use Spatie\Permission\Models\Role;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static ?string $label = 'Usuario';
    protected static ?string $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationGroup = 'Administración';
    protected static ?int $navigationSort = 1;


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->label('Nombre')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->maxLength(255),
                Forms\Components\DateTimePicker::make('email_verified_at')
                    ->label('Email verificado')
                    ->default(now()),
                Forms\Components\TextInput::make('password')
                    ->label('Contraseña')
                    ->default('password')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('roles')->relationship('roles', 'name')
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nombre')
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable(),
                Tables\Columns\TextColumn::make('roles.name'),
                Tables\Columns\TextColumn::make('teams') // Accede a las relaciones directamente
                    ->label('Equipos')
                    ->formatStateUsing(function ($record) {
                        return $record->teams->pluck('name')->implode(', '); // Unir los nombres en una sola cadena
                    })
                    ->wrap(),
            ])
            ->filters([

            ])
            ->actions([

                Tables\Actions\Action::make('auditor')
                    ->label(fn ($record) => $record->hasRole('Auditor')? 'Convertir a Supervisor': 'Convertir en Auditor')
                    ->icon('heroicon-o-user') // Icono de la acción
                    ->hidden(fn ($record) => $record->hasRole('Administrador') || $record->id === Auth::id()) // Corrección aquí
                    ->action(function ($record) {
                        $role = $record->hasRole('Auditor')? Role::findByName('Supervisor'): Role::findByName('Auditor'); // Buscar el rol 'Supervisor'
                        $record->syncRoles([$role->id]); // Asignar el rol 'Supervisor' al usuario
                    })
                    ->requiresConfirmation(),

                    Tables\Actions\Action::make('Team')
                    ->label('Organizaciones')
                    ->icon( 'heroicon-o-plus')
                    ->modalHeading('Organizaciones') // Título del modal
                    ->hidden(fn ($record) => !$record->hasRole('Supervisor')) // Corrección aquí
                    ->form(fn ($record): array => static::getFormSchema($record)),

                    
            ])
            
            ->bulkActions([

            ]);
    }

    public static function getFormSchema($record): array
    {
        return [
                /*Forms\Components\Select::make('teams')
                    ->label('Equipos')
                    ->options(Team::all()->pluck('name', 'id')) // Mostrar todos los equipos
                    ->multiple()
                    ->searchable()
                    ->reactive()
                    ->afterStateUpdated(function ($state, callable $set) {
                        // Obtener los IDs actuales en teams
                        $selectedTeams = $state ?? [];

                        // Buscar hijos si algún padre está seleccionado
                        $childTeams = Team::whereIn('team_id', $selectedTeams)->pluck('id')->toArray();

                        // Combinar equipos seleccionados con hijos
                        $selectedTeams = array_unique(array_merge($selectedTeams, $childTeams));

                        // Actualizar la selección con padres e hijos
                        $set('teams', $selectedTeams);
                    })
                    ->default($record->teams->pluck('id')->toArray()) // Relación actual
                    ->afterStateHydrated(function (callable $set, $state) {
                        // Al cargar el formulario, asegura que todos los hijos ya estén incluidos
                        $childTeams = Team::whereIn('team_id', $state ?? [])->pluck('id')->toArray();
                        $set('teams', array_unique(array_merge($state ?? [], $childTeams)));
                    })
                    ->saveRelationshipsUsing(function ($state, $record) {
                        // Sincronizar los equipos seleccionados con la tabla pivot user_team
                        $record->teams()->sync($state);
                    })*/
                    Forms\Components\Select::make('teams')
                    //->multiple()
                    ->label('Equipos')
                    ->options(Team::where('status',1)->pluck('name', 'id')) // Mostrar todos los equipos
                    ->searchable()
                    ->reactive()
                    ->default($record->teams->pluck('id')->toArray()) // Relación actual

                    ->saveRelationshipsUsing(function ($state, $record) {
                        // Sincronizar los equipos seleccionados con la tabla pivot user_team
                        $record->teams()->sync($state);
                    })
            ];
    }

    public static function getRelations(): array
    {
        return [
            
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
