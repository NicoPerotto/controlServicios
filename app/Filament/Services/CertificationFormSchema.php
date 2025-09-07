<?php

namespace App\Filament\Services;

use App\Models\Certification;
use App\Models\Assignment;
use App\Models\User;
use Illuminate\Support\HtmlString;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Group;
use Carbon\Carbon;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\TimePicker;
use Illuminate\Support\Facades\Auth;




class CertificationFormSchema
{
    public static function manage($record , $data):void
    {
        
        $certification = Certification::where('task_id', $record->id)->first();
        if (!$certification) {
           // dd($record->id);
            $certification = Certification::create([
                'task_id' =>  $record->id,
                'photos' => empty($data['photos'])? null: json_encode($data['photos']),
                'supervisor_comments' => $data['supervisor_comments'],
                'auditor_comments' => $data['auditor_comments'],
            ]);
        } else {
            // Si la certificación existe, actualízala
            $certification->update([
                'photos' => $data['photos'] ?? $certification->photos,
                'supervisor_comments' => $data['supervisor_comments'] ?? $certification->supervisor_comments,
                'auditor_comments' => $data['auditor_comments'] ?? $certification->auditor_comments,
            ]);
        }
        if(isset($data['audit']) && $record['status'] != $data['audit']) $certification->update(['auditor_id' => Auth::id()]); 
    }

    public static function get($record): array
    {
        $certification = Certification::where('task_id', $record->id)->first();
        $assignment = Assignment::find($record->assignment_id);


        return [
            Textarea::make('name')
            ->label('Tarea')
            ->default($assignment->name)
            ->readonly(),
            Group::make([
                DatePicker::make('started_at')
                ->label('Inicio')
                ->default($record->started_at)
                ->readonly(),
                DatePicker::make('closed_at')
                ->label('Finalizado')
                ->default($record->closed_at?$record->closed_at:now())
                ->readonly(),
                DatePicker::make('expired_at')
                ->label('Limite')
                ->default($record->expired_at)
                ->readonly(),
                TextInput::make('to_expire')
                ->label('Remanente')
                ->default( $record-> to_expire? $record-> to_expire : (int)(now()->diffInDays(Carbon::parse($record->expired_at)))) 
                ->readonly(),
            ])
            ->columns(4),
        //----------------------Certificado-------------------------//
            
        Placeholder::make('documentation')
        ->content(function () use ($certification) {
            // Si la certificación y las fotos existen
            $imagesHtml = '';
            if ($certification && $certification->photos) {
                $imageUrls = json_decode($certification->photos, true);
                $imageMetadata =  json_decode($certification->metadata, true);
                if ($imageUrls) {
                    // Inicia el contenedor con estilo CSS básico para organizar las imágenes en filas
                    $imagesHtml = '<div style="display: flex; flex-wrap: wrap; gap: 10px;">';
                    // Crea el HTML con las imágenes
                    foreach ($imageUrls as $key => $url) {
                        // Usamos asset() para obtener la URL completa
                        $baseURL = config('filesystems.disks.' . config('filesystems.default') . '.url');

                        
                        $imageUrl = asset( $baseURL . $url);
        
                        // Intentar leer los datos EXIF de la imagen
                       // dump($imageMetadata[$key]);
                        $metadata = null;

                        $metadataHtml = '<p>Sin metadata disponible</p>';
                            $date = $imageMetadata[$key]['date'] ?? 'Fecha no disponible';
                            $camera = $imageMetadata[$key]['camera'] ?? 'Cámara no especificada';
                            $gpsLat = $imageMetadata[$key]['gps_lat'] ?? 'N/D';
                            $gpsLon = $imageMetadata[$key]['gps_lon'] ?? 'N/D';
                            $metadataHtml = "<p>Fecha: {$date}</p><p>Cámara: {$camera}</p><p>Lat:{$gpsLat} - Lon:{$gpsLon}";
                       
    
                        // Agregamos una "columna" para cada imagen (3 imágenes por fila)
                        $imagesHtml .= "<div style='flex: 1 1 calc(33.33% - 10px); text-align: center;'>
                                            <a href='{$imageUrl}' target='_blank'>
                                                <img src='{$imageUrl}' alt='Imagen' style='width: 100%; height: auto; object-fit: cover;' />
                                            </a>
                                            <div style='margin-top: 5px;'>{$metadataHtml}</div>
                                        </div>";
                    }
    
                    // Cierra el contenedor de las imágenes
                    $imagesHtml .= '</div>';
                }
            }
            // Devuelve el HTML generado
            return new HtmlString($imagesHtml);
        }),

           Group::make([
               TextInput::make('supervisor_id')
                    ->label('Supervisor')
                    //Este Defaul solo debe estar en el panel de Usuario
                    ->default(fn() => User::where('id', $certification->supervisor_id ?? Auth::id())->first()?->name ?? 'not_user')
                    ->readonly(),
                
               Textarea::make('supervisor_comments')
                    ->label('Comentarios del Supervisor')
                    ->default($certification ? $certification->supervisor_comments :null) // Si existe
                    ->readonly(),
            ])->columns(2),
            
           Placeholder::make('separator2')
                ->label('')
                ->content( new HtmlString('<hr class="my-4 border-gray-300">')),
                
           Group::make([
               TextInput::make('auditor_id')
                    ->label('Auditor')
                    //Este Defaul solo debe estar en el panel de Administrador
                    ->default(fn() => User::where('id', $certification->auditor_id ?? Auth::id())->first()?->name ?? 'not_user')
                    ->readonly(),
               Textarea::make('auditor_comments')
                    ->label('Comentarios del Auditor')
                    ->default($certification ? $certification->auditor_comments :null)
                    ->readonly($record->status == 1),
            ])->columns(2),

               ToggleButtons::make('audit')
                ->label('Estatus')
                //->hidden($record->status < 1)
                ->options([
                    2 => 'Esperar',
                    3 => 'Aprobar',
                    4 => 'Rechazar',
                    'nothing' => ' ',
                    0 => 'Anular'
                ])
                ->colors([
                    2 => 'info',
                    3 => 'success',
                    4 => 'danger',
                    0 => 'gray'
                ])
                ->disableOptionWhen(fn (string $value): bool => $value === 'nothing')
                ->reactive()
                ->helperText(function (Component $component) {
                    return match (intval($component->getState())) {
                        0 => '⚠️ Esta tarea será borrada de la lista, y ya no podrá visualizarse',
                        1 => 'No debería estar viendo esto',
                        2 => 'Puedes usar esta opción para esperar a obtener mas datos antes de certificar',
                        3 => 'La tarea fue realizada correctamente',
                        4 => 'La tarea no cumple los estándares para su aprobación',
                    };
                })
                ->grouped()
                ->default($record->status)
                ->visible($record->status != 1),
        ];
    }
}