<details class="legend" open><summary>Tingkat Kesulitan Akses</summary>
    <p>Skor 0–100 · makin tinggi, makin sulit</p>
    <div class="scale"><template x-for="(color, i) in scale"><div><i :style="{background:color}"></i><span x-text="['0–25','26–45','46–62','63–78','79–100'][i]"></span></div></template></div>
    <div class="keys"><template x-for="mode in Object.keys(colors)"><span><i :style="{background: colors[mode]}"></i><span x-text="modeLabels[mode]"></span></span></template></div>
</details>
