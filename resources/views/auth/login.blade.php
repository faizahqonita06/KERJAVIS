<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk — KerjaVis Palembang</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;700&display=swap" rel="stylesheet">
</head>
<body>
@include('partials.header')

<style>
.lg-main{padding:48px 0 56px;display:grid;place-items:center}
.lg-card{--musi:#0E4A4F;--ampera:#C8402B;--bg:#F2F6F6;--ink:#14262A;--muted:#5C6F72;--line:#D9E3E4;--teal:#2B7F86;
  width:100%;max-width:440px;background:#fff;border:1px solid var(--line);border-radius:12px;padding:34px 32px;color:var(--ink)}
.lg-card h1{margin:0 0 4px;font-size:22px;color:var(--musi)}
.lg-card .sub{margin:0 0 22px;font-size:14px;color:var(--muted)}
.fld{margin-bottom:16px}
.fld label{display:block;font-size:13px;font-weight:700;margin-bottom:6px}
.inp{position:relative}
.inp svg.lead{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted)}
.inp input[type=text],.inp input[type=password]{width:100%;height:44px;border:1px solid var(--line);background:var(--bg);border-radius:6px;padding:0 44px 0 38px;font:inherit;font-size:14px;color:var(--ink)}
.inp input:focus{outline:none;border-color:var(--teal);background:#fff;box-shadow:0 0 0 3px #E3F0F1}
.eye{position:absolute;right:6px;top:50%;transform:translateY(-50%);border:0;background:none;padding:8px;cursor:pointer;color:var(--muted);border-radius:6px}
.eye:hover{color:var(--musi)}
.eye:focus-visible{outline:3px solid var(--musi)}
.opt{display:flex;align-items:center;gap:8px;font-size:14px;margin:4px 0 18px}
.go{width:100%;height:46px;border:0;border-radius:6px;background:var(--ampera);color:#fff;font:inherit;font-weight:700;font-size:15px;cursor:pointer}
.go:hover{filter:brightness(.92)}
.go:focus-visible{outline:3px solid var(--musi);outline-offset:2px}
.err{background:#FDECEA;border:1px solid #F3B8B2;color:#8A1F14;border-radius:6px;padding:10px 12px;font-size:13px;margin-bottom:16px}
.note{margin:20px 0 0;padding-top:16px;border-top:1px solid var(--line);font-size:13px;color:var(--muted)}
.note b{color:var(--ink)}
.back{display:inline-block;margin-top:12px;font-size:13px;color:var(--musi);font-weight:700}
@media(max-width:480px){.lg-card{padding:26px 20px}}
</style>

<main class="wrap lg-main">
  <div class="lg-card">
    <h1>Masuk</h1>
    <p class="sub">Gunakan akun pegawai atau administrator Anda.</p>

    @if ($errors->any())
      <div class="err" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('login.post') }}">
      @csrf

      <div class="fld">
        <label for="login">Email atau username</label>
        <div class="inp">
          <svg class="lead" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
          {{-- Pastikan name="login" sama dengan field yang dibaca AuthController --}}
          <input type="text" id="login" name="login" value="{{ old('login') }}" placeholder="admin atau pegawai@sikerja…" autocomplete="username" required autofocus>
        </div>
      </div>

      <div class="fld">
        <label for="password">Kata sandi</label>
        <div class="inp">
          <svg class="lead" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
          <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
          <button type="button" class="eye" id="eye" aria-label="Tampilkan kata sandi">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
          </button>
        </div>
      </div>

      <label class="opt"><input type="checkbox" name="remember"> Ingat saya di perangkat ini</label>

      <button type="submit" class="go">Masuk sekarang</button>
    </form>

  </div>
</main>

<script>
  const eye = document.getElementById('eye'), pw = document.getElementById('password');
  eye.addEventListener('click', () => {
    const show = pw.type === 'password';
    pw.type = show ? 'text' : 'password';
    eye.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
  });
</script>
</body>
</html>
