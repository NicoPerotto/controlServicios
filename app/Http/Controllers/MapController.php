<?php

namespace App\Http\Controllers;

use App\Models\Space;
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
        $query = Space::query();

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
        }

        $allSpaces = $query->with([
            'spaceCategory:id,name',
            'services:id,space_id,description,service_type_id', // Cambiado 'name' a 'description' si es el campo correcto
            'services.serviceType:id,name',
            'services.assignments:id,service_id,name,team_id',
            'services.assignments.team:id,name,team_type_id',
            'services.assignments.team.teamType:id,name',
        ])->get([
            'id', 
            'detail', 
            'location', 
            'lat', 
            'lng',
            'space_category_id'
        ]);
        
        $transformedSpaces = $allSpaces->map(function ($space) {
            $serviceAssignments = $space->services->flatMap(function ($service) { // Usar flatMap directamente aquí
                if ($service->assignments->isEmpty()) {
                    // Si un servicio no tiene asignaciones, devuelve un array con un único objeto
                    return [[
                        'name' => $service->description,
                        'serviceType' => $service->serviceType->name ?? null,
                        'teamName' => false,
                        'teamType' => false,
                    ]];
                } else {
                    // Si el servicio tiene asignaciones, mapea cada asignación a un objeto
                    return $service->assignments->map(function ($assignment) use ($service) {
                        return [
                            'name' => $assignment->name,
                            'serviceType' => $service->serviceType->name ?? null,
                            'teamName' => $assignment->team->name ?? false,
                            'teamType' => $assignment->team->teamType->name ?? false,
                        ];
                    });
                }
            })->toArray();

            return [
                'id' => $space->id,
                'detail' => $space->detail,
                'location' => $space->location,
                'latitude' => $space->lat,
                'longitude' => $space->lng,
                'spaceCategory' => $space->spaceCategory->name ?? null,
                'serviceAssignment' => $serviceAssignments,
            ];
        })->toArray(); 
        
        if ($request->ajax()) {
            return response()->json($transformedSpaces);
        }

        return view('maps.map', ['entities' => $transformedSpaces]);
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