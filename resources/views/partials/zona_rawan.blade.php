{{--
    Penduduk di Zona Rawan Bencana (InaRISK BNPB) — dipakai di semua dashboard admin.
    Data diambil lewat AJAX dari route zonaRawan.rekap sesuai wilayah akun (dan filter ?provinsi=… di dashboard GMLS/BPBD).
    Rumah yang belum dianalisis per jenis bahaya dihitung otomatis secara bertahap saat halaman dibuka.
--}}
<div id="zona-rawan" class="bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm space-y-5"
     data-rekap-url="{{ route('zonaRawan.rekap', request()->only('provinsi', 'kabupaten', 'kecamatan')) }}"
     data-analisis-url="{{ route('inarisk.bahaya', '__ID__') }}"
     data-csrf="{{ csrf_token() }}">

    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 border-b border-slate-100 pb-4">
        <div>
            <h3 class="text-sm font-black text-slate-900 uppercase tracking-wide flex items-center gap-2">
                <i class="fas fa-house-damage text-brandRed"></i> Penduduk di Zona Rawan Bencana
            </h3>
            <p class="text-xs text-slate-500 mt-1">Berdasarkan indeks bahaya <b class="text-slate-700">InaRISK BNPB</b> di titik lokasi rumah warga.</p>
        </div>
        <label class="flex flex-col gap-1 sm:w-64">
            <span class="text-[10px] font-extrabold uppercase text-slate-400 tracking-wider">Jenis bahaya</span>
            <select id="zr-layer" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-rose-200">
                <option>Memuat…</option>
            </select>
            <span id="zr-ket" class="text-[10px] text-slate-400 font-semibold leading-snug"></span>
        </label>
    </div>

    <div id="zr-status" class="text-[11px] font-bold text-slate-500 flex items-center gap-2">
        <i class="fas fa-spinner fa-spin text-sky-500"></i> Memuat data zona rawan…
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach ([
            'tinggi' => ['Bahaya Tinggi', 'bg-rose-50 border-rose-200', 'text-rose-600', 'fa-exclamation-triangle'],
            'sedang' => ['Bahaya Sedang', 'bg-amber-50 border-amber-200', 'text-amber-600', 'fa-exclamation-circle'],
            'rendah' => ['Rendah / Aman', 'bg-emerald-50 border-emerald-200', 'text-emerald-600', 'fa-check-circle'],
            'belum'  => ['Belum Dianalisis', 'bg-slate-50 border-slate-200', 'text-slate-500', 'fa-hourglass-half'],
        ] as $kunci => [$judul, $kotak, $warna, $ikon])
            <div class="rounded-2xl border {{ $kotak }} p-4 space-y-1">
                <div class="flex items-center justify-between">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider {{ $warna }}">{{ $judul }}</span>
                    <i class="fas {{ $ikon }} {{ $warna }} text-sm"></i>
                </div>
                <p class="text-2xl sm:text-3xl font-black text-slate-900"><span data-zr="{{ $kunci }}-warga">–</span> <span class="text-xs font-bold text-slate-500">jiwa</span></p>
                <p class="text-[11px] font-semibold text-slate-500"><span data-zr="{{ $kunci }}-rumah">–</span> rumah</p>
            </div>
        @endforeach
    </div>

    <div class="rounded-2xl border border-rose-100 bg-rose-50/40 p-4">
        <p class="text-[10px] font-extrabold uppercase tracking-wider text-rose-700 mb-3">
            Kelompok rentan di zona bahaya tinggi &amp; sedang — <span id="zr-label-rentan" class="normal-case">semua bahaya</span>
        </p>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            @foreach (['lansia' => ['Lansia (≥60 thn)', 'text-amber-600'], 'balita' => ['Balita (≤5 thn)', 'text-rose-600'], 'hamil' => ['Ibu Hamil', 'text-purple-600'], 'disabilitas' => ['Disabilitas', 'text-emerald-600']] as $kunci => [$judul, $warna])
                <div class="rounded-xl bg-white border border-slate-200 px-3 py-2">
                    <p class="text-[10px] font-bold text-slate-500">{{ $judul }}</p>
                    <p class="text-xl font-black {{ $warna }}" data-zr="rentan-{{ $kunci }}">–</p>
                </div>
            @endforeach
        </div>
    </div>

    <div>
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
            <p class="text-[11px] font-extrabold uppercase tracking-wider text-slate-700">Perbandingan setiap jenis bahaya (jumlah penduduk)</p>
            <p class="text-[10px] text-slate-400 font-semibold">Tekan batang untuk melihat rincian jenis bahaya tersebut</p>
        </div>
        <div class="relative w-full" style="height: 340px;"><canvas id="zr-chart"></canvas></div>
    </div>

    <p id="zr-catatan" class="text-[11px] text-slate-500 hidden"></p>
</div>

@once
@push('scripts')
<script>
(function () {
    var box = document.getElementById('zona-rawan');
    if (!box) return;

    var rekap = null, chart = null;
    var angka = function (n) { return Number(n || 0).toLocaleString('id-ID'); };
    var pilih = document.getElementById('zr-layer');
    var statusEl = document.getElementById('zr-status');

    function status(html) { statusEl.innerHTML = html; statusEl.classList.toggle('hidden', !html); }
    function isi(kunci, nilai) { box.querySelectorAll('[data-zr="' + kunci + '"]').forEach(function (el) { el.textContent = angka(nilai); }); }

    function tampilkan() {
        if (!rekap) return;
        var id = pilih.value, d = rekap.data[id];
        if (!d) return;
        isi('tinggi-warga', d.tinggi.warga); isi('tinggi-rumah', d.tinggi.rumah);
        isi('sedang-warga', d.sedang.warga); isi('sedang-rumah', d.sedang.rumah);
        isi('rendah-warga', d.rendah.warga + d.luar.warga); isi('rendah-rumah', d.rendah.rumah + d.luar.rumah);
        isi('belum-warga', d.belum.warga); isi('belum-rumah', d.belum.rumah);
        ['lansia', 'balita', 'hamil', 'disabilitas'].forEach(function (k) { isi('rentan-' + k, d.tinggi[k] + d.sedang[k]); });
        var opsi = pilih.options[pilih.selectedIndex];
        document.getElementById('zr-label-rentan').textContent = opsi ? opsi.text.toLowerCase() : '';
        document.getElementById('zr-ket').textContent = id === 'semua'
            ? 'Tingkat bahaya tertinggi dari semua jenis bahaya di rumah tersebut.'
            : (id === 'multi' ? 'Indeks multi-bahaya resmi dari BNPB (dipakai untuk zona merah/kuning/hijau di peta).' : 'Tingkat bahaya ' + opsi.text.toLowerCase() + ' saja.');
        gambarChart();
    }

    function gambarChart() {
        var baris = rekap.layers.filter(function (l) { return l.id !== 'semua' && l.id !== 'multi'; }).map(function (l) {
            var d = rekap.data[l.id];
            return { id: l.id, label: l.label, tinggi: d.tinggi.warga, sedang: d.sedang.warga, rendah: d.rendah.warga + d.luar.warga, belum: d.belum.warga };
        }).sort(function (a, b) { return (b.tinggi * 1000 + b.sedang) - (a.tinggi * 1000 + a.sedang); });

        var warnaBatas = baris.map(function (b) { return b.id === pilih.value ? '#0f172a' : 'transparent'; });
        var set = function (label, key, warna) {
            return { label: label, data: baris.map(function (b) { return b[key]; }), backgroundColor: warna, borderColor: warnaBatas, borderWidth: 2, borderSkipped: false };
        };
        var data = {
            labels: baris.map(function (b) { return b.label; }),
            datasets: [set('Tinggi', 'tinggi', '#e11d48'), set('Sedang', 'sedang', '#f59e0b'), set('Rendah / aman', 'rendah', '#10b981'), set('Belum dianalisis', 'belum', '#cbd5e1')]
        };
        if (chart) { chart.data = data; chart.update(); return; }
        chart = new Chart(document.getElementById('zr-chart'), {
            type: 'bar',
            data: data,
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                scales: { x: { stacked: true, beginAtZero: true, ticks: { precision: 0 }, grid: { color: '#f1f5f9' } }, y: { stacked: true, grid: { display: false }, ticks: { font: { weight: 'bold', size: 11 } } } },
                plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } },
                           tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': ' + angka(c.raw) + ' jiwa'; } } } },
                onClick: function (e, el) {
                    if (!el.length) return;
                    var label = chart.data.labels[el[0].index];
                    var l = rekap.layers.find(function (x) { return x.label === label; });
                    if (l) { pilih.value = l.id; tampilkan(); }
                }
            }
        });
    }

    function muat() {
        return fetch(box.dataset.rekapUrl, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (res) { if (!res.ok) throw new Error(); return res.json(); })
            .then(function (hasil) {
                var pertama = !rekap;
                rekap = hasil;
                if (pertama) {
                    pilih.innerHTML = '';
                    hasil.layers.forEach(function (l) { var o = document.createElement('option'); o.value = l.id; o.textContent = l.label; pilih.appendChild(o); });
                    pilih.value = hasil.layer_utama;
                }
                var catatan = document.getElementById('zr-catatan');
                if (hasil.warga_tanpa_titik > 0) {
                    catatan.innerHTML = '<i class="fas fa-info-circle"></i> ' + angka(hasil.warga_tanpa_titik) +
                        ' jiwa belum dihitung karena rumahnya belum memiliki titik lokasi di peta (tandai lewat Edit Data).';
                    catatan.classList.remove('hidden');
                } else {
                    catatan.classList.add('hidden');
                }
                tampilkan();
                return hasil;
            });
    }

    // Analisis bertahap rumah yang belum punya data per jenis bahaya (paling banyak 40 rumah per kunjungan halaman)
    function analisis(daftar) {
        var antre = daftar.slice(0, 40), total = antre.length, selesai = 0, gagal = 0, aktif = 0, sejakMuat = 0;
        if (!total) { status(''); return; }

        function maju() {
            status('<i class="fas fa-spinner fa-spin text-sky-500"></i> <span class="text-sky-700">Menganalisis jenis bahaya per rumah dari InaRISK… ' +
                selesai + '/' + total + ' rumah</span>');
            while (aktif < 2 && antre.length) {
                var id = antre.shift(); aktif++;
                fetch(box.dataset.analisisUrl.replace('__ID__', id), {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'X-CSRF-TOKEN': box.dataset.csrf, 'Accept': 'application/json' }
                }).then(function (res) { if (!res.ok) throw new Error(); return res.json(); })
                  .then(function (h) { if (h.gagal && h.gagal.length) gagal++; })
                  .catch(function () { gagal++; })
                  .then(function () {
                      aktif--; selesai++; sejakMuat++;
                      if (sejakMuat >= 3 || selesai === total) { sejakMuat = 0; muat(); }
                      if (selesai === total) {
                          var sisa = (rekap ? rekap.jumlah_perlu_analisis : 0);
                          status(gagal || sisa
                              ? '<i class="fas fa-exclamation-triangle text-amber-500"></i> <span class="text-amber-700">Sebagian rumah belum selesai dianalisis (server InaRISK sibuk atau antrean masih ada). Analisis dilanjutkan saat halaman dibuka lagi.</span>'
                              : '<i class="fas fa-check-circle text-emerald-500"></i> <span class="text-emerald-700">Semua rumah sudah dianalisis dari InaRISK BNPB.</span>');
                      } else {
                          maju();
                      }
                  });
            }
        }
        maju();
    }

    pilih.addEventListener('change', tampilkan);

    document.addEventListener('DOMContentLoaded', function () {
        muat().then(function (hasil) {
            if (hasil.rumah_bertitik === 0) {
                status('<i class="fas fa-info-circle text-slate-400"></i> Belum ada rumah bertitik lokasi di wilayah ini.');
            } else {
                analisis(hasil.perlu_analisis);
            }
        }).catch(function () {
            status('<i class="fas fa-exclamation-triangle text-rose-500"></i> <span class="text-rose-600">Data zona rawan gagal dimuat. Muat ulang halaman.</span>');
        });
    });
})();
</script>
@endpush
@endonce
