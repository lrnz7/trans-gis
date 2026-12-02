<details class="legend" open><summary>Transit desert scale</summary>
    <p>Share of residents unserved</p>
    <div class="scale"><template x-for="(color, i) in scale"><div><i :style="{background:color}"></i><span x-text="['<20','20–40','40–65','65–85','>85'][i]"></span></div></template></div>
    <div class="keys"><template x-for="mode in Object.keys(colors)"><span><i :style="{background: colors[mode]}"></i><span x-text="mode"></span></span></template></div>
</details>
