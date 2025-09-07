<?php

namespace App\Filament\User\Services;

use App\Models\Certification;
use App\Models\Assignment;
use App\Models\MaintenanceFrequency;
use App\Models\User;
use Illuminate\Support\HtmlString;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Group;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Nette\Utils\Html;

class UserCertificationFormSchema
{
    public static function getLittle($record): array
    {
        $certification = Certification::where('task_id', $record->id)->first();
        $assignment = Assignment::find($record->assignment_id);
        $photo = [];
        $meta = [];
        if(isset($certification)){
            $metadata = json_decode($certification->metadata);

            if (isset($certification->photos)) {

                foreach (json_decode($certification->photos) as $key => $value) {
                    $photo[$value] = $value;  // Asigna tanto la clave como el valor como la ruta
                    $meta[$value] =  $metadata[$key]??[];
                }
            }
            //dump($photo);
           // dump($meta);
        }

        return [
            Hidden::make('photosDirectory')
            ->default($photo),
            Hidden::make('metadata')
            ->default($meta),


            Textarea::make('name')
                ->label('Tarea')
                ->default($assignment->name)
                ->readonly(),

            FileUpload::make('photos')
                ->label('Fotos')
                ->multiple()
                ->visible($record->status == 1)
                ->directory('sgsp')
                ->preserveFilenames()
                ->default($certification ? json_decode($certification->photos) : null)
                ->afterStateUpdated(fn($component,Get $get, Set $set) => self::moveFile2($component,$get,$set))
                ->helperText( self::enhacedMetadata($meta)),
            Textarea::make('supervisor_comments')
                ->label('Comentarios del Supervisor')
                ->default($certification ? $certification->supervisor_comments : null)
                ->readonly($record->status != 1),

            Checkbox::make('send')
                ->label('Cerrar certificado')
                ->default(true) 
                ->reactive()
                ->helperText(function (callable $get) {
                    return $get('send')
                        ? new HtmlString('<span class="font-bold text-lg">⚠️ Al cerrar la declaración y apretar enviar, la tarea será finalizada.</span>')
                        : null;
                })
                ->visible($record->status == 1),
        ];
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
                    ->readonly($record->status != 1),
            ])->columns(2),
            
                Placeholder::make('separator2')
                    ->label('')
                    ->content( new HtmlString('<hr class="my-4 border-gray-300">')),
                
                Group::make([
                    TextInput::make('auditor_id')
                        ->label('Auditor')
                        //Este Defaul solo debe estar en el panel de Administrador
                        ->default(fn() => $certification->auditor_id ? User::where('id', Auth::id())->first()?->name : null)
                        ->readonly(),
                    Textarea::make('auditor_comments')
                        ->label('Comentarios del Auditor')
                        ->default($certification ? $certification->auditor_comments :null)
                        ->readonly(),
                ])->columns(2),

                   Placeholder::make('audit')
                    ->label('')
                    ->content( function () use ($record) {
                        $msj = [
                            1 => 'Activo',
                            2 => 'Certificando',
                            3 => 'Aprobado',
                            4 => 'Rechazado'
                        ][$record->status];

                        $color = [
                            1 => 'darkblue',
                            2 => 'goldenrod',
                            3 => 'green',
                            4 => 'crimson',
                        ][$record->status]; 
                        return new HtmlString("<span class='font-bold text-lg' style='padding:5px;border-width:1px;border-color:{$color};color:{$color}'>{$msj}</span>");
                    })
        ];
    }


    public static function handleNewTask($record): void
    {
        $assignment = Assignment::find($record->assignment_id);
        $frequency = MaintenanceFrequency::find($assignment->frequency_id);
        if ($assignment-> unassigned_at && (Carbon::parse($assignment-> unassigned_at) < now())){ 
            //asignacion vencida
            $assignment->update(['status' => 2]);
            $record->update([
                'status' => 2,
                'closed_at' => now(),
                'to_expire' => (int) now()->diffInDays(Carbon::parse($record->expired_at)),
            ]);

            $record->replicate()
            ->fill([
                'started_at' => Carbon::now()->startOfDay(),
                'expired_at' => Carbon::now()->startOfDay()->addDays( $frequency? $frequency->days_interval:7), // Ejemplo de fecha futura
                'status' => 5,
                'closed_at' => now(),
                'to_expire' =>  null,
            ])
            ->save();
            Notification::make()
            ->title('Tarea entregada')
            ->body("Se ha entregado la tarea para certificar. ¡No se ha creado una nueva tarea!")
            ->persistent() // Hace que la notificación sea persistente (no se cierre automáticamente)
            ->actions([
                \Filament\Notifications\Actions\Action::make('Aceptar')
                    ->button()
                    ->close(), // Cierra la notificación al hacer clic
            ])
            ->send();
        }else{
            $record->update([
                'status' => 2,
                'closed_at' => Carbon::now(),
                'to_expire' => (int) now()->diffInDays(Carbon::parse($record->expired_at)),
            ]);

            $record->replicate()
                ->fill([
                    'started_at' => Carbon::now()->startOfDay(),
                    'expired_at' => Carbon::now()->startOfDay()->addDays( $frequency? $frequency->days_interval:7), // Ejemplo de fecha futura
                    'status' => 1,
                    'closed_at' => null,
                    'to_expire' =>  null,
                ])
                ->save();
                $fecha =  Carbon::now()->startOfDay()->addDays( $frequency? $frequency->days_interval:7)->format('d/m/Y');
                Notification::make()
                ->title('Tarea entregada')
                ->body("Se ha entregado la tarea para certificar. Una nueva tarea se ha creado, tiene hasta $fecha para finalizarla.")
                ->persistent() // Hace que la notificación sea persistente (no se cierre automáticamente)
                ->actions([
                    \Filament\Notifications\Actions\Action::make('Aceptar')
                        ->button()
                        ->close(), // Cierra la notificación al hacer clic
                ])
                ->send();
            
        }
    

    }

    public static function moveFile(FileUpload $component):void
    {
        $state = $component->getState();
        $directory = $component->getDirectory();
        if (is_array($state)) {
            $updatedPaths = [];
            foreach ($state as $photo) {
                if ($photo instanceof TemporaryUploadedFile) {
                    // Mueve el archivo desde livewire-tmp al destino final
                    $updatedPaths[] = $photo->store($directory);
                } else {
                    // Mantén las rutas existentes que ya estaban cargadas
                    $updatedPaths[] = $photo;
                }
            }
           $component->state($updatedPaths);
        }
    }

   

    public static function moveFile2(FileUpload $component, callable $get, callable $set): void
    {
        $state = $component->getState();
        $directoryState = $get('photosDirectory');
        //$metadataState = $get('metadata');
        $metadataState = json_decode(json_encode( $get('metadata')), true);
       // dump($metadataState);
        $directory = $component->getDirectory();
        if (is_array($state)) {
            foreach ($state as $photo) {
                if ($photo instanceof TemporaryUploadedFile) {
                    if (!isset($directoryState[ $directory.'/'.$photo->getClientOriginalName()])){
                        $directoryState[ $directory.'/'.$photo->getClientOriginalName()] = $photo->store($directory);
                        $metadataState[ $directory.'/'.$photo->getClientOriginalName()] =self::metadata($photo);

                    }
                } else {
                    // Mantén las rutas existentes que ya estaban cargadas
                    $directoryState[$photo] = $photo;
                    $metadataState[$photo] = $metadataState[$photo];
                }
            }
        }
     
        // Guardar el nuevo arreglo de paths en 'photosDirectory'
        $set('photosDirectory', $directoryState);
        $set('metadata',$metadataState);
        //dump($metadataState);
       $component->helperText(self::enhacedMetadata($metadataState));

    }

    public static function metadata($photo) : array {
            $metadata = [
                'date' =>  null,
                'camera' =>  null,
                'gps_lat' =>  null,
                'gps_lon' =>  null,
            ];

            $tempFilePath = tempnam(sys_get_temp_dir(), 'image');
            file_put_contents($tempFilePath, $photo->get());

            // Leer los datos EXIF de la imagen
            $exifData = @exif_read_data($tempFilePath);
            unlink($tempFilePath);
        //dump($exifData);
        if ($exifData) {
            $metadata = [
                'date' => $exifData['DateTime'] ?? null,
                'camera' => $exifData['Model'] ?? null,
                'gps_lat' => $exifData['GPS']['GPSLatitude'] ?? null,
                'gps_lon' => $exifData['GPS']['GPSLongitude'] ?? null,
            ];
        }
        return  $metadata;
        
    }

    public static function enhacedMetadata($metadata) : Htmlable {
        // Verifica que haya datos y decodifica el JSON
        if ($metadata != []) {
            $photosData = json_decode(json_encode($metadata), true);

            // Inicia el HTML para helperText
            $html = '<ul style="list-style-type: none; padding: 0;">';

            // Recorre cada imagen y genera el HTML
            foreach ($photosData as $path => $metadata) {
                // Extrae el nombre del archivo
                $fileName = basename($path);

                // Construye el HTML
                $html .= "<li style='margin-bottom: 10px;'>
                            <strong>{$fileName}:</strong>
                            <ul style='margin-left: 15px;'>
                                <li>- date: {$metadata['date']}</li>
                                <li>- camera: {$metadata['camera']}</li>
                                <li>- gps_lat: {$metadata['gps_lat']}</li>
                                <li>- gps_lon: {$metadata['gps_lon']}</li>
                            </ul>
                            </li>";
            }

            // Cierra el ul principal
            $html .= '</ul>';

            return new HtmlString($html);
        }else{
            return new HtmlString('');
        }
       
    }
        


   public static function updateDirectory(array $data): array
    {
        $endPath = [];
        $endMeta = [];
        foreach ( $data['photosDirectory'] as $key => $value){
            if(in_array($key, $data['photos'])) {
                $endPath[] = $value;
                $endMeta[] = $data['metadata'][$key];
            }
        }
        $data['photos'] = $endPath;
        $data['metadata'] = $endMeta;
        return $data;
    }

    public static function updateMetadata(array $data): array
    {
        $endPath = [];
        foreach ( $data['metadata'] as $key => $value){
            if(in_array($key, $data['photos'])) $endPath[] = $value;
        }
        $data['metadata'] = $endPath;
        return $data;
    }

    public static function manage($record , $data):void
    {
        $data = self::updateDirectory($data);
        //$data = self::updateMetadata($data);
        
        $certification = Certification::where('task_id', $record->id)->first();
        if (!$certification) {
            $certification = Certification::create([
                'task_id' =>  $record->id,
                'photos' => empty($data['photos'])? null: json_encode($data['photos']),
                'metadata' => empty($data['metadata'])? null: json_encode($data['metadata']),
                'supervisor_comments' => $data['supervisor_comments'],
            ]);
        } else {
            // Si la certificación existe, actualízala
            $certification->update([
                'photos' => $data['photos'] ?? $certification->photos,
                'metadata' => $data['metadata'] ?? $certification->metadata,
                'supervisor_comments' => $data['supervisor_comments'] ?? $certification->supervisor_comments,
            ]);
        }



        if(isset($data['send']) && $data['send'])  $certification->update(['supervisor_id' => Auth::id()]);
    }

}
