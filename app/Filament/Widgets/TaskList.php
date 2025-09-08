<?php

namespace App\Filament\Widgets;

use App\Filament\Services\CertificationFormSchema;
use App\Models\Assignment;
use App\Models\Task;
use App\Models\Team;
use Carbon\Carbon;
use Filament\Forms\Components\Builder;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Support\Facades\Auth;

class TaskList extends BaseWidget
{
        protected static ?string $heading = 'Tareas para certificar'; // Cambia el encabezado aquí

        public function table(Table $table): Table
        {
 
            $tasks = Task::where('status',2);//)->orderBy('expired_at');

            return $table
                ->query($tasks) // Usamos los resultados de la consulta
                ->defaultPaginationPageOption(5)
                ->columns([
                    Tables\Columns\TextColumn::make('assignment_id')
                    ->label('Tarea')
                    ->getStateUsing(function ($record) {
                        $assignment = Assignment::find($record->assignment_id);
                        return $assignment-> name; // Devuelve el nombre de la asignacion
                    })
                    ->wrap(),
                    Tables\Columns\TextColumn::make('closed_at')
                    ->label('Terminada')

                ])
                ->actions([
                    Tables\Actions\Action::make('ver_certificacion')
                        ->label('Certificar')
                        ->icon( 'heroicon-o-document-text')
                        ->modalHeading('Certificación') // Título del modal
                        ->form(fn ($record): array => CertificationFormSchema::get($record))
                        ->action(function (array $data, $record) {
                            CertificationFormSchema::manage($record , $data);
                            if($record->status != 1) $record->update(['status' => $data['audit']]);
                        }),
                ]);
        }
}
