<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GisBootstrapTest extends TestCase
{
    use RefreshDatabase;

    public function test_reseeding_and_database_cache_preserve_the_geojson(): void
    {
        config(['cache.default' => 'database']);
        $this->seed();
        $this->seed();

        $url = '/api/v1/gis/bootstrap';
        $first = $this->getJson($url)->assertOk();
        $cached = $this->getJson($url)->assertOk();
        $this->assertSame($first->json(), $cached->json());
        foreach (['kelurahans' => 63, 'transit_hubs' => 33, 'transit_corridors' => 612] as $table => $count) {
            $this->assertDatabaseCount($table, $count);
            $cached->assertJsonPath("$table.type", 'FeatureCollection')
                ->assertJsonCount($count, "$table.features")
                ->assertJsonPath("$table.features.0.type", 'Feature');
        }
        $cached->assertJsonPath('meta.total_population', 2038354);
    }
}
