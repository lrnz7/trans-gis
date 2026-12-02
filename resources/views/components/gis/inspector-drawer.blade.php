<aside class="drawer" :class="{closed: !open}">
    <button class="drawer-head" @click="open = !open" :aria-expanded="open">
        <span>Accessibility inspector</span><span aria-hidden="true" x-text="open ? 'âˆ’' : '+'"></span>
    </button>
    <div class="drawer-body" x-show="open">
        <section>
            <h2>Population coverage</h2>
            <div class="metrics">
                <x-gis.kpi-card label="Total population" value="total" />
                <x-gis.kpi-card label="Served" value="served" share="pct(served, total)" />
                <x-gis.kpi-card label="Unserved" value="total - served" share="pct(total - served, total)" />
            </div>
        </section>
        <x-gis.mode-filter />
        <section x-show="selected" x-cloak>
            <h2 x-text="selected?.kelurahan"></h2>
            <dl><template x-for="[label, value] in details" :key="label">
                <div><dt x-text="label"></dt><dd x-text="value"></dd></div>
            </template></dl>
        </section>
        <section>
            <h2>Most underserved</h2>
            <table><thead><tr><th>Kelurahan</th><th>Unserved residents</th></tr></thead>
                <tbody><template x-for="(row, i) in top" :key="row.bps_code">
                    <tr><td><button @click="inspect(row.bps_code, true)"><span class="num rank" x-text="i+1"></span><span x-text="row.kelurahan.toLowerCase()"></span></button></td><td x-text="fmt(row.unserved)"></td></tr>
                </template></tbody>
            </table>
        </section>
    </div>
</aside>


