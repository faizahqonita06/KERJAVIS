<style>
:root{--musi:#0E4A4F;--ampera:#C8402B;--bg:#F2F6F6;--card:#fff;--ink:#14262A;--muted:#5C6F72;--line:#D9E3E4;--teal:#2B7F86;--gray:#B8C6C7}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font-family:'Plus Jakarta Sans',system-ui,sans-serif;line-height:1.6}
.wrap{max-width:1040px;margin:0 auto;padding:0 20px}
.topnav{display:flex;justify-content:space-between;align-items:center;padding:16px 0;border-bottom:1px solid var(--line);font-size:14px;flex-wrap:wrap;gap:8px}
.topnav b{color:var(--musi)}
.topnav a{color:var(--muted);text-decoration:none;margin-left:20px}
.topnav a:hover,.topnav a.on{color:var(--musi)}
.topnav a.on{font-weight:700}
.topnav a:focus-visible{outline:3px solid var(--musi);outline-offset:2px}
.topnav .brand {
    display: flex;
    align-items: center;
    gap: 12px;
    text-decoration: none;
    color: var(--musi);
    margin-left: 0;
}

.topnav .brand img {
    width: 42px;
    height: 42px;
    object-fit: contain;
}

.topnav .brand b {
    font-size: 17px;
    font-weight: 700;
}

@media(max-width: 560px) {
    .topnav {
        align-items: center;
    }

    .topnav .brand img {
        width: 34px;
        height: 34px;
    }

    .topnav .brand b {
        font-size: 14px;
    }

    .topnav a {
        margin-left: 8px;
        font-size: 12px;
    }
}
</style>

<div class="wrap">
  <nav class="topnav" aria-label="Menu utama">
    <a href="{{ route('beranda') }}" class="brand">
    <img src="{{ asset('images/logo-bps.png') }}" alt="Logo KerjaVis Palembang">
    <b>KerjaVis Palembang</b>
</a>
    <div>
      <a href="{{ route('beranda') }}" class="{{ request()->routeIs('beranda') ? 'on' : '' }}">Beranda</a>
      <a href="{{ route('ringkasan') }}" class="{{ request()->routeIs('ringkasan') ? 'on' : '' }}">Ringkasan</a>
      <a href="{{ route('tabel-statistik') }}" class="{{ request()->routeIs('tabel-statistik') ? 'on' : '' }}">Tabel statistik</a>
      <a href="{{ route('login') }}" class="{{ request()->routeIs('login') ? 'on' : '' }}">Masuk</a>
    </div>
  </nav>
</div>