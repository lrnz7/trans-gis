<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Kelurahan extends Model
{
    protected $table = 'kelurahans';

    protected $fillable = [
        'bps_code',
        'kecamatan',
        'kelurahan',
        'population',
        'area_km2',
        'geometry_geojson',
    ];
}
