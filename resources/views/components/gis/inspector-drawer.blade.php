<aside class="drawer" :class="{closed: !open}">
    <button class="drawer-head" @click="open = !open" :aria-expanded="open">
        <span>Ringkasan Akses Warga</span><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" :class="{'rotate-180': open}"><path d="m5 9 7 7 7-7" fill="none" stroke="currentColor" stroke-width="2"/></svg>
    </button>
    <div class="drawer-body" x-show="open">
        <section x-show="!selected">
            <h2>Jangkauan layanan</h2>
            <div class="metrics">
                <x-gis.kpi-card label="Total Penduduk Depok" value="total" />
                <x-gis.kpi-card label="Terjangkau Jalan Kaki" helper="Dekat halte/stasiun" value="served" share="pct(served, total)" />
                <x-gis.kpi-card label="Belum Terjangkau" helper="Jauh dari akses transit" value="total - served" share="pct(total - served, total)" />
            </div>
        </section>
        <x-gis.mode-filter />
        <section x-show="selected" x-cloak>
            <h2 class="place-name" x-text="selected?.kelurahan"></h2>
            <dl><template x-for="[label, value] in details" :key="label">
                <div><dt x-text="label"></dt><dd :class="{'place-name': label === 'Kecamatan'}" x-text="value"></dd></div>
            </template></dl>
            <button class="return" @click="showCity">Kembali ke Ringkasan Kota</button>
        </section>
        <section x-show="!selected">
            <h2>Prioritas akses kelurahan</h2>
            <div class="segments rankings" role="group" aria-label="Urutkan lima kelurahan">
                <button :aria-pressed="ranking === 'difficultyScore'" @click="ranking = 'difficultyScore'">Paling Terisolasi</button>
                <button :aria-pressed="ranking === 'unserved'" @click="ranking = 'unserved'">Warga Terbanyak</button>
            </div>
            <table><thead><tr><th>Kelurahan</th><th x-text="ranking === 'difficultyScore' ? 'Skor · jarak terdekat' : 'Warga Belum Terjangkau'"></th></tr></thead>
                <tbody><template x-for="(row, i) in top" :key="row.bps_code">
                    <tr><td><button @click="inspect(row.bps_code, true)"><span class="num rank" x-text="i+1"></span><span class="place-name" x-text="row.kelurahan"></span></button></td><td x-text="ranking === 'difficultyScore' ? 'Skor ' + row.difficultyScore + '/100 · ' + distanceLabel(row.nearestHubKm) : fmt(row.unserved)"></td></tr>
                </template></tbody>
            </table>
        </section>
        <footer class="method">Estimasi berbasis titik halte/stasiun terpetakan dan jarak garis lurus. Sebagian lokasi halte K1 diperkirakan dari patokan koridor.</footer>
    </div>
</aside>
