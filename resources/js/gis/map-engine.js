import L from 'leaflet';
import localTurf from '../../../node_modules/@turf/turf/turf.min.js?url';

const colors = { KRL: '#DC2626', LRT: '#2563EB', BISKITA: '#059669', TRANSJAKARTA: '#D97706' };
const scale = ['#DCFCE7', '#FEF08A', '#FDBA74', '#F87171', '#B91C1C'];
const number = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });

function loadTurf() {
    function script(url) {
        return new Promise((resolve, reject) => {
            const element = document.createElement('script');
            element.src = url;
            element.onload = () => resolve(window.turf);
            element.onerror = reject;
            document.head.append(element);
        });
    }
    return Promise.any([
        script('https://cdn.jsdelivr.net/npm/@turf/turf@7.1.0/turf.min.js'),
        new Promise(resolve => setTimeout(resolve, 800)).then(() => window.turf || script(localTurf)),
    ]);
}

function coverage(turf, districts, points, radius) {
    const buffers = points.map(point => turf.buffer(point, radius / 1000, { units: 'kilometers' }));
    const merged = buffers.length > 1 ? turf.union(turf.featureCollection(buffers)) : buffers[0];
    const rows = districts.map(feature => {
        const area = turf.area(feature);
        const overlap = merged && turf.intersect(turf.featureCollection([feature, merged]));
        const servedArea = overlap ? turf.area(overlap) : 0;
        const ratio = Math.max(0, Math.min(1, (area - servedArea) / area));
        return { ...feature.properties, ratio, unserved: Math.round(feature.properties.population * ratio) };
    });
    const unserved = rows.reduce((sum, row) => sum + row.unserved, 0);
    return { merged, rows, unserved };
}

function hubPopup(properties) {
    const panel = document.createElement('div');
    const heading = document.createElement('strong');
    heading.textContent = properties.name || 'Unnamed stop';
    panel.append(heading);
    for (const [label, value] of [
        ['Mode', properties.transit_mode], ['Corridor', properties.corridor_name || 'â€”'],
        ['Stop type', properties.stop_type.replace('_', ' ')], ['Cross-border', properties.is_cross_border ? 'Yes' : 'No'],
    ]) {
        const line = document.createElement('div');
        line.textContent = label + ' Â· ' + value;
        panel.append(line);
    }
    return panel;
}

export function atlas() {
    let map, tiles, data, turf, polygons, result;
    const layers = new Map();
    const cache = new Map();
    const simulations = new Map();
    const added = [];
    const overlay = L.layerGroup();
    const markers = L.layerGroup();

    return {
        colors, scale, modes: Object.keys(colors), radius: 800, dark: false,
        simulate: false, stops: 0, gain: 0, open: window.innerWidth >= 768,
        tileWarning: '', status: 'Loading transit coverageâ€¦', total: 0, served: 0, top: [], selected: null,
        fmt: value => number.format(value),
        pct: (part, whole) => number.format(whole ? 100 * part / whole : 0) + '%',

        async init() {
            map = L.map('map', { renderer: L.canvas({ padding: 0.5 }), zoomControl: false })
                .setView([-6.4025, 106.7942], 12);
            L.control.zoom({ position: 'bottomleft' }).addTo(map);
            this.basemap();
            overlay.addTo(map);
            markers.addTo(map);
            try {
                [data, turf] = await Promise.all([
                    fetch('/api/v1/gis/bootstrap').then(response => {
                        if (!response.ok) throw Error('Bootstrap request failed');
                        return response.json();
                    }),
                    loadTurf(),
                ]);
                this.total = data.meta.total_population;
                L.geoJSON(data.transit_corridors, {
                    interactive: false, style: { color: '#52525B', weight: 1, opacity: 0.45 },
                }).addTo(map);
                polygons = L.geoJSON(data.kelurahans, {
                    onEachFeature: (feature, layer) => {
                        const code = feature.properties.bps_code;
                        layers.set(code, layer);
                        layer.on('click', () => { if (!this.simulate) this.inspect(code); });
                    },
                }).addTo(map);
                map.on('click', event => {
                    if (!this.simulate) return;
                    added.push(turf.point([event.latlng.lng, event.latlng.lat]));
                    simulations.clear();
                    this.stops = added.length;
                    this.refresh();
                });
                this.refresh();
                this.status = '';
            } catch (error) {
                this.status = 'Transit data unavailable. Reload to retry.';
                console.error(error);
            }
        },

        basemap() {
            if (tiles) tiles.off().remove();
            this.tileWarning = '';
            const style = this.dark ? 'dark_all' : 'light_all';
            tiles = L.tileLayer(`https://server.arcgisonline.com/ArcGIS/rest/services/Canvas/World_Light_Gray_Base/MapServer/tile/{z}/{y}/{x}'&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> &copy; <a href="https://carto.com/attributions">CARTO</a>',
                maxZoom: 19,
            }).on('tileerror', () => {
                this.tileWarning = 'Basemap tiles unavailable';
            }).on('tileload', () => { this.tileWarning = ''; }).addTo(map);
        },
        toggleTheme() {
            this.dark = !this.dark;
            this.basemap();
            if (result) this.paint();
        },
        setRadius(radius) {
            this.radius = radius;
            this.refresh();
        },
        toggleMode(mode) {
            this.modes = this.modes.includes(mode) ? this.modes.filter(m => m !== mode) : [...this.modes, mode];
            this.refresh();
        },
        clearStops() {
            added.length = 0;
            simulations.clear();
            this.stops = 0;
            this.refresh();
        },
        refresh() {
            if (!polygons) return;
            const key = this.radius + '-' + [...this.modes].sort().join(',');
            const active = data.transit_hubs.features.filter(hub => this.modes.includes(hub.properties.transit_mode));
            const compute = points => coverage(turf, data.kelurahans.features, points, this.radius);
            if (!cache.has(key)) cache.set(key, compute(active));
            const baseline = cache.get(key);
            if (added.length && !simulations.has(key)) simulations.set(key, compute([...active, ...added]));
            result = simulations.get(key) || baseline;
            this.served = this.total - result.unserved;
            this.gain = baseline.unserved - result.unserved;
            this.top = [...result.rows].sort((a, b) => b.unserved - a.unserved || a.bps_code.localeCompare(b.bps_code)).slice(0, 5);
            if (this.selected) this.selected = result.rows.find(row => row.bps_code === this.selected.bps_code);
            overlay.clearLayers();
            if (result.merged) L.geoJSON(result.merged, {
                interactive: false, style: { color: '#059669', weight: 1.5, fillOpacity: 0.14 },
            }).addTo(overlay);
            this.paint();
            markers.clearLayers();
            const ordered = [...active].sort((a, b) => Number(b.properties.stop_type === 'bus_stop') - Number(a.properties.stop_type === 'bus_stop'));
            for (const hub of ordered) {
                const p = hub.properties;
                L.circleMarker(L.GeoJSON.coordsToLatLng(hub.geometry.coordinates), {
                    radius: p.stop_type === 'bus_stop' ? 5 : 7, color: '#FFFFFF', weight: 1.5,
                    fillColor: colors[p.transit_mode], fillOpacity: 1, bubblingMouseEvents: true,
                }).addTo(markers).bindPopup(() => hubPopup(p));
            }
            for (const point of added) {
                L.circleMarker(L.GeoJSON.coordsToLatLng(point.geometry.coordinates), {
                    interactive: false, radius: 6, color: '#FFFFFF', weight: 2, fillColor: '#18181B', fillOpacity: 1,
                }).addTo(markers);
            }
        },
        paint() {
            for (const row of result.rows) {
                const r = row.ratio;
                const index = r < .2 ? 0 : r < .4 ? 1 : r < .65 ? 2 : r <= .85 ? 3 : 4;
                layers.get(row.bps_code).setStyle({
                    weight: 1, color: this.dark ? '#A1A1AA' : '#52525B', fillColor: scale[index],
                    fillOpacity: this.dark ? .34 : .48,
                });
            }
        },
        inspect(code, zoom = false) {
            this.selected = result.rows.find(row => row.bps_code === code);
            this.open = true;
            if (zoom) {
                const desktop = window.innerWidth >= 768;
                map.fitBounds(layers.get(code).getBounds(), {
                    paddingTopLeft: [desktop ? 410 : 15, 15],
                    paddingBottomRight: [15, desktop ? 15 : map.getSize().y * .55],
                });
            }
        },
        get details() {
            const row = this.selected;
            if (!row) return [];
            return [
                ['BPS code', row.bps_code], ['Kecamatan', row.kecamatan], ['Population', this.fmt(row.population)],
                ['Area', this.fmt(row.area_km2) + ' kmÂ²'], ['Density', this.fmt(Math.round(row.population / row.area_km2)) + ' jiwa/kmÂ²'],
                ['Served', this.pct(1 - row.ratio, 1)], ['Unserved population', this.fmt(row.unserved)],
            ];
        },
    };
}


