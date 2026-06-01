<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Route extends Model
{
    use HasFactory;
    
    protected $fillable = [
        'origin_address',
        'origin_lat',
        'origin_lng',
        'destination_address',
        'destination_lat',
        'destination_lng',
        'total_distance_km',
        'total_duration_minutes',
        'status'
    ];

    protected $cats = [
        'origin_lat',
        'origin_lng',
        'destination_lat',
        'destination_lng',
        'total_distance_km',
        'total_duration_minutes',
    ];

    public function segments() {
        return $this->hasMany(Segment::class);
    }
}
