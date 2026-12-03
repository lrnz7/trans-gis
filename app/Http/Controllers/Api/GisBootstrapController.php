<?php

namespace App\Http\Controllers\Api;

use App\Models\Kelurahan;
use App\Models\TransitCorridor;
use App\Models\TransitHub;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class GisBootstrapController
{
    public function __invoke(): JsonResponse
    {
        return response()->json(Cache::remember('gis:bootstrap:v1', 3600, function () {
            $districts = Kelurahan::orderBy('bps_code')->get();
            $hubs = TransitHub::orderBy('id')->get();

            return [
                'meta' => [
                    'total_kelurahans' => $districts->count(),
                    'total_population' => (int) $districts->sum('population'),
                    'total_area_km2' => round($districts->sum('area_km2'), 4),
                    'total_hubs' => $hubs->count(),
                    'generated_at' => now()->toIso8601String(),
                ],
                'kelurahans' => $this->collection($districts->map(fn ($row) => $this->feature(
                    json_decode($row->geometry_geojson, true, flags: JSON_THROW_ON_ERROR),
                    [
                        'bps_code' => $row->bps_code,
                        'kecamatan' => Str::title(strtolower($row->kecamatan)),
                        'kelurahan' => Str::title(strtolower($row->kelurahan)),
                        'area_km2' => (float) $row->area_km2,
                        'population' => (int) $row->population,
                    ],
                ))),
                'transit_hubs' => $this->collection($hubs->map(fn ($row) => $this->feature(
                    ['type' => 'Point', 'coordinates' => [(float) $row->longitude, (float) $row->latitude]],
                    [...$row->only('id', 'name', 'transit_mode', 'corridor_name', 'stop_type'), 'is_cross_border' => (bool) $row->is_cross_border],
                ))),
                'transit_corridors' => $this->collection(TransitCorridor::orderBy('id')->get()->map(fn ($row) => $this->feature(
                    json_decode($row->geometry_geojson, true, flags: JSON_THROW_ON_ERROR),
                    $row->only('id', 'name', 'corridor_type'),
                ))),
            ];
        }));
    }

    private function feature(array $geometry, array $properties): array
    {
        return ['type' => 'Feature', 'geometry' => $geometry, 'properties' => $properties];
    }

    private function collection(Collection $features): array
    {
        return ['type' => 'FeatureCollection', 'features' => $features->values()->all()];
    }
}
