<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(fn () => $this->call([
            KelurahanSeeder::class,
            TransitHubSeeder::class,
            TransitCorridorSeeder::class,
        ]));
        Cache::forget('gis:bootstrap:v1');
    }
}
