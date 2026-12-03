<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Peta Akses Transportasi Depok</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="atlas" :class="{dark: dark}">
<header class="masthead">
    <span class="brandmark" aria-hidden="true">≋</span><h1>Peta Akses Transportasi Depok</h1>
    <span class="location">Depok, Jawa Barat</span>
</header>
<main :class="{'scenario-active': simulate || stops}">
    <div id="map" aria-label="Peta interaktif akses transportasi"></div>
    <x-gis.inspector-drawer />
    <div class="tools">
        <button @click="toggleTheme" :aria-pressed="dark" x-text="dark ? 'Peta Satelit' : 'Peta Jalan'">Peta Jalan</button>
        <button @click="simulate = !simulate" :aria-pressed="simulate">+ Uji Coba Halte Baru</button>
        <div x-show="simulate || stops" x-cloak class="scenario">
            <span x-show="simulate">Klik di titik mana saja pada peta untuk melihat berapa warga yang terbantu jika dibangun halte baru di lokasi tersebut.</span>
            <span class="num" role="status" x-text="stops + ' titik uji coba aktif'"></span>
            <strong class="num" aria-live="polite" x-text="'+' + fmt(gain) + ' jiwa terbantu / +' + pct(gain, total)"></strong>
            <div class="scenario-actions">
                <button @click="undoStop" :disabled="!stops">Undo Terakhir</button>
                <button @click="clearStops" :disabled="!stops">Hapus Semua</button>
            </div>
        </div>
    </div>
    <x-gis.map-legend />
    <p class="status" role="status" x-show="status || tileWarning" x-text="status || tileWarning"></p>
</main>
</body>
</html>
