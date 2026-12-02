<?php

namespace Database\Seeders;

use App\Models\TransitHub;
use Illuminate\Database\Seeder;

class TransitHubSeeder extends Seeder
{
    public function run(): void
    {
        $path = storage_path('app/gis/depok_transit_hubs.geojson');
        $collection = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        foreach ($collection['features'] as $feature) {
            $p = $feature['properties'];
            $geometry = $feature['geometry'];
            $p['name'] ??= '';
            [$longitude, $latitude] = $geometry['coordinates'];
            TransitHub::updateOrCreate([
                'name' => $p['name'],
                'transit_mode' => $p['transit_mode'],
                'latitude' => round($latitude, 7),
                'longitude' => round($longitude, 7),
            ], $p);
        }
    }
}
