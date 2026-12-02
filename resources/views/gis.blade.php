<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Depok Transit Atlas</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body x-data="atlas" :class="{dark: dark}">
<header class="masthead">
    <span class="brandmark" aria-hidden="true">≋</span><h1>Depok Transit Atlas</h1>
    <span class="location">Depok, West Java</span>
</header>
<main>
    <div id="map" aria-label="Interactive transit accessibility map"></div>
    <x-gis.inspector-drawer />
    <div class="tools">
        <button @click="toggleTheme" :aria-pressed="dark" x-text="dark ? 'Dark Tactical' : 'Light Cartographic'">Light Cartographic</button>
        <button @click="simulate = !simulate" :aria-pressed="simulate">Simulate stops</button>
        <div x-show="simulate || stops" x-cloak class="scenario">
            <span x-show="simulate">Click the map to add a stop.</span>
            <strong class="num" x-text="'+' + fmt(gain) + ' jiwa / +' + pct(gain, total)"></strong>
            <button @click="clearStops" :disabled="!stops">Clear simulated stops</button>
        </div>
    </div>
    <x-gis.map-legend />
    <p class="status" role="status" x-show="status || tileWarning" x-text="status || tileWarning"></p>
</main>
</body>
</html>
