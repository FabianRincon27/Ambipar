<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RouteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                     => $this->id,
            'origin_address'         => $this->origin_address,
            'origin_lat'             => $this->origin_lat,
            'origin_lng'             => $this->origin_lng,
            'destination_address'    => $this->destination_address,
            'destination_lat'        => $this->destination_lat,
            'destination_lng'        => $this->destination_lng,
            'total_distance_km'      => $this->total_distance_km,
            'total_duration_minutes' => $this->total_duration_minutes,
            'status'                 => $this->status,
            'segments'               => SegmentResource::collection($this->whenLoaded('segments')),
            'created_at'             => $this->created_at->toISOString(),
        ];
    }
}