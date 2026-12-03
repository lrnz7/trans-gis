<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TransitHubSeeder extends Seeder
{
    public function run(): void
    {
        $path = storage_path('app/gis/depok_transit_hubs.geojson');
        $collection = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $rows = [];
        $now = now();
        foreach ($collection['features'] as $feature) {
            $p = $feature['properties'];
            [$longitude, $latitude] = $feature['geometry']['coordinates'];
            $rows[] = [
                'name' => $p['name'],
                'transit_mode' => $p['transit_mode'],
                'corridor_name' => $p['corridor_name'],
                'stop_type' => $p['stop_type'],
                'is_cross_border' => (bool) $p['is_cross_border'],
                'longitude' => round($longitude, 7),
                'latitude' => round($latitude, 7),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows === []) {
            throw new \UnexpectedValueException("Empty GIS inventory: {$path}");
        }

        DB::transaction(function () use ($rows) {
            DB::table('transit_hubs')->delete();
            foreach (array_chunk($rows, 100) as $batch) {
                DB::table('transit_hubs')->insert($batch);
            }
            DB::afterCommit(fn () => Cache::forget('gis:bootstrap:v1'));
        });
    }
}
