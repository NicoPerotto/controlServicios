<?php

namespace App\Filament\Services;

use App\Models\Certification;
use App\Models\Assignment;
use App\Models\MaintenanceFrequency;
use App\Models\Service;
use App\Models\Task;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\HtmlString;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Group;
use Carbon\Carbon;
use Closure;
use Faker\Provider\ar_EG\Text;
use Filament\Forms\Components\Actions\Action;
use Filament\Forms\Components\Actions;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Set;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Exists;
use PhpParser\Node\Expr\Assign;

use function Laravel\Prompts\text;
use function PHPUnit\Framework\isNull;

class AssignmentFormSchema
{
    public static function manage($record , $data): Assignment
    {
    
        $assignment = Assignment::create([
            'service_id' => $data['service_id'],
            'team_id' => $record->id,
            'frequency_id' => $data['frequency_id'],
            'name' => $data['name'],
            'assigned_at' =>now(),
            'unassigned_at' => null,
            'status' =>1,
        ]);

        return $assignment;

     }
     public static function taskCreate(Assignment $assignment): void
     {
         $frequency = MaintenanceFrequency::find($assignment->frequency_id);
     
         Task::create([
             'assignment_id' => $assignment->id, // Vincula la tarea al Assignment
             'started_at' => $assignment->assigned_at, // Usa la fecha de asignación
             'expired_at' => Carbon::parse($assignment->assigned_at)->addDays($frequency ? $frequency->days_interval : 7), // Calcula la fecha de expiración
             'status' => 1, // Estado inicial de la tarea
         ]);
     }

     public static function taskStatusChange(Assignment $assignment): void
     {
         if ($assignment->status == 1) {
             // Si el Assignment está en estado 1, cambia cualquier tarea con estado 5 a 1, Quita la pausa
             $frequency = MaintenanceFrequency::find($assignment->frequency_id);

             Task::where('assignment_id', $assignment->id)
                 ->where('status', 5)
                 ->get()
                 ->each(function ($task) use ($frequency) {
                     // Calculamos los días en pausa
                     $daysPaused = $task->closed_at ? Carbon::parse($task->started_at)->diffInDays($task->closed_at) : 0;
                    //dd($daysPaused);
                     // Restamos los días pausados
                     $newStartedAt = now()->subDays($daysPaused);
                     $newExpiredAt = $newStartedAt->copy()->addDays($frequency ? $frequency->days_interval : 7);
             
                     // Actualizamos la tarea
                     $task->update([
                         'status' => 1,
                         'started_at' => $newStartedAt,
                         'expired_at' => $newExpiredAt,
                         'closed_at' => null, // Se borra la pausa
                     ]);
                 });             
     
         } elseif ($assignment->status == 2) {
             // Si el Assignment está en estado 2, cambia las tareas con estado 1 a 5, Coloca una pausa
             Task::where('assignment_id', $assignment->id)
                 ->where('status', 1)
                 ->update([
                    'status' => 5,
                    'closed_at' => now()
                ]);
     
         } elseif ($assignment->status == 3) {
             // Si el Assignment está en estado 3, cambia las tareas con estado 1 o 5 a 6
             Task::where('assignment_id', $assignment->id)
                 ->whereIn('status', [1, 5])
                 ->update(['status' => 6]);
         }
     }
     

    public static function get($record): array
    {


        return [
            # Select para equipo padre
            Select::make('team_id')
            ->label('Organizacion')
            ->disabled(fn (callable $get,$record) => $get('id') !== null ||  $record) // Desactivar campo si es vista edicion
            ->options(Team::where('status',1)->whereNull('team_id')->pluck('name', 'id')) // Solo equipos de nivel padre
            ->reactive() 
            ->default($record->id??$record->id??null)
            ->afterStateUpdated(function ($state, callable $get, callable $set) {
               // $set('child_id', null); // Limpiar la selección de equipo hijo cuando cambia el padre
                static::generateNameSlug($get, $set);
            })
            ->searchable()
            ->required(), 

           Select::make('service_id')
            ->label('Servicio')
            // ->relationship('service', 'description')
            ->options(function (callable $get) {
                return Service::whereDoesntHave('assignments', function ($query) {
                        $query->where('status', 1); // Filtra los servicios que no tienen asignaciones activas
                    })
                    ->orWhere('id', $get('service_id')) // Incluye el servicio actual si está en edición
                    ->pluck('description', 'id');
            })
            ->disabled(fn (callable $get) => $get('id') !== null) // Desactivar campo si es vista edicion
            ->reactive() 
            //Validacion: Comprobar que no existan asignaciones activas para el mismo servicio
            ->rule(static function ($get,$component): Closure {
                return static function (string $attribute, $value, Closure $fail) use ($get, $component) {
                    $existingAsignament = Assignment::where('service_id', $get('service_id'))
                        ->where('status', 1)
                        ->first();

                    if ($existingAsignament && $existingAsignament->getKey() !== $component->getRecord()?->getKey()) {
                        $fail("Existe una asignación activa para " . $existingAsignament->service->description);
                    }
                };
            })
            ->afterStateUpdated(function ($state, callable $get, callable $set) {
                static::generateNameSlug($get, $set);
            })
            ->searchable()
            ->required()
            ,

       Select::make('frequency_id')
            ->label('Frecuencia de Mantenimiento')
            ->options(MaintenanceFrequency::all()->pluck('title', 'id'))
            ->reactive() // Hace que el campo sea reactivo
            ->afterStateUpdated(function ($state, callable $get, callable $set) {
                static::generateNameSlug($get, $set);
            })
            ->required(),


        Section::make('Rango de tiempo')
            ->schema([
                DatePicker::make('assigned_at')
                ->label('')
                ->default(Carbon::now()) // Establece la fecha actual como valor predeterminado
                ->minDate(fn($record)=> $record?0:Carbon::now()->startOfDay())
                ->readOnly(fn($record)=> $record? true : false)
                ->required()
                ->prefix('Desde: '),

                DatePicker::make('unassigned_at')
                ->label('')
                ->reactive()
                ->nullable()
                ->minDate(Carbon::now()->addDays(1))
                ->prefix('Hasta: '),

                Actions::make([
                    Action::make('null')
                    ->label('Permanente')
                        ->action(function (Set $set) {
                            $set('unassigned_at', null);
                        })
                ])
            ])
            ->columns(3),
            //->disabled($record->status && $record->status == 3),
        ToggleButtons::make('status')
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
    
        Textarea::make('name')
            ->label('Descripción de la Asignación')
            ->columnSpanFull()
            ->readonly(),


        ];
    }

    public static function generateNameSlug(callable $get, callable $set)
    {
        // Obtener los valores de cada campo individualmente
        $serviceId = $get('service_id');
        $frequencyId = $get('frequency_id');
        //$teamId = $get('child_id') ?? $get('parent_id');
        $teamId =  $get('team_id');
        // Obtener los textos correspondientes para cada valor seleccionado
        $service = Service::find($serviceId)?->description ?? '';
        $frequency = MaintenanceFrequency::find($frequencyId)?->title ?? '';
        $team = Team::find($teamId)?->name ?? '';

        // Generar la descripción
        $name = "{$service} {$frequency} días por {$team}.";

        // Actualizar el campo de descripción con el valor generado
        $set('name', $name);
    }
}