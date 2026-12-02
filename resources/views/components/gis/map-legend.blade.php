<details class="legend" open><summary>Tingkat Kesulitan Akses</summary>
    <p>Persentase warga jauh dari halte</p>
    <div class="scale"><template x-for="(color, i) in scale"><div><i :style="{background:color}"></i><span x-text="['<20% (Mudah)','20–40%','40–65%','65–85%','>85% (Minim Akses)'][i]"></span></div></template></div>
    <div class="keys"><template x-for="mode in Object.keys(colors)"><span><i :style="{background: colors[mode]}"></i><span x-text="modeLabels[mode]"></span></span></template></div>
</details>
