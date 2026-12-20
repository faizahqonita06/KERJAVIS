@extends('layouts.app')

@section('title', 'Impor Data Excel — ' . config('app.name'))

@section('content')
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
            <strong>Data contoh:</strong> terdapat data tahunan yang ditandai sebagai data contoh pada sistem.
        </span>
    </div>
    @endif

    <!-- Flash Messages -->
    @if(session('success'))
    <div style="background-color: var(--okb); border: 1px solid var(--ok); color: var(--ok); padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.875rem;">
        {{ session('success') }}
    </div>
    @endif

    @if($errors->any())
    <div role="alert" style="background-color: #fef2f2; border: 1px solid #f87171; color: #991b1b; padding: 0.9rem 1.15rem; border-radius: 8px; font-size: 0.875rem;">
        <div style="font-weight: 700; margin-bottom: 0.4rem;">Impor ditolak — ditemukan kesalahan validasi berkas Excel:</div>
        <ul style="margin: 0; padding-left: 1.25rem; display: flex; flex-direction: column; gap: 0.25rem;">
            @foreach($errors->all() as $err)
            <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Page Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.6rem; font-weight: 700; margin: 0 0 0.25rem 0; color: var(--ink);">
                Impor Data Ketenagakerjaan (Excel)
            </h1>
            <p style="margin: 0; color: var(--mut); font-size: 0.9rem;">
                Unggah satu berkas Excel (.xlsx) per tahun sesuai template resmi. Tahun, sumber, dan validasi dibaca otomatis dari berkas.
            </p>
        </div>

        <a href="{{ route('impor.template') }}" class="btn btn-secondary">
            <svg class="nav-icon" style="width: 1rem; height: 1rem;" viewBox="0 0 24 24" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                <polyline points="7 10 12 15 17 10" />
                <line x1="12" y1="15" x2="12" y2="3" />
            </svg>
            <span>Unduh Template Kosong (.xlsx)</span>
        </a>
    </div>

    <!-- Section 1: Upload Berkas & Status Tahun Impor -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 1rem; align-items: start;">
        <!-- Card Upload Berkas -->
        <div class="card">
            <h2 style="font-size: 1.1rem; font-weight: 700; color: var(--ink); margin: 0 0 0.5rem 0;">
                Unggah Berkas Data Tahunan
            </h2>
            <p style="margin: 0 0 1rem 0; color: var(--mut); font-size: 0.85rem; line-height: 1.5;">
                Pastikan seluruh sheet (<code>Info</code>, <code>Utama</code>, <code>Umur</code>, <code>Pendidikan</code>, <code>Pekerjaan</code>, <code>Cek</code>) sudah terisi lengkap dan status pada sheet <code>Cek</code> adalah <strong>SIAP DIIMPOR</strong>.
            </p>

            <form method="POST" action="{{ route('impor.upload') }}" enctype="multipart/form-data">
                @csrf
                <div style="display: flex; flex-direction: column; gap: 0.85rem; margin-bottom: 1rem;">
                    <div class="filter-group">
                        <label for="upload-file" class="filter-label">Pilih Berkas Excel (.xlsx)</label>
                        <input type="file" name="berkas" id="upload-file" class="filter-select" style="padding: 0.45rem;" accept=".xlsx" required>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">
                    <svg class="nav-icon" style="width: 1rem; height: 1rem;" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4" />
                        <polyline points="17 8 12 3 7 8" />
                        <line x1="12" y1="3" x2="12" y2="15" />
                    </svg>
                    <span>Validasi &amp; Impor Data</span>
                </button>
            </form>
        </div>

        <!-- Card Status Tahun -->
        <div class="card">
            <h2 style="font-size: 1.1rem; font-weight: 700; color: var(--ink); margin: 0 0 0.5rem 0;">
                Data Tahun Tersedia di Sistem
            </h2>
            <p style="margin: 0 0 1rem 0; color: var(--mut); font-size: 0.85rem;">
                Daftar tahun yang sudah diimpor dan langsung digunakan pada halaman Ringkasan:
            </p>

            <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                @forelse($imporList as $impor)
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 0.75rem; padding: 0.75rem 0.9rem; border-radius: 8px; background-color: var(--bg); border: 1px solid var(--line);">
                    <div style="min-width: 0;">
                        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                            <span style="font-weight: 700; font-size: 0.95rem; color: var(--ink);">Tahun {{ $impor->tahun }}</span>
                            <span class="badge-status lolos">Terimpor</span>
                            @if($impor->is_sample)
                            <span class="badge-status perlu_cek">Data Contoh</span>
                            @endif
                        </div>
                        <div style="font-size: 0.78rem; color: var(--ink); margin-top: 0.25rem;">
                            Sumber: {{ $impor->sumber }}
                        </div>
                        @if($impor->catatan_definisi)
                        <div style="font-size: 0.75rem; color: var(--mut); margin-top: 0.2rem;">
                            Catatan: {{ $impor->catatan_definisi }}
                        </div>
                        @endif
                        <div style="font-size: 0.72rem; color: var(--mut); margin-top: 0.2rem; font-family: monospace; word-break: break-all;">
                            {{ $impor->nama_file }}
                        </div>
                    </div>
                    <div style="font-size: 0.75rem; color: var(--mut); text-align: right; flex-shrink: 0;">
                        <div>{{ $impor->diunggah_pada->format('d/m/Y H:i') }}</div>
                        <div>Oleh: {{ $impor->pengunggah ? $impor->pengunggah->name : 'Sistem' }}</div>
                    </div>
                </div>
                @empty
                <div style="text-align: center; padding: 1.5rem; color: var(--mut);">
                    Belum ada data tahunan yang diimpor. Unduh template kosong atau unggah berkas Excel untuk memulai.
                </div>
                @endforelse
            </div>
        </div>
    </div>

</div>
@endsection
