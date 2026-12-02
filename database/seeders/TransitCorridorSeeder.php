<?php

namespace Database\Seeders;

use App\Models\TransitCorridor;
use Illuminate\Database\Seeder;

class TransitCorridorSeeder extends Seeder
{
    public function run(): void
    {
        $path = storage_path('app/gis/depok_corridors.geojson');
        $collection = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        foreach ($collection['features'] as $feature) {
            $p = $feature['properties'];
            $geometry = $feature['geometry'];
            TransitCorridor::updateOrCreate([
                'geometry_geojson' => json_encode($geometry, JSON_THROW_ON_ERROR),
            ], $p);
        }
    }
}
