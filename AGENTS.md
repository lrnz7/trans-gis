# AGENTS.md — Depok Public Transport Accessibility & Transit Desert Web GIS

## 1. Project Overview & Stack
- **Domain:** Spatial analysis of public transport coverage, walking catchment areas (`400m` / `800m` / `1200m`), and transit deserts across 63 kelurahans in Depok City (+ 2km cross-border transit buffer).
- **Backend:** Laravel 12 (PHP 8.2+), MySQL 8.0 (`trans_gis`).
- **Frontend:** Blade templates, Tailwind CSS, Alpine.js, Leaflet.js (`leaflet@1.9.4` with SVG renderer), and Turf.js (`@turf/turf@7.1.0` via jsDelivr CDN).
- **Seed Data Location (`storage/app/gis/`):**
  1. `bps_demografi_depok.csv` (`bps_code,kecamatan,kelurahan,population`)
  2. `depok_kelurahan.geojson` (63 effective residential polygons in `EPSG:4326`; properties: `bps_code`, `kecamatan`, `kelurahan`, `population`, `area_km2`)
  3. `depok_transit_hubs.geojson` (91 directional boarding records and stations in `EPSG:4326`; properties: `name`, `transit_mode` [`KRL`, `LRT`, `BISKITA`, `TRANSJAKARTA`], `corridor_name`, `stop_type` [`station`, `terminal`, `bus_stop`], `is_cross_border` [`0` or `1`])
  4. `depok_corridors.geojson` (Rail & primary arterial bus corridors in `EPSG:4326`; properties: `name`, `corridor_type` [`rail`, `bus_corridor`])

## 2. Database & Backend Architecture Rules
- **Migrations & Seeders:**
  - `kelurahans`: `id`, `bps_code` (unique), `kecamatan`, `kelurahan`, `population` (unsignedInteger), `area_km2` (decimal 10,4), `geometry_geojson` (longText), timestamps.
  - `transit_hubs`: `id`, `name`, `transit_mode`, `corridor_name`, `stop_type`, `is_cross_border` (boolean), `latitude` (decimal 10,7), `longitude` (decimal 10,7), timestamps.
  - `transit_corridors`: `id`, `name` (nullable), `corridor_type`, `geometry_geojson` (longText), timestamps.
- Create idempotent Artisan seeders (`KelurahanSeeder`, `TransitHubSeeder`, `TransitCorridorSeeder` called by `DatabaseSeeder`). Upsert districts by BPS code. Replace canonical hub and corridor snapshots transactionally and invalidate the bootstrap cache after commit.
- Expose `GET /api/v1/gis/bootstrap` returning valid GeoJSON `FeatureCollection` objects (`kelurahans`, `transit_hubs`, `transit_corridors`) and city demographic totals, cached via `Cache::remember`.

## 3. Spatial Computation & Performance Rules (Turf.js v7)
- **Turf v7 API Signature:** Always pass a `turf.featureCollection([...])` into `turf.union(fc)` and `turf.intersect(turf.featureCollection([polyA, polyB]))`.
- **Transit Desert Formula:** Compute geodesic area ratio per kelurahan: `uncovered_ratio = Math.max(0, Math.min(1, uncoveredAreaSqm / totalKelurahanPolyAreaSqm))`. Derive `unserved_population = Math.round(population * uncovered_ratio)`.
- **Memoization & Rendering:** Cache computed spatial metrics in an in-memory `Map` keyed by `${radius}-${sortedModes.join(',')}` so toggling layers never freezes the main thread. Render all 63 kelurahan polygons using SVG (`preferCanvas: false`, district `smoothFactor: 0.15`). Use fill opacity 0.38 on streets and 0.32 on imagery.
- **Marker Z-Index & Sizing:** Render `station`/`terminal` markers (`radius: 7`, higher z-index) distinctly from `bus_stop` markers (`radius: 5`) so co-located multimodal hubs remain clickable.

- Score walking difficulty from 0–100: 55% center-of-mass distance (capped at 6 km), 45% uncovered area. No active modes gives score 100 and null distance. Rank by score or unserved residents, breaking ties by BPS code.
- The inventory comprises 8 D41, 24 D11, 49 K1, 9 KRL and 1 LRT. Bus direction and coordinate provenance are in the canonical GeoJSON. Provided anchors and interpolated stops are planning estimates. The road check uses the nearest segment of a matching named bus corridor, snapping within 30 m only; a null residual means there was no matching street. D11 GTFS references use GTFS.pro 20240506-0652 (nesanooo/tjGTFS, revision 83180e7).

## 4. Coding & Verification Standards
- Follow `style.md` strictly for all UI tokens, banned patterns, and self-review loops.
- Keep Blade views modular (`resources/views/components/gis/`) and isolate all Leaflet/Turf logic in `resources/js/gis/map-engine.js`.
- Verify `php artisan migrate:fresh --seed` succeeds cleanly and ensure zero runtime JS errors.
