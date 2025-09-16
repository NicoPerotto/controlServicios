<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TaskResource\Pages;
use App\Filament\Services\CertificationFormSchema;
use App\Filament\Services\GeocodingService;
use App\Models\Assignment;
use App\Models\Task;
use Carbon\Carbon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
 

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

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

/*
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('status', 1) ;// Solo registros con status activo o certificando           
    }*/
    
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('assignment_id')
                    ->relationship('assignment', 'name', fn ($query) => $query->where('status', 1))
                    ->preload()
                    ->columnSpanFull(),

                Forms\Components\Group::make([
                    Forms\Components\DatePicker::make('send_at')
                        ->readOnly()
                        ->label('Finalizado')
                        ->required()
                        ->default(Carbon::now()),
                    Forms\Components\DatePicker::make('certificated_at')
                        ->label('Certificado')
                        ->readOnly(),
                    Forms\Components\FileUpload::make('photos')
                        ->label('Fotos')
                        ->multiple()
                        ->directory('controlTareas')
                        ->columnSpanFull(),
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
                        })
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('lat')
                        ->numeric()
                        ->readOnly(),
                    Forms\Components\TextInput::make('lng')
                        ->numeric()
                        ->readOnly(),
                    Forms\Components\TextInput::make('user_id')
                        ->label('Ususario')
                        ->columnSpanFull()
                        ->readOnly()
                        ->default('')
                        ->readonly(),
                    
                    Forms\Components\Textarea::make('user_comments')
                        ->columnSpanFull()
                        ->readOnly()
                        ->label('Comentarios de Usuario')
                        ->readonly(),
                ])
                ->columns(2)
                ->columnSpanFull(),
                
                Forms\Components\Group::make([

                    Forms\Components\TextInput::make('auditor_id')
                        ->label('Auditor')
                        ->default('')
                        ->readonly(),
                    Forms\Components\Textarea::make('auditor_comments')
                        ->label('Comentarios del Auditor'),
                
                
                ])
                ->columns(2)
                ->columnSpanFull(),

            Forms\Components\ToggleButtons::make('status')
                ->label('Estatus')
                //->hidden($record->status < 1)
                ->options([
                    1 => 'Entregar',
                    2 => 'Esperar',
                    3 => 'Aprobar',
                    4 => 'Rechazar',
                    5 => 'Modificar',
                    'nothing' => ' ',
                    0 => 'Anular'
                ])
                ->colors([
                    1 => 'success',
                    2 => 'info',
                    3 => 'success',
                    4 => 'danger',
                    5 => 'warning',
                    0 => 'gray'
                ])
                ->disableOptionWhen(fn (string $value): bool => $value === 'nothing')
                ->reactive()
                ->afterStateUpdated(Function(Set $set) {
                        $set('send_at', Carbon::now()->toDateString());
                        $set('certificated_at', Carbon::now()->toDateString());
                    }
                 )
                ->helperText(function ($component) {
                    return match (intval($component->getState())) {
                        0 => '⚠️ Esta tarea será borrada de la lista, y ya no podrá visualizarse',
                        1 => 'Con esta opción la tarea será finalizada',
                        2 => 'Puedes usar esta opción para esperar a obtener mas datos antes de certificar',
                        3 => 'La tarea fue realizada correctamente',
                        4 => 'La tarea no cumple los estándares para su aprobación',
                        5 => 'Se requiere modificaciones para cumplir los estándares de aprobación',
                    };
                })
                ->grouped(),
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
