<section>
    <h2>Walking catchment</h2>
    <div class="segments"><template x-for="r in [400,800,1200]"><button class="num" :aria-pressed="r === radius" @click="setRadius(r)" x-text="r + ' m'"></button></template></div>
    <h3>Transit modes</h3>
    <div class="chips"><template x-for="mode in Object.keys(colors)">
        <button :aria-pressed="modes.includes(mode)" @click="toggleMode(mode)"><i :style="{background: colors[mode]}"></i><span x-text="mode"></span></button>
    </template></div>
</section>
