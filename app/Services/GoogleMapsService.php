<?php

namespace App\Services;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class GoogleMapsService
{
    private Client $client;
    private string $apiKey;

    private const ROUTES_URL   = 'https://routes.googleapis.com/directions/v2:computeRoutes';
    private const GEOCODE_URL  = 'https://maps.googleapis.com/maps/api/geocode/json';

    public function __construct()
    {
        $this->client = new Client(['timeout' => 10]);
        $this->apiKey = config('services.google_maps.key');
    }

    // public function getOptimalRoute(string $origin, string $destination): array
    // {
    //     try {
    //         $response = $this->client->post(self::ROUTES_URL, [
    //             'headers' => [
    //                 'Content-Type'     => 'application/json',
    //                 'X-Goog-Api-Key'   => $this->apiKey,
    //                 'X-Goog-FieldMask' => 'routes.duration,routes.distanceMeters,routes.legs,routes.legs.steps,routes.legs.startLocation,routes.legs.endLocation',
    //             ],
    //             'json' => [
    //                 'origin'      => $this->buildLocation($origin),
    //                 'destination' => $this->buildLocation($destination),
    //                 'travelMode'               => 'DRIVE',
    //                 'routingPreference'        => 'TRAFFIC_AWARE',
    //                 'computeAlternativeRoutes' => false,
    //                 'languageCode'             => 'es',
    //                 'units'                    => 'METRIC',
    //             ],
    //         ]);

    //         $data = json_decode($response->getBody()->getContents(), true);

    //         if (empty($data['routes'])) {
    //             $errorMsg = $data['error']['message'] ?? 'No se encontraron rutas';
    //             throw new \Exception($errorMsg);
    //         }

    //         return $this->parseRouteData($data, $origin, $destination);

    //     } catch (GuzzleException $e) {
    //         Log::error('GoogleMapsService error: ' . $e->getMessage());
    //         throw new \Exception('Error al conectar con Routes API: ' . $e->getMessage());
    //     }
    // }

    public function getOptimalRoute(string $origin, string $destination): array
{
    $payload = [
        'origin'                   => $this->buildLocation($origin),
        'destination'              => $this->buildLocation($destination),
        'travelMode'               => 'DRIVE',
        'routingPreference'        => 'TRAFFIC_AWARE',
        'computeAlternativeRoutes' => false,
        'languageCode'             => 'es',
        'units'                    => 'METRIC',
    ];

    $response = Http::withHeaders([
        'X-Goog-Api-Key'   => config('services.google_maps.key'),
        'X-Goog-FieldMask' => 'routes.duration,routes.distanceMeters,routes.legs,routes.legs.steps,routes.legs.startLocation,routes.legs.endLocation',
    ])->post(self::ROUTES_URL, $payload);

    Log::info('Routes API status: ' . $response->status());
    Log::info('Routes API body: '   . $response->body());

    if ($response->failed()) {
        throw new \Exception('Routes API error: ' . $response->body());
    }

    $data = $response->json();

    if (empty($data['routes'])) {
        throw new \Exception($data['error']['message'] ?? 'No se encontraron rutas');
    }

    return $this->parseRouteData($data, $origin, $destination);
}

// Detecta si es coordenadas o texto y arma el objeto correcto para Routes API
private function buildLocation(string $input): array
{
    $trimmed = trim($input);

    if (preg_match('/^(-?\d+(\.\d+)?),\s*(-?\d+(\.\d+)?)$/', $trimmed, $matches)) {
        // Es coordenada: "4.711,-74.0721"
        return [
            'location' => [
                'latLng' => [
                    'latitude'  => (float) $matches[1],
                    'longitude' => (float) $matches[3],
                ],
            ],
        ];
    }

    // Es texto: "Bogotá, Colombia" — Routes API lo resuelve solo
    return [
        'address' => $trimmed,
    ];
}

    public function geocodeAddress(string $address): array
    {
        try {
            $response = $this->client->get(self::GEOCODE_URL, [
                'query' => [
                    'address'  => $address,
                    'language' => 'es',
                    'key'      => $this->apiKey,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if ($data['status'] !== 'OK' || empty($data['results'])) {
                throw new \Exception('No se pudo geocodificar: ' . $address);
            }

            $location = $data['results'][0]['geometry']['location'];

            return [
                'lat'     => $location['lat'],
                'lng'     => $location['lng'],
                'address' => $data['results'][0]['formatted_address'],
            ];

        } catch (GuzzleException $e) {
            Log::error('GoogleMapsService geocode error: ' . $e->getMessage());
            throw new \Exception('Error al geocodificar la dirección');
        }
    }

    // Si el input ya es "lat,lng" lo parsea, si no lo geocodifica
    private function resolveLocation(string $input): array
    {
        if (preg_match('/^-?\d+(\.\d+)?,\s*-?\d+(\.\d+)?$/', trim($input))) {
            [$lat, $lng] = explode(',', $input);
            return [
                'lat'     => (float) trim($lat),
                'lng'     => (float) trim($lng),
                'address' => trim($input),
            ];
        }

        return $this->geocodeAddress($input);
    }

    private function parseRouteData(array $data, array $originCoords, array $destinationCoords): array
    {
        $route    = $data['routes'][0];
        $leg      = $route['legs'][0];
        $steps    = $leg['steps'] ?? [];
        $segments = [];

        // Parsear duración: viene como "1234s"
        $durationSeconds = (int) filter_var($route['duration'] ?? '0s', FILTER_SANITIZE_NUMBER_INT);
        $distanceMeters  = (int) ($route['distanceMeters'] ?? 0);

        foreach ($steps as $index => $step) {
            $stepDuration = (int) filter_var($step['staticDuration'] ?? '0s', FILTER_SANITIZE_NUMBER_INT);
            $stepDistance = (int) ($step['distanceMeters'] ?? 0);

            $segments[] = [
                'order'            => $index + 1,
                'start_address'    => $this->formatLatLng($step['startLocation'] ?? []),
                'start_lat'        => $step['startLocation']['latLng']['latitude']  ?? 0,
                'start_lng'        => $step['startLocation']['latLng']['longitude'] ?? 0,
                'end_address'      => $this->formatLatLng($step['endLocation'] ?? []),
                'end_lat'          => $step['endLocation']['latLng']['latitude']    ?? 0,
                'end_lng'          => $step['endLocation']['latLng']['longitude']   ?? 0,
                'distance_km'      => round($stepDistance / 1000, 3),
                'duration_minutes' => (int) ceil($stepDuration / 60),
                'instructions'     => $step['navigationInstruction']['instructions'] ?? 'Continuar',
                'polyline'         => $step['polyline']['encodedPolyline'] ?? null,
            ];
        }

        return [
            'origin_address'         => $originCoords['address'],
            'origin_lat'             => $originCoords['lat'],
            'origin_lng'             => $originCoords['lng'],
            'destination_address'    => $destinationCoords['address'],
            'destination_lat'        => $destinationCoords['lat'],
            'destination_lng'        => $destinationCoords['lng'],
            'total_distance_km'      => round($distanceMeters / 1000, 3),
            'total_duration_minutes' => (int) ceil($durationSeconds / 60),
            'segments'               => $segments,
        ];
    }

    private function formatLatLng(array $location): string
    {
        $lat = $location['latLng']['latitude']  ?? 0;
        $lng = $location['latLng']['longitude'] ?? 0;
        return "{$lat},{$lng}";
    }
}
