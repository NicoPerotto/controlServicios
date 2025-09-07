<?php

namespace App\Filament\User\Widgets;

use App\Filament\User\Services\Helpers;
use App\Models\Assignment;

use App\Models\Task;
use Carbon\Carbon;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Auth;

use App\Filament\User\Services\UserCertificationFormSchema as CertificationFormSchema;
use Filament\Forms\Components\Actions\Action;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class UserTaskList extends BaseWidget
{
        protected static ?string $heading = 'Tareas pendientes'; // Cambia el encabezado aquí
        protected static ?int $sort = 3; // Define el orden del widget


        public function table(Table $table): Table
        {

            // Obtener IDs de equipos del usuario autenticado

                $teamIds = Auth::user()->teams->pluck('id')->toArray();
                $assignmentIds =  Assignment::whereIn('team_id',  $teamIds)->pluck('id')->toArray();;
                $tasks = Task::whereIn('assignment_id', $assignmentIds)->where('status',1)->where('started_at','<',now())->orderBy('expired_at');

    
            // Consulta para obtener todos los equipos relacionados a esos IDs
            return $table
                ->query($tasks) // Usamos los resultados de la consulta
                ->defaultPaginationPageOption(5)
                ->columns([
                    Tables\Columns\TextColumn::make('to_expire')
                    ->label('Vence')
                    ->getStateUsing(function ($record) {
                        $to_expire =  $record-> to_expire? $record-> to_expire : (int)(now()->diffInDays(Carbon::parse($record->expired_at))); 
                        if ($to_expire > 0) {
                            return $to_expire . ' días';
                        }else{
                            return 'Vencido';
                        }
                        
                    })
                    ->color(function ($record) {
                        $to_expire =  $record-> to_expire? $record-> to_expire : (int)(now()->diffInDays(Carbon::parse($record->expired_at))); 
                        if ($to_expire > 0) {
                            return 'success';
                        }else{
                            return 'danger';
                        }
                        
                    })
                    ->sortable(),
                    Tables\Columns\TextColumn::make('assignment.service.description')
                    ->label('Tarea')
                    ->wrap(),

                ])
                ->actions([
                    Tables\Actions\Action::make('ver_certificacion')
                        ->label(Helpers::isMobile()?'Certificar':'Nueva Certificación')
                        ->icon('heroicon-o-plus')
                        ->modalHeading('Certificación') // Título del modal
                        ->form(fn ($record): array => CertificationFormSchema::getLittle($record))
                        ->action(function (array $data, $record) {
                            CertificationFormSchema::manage($record , $data);
                            if($record->status == 1 && $data['send'])CertificationFormSchema::handleNewTask($record);
                        })
                        ->closeModalByClickingAway(false)
                        ->hidden(fn($record)=>Carbon::parse($record->started_at) > now()),
                    ]);
        }
}
