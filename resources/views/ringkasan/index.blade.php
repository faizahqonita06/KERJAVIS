@extends(auth()->check() ? 'layouts.app' : 'layouts.public')

@section('title', 'Ringkasan — ' . config('app.name'))

@section('content')
<style>
    [x-cloak] { display: none !important; }
    .rk-sticky { position: sticky; top: .5rem; z-index: 5; box-shadow: 0 2px 8px rgba(20, 38, 42, .06); }
    .rk-filters { display: flex; flex-wrap: wrap; gap: 1rem 1.5rem; align-items: flex-end; }
    .rk-filters .filter-select { min-width: 150px; }
    .rk-canvas { position: relative; width: 100%; }
    .rk-note { margin: 0; font-size: .78rem; color: var(--mut); }
    .rk-delta { margin-top: .35rem; font-size: .8rem; font-weight: 600; }
    .delta-good { color: var(--ok); }
    .delta-bad { color: var(--wn); }
    .delta-neutral, .delta-none { color: var(--mut); }
    .rk-h2 { font-size: 1.15rem; font-weight: 700; color: var(--ink); margin: 0 0 .25rem 0; }
    .rk-sub { font-size: .8rem; color: var(--mut); }
    .rk-controls { display: flex; align-items: center; gap: .75rem 1rem; flex-wrap: wrap; }
    .rk-controls .filter-select { min-width: 90px; padding-top: .35rem; padding-bottom: .35rem; }
    .rk-controls label { font-size: .78rem; color: var(--mut); }
    .rk-info { list-style: none; margin: 0; padding: 0; display: grid; gap: .6rem; font-size: .82rem; color: var(--ink); }
    .rk-info li { border-top: 1px solid var(--line); padding-top: .6rem; }
    .rk-info li:first-child { border-top: 0; padding-top: 0; }
    .rk-chip { display: inline-block; font-size: .7rem; font-weight: 700; padding: .1rem .5rem; border-radius: 999px; background: var(--wnb); color: var(--wn); margin-left: .4rem; }
    @media (max-width: 640px) { .rk-sticky { position: static; } }
</style>

<div class="{{ auth()->check() ? '' : 'landing-container' }}" style="{{ auth()->check() ? '' : 'padding-top: 2rem; padding-bottom: 3.5rem;' }}">
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">

        <!-- Banner Data Contoh -->
        @if($hasSampleData)
        <div class="sample-data-banner" role="alert">
            <svg class="nav-icon" style="stroke: var(--wn); width: 1.25rem; height: 1.25rem;" viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="12" r="10" />
                <line x1="12" y1="8" x2="12" y2="12" />
                <line x1="12" y1="16" x2="12.01" y2="16" />
            </svg>
            <span>
                <strong>Data contoh:</strong> terdapat data tahunan yang ditandai sebagai data contoh, bukan data resmi BPS Kota Palembang.
            </span>
        </div>
        @endif

        <!-- Flash message -->
        @if(session('success'))
        <div style="background-color: var(--okb); border: 1px solid var(--ok); color: var(--ok); padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.875rem;">
            {{ session('success') }}
        </div>
        @endif

        <!-- Page Header -->
        <div>
            <h1 style="font-size: 1.6rem; font-weight: 700; margin: 0 0 0.25rem 0; color: var(--ink);">
                Ringkasan Indikator Ketenagakerjaan
            </h1>
            <p style="margin: 0; color: var(--mut); font-size: 0.9rem;">
                Badan Pusat Statistik Kota Palembang
            </p>
        </div>

        @if(empty($ringkasanData['years']))
        <div class="card" style="text-align: center; padding: 2.5rem 1.5rem;">
            <p style="margin: 0 0 1rem 0; font-size: 1rem; color: var(--mut);">
                Belum ada data, silakan impor berkas Excel tahunan terlebih dahulu.
            </p>
            @if(auth()->check() && auth()->user()->canImport())
            <a href="{{ route('impor-data') }}" class="btn btn-primary">Buka Impor Data</a>
            @endif
        </div>
        @else

        <div x-data="ringkasanApp" x-cloak style="display: flex; flex-direction: column; gap: 1.5rem;">

            <div class="card" x-show="chartError" role="alert" style="border-color: var(--wn);">
                <p style="margin: 0; color: var(--wn); font-size: .9rem;">
                    Grafik gagal dimuat. Pustaka Chart.js tidak dapat diunduh, periksa koneksi internet lalu muat ulang halaman.
                </p>
            </div>

            <!-- ============ FILTER GLOBAL ============ -->
            <div class="filter-card rk-sticky">
                <div class="rk-filters">
                    <div class="filter-group">
                        <label for="rk-tahun" class="filter-label">Tahun utama</label>
                        <select id="rk-tahun" class="filter-select" x-model.number="tahun">
                            <template x-for="y in yearsDesc" :key="y">
                                <option :value="y" x-text="y"></option>
                            </template>
                        </select>
                    </div>

                    <div class="filter-group" x-show="years.length > 1">
                        <label for="rk-banding" class="filter-label">Tahun pembanding</label>
                        <select id="rk-banding" class="filter-select" x-model.number="banding">
                            <option value="">Tanpa pembanding</option>
                            <template x-for="y in yearsDesc" :key="'b' + y">
                                <option :value="y" x-text="y" :disabled="y === tahun"></option>
                            </template>
                        </select>
                    </div>

                    <div class="filter-group">
                        <span class="filter-label">Jenis kelamin</span>
                        <div class="chart-tabs" role="group" aria-label="Jenis kelamin">
                            <button type="button" class="chart-tab-btn" :class="{ 'active': jk === 'semua' }" @click="jk = 'semua'">Semua</button>
                            <button type="button" class="chart-tab-btn" :class="{ 'active': jk === 'laki_laki' }" @click="jk = 'laki_laki'">Laki-laki</button>
                            <button type="button" class="chart-tab-btn" :class="{ 'active': jk === 'perempuan' }" @click="jk = 'perempuan'">Perempuan</button>
                        </div>
                    </div>

                    <div class="filter-group">
                        <button type="button" class="btn btn-secondary" @click="reset()">Reset</button>
                    </div>
                </div>
                <p class="rk-note" style="margin-top: .6rem;" x-show="years.length === 1">
                    Baru ada satu tahun data. Perbandingan dan selisih antar tahun muncul setelah tahun berikutnya diimpor.
                </p>
            </div>

            <!-- ============ 1. KPI ============ -->
            <div>
                <div class="kpi-grid">
                    <template x-for="k in kpis" :key="k.key">
                        <div class="kpi-card">
                            <div>
                                <div class="kpi-title" x-text="k.title"></div>
                                <div class="kpi-value" x-text="k.value"></div>
                            </div>
                        </div>
                    </template>
                </div>
                <p class="rk-note" style="margin-top: .6rem;" x-text="konteks"></p>
            </div>

            <!-- ============ 2. TREN ============ -->
            <div class="chart-container">
                <div class="chart-header">
                    <div>
                        <h2 class="rk-h2" x-text="'Tren ' + IND[tren] + ' antar tahun'"></h2>
                        <div class="rk-sub">Selalu menampilkan total, laki-laki, dan perempuan (tidak mengikuti filter jenis kelamin).</div>
                    </div>
                    <div class="rk-controls">
                        <div class="chart-tabs" role="group" aria-label="Indikator tren">
                            <button type="button" class="chart-tab-btn" :class="{ 'active': tren === 'tpt' }" @click="tren = 'tpt'">TPT</button>
                            <button type="button" class="chart-tab-btn" :class="{ 'active': tren === 'tpak' }" @click="tren = 'tpak'">TPAK</button>
                            <button type="button" class="chart-tab-btn" :class="{ 'active': tren === 'tkk' }" @click="tren = 'tkk'">TKK</button>
                        </div>
                        <div class="rk-controls" x-show="years.length > 2">
                            <label for="rk-dari">Dari</label>
                            <select id="rk-dari" class="filter-select" x-model.number="dari">
                                <template x-for="y in years" :key="'d' + y"><option :value="y" x-text="y"></option></template>
                            </select>
                            <label for="rk-sampai">sampai</label>
                            <select id="rk-sampai" class="filter-select" x-model.number="sampai">
                                <template x-for="y in years" :key="'s' + y"><option :value="y" x-text="y"></option></template>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="rk-canvas" style="height: 340px;">
                    <canvas id="ch-tren" role="img" aria-label="Grafik garis tren indikator ketenagakerjaan antar tahun"></canvas>
                </div>
                <p class="rk-note" style="margin-top: .5rem;" x-show="years.length === 1">Dengan satu tahun data, grafik hanya menampilkan satu titik.</p>
            </div>

            <!-- ============ 3. PROFIL UMUR ============ -->
            <div class="chart-container">
                <div class="chart-header">
                    <div>
                        <h2 class="rk-h2" x-text="'Profil ' + IND[umurInd] + ' menurut kelompok umur'"></h2>
                        <div class="rk-sub" x-text="umurDesc"></div>
                    </div>
                    <div class="rk-controls">
                        <div class="chart-tabs" role="group" aria-label="Indikator profil umur">
                            <button type="button" class="chart-tab-btn" :class="{ 'active': umurInd === 'tpak' }" @click="umurInd = 'tpak'">TPAK</button>
                            <button type="button" class="chart-tab-btn" :class="{ 'active': umurInd === 'tkk' }" @click="umurInd = 'tkk'">TKK</button>
                            <button type="button" class="chart-tab-btn" :class="{ 'active': umurInd === 'tpt' }" @click="umurInd = 'tpt'">TPT</button>
                        </div>
                        <div class="chart-tabs" role="group" aria-label="Mode perbandingan">
                            <button type="button" class="chart-tab-btn" :class="{ 'active': umurMode === 'tahun' }" @click="umurMode = 'tahun'">Bandingkan tahun</button>
                            <button type="button" class="chart-tab-btn" :class="{ 'active': umurMode === 'jk' }" @click="umurMode = 'jk'">Laki-laki vs perempuan</button>
                        </div>
                    </div>
                </div>
                <div class="rk-canvas" style="height: 360px;">
                    <canvas id="ch-umur" role="img" aria-label="Grafik batang indikator menurut kelompok umur"></canvas>
                </div>
            </div>

            <!-- ============ 5. TPT PENDIDIKAN ============ -->
            <div class="card">
                <div class="chart-header">
                    <div>
                        <h2 class="rk-h2">TPT Menurut Pendidikan (6 Kelompok)</h2>
                        <div class="rk-sub">Total laki-laki dan perempuan; tidak mengikuti filter jenis kelamin.</div>
                    </div>
                </div>
                <div class="rk-canvas" :style="'height:' + pendHeight + 'px'">
                    <canvas id="ch-pend" role="img" aria-label="Grafik TPT menurut kelompok pendidikan"></canvas>
                </div>
                <p class="rk-note" style="margin-top: .5rem;">
                    Kategori pendidikan digabung ke 6 kelompok agar sebanding antar tahun (D-IV, S1, S2, S3 digabung ke Universitas).
                </p>
            </div>

            <!-- ============ 6. INFO DATA & CATATAN DEFINISI ============ -->
            <div class="card">
                <h3 style="font-size: 1rem; font-weight: 700; margin: 0 0 .75rem 0; color: var(--ink);">Informasi Data</h3>
                <ul class="rk-info">
                    <template x-for="m in infoTahun" :key="m.tahun">
                        <li>
                            <strong x-text="'Tahun ' + m.tahun"></strong>
                            <span class="rk-chip" x-show="m.sample">Data contoh</span>
                            <div class="rk-sub" x-text="'Sumber: ' + m.sumber + ' · Berkas: ' + m.file + ' · Diunggah: ' + m.diunggah"></div>
                            <div x-show="m.catatan" style="margin-top: .3rem;">
                                <strong>Catatan definisi/metode:</strong> <span x-text="m.catatan"></span>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>
        </div>

        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.js"></script>
        <script>
            document.addEventListener('alpine:init', function () {
                var DATA = window.__RINGKASAN_DATA__ || {};
                var INIT = window.__RINGKASAN_INITIAL_STATE__ || {};
                var YEARS = (DATA.years || []).map(Number).sort(function (a, b) { return a - b; });
                var CAT = DATA.categories || {};
                var BY = DATA.by_year || {};
                var META = DATA.meta || {};

                var nf2 = new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                var nf0 = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
                var pct = function (v) { return (v === null || v === undefined || isNaN(v)) ? '–' : nf2.format(v) + '%'; };
                var css = function (n) { return getComputedStyle(document.documentElement).getPropertyValue(n).trim(); };

                var JK = { semua: 'Semua', laki_laki: 'Laki-laki', perempuan: 'Perempuan' };
                var IND = { tpt: 'TPT', tpak: 'TPAK', tkk: 'TKK' };
                var TABS = ['lapangan_usaha', 'status_pekerjaan', 'jam_kerja', 'kualitas'];
                var PALETTE = ['#0E4A4F', '#2B7F86', '#7FB7BC', '#C8402B', '#E39A8C', '#9AA9AB'];
                var C_NOW = '#1F6F77';
                var C_PREV = '#B8C6C7';
                var charts = {};

                function yr(y) { return BY[String(y)] || null; }
                function u(y, jk, key) {
                    var d = yr(y);
                    if (!d || !d.utama || !d.utama[jk]) return null;
                    var v = d.utama[jk][key];
                    return (v === undefined) ? null : v;
                }
                function listVal(y, path, kategori, field) {
                    var d = yr(y);
                    if (!d) return null;
                    var arr = d;
                    for (var i = 0; i < path.length; i++) {
                        arr = arr && arr[path[i]];
                    }
                    if (!Array.isArray(arr)) return null;
                    for (var j = 0; j < arr.length; j++) {
                        if (arr[j].kategori === kategori) {
                            var v = arr[j][field];
                            return (v === undefined) ? null : v;
                        }
                    }
                    return null;
                }
                function prevYear(y) {
                    var i = YEARS.indexOf(y);
                    return i > 0 ? YEARS[i - 1] : '';
                }
                function normJk(v) {
                    if (!v) return null;
                    v = String(v).toLowerCase().replace('-', '_');
                    if (v === 'laki_laki' || v === 'laki' || v === 'l') return 'laki_laki';
                    if (v === 'perempuan' || v === 'p') return 'perempuan';
                    if (v === 'semua') return 'semua';
                    return null;
                }
                function asYear(v) {
                    var n = parseInt(v, 10);
                    return YEARS.indexOf(n) >= 0 ? n : null;
                }
                function wrap(text, max) {
                    var words = String(text).split(' ');
                    var lines = [];
                    var cur = '';
                    words.forEach(function (w) {
                        if ((cur + ' ' + w).trim().length > max && cur) {
                            lines.push(cur);
                            cur = w;
                        } else {
                            cur = (cur + ' ' + w).trim();
                        }
                    });
                    if (cur) lines.push(cur);
                    return lines.length > 1 ? lines : (lines[0] || '');
                }
                function deltaInfo(cur, prev, kind, higherIsBetter, cmp) {
                    if (!cmp) return { delta: 'Tanpa pembanding', cls: 'none' };
                    if (cur === null || prev === null) return { delta: 'Data pembanding tidak tersedia', cls: 'none' };
                    var d;
                    if (kind === 'pct') {
                        d = cur - prev;
                    } else {
                        if (!prev) return { delta: 'Data pembanding tidak tersedia', cls: 'none' };
                        d = (cur - prev) / prev * 100;
                    }
                    d = Math.round(d * 100) / 100;
                    if (d === 0) return { delta: '■ Tidak berubah dari ' + cmp, cls: 'neutral' };
                    var arrow = d > 0 ? '▲' : '▼';
                    var unit = kind === 'pct' ? ' poin' : '%';
                    var cls = ((d > 0) === higherIsBetter) ? 'good' : 'bad';
                    return { delta: arrow + ' ' + nf2.format(Math.abs(d)) + unit + ' dari ' + cmp, cls: cls };
                }

                function opts(o) {
                    o = o || {};
                    var txt = css('--mut') || '#5C6F72';
                    var grid = css('--line') || '#D9E3E4';
                    var valueScale = {
                        beginAtZero: o.beginAtZero !== false,
                        grace: o.grace || 0,
                        stacked: !!o.stacked,
                        grid: { color: grid },
                        ticks: { color: txt, callback: function (v) { return nf0.format(v) + '%'; } },
                        title: o.title ? { display: true, text: o.title, color: txt } : { display: false }
                    };
                    if (o.max !== undefined) valueScale.max = o.max;
                    var catScale = { stacked: !!o.stacked, grid: { display: false }, ticks: { color: txt, autoSkip: false } };
                    return {
                        responsive: true,
                        maintainAspectRatio: false,
                        indexAxis: o.horizontal ? 'y' : 'x',
                        interaction: { mode: 'index', intersect: false, axis: o.horizontal ? 'y' : 'x' },
                        plugins: {
                            legend: { position: 'bottom', labels: { color: txt, boxWidth: 12 } },
                            tooltip: { callbacks: { label: function (c) { return c.dataset.label + ': ' + pct(c.raw); } } }
                        },
                        scales: o.horizontal ? { x: valueScale, y: catScale } : { x: catScale, y: valueScale }
                    };
                }

                function upsert(key, canvasId, type, data, options, sig) {
                    var el = document.getElementById(canvasId);
                    if (!el) return;
                    var ch = charts[key];
                    if (ch && ch._sig !== sig) {
                        ch.destroy();
                        ch = null;
                    }
                    if (!ch) {
                        ch = new Chart(el, { type: type, data: data, options: options });
                        ch._sig = sig;
                        charts[key] = ch;
                        return;
                    }
                    ch.data.labels = data.labels;
                    ch.data.datasets = data.datasets;
                    ch.options = options;
                    ch.update();
                    ch.resize();
                }

                Alpine.data('ringkasanApp', function () {
                    return {
                        years: YEARS,
                        IND: IND,
                        tahun: null, banding: '', jk: 'semua',
                        tren: 'tpt', dari: null, sampai: null,
                        umurInd: 'tpak', umurMode: 'tahun',
                        tabStruk: 'lapangan_usaha', strukView: 'tahun',
                        chartError: false,

                        defaults: function () {
                            var last = YEARS[YEARS.length - 1];
                            return {
                                tahun: last,
                                banding: prevYear(last),
                                jk: 'semua',
                                tren: 'tpt',
                                dari: YEARS[Math.max(0, YEARS.length - 5)],
                                sampai: last,
                                umurInd: 'tpak',
                                umurMode: 'tahun',
                                tabStruk: 'lapangan_usaha',
                                strukView: 'tahun'
                            };
                        },

                        init: function () {
                            var self = this;
                            var d = this.defaults();
                            var q = new URLSearchParams(window.location.search);

                            this.tahun = asYear(q.get('tahun')) || asYear(INIT.tahun) || d.tahun;
                            if (q.has('banding')) {
                                var b = q.get('banding');
                                this.banding = (b === '' || b === 'none') ? '' : (asYear(b) || prevYear(this.tahun));
                            } else {
                                this.banding = prevYear(this.tahun);
                            }
                            this.jk = normJk(q.get('jk')) || normJk(INIT.jk) || d.jk;
                            var tr = q.get('tren');
                            this.tren = IND[tr] ? tr : d.tren;
                            var ui = q.get('umur_ind');
                            this.umurInd = IND[ui] ? ui : d.umurInd;
                            this.umurMode = q.get('umur_mode') === 'jk' ? 'jk' : 'tahun';
                            var tb = q.get('tab');
                            this.tabStruk = TABS.indexOf(tb) >= 0 ? tb : d.tabStruk;
                            this.strukView = q.get('sv') === 'banding' ? 'banding' : 'tahun';
                            this.dari = asYear(q.get('dari')) || d.dari;
                            this.sampai = asYear(q.get('sampai')) || d.sampai;
                            this.sanitize();

                            this.$watch(function () {
                                return [self.tahun, self.banding, self.jk, self.tren, self.dari, self.sampai,
                                    self.umurInd, self.umurMode, self.tabStruk, self.strukView].join('|');
                            }, function () {
                                self.sanitize();
                                self.syncUrl();
                                self.$nextTick(function () { self.renderAll(); });
                            });

                            this.$nextTick(function () { self.renderAll(); });
                        },

                        reset: function () {
                            var d = this.defaults();
                            for (var k in d) { this[k] = d[k]; }
                        },

                        sanitize: function () {
                            if (this.dari > this.sampai) {
                                var t = this.dari;
                                this.dari = this.sampai;
                                this.sampai = t;
                            }
                            if (this.banding !== '' && this.banding === this.tahun) {
                                this.banding = prevYear(this.tahun);
                            }
                            if (this.strukView === 'banding' && this.cmp === '') {
                                this.strukView = 'tahun';
                            }
                        },

                        syncUrl: function () {
                            var p = new URLSearchParams();
                            p.set('tahun', this.tahun);
                            p.set('banding', this.banding === '' ? 'none' : this.banding);
                            p.set('jk', this.jk);
                            p.set('tren', this.tren);
                            p.set('dari', this.dari);
                            p.set('sampai', this.sampai);
                            p.set('umur_ind', this.umurInd);
                            p.set('umur_mode', this.umurMode);
                            p.set('tab', this.tabStruk);
                            p.set('sv', this.strukView);
                            window.history.replaceState(null, '', window.location.pathname + '?' + p.toString());
                        },

                        /* ---------- getter ---------- */
                        get yearsDesc() { return YEARS.slice().reverse(); },
                        get cmp() {
                            return (this.banding !== '' && this.banding !== this.tahun && YEARS.indexOf(this.banding) >= 0) ? this.banding : '';
                        },
                        get jkLabel() { return JK[this.jk]; },
                        get rangeYears() {
                            var a = this.dari, b = this.sampai;
                            return YEARS.filter(function (y) { return y >= a && y <= b; });
                        },
                        get kpis() {
                            var self = this;
                            var defs = [
                                ['tpt', 'Tingkat Pengangguran Terbuka (TPT)', 'pct', false],
                                ['tpak', 'Tingkat Partisipasi Angkatan Kerja (TPAK)', 'pct', true],
                                ['tkk', 'Tingkat Kesempatan Kerja (TKK)', 'pct', true],
                                ['penduduk_bekerja', 'Penduduk Bekerja', 'num', true]
                            ];
                            return defs.map(function (d) {
                                var cur = u(self.tahun, self.jk, d[0]);
                                var prev = self.cmp ? u(self.cmp, self.jk, d[0]) : null;
                                var info = deltaInfo(cur, prev, d[2], d[3], self.cmp);
                                return {
                                    key: d[0],
                                    title: d[1],
                                    value: d[2] === 'num' ? (cur === null ? '–' : nf0.format(cur)) : pct(cur),
                                    delta: info.delta,
                                    cls: info.cls
                                };
                            });
                        },
                        get konteks() {
                            var a = u(this.tahun, this.jk, 'usia_kerja');
                            var b = u(this.tahun, this.jk, 'angkatan_kerja');
                            return 'Konteks ' + this.tahun + ' (' + this.jkLabel + '): penduduk usia kerja ' +
                                (a === null ? '–' : nf0.format(a)) + ' orang, angkatan kerja ' +
                                (b === null ? '–' : nf0.format(b)) + ' orang.';
                        },
                        get umurDesc() {
                            if (this.umurMode === 'jk') {
                                return 'Laki-laki dan perempuan, tahun ' + this.tahun + '.';
                            }
                            return this.cmp
                                ? 'Tahun ' + this.tahun + ' dibandingkan tahun ' + this.cmp + ' (' + this.jkLabel + ').'
                                : 'Tahun ' + this.tahun + ' (' + this.jkLabel + ').';
                        },
                        get strukDesc() {
                            if (this.tabStruk === 'kualitas') {
                                return 'Persentase terhadap penduduk bekerja (' + this.jkLabel + ').';
                            }
                            return 'Persentase penduduk bekerja, total laki-laki dan perempuan (tidak mengikuti filter jenis kelamin).';
                        },
                        get strukCats() { return CAT[this.tabStruk] || []; },
                        get strukHeight() {
                            if (this.strukView === 'banding' && this.tabStruk !== 'kualitas') {
                                return Math.max(260, 90 + this.strukCats.length * 62);
                            }
                            return 360;
                        },
                        get pendHeight() {
                            var n = (CAT.pendidikan || []).length;
                            return Math.max(260, 90 + n * (this.cmp ? 58 : 38));
                        },
                        get infoTahun() {
                            return [this.tahun, this.cmp].filter(function (y) { return y !== '' && y !== null; }).map(function (y) {
                                var m = META[String(y)] || {};
                                return {
                                    tahun: y,
                                    sumber: m.sumber || '–',
                                    file: m.nama_file || '–',
                                    diunggah: m.diunggah_pada || '–',
                                    sample: !!m.is_sample,
                                    catatan: m.catatan_definisi || ''
                                };
                            });
                        },

                        /* ---------- grafik ---------- */
                        renderAll: function () {
                            if (typeof Chart === 'undefined') {
                                this.chartError = true;
                                return;
                            }
                            if (!Chart._rkInit) {
                                Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
                                Chart.defaults.font.size = 12;
                                Chart._rkInit = true;
                            }
                            this.renderTren();
                            this.renderUmur();
                            this.renderStruk();
                            this.renderPend();
                        },

                        renderTren: function () {
                            var self = this;
                            var ys = this.rangeYears;
                            var series = [['semua', 'Total', '#0E4A4F'], ['laki_laki', 'Laki-laki', '#2B7F86'], ['perempuan', 'Perempuan', '#C8402B']];
                            var datasets = series.map(function (s) {
                                return {
                                    label: s[1],
                                    data: ys.map(function (y) { return u(y, s[0], self.tren); }),
                                    borderColor: s[2],
                                    backgroundColor: s[2],
                                    tension: 0.25,
                                    spanGaps: false,
                                    borderWidth: s[0] === 'semua' ? 3 : 2,
                                    pointRadius: ys.map(function (y) { return (y === self.tahun || y === self.cmp) ? 6 : 3; }),
                                    pointHoverRadius: 7
                                };
                            });
                            upsert('tren', 'ch-tren', 'line',
                                { labels: ys.map(String), datasets: datasets },
                                opts({ beginAtZero: false, grace: '10%', title: IND[this.tren] + ' (%)' }), 'line');
                        },

                        renderUmur: function () {
                            var self = this;
                            var cats = CAT.umur || [];
                            var ind = this.umurInd;
                            var get = function (y, jk) {
                                return cats.map(function (c) {
                                    var d = yr(y);
                                    var arr = (d && d.umur && d.umur[jk]) || [];
                                    for (var i = 0; i < arr.length; i++) {
                                        if (arr[i].kategori === c) return arr[i][ind] === undefined ? null : arr[i][ind];
                                    }
                                    return null;
                                });
                            };
                            var datasets = [];
                            if (this.umurMode === 'jk') {
                                datasets.push({ label: 'Laki-laki', data: get(this.tahun, 'laki_laki'), backgroundColor: C_NOW });
                                datasets.push({ label: 'Perempuan', data: get(this.tahun, 'perempuan'), backgroundColor: '#C8402B' });
                            } else {
                                if (this.cmp) datasets.push({ label: String(this.cmp), data: get(this.cmp, this.jk), backgroundColor: C_PREV });
                                datasets.push({ label: String(this.tahun), data: get(this.tahun, this.jk), backgroundColor: C_NOW });
                            }
                            upsert('umur', 'ch-umur', 'bar', { labels: cats, datasets: datasets },
                                opts({ title: IND[this.umurInd] + ' (%)' }), 'bar-v');
                        },

                        renderStruk: function () {
                            var self = this;
                            var tab = this.tabStruk;
                            var ys = this.rangeYears;

                            if (tab === 'kualitas') {
                                var items = [['pct_informal', 'Pekerja informal'], ['pct_setengah_penganggur', 'Setengah penganggur'], ['pct_paruh_waktu', 'Pekerja paruh waktu']];
                                if (this.strukView === 'tahun') {
                                    var ds = items.map(function (it, i) {
                                        return {
                                            label: it[1],
                                            data: ys.map(function (y) { return u(y, self.jk, it[0]); }),
                                            borderColor: PALETTE[i], backgroundColor: PALETTE[i],
                                            tension: 0.25, borderWidth: 2, pointRadius: 4, spanGaps: false
                                        };
                                    });
                                    upsert('struk', 'ch-struk', 'line', { labels: ys.map(String), datasets: ds },
                                        opts({ title: '% dari penduduk bekerja' }), 'line');
                                } else {
                                    var ds2 = [];
                                    var mk = function (y, color) {
                                        return { label: String(y), data: items.map(function (it) { return u(y, self.jk, it[0]); }), backgroundColor: color };
                                    };
                                    if (this.cmp) ds2.push(mk(this.cmp, C_PREV));
                                    ds2.push(mk(this.tahun, C_NOW));
                                    upsert('struk', 'ch-struk', 'bar',
                                        { labels: items.map(function (it) { return it[1]; }), datasets: ds2 },
                                        opts({ title: '% dari penduduk bekerja' }), 'bar-v');
                                }
                                return;
                            }

                            var cats = CAT[tab] || [];
                            var val = function (y, c) { return listVal(y, ['struktur', tab], c, 'persen'); };

                            if (this.strukView === 'tahun') {
                                var ds3 = cats.map(function (c, i) {
                                    return {
                                        label: c,
                                        data: ys.map(function (y) { return val(y, c); }),
                                        backgroundColor: PALETTE[i % PALETTE.length]
                                    };
                                });
                                upsert('struk', 'ch-struk', 'bar', { labels: ys.map(String), datasets: ds3 },
                                    opts({ stacked: true, max: 100, title: '% penduduk bekerja' }), 'bar-stack');
                            } else {
                                var labels = cats.map(function (c) { return wrap(c, 34); });
                                var ds4 = [];
                                var mk2 = function (y, color) {
                                    return { label: String(y), data: cats.map(function (c) { return val(y, c); }), backgroundColor: color };
                                };
                                if (this.cmp) ds4.push(mk2(this.cmp, C_PREV));
                                ds4.push(mk2(this.tahun, C_NOW));
                                upsert('struk', 'ch-struk', 'bar', { labels: labels, datasets: ds4 },
                                    opts({ horizontal: true, title: '% penduduk bekerja' }), 'bar-h');
                            }
                        },

                        renderPend: function () {
                            var self = this;
                            var cats = CAT.pendidikan || [];
                            var labels = cats.map(function (c) { return wrap(c, 30); });
                            var val = function (y, c) { return listVal(y, ['pendidikan'], c, 'tpt'); };
                            var ds = [];
                            var mk = function (y, color) {
                                return { label: String(y), data: cats.map(function (c) { return val(y, c); }), backgroundColor: color };
                            };
                            if (this.cmp) ds.push(mk(this.cmp, C_PREV));
                            ds.push(mk(this.tahun, C_NOW));
                            upsert('pend', 'ch-pend', 'bar', { labels: labels, datasets: ds },
                                opts({ horizontal: true, title: 'TPT (%)' }), 'bar-h');
                        }
                    };
                });
            });
        </script>
        @endif

        <script>
            window.__RINGKASAN_DATA__ = {{ \Illuminate\Support\Js::from($ringkasanData) }};
            window.__RINGKASAN_INITIAL_STATE__ = {{ \Illuminate\Support\Js::from($initialState) }};
        </script>
    </div>
</div>
@endsection