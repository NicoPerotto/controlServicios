<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Space;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\Request;

class MapController extends Controller
{
    /**
     * Muestra el mapa con todas las entidades.
     *
     * @return \Illuminate\View\View|\Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        //$query = Space::query();
        $query = Service::where('status',1);
        /*
        if ($request->has('search') && $request->input('search') != '') {
            $searchTerm = $request->input('search');
            $query->where(function ($q) use ($searchTerm) {
                $q->where('name', 'like', "%{$searchTerm}%")
                    ->orWhere('detail', 'like', "%{$searchTerm}%")
                    ->orWhereHas('spaceCategory', function ($sq) use ($searchTerm) {
                        $sq->where('name', 'like', "%{$searchTerm}%");
                    })
                    ->orWhereHas('services.assignments', function ($saq) use ($searchTerm) {
                        $saq->where('name', 'like', "%{$searchTerm}%");
                    })
                    ->orWhereHas('services.serviceType', function ($stq) use ($searchTerm) {
                        $stq->where('name', 'like', "%{$searchTerm}%");
                    })
                    ->orWhereHas('services.assignments.team', function ($tq) use ($searchTerm) {
                        $tq->where('name', 'like', "%{$searchTerm}%");
                    })
                    ->orWhereHas('services.assignments.team.teamType', function ($ttq) use ($searchTerm) {
                        $ttq->where('name', 'like', "%{$searchTerm}%");
                    });
            });
        }*/ 

        $allService = $query->with([
            'serviceType:id,name,slug',
            'space',
            'space.spaceCategory:id,name',
            //'tasks',
            'assignments',
            /*
            
            'spaceCategory:id,name',
            //'services:id,space_id,description,service_type_id', // Cambiado 'name' a 'description' si es el campo correcto
            'serviceType:id,name',
            'assignments:id,service_id,name,team_id',
            'services.assignments.team:id,name,team_type_id',
            'services.assignments.team.teamType:id,name',*/
        ])->get();
        /*->get([
            'id', 
            'detail', 
            'location', 
            'lat', 
            'lng',
            'space_category_id'
        ]);*/
       // dd($allService->get()->toArray());
        $transformedToSpaces = $allService->map(function ($service) {
            $assignments = $service->assignments->map(function ($assignment) { // Usar flatMap directamente aquí
                $task = $assignment->task->where('status', 1)->first();
                $duration = Carbon::parse($task->started_at)->diffInSeconds($task->expired_at);
                $toEnd  = Carbon::parse(now())->diffInSeconds($task->expired_at);
                $taskState =  ($toEnd < 0) ? 'vencido' : ((($toEnd / $duration) > 0.2) ? 'vigente' : 'por_vencer');
                                
                return [
                    'name' => $assignment->name,
                    'teamName' => $assignment->team->name ?? false,
                    'teamType' => $assignment->team->teamType->name ?? false,
                    'lastTaskAssigned' =>  $task->started_at,
                    'lastTaskExpired' =>  $task->expired_at,
                    'lastTaskState' => $taskState ,
                ];
            });

            return[
                'id' => $service->space->id,
                'detail' => $service->space->detail,
                'location' => $service->space->location,
                'latitude' => $service->space->lat,
                'longitude' => $service->space->lng,
                'spaceCategory' =>  $service->space->spaceCategory->name,
                'serviceType' => $service->serviceType->name,
                'serviceTypeSlug' => $service->serviceType->slug,
                'serviceAssignment' => $assignments->first(),
            ];
        })->toArray();
        
       // dd($transformedToSpaces);

        if ($request->ajax()) {
            return response()->json($transformedToSpaces);
        }
        return view('maps.map', ['entities' => $transformedToSpaces]);
    }

    /**
     * Ruta de depuración para inspeccionar los datos de la base de datos.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function debug()
    {
        // Contenido del método debug si es necesario.
    } 
}