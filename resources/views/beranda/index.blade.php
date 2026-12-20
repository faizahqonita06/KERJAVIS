<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SiKerja Palembang</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700&display=swap" rel="stylesheet">
</head>
<body>
@include('partials.header')

<style>
.hero{padding:56px 0 32px;max-width:640px}
.hero h1{font-size:clamp(28px,4.6vw,44px);line-height:1.15;margin:0 0 14px;color:var(--musi)}
.hero p{color:var(--muted);margin:0 0 22px;max-width:52ch}
.btn{display:inline-block;background:var(--ampera);color:#fff;padding:12px 22px;border-radius:6px;text-decoration:none;font-weight:700}
.btn:focus-visible{outline:3px solid var(--musi);outline-offset:2px}
h2.sec{font-size:18px;margin:36px 0 14px;color:var(--musi)}

.flow{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:22px;display:grid;gap:14px}
.box{border-radius:8px;padding:12px 14px;font-size:14px}
.box b{display:block;font-size:15px}
.box span{font-size:13px;opacity:.85}
.top{background:var(--musi);color:#fff;text-align:center}
.split{display:grid;grid-template-columns:2fr 1fr;gap:14px}
.ak{background:#E3F0F1;border:1px solid var(--teal);color:var(--musi)}
.bak{background:#EEF2F2;border:1px solid var(--gray);color:#3B4C4F}
.sub{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:10px}
.bekerja{background:var(--teal);color:#fff}
.nganggur{background:var(--ampera);color:#fff}
.cap{font-size:12px;color:var(--muted);margin:0}

.cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(230px,1fr));gap:14px}
.card{background:var(--card);border:1px solid var(--line);border-radius:10px;padding:16px;display:flex;flex-direction:column}
.card small{color:var(--teal);font-weight:700;font-size:12px}
.card h3{margin:0 0 6px;font-size:16px;color:var(--musi)}
.card p{margin:0 0 10px;font-size:13px;color:var(--muted)}
.card .arti{color:var(--ink)}
.rumus{margin-top:auto;background:var(--bg);border-radius:6px;padding:8px 10px;font-size:12px;text-align:center}

.cta{margin:40px 0;background:var(--musi);color:#fff;border-radius:10px;padding:26px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
.cta p{margin:0;max-width:46ch}
.cta .btn{background:#fff;color:var(--musi)}
.foot{padding:16px 0 36px;font-size:12px;color:var(--muted);border-top:1px solid var(--line)}
@media(max-width:640px){.split,.sub{grid-template-columns:1fr}}
</style>

<main class="wrap">

<section class="hero">
  <h1>Memahami ketenagakerjaan Kota Palembang</h1>
  <p>Sebelum membandingkan tren antar tahun, kenali dulu istilah dan indikator yang dipakai BPS agar grafik di halaman berikutnya mudah dibaca.</p>
  <a class="btn" href="{{ route('ringkasan') }}">Lihat ringkasan data</a>
</section>

<h2 class="sec">Siapa yang dihitung sebagai angkatan kerja?</h2>
<section class="flow">
  <div class="box top">
    <b>Penduduk usia kerja</b>
    <span>Semua penduduk berumur 15 tahun ke atas</span>
  </div>
  <div class="split">
    <div class="box ak">
      <b>Angkatan kerja</b>
      <span>Penduduk usia kerja yang bekerja atau sedang mencari kerja</span>
      <div class="sub">
        <div class="box bekerja"><b>Bekerja</b><span>Melakukan pekerjaan untuk memperoleh penghasilan, minimal 1 jam dalam seminggu terakhir</span></div>
        <div class="box nganggur"><b>Pengangguran</b><span>Mencari kerja, menyiapkan usaha, atau sudah diterima tetapi belum mulai bekerja</span></div>
      </div>
    </div>
    <div class="box bak">
      <b>Bukan angkatan kerja</b>
      <span>Sekolah, mengurus rumah tangga, atau kegiatan lainnya</span>
    </div>
  </div>
  <p class="cap">Definisi mengacu pada Survei Angkatan Kerja Nasional (Sakernas) BPS.</p>
</section>

<h2 class="sec">Indikator yang bisa Anda bandingkan</h2>
<section class="cards">
  <div class="card">
    <small>TPT</small>
    <h3>Tingkat Pengangguran Terbuka</h3>
    <p>Persentase penganggur terhadap total angkatan kerja.</p>
    <p class="arti">Semakin rendah nilainya, semakin banyak angkatan kerja yang terserap di pasar kerja.</p>
    <div class="rumus">(Penganggur ÷ Angkatan kerja) × 100%</div>
  </div>
  <div class="card">
    <small>TPAK</small>
    <h3>Tingkat Partisipasi Angkatan Kerja</h3>
    <p>Persentase penduduk usia kerja (15 tahun ke atas) yang aktif secara ekonomi.</p>
    <p class="arti">Mengukur besarnya pasokan tenaga kerja yang siap menggerakkan perekonomian.</p>
    <div class="rumus">(Angkatan kerja ÷ Penduduk usia kerja) × 100%</div>
  </div>
  <div class="card">
    <small>Bekerja</small>
    <h3>Penduduk bekerja</h3>
    <p>Penduduk yang bekerja untuk memperoleh penghasilan, minimal 1 jam berturut-turut dalam seminggu terakhir.</p>
    <p class="arti">Tulang punggung produksi barang dan jasa di Kota Palembang.</p>
    <div class="rumus">Angkatan kerja − Penganggur</div>
  </div>
  <div class="card">
    <small>Setengah penganggur</small>
    <h3>Setengah pengangguran</h3>
    <p>Penduduk yang bekerja kurang dari 35 jam per minggu dan masih mencari atau bersedia menerima pekerjaan tambahan.</p>
    <p class="arti">Menunjukkan kualitas pekerjaan, yaitu jam kerja yang belum dimanfaatkan secara optimal.</p>
    <div class="rumus">Bekerja &lt; 35 jam dan masih mencari pekerjaan</div>
  </div>
</section>

<section class="cta">
  <p>Sudah paham istilahnya? Lihat ringkasan indikator atau buka tabel statistik lengkap.</p>
  <a class="btn" href="{{ route('tabel-statistik') }}">Buka tabel statistik</a>
</section>

<div class="foot">Sumber: BPS Kota Palembang.</div>
</main>
</body>
</html>
