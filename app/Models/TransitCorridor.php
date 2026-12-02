<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransitCorridor extends Model
{
    protected $table = 'transit_corridors';

    protected $fillable = [
        'name',
        'corridor_type',
        'geometry_geojson',
    ];
}
