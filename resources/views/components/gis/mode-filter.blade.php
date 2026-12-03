<section>
    <h2>Jarak Jalan Kaki ke Halte</h2>
    <p class="caption">5 menit jalan kaki ≈ 400m · 10 menit ≈ 800m</p>
    <div class="segments"><template x-for="r in [400,800,1200]"><button class="num" :aria-pressed="r === radius" @click="setRadius(r)" x-text="fmt(r) + 'm (' + (r / 80) + ' mnt)'"></button></template></div>
    <h3>Pilih Jenis Transportasi</h3>
    <div class="chips"><template x-for="mode in Object.keys(colors)">
        <button :aria-pressed="modes.includes(mode)" @click="toggleMode(mode)"><i :style="{background: colors[mode]}"></i><span x-text="modeLabels[mode]"></span></button>
    </template></div>
</section>
