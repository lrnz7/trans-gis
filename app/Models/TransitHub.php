<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransitHub extends Model
{
    protected $table = 'transit_hubs';

    protected $fillable = [
        'name',
        'transit_mode',
        'corridor_name',
        'stop_type',
        'is_cross_border',
        'latitude',
        'longitude',
    ];
}
