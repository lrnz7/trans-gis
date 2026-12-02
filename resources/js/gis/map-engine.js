import L from 'leaflet';
import localTurf from '../../../node_modules/@turf/turf/turf.min.js?url';

const colors = { KRL: '#DC2626', LRT: '#2563EB', BISKITA: '#059669', TRANSJAKARTA: '#D97706' };
const modeLabels = { KRL: 'KRL', LRT: 'LRT', BISKITA: 'BisKita', TRANSJAKARTA: 'TransJakarta' };
const modeNames = { KRL: 'KRL Commuter', LRT: 'LRT Jabodebek', BISKITA: 'BisKita Trans Depok', TRANSJAKARTA: 'TransJakarta' };
const titleCase = name => name.toLocaleLowerCase('id-ID').replace(/(^|[\s-])(\p{L})/gu, (_, space, letter) => space + letter.toLocaleUpperCase('id-ID'));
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
    const displayBuffer = merged && turf.simplify(merged, { tolerance: 0.0001, highQuality: false });
    return { displayBuffer, rows, unserved };
}

function hubPopup(properties) {
    const panel = document.createElement('div');
    const heading = document.createElement('strong');
    heading.textContent = properties.name || 'Halte tanpa nama';
    const badge = document.createElement('span');
    badge.className = 'hub-mode';
    badge.style.borderLeftColor = colors[properties.transit_mode];
    badge.textContent = modeNames[properties.transit_mode];
    panel.append(heading, badge);
    const type = { station: 'Stasiun', terminal: 'Terminal', bus_stop: 'Halte' };
    for (const value of [
        'Rute: ' + (properties.corridor_name || 'Belum tercatat'),
        'Jenis: ' + type[properties.stop_type],
        properties.is_cross_border ? 'Stasiun/Halte Perbatasan ±2 km' : 'Di dalam Kota Depok',
    ]) {
        const line = document.createElement('div');
        line.textContent = value;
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
        colors, scale, modeLabels, modes: Object.keys(colors), radius: 800, dark: false,
        simulate: false, stops: 0, gain: 0, open: window.innerWidth >= 768,
        tileWarning: '', status: 'Memuat data jangkauan transportasi…', total: 0, served: 0, top: [], selected: null,
        fmt: value => number.format(value),
        pct: (part, whole) => number.format(whole ? 100 * part / whole : 0) + '%',

        async init() {
            map = L.map('map', { preferCanvas: false, zoomControl: false })
                .setView([-6.4025, 106.7942], 12);
            map.createPane('hubsPane').style.zIndex = 650;
            L.control.zoom({ position: 'bottomleft', zoomInTitle: 'Perbesar peta', zoomOutTitle: 'Perkecil peta' }).addTo(map);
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
                for (const { properties } of data.kelurahans.features) {
                    properties.kelurahan = titleCase(properties.kelurahan);
                    properties.kecamatan = titleCase(properties.kecamatan);
                }
                this.total = data.meta.total_population;
                L.geoJSON(data.transit_corridors, {
                    interactive: false, style: { color: '#52525B', weight: 1, opacity: 0.45 },
                }).addTo(map);
                polygons = L.geoJSON(data.kelurahans, {
                    smoothFactor: 0.15,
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
                this.status = 'Data transportasi belum tersedia. Muat ulang untuk mencoba lagi.';
                console.error(error);
            }
        },

        basemap() {
            if (tiles) tiles.remove().off();
            this.tileWarning = '';
            const url = this.dark
                ? 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'
                : 'https://tile.openstreetmap.org/{z}/{x}/{y}.png';
            tiles = L.tileLayer(url, {
                attribution: this.dark ? 'Tiles © Esri' : '© <a href="https://www.openstreetmap.org/copyright">OpenStreetMap contributors</a>',
                maxNativeZoom: this.dark ? 17 : 19,
                maxZoom: 19,
            }).on('tileerror', () => {
                this.tileWarning = 'Gambar peta belum tersedia';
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
            if (result.displayBuffer) L.geoJSON(result.displayBuffer, {
                interactive: false, style: { color: '#059669', weight: 1.5, fillOpacity: 0.14 },
            }).addTo(overlay);
            this.paint();
            markers.clearLayers();
            const ordered = [...active].sort((a, b) => Number(b.properties.stop_type === 'bus_stop') - Number(a.properties.stop_type === 'bus_stop'));
            for (const hub of ordered) {
                const p = hub.properties;
                const name = document.createElement('span');
                name.textContent = p.name || 'Halte tanpa nama';
                L.circleMarker(L.GeoJSON.coordsToLatLng(hub.geometry.coordinates), {
                    pane: 'hubsPane', radius: p.stop_type === 'bus_stop' ? 5 : 7, color: '#FFFFFF', weight: 1.5,
                    fillColor: colors[p.transit_mode], fillOpacity: 1, bubblingMouseEvents: true,
                }).addTo(markers).bindTooltip(name).bindPopup(() => hubPopup(p));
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
                    fillOpacity: this.dark ? 0.32 : 0.38,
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
        showCity() {
            this.selected = null;
            map.setView([-6.4025, 106.7942], 12);
        },
        get details() {
            const row = this.selected;
            if (!row) return [];
            return [
                ['Kode BPS', row.bps_code], ['Kecamatan', row.kecamatan], ['Jumlah Penduduk', this.fmt(row.population)],
                ['Luas Wilayah', this.fmt(row.area_km2) + ' km²'], ['Kepadatan', this.fmt(Math.round(row.population / row.area_km2)) + ' jiwa/km²'],
                ['Terjangkau', this.pct(1 - row.ratio, 1)], ['Belum Terjangkau', this.fmt(row.unserved)],
            ];
        },
    };
}
