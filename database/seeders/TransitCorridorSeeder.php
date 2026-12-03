<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TransitCorridorSeeder extends Seeder
{
    public function run(): void
    {
        $path = storage_path('app/gis/depok_corridors.geojson');
        $collection = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $rows = [];
        $now = now();
        foreach ($collection['features'] as $feature) {
            $p = $feature['properties'];
            $rows[] = [
                'name' => $p['name'],
                'corridor_type' => $p['corridor_type'],
                'geometry_geojson' => json_encode($feature['geometry'], JSON_THROW_ON_ERROR),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows === []) {
            throw new \UnexpectedValueException("Empty GIS inventory: {$path}");
        }

        DB::transaction(function () use ($rows) {
            DB::table('transit_corridors')->delete();
            foreach (array_chunk($rows, 100) as $batch) {
                DB::table('transit_corridors')->insert($batch);
            }
            DB::afterCommit(fn () => Cache::forget('gis:bootstrap:v1'));
        });
    }
}
