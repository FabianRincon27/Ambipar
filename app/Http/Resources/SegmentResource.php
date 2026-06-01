<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SegmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'order'            => $this->order,
            'start_address'    => $this->start_address,
            'start_lat'        => $this->start_lat,
            'start_lng'        => $this->start_lng,
            'end_address'      => $this->end_address,
            'end_lat'          => $this->end_lat,
            'end_lng'          => $this->end_lng,
            'distance_km'      => $this->distance_km,
            'duration_minutes' => $this->duration_minutes,
            'instructions'     => $this->instructions,
            'polyline'         => $this->polyline,
        ];
    }
}