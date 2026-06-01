<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Segment extends Model
{
    use HasFactory;

    protected $Fillable = [
        'route_id',
        'order',
        'start_address',
        'start_lat',
        'start_lang',
        'end_address',
        'end_lat',
        'distance_km',
        'duration_minutes',
        'instructions',
        'polyline'
    ];

    protected $casts = [
        'start_lat'       => 'float',
        'start_lng'       => 'float',
        'end_lat'         => 'float',
        'end_lng'         => 'float',
        'distance_km'     => 'float',
        'duration_minutes'=> 'integer',
    ];

    public function route()
    {
        return $this->belongsTo(Route::class);
    }
}
