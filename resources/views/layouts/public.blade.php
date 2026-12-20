<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', config('app.name'))</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700&display=swap" rel="stylesheet">
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
@stack('styles')
</head>
<body>
@include('partials.header')

<style>
/* Peta variabel lama (dipakai di view Ringkasan & Tabel Statistik) ke palet baru */
:root{--pri:#1F6F77;--wn:#C8402B;--wnb:#FCEBE7;--ok:#1E7A4A;--okb:#E6F4EC;--mut:var(--muted)}

.landing-container{padding-left:0;padding-right:0}
.nav-icon{fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex:none}

.sample-data-banner{display:flex;gap:10px;align-items:flex-start;background:var(--wnb);border:1px solid var(--wn);color:var(--ink);border-radius:8px;padding:12px 14px;font-size:14px}

.card,.chart-container,.filter-card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:18px}

/* Filter */
.filter-grid{display:grid;grid-template-columns:repeat(4,1fr) auto;gap:14px;align-items:end}
.filter-group{display:flex;flex-direction:column;gap:6px}
.filter-label{font-size:13px;font-weight:700;color:var(--ink)}
.filter-select{height:42px;border:1px solid var(--line);background:var(--bg);border-radius:6px;padding:0 10px;font:inherit;font-size:14px;color:var(--ink);width:100%}
.filter-select:focus{outline:none;border-color:var(--teal);background:#fff;box-shadow:0 0 0 3px #E3F0F1}
.filter-select:disabled{opacity:.5;cursor:not-allowed}

/* Tombol */
.btn{display:inline-flex;align-items:center;justify-content:center;height:42px;padding:0 20px;border-radius:6px;border:1px solid transparent;font:inherit;font-size:14px;font-weight:700;text-decoration:none;cursor:pointer}
.btn-primary{background:var(--ampera);color:#fff}
.btn-primary:hover{filter:brightness(.92)}
.btn-secondary{background:#fff;color:var(--musi);border-color:var(--line)}
.btn-secondary:hover{border-color:var(--musi)}
.btn:focus-visible,.chart-tab-btn:focus-visible{outline:3px solid var(--musi);outline-offset:2px}

/* KPI */
.kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px}
.kpi-card{background:var(--card);border:1px solid var(--line);border-top:3px solid var(--musi);border-radius:0 0 10px 10px;padding:14px 16px}
.kpi-title{font-size:13px;color:var(--muted)}
.kpi-value{font-size:28px;font-weight:700;color:var(--musi);line-height:1.3}

/* Grafik */
.chart-header{display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:14px;margin-bottom:16px}
.chart-legend{display:flex;gap:14px;font-size:13px;color:var(--muted)}
.legend-dot{display:inline-block;width:10px;height:10px;border-radius:2px}
.chart-tabs{display:inline-flex;background:var(--bg);border:1px solid var(--line);border-radius:8px;padding:3px;gap:2px;flex-wrap:wrap}
.chart-tab-btn{border:0;background:none;padding:7px 14px;border-radius:6px;font:inherit;font-size:13px;font-weight:500;color:var(--muted);cursor:pointer}
.chart-tab-btn:hover{color:var(--musi)}
.chart-tab-btn.active{background:var(--musi);color:#fff;font-weight:700}

.grouped-bars-wrapper{display:flex;align-items:flex-end;gap:18px;min-height:240px;padding:28px 4px 0;overflow-x:auto;border-bottom:1px solid var(--line)}
.bar-group{display:flex;flex-direction:column;align-items:center;gap:6px;padding:0 6px;border-radius:6px 6px 0 0;transition:opacity .15s}
.bar-group.faded{opacity:.3}
.bar-group.highlighted{background:#E3F0F1}
.bar-pair{display:flex;align-items:flex-end;gap:4px}
.bar-col{position:relative;width:22px;border-radius:3px 3px 0 0}
.bar-col.laki{background:var(--pri)}
.bar-col.perempuan{background:var(--wn)}
.bar-val-label{position:absolute;bottom:100%;left:50%;transform:translateX(-50%);margin-bottom:2px;font-size:10px;color:var(--ink);white-space:nowrap}
.group-x-label{font-size:11px;color:var(--muted);padding-bottom:6px;white-space:nowrap}

.bar-track{position:relative;height:10px;background:var(--bg);border-radius:3px}
.bar-fill{height:100%;background:var(--pri);border-radius:3px}
.bar-marker{position:absolute;top:-3px;width:2px;height:16px;background:var(--wn);border-radius:1px}

/* Tabel statistik */
.stat-table-wrapper{overflow-x:auto;border:1px solid var(--line);border-radius:8px}
.stat-table{width:100%;border-collapse:collapse;font-size:14px}
.stat-table th{background:var(--musi);color:#fff;text-align:left;font-weight:700;padding:10px 12px;white-space:nowrap}
.stat-table td{padding:9px 12px;border-top:1px solid var(--line)}
.stat-table tbody tr:nth-child(even){background:var(--bg)}
.stat-table tbody tr:hover{background:#E3F0F1}
.stat-table tfoot td{font-weight:700;background:#E3F0F1;border-top:2px solid var(--teal)}
.stat-table .num-col{text-align:right;font-variant-numeric:tabular-nums}

.kv-foot{padding:16px 0 36px;margin-top:8px;font-size:12px;color:var(--muted);border-top:1px solid var(--line)}

@media(max-width:860px){.filter-grid{grid-template-columns:1fr 1fr}}
@media(max-width:560px){
  .filter-grid{grid-template-columns:1fr}
  .filter-card form > div[style*="grid-template-columns"]{grid-template-columns:1fr !important}
}
</style>

<main class="wrap">
  @yield('content')
  <div class="kv-foot">Sumber: BPS Kota Palembang.</div>
</main>

@stack('scripts')
</body>
</html>
