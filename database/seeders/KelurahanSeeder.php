<?php

namespace Database\Seeders;

use App\Models\Kelurahan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class KelurahanSeeder extends Seeder
{
    public function run(): void
    {
        $path = storage_path('app/gis/depok_kelurahan.geojson');
        $collection = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $csv = new \SplFileObject(storage_path('app/gis/bps_demografi_depok.csv'));
        $csv->setCsvControl(',', '"', '');
        $csv->fgetcsv();
        $demographics = [];
        while (($row = $csv->fgetcsv()) !== false) {
            if (count($row) === 4) {
                $demographics[$row[0]] = $row;
            }
        }

        foreach ($collection['features'] as $feature) {
            $p = $feature['properties'];
            $geometry = $feature['geometry'];
            $code = $p['bps_code'];
            // Resolve the two known source join errors against the BPS roster.
            if ($p['kel_upper'] === 'RATU JAYA' && $code === null) {
                $code = '3276021005';
            }
            if ($p['kel_upper'] === 'CURUG' && $geometry['coordinates'][0][0][0][0] < 106.8) {
                $code = '3276011010'; // Western Curug belongs to Bojongsari.
            }
            [, $kecamatan, $kelurahan, $population] = $demographics[$code];
            Kelurahan::updateOrCreate(['bps_code' => (string) $code], [
                'kecamatan' => Str::title(strtolower($kecamatan)),
                'kelurahan' => Str::title(strtolower($kelurahan)),
                'population' => $population,
                'area_km2' => $p['area_km2'],
                'geometry_geojson' => json_encode($geometry, JSON_THROW_ON_ERROR),
            ]);
        }
    }
}
