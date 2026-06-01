<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RouteRequest;
use App\Http\Resources\RouteResource;
use App\Models\Route;
use App\Services\GoogleMapsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RouteController extends Controller
{
    public function __construct(private GoogleMapsService $mapsService) {}

    public function calculate(RouteRequest $request): JsonResponse
    {
        try {
            DB::beginTransaction();

            $routeData = $this->mapsService->getOptimalRoute(
                $request->input('origin'),
                $request->input('destination')
            );

            $route = Route::create([
                'origin_address'         => $routeData['origin_address'],
                'origin_lat'             => $routeData['origin_lat'],
                'origin_lng'             => $routeData['origin_lng'],
                'destination_address'    => $routeData['destination_address'],
                'destination_lat'        => $routeData['destination_lat'],
                'destination_lng'        => $routeData['destination_lng'],
                'total_distance_km'      => $routeData['total_distance_km'],
                'total_duration_minutes' => $routeData['total_duration_minutes'],
                'status'                 => 'calculated',
            ]);

            $route->segments()->createMany($routeData['segments']);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Ruta calculada correctamente',
                'data'    => new RouteResource($route->load('segments')),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('RouteController@calculate: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function index(): JsonResponse
    {
        $routes = Route::with('segments')
            ->latest()
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data'    => RouteResource::collection($routes),
            'meta'    => [
                'total'        => $routes->total(),
                'current_page' => $routes->currentPage(),
                'last_page'    => $routes->lastPage(),
            ],
        ]);
    }

    public function show(Route $route): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data'    => new RouteResource($route->load('segments')),
        ]);
    }

    public function destroy(Route $route): JsonResponse
    {
        $route->delete();

        return response()->json([
            'success' => true,
            'message' => 'Ruta eliminada correctamente',
        ]);
    }
}