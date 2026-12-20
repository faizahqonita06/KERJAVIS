@extends('layouts.app')

@section('title', 'Konfirmasi Timpa Data — ' . config('app.name'))

@section('content')
<div style="max-width: 720px; display: flex; flex-direction: column; gap: 1.5rem;">
    <div>
        <h1 style="font-size: 1.5rem; font-weight: 700; margin: 0 0 0.25rem 0; color: var(--ink);">
            Konfirmasi Penimpaan Data Tahun {{ $pending['tahun'] }}
        </h1>
        <p style="margin: 0; color: var(--mut); font-size: 0.9rem;">
            Data untuk tahun <strong>{{ $pending['tahun'] }}</strong> sudah tersimpan di database. Periksa perbandingan berikut sebelum menimpa data lama.
        </p>
    </div>

    <div role="alert" style="background-color: var(--wnb); border: 1px solid var(--wn); color: var(--ink); padding: 0.9rem 1.15rem; border-radius: 8px; font-size: 0.875rem;">
        <strong>Perhatian:</strong> Jika Anda melanjutkan, seluruh data ketenagakerjaan tahun <strong>{{ $pending['tahun'] }}</strong> yang ada saat ini akan diganti dengan isi berkas baru.
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
        <div class="card">
            <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--mut); margin-bottom: 0.5rem;">
                Data Saat Ini di Sistem
            </div>
            <div style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.85rem;">
                <div><strong>Tahun:</strong> {{ $existing->tahun }}</div>
                <div><strong>Berkas:</strong> <code>{{ $existing->nama_file }}</code></div>
                <div><strong>Sumber:</strong> {{ $existing->sumber }}</div>
                <div><strong>Data contoh:</strong> {{ $existing->is_sample ? 'Ya' : 'Tidak' }}</div>
                <div><strong>Diunggah:</strong> {{ $existing->diunggah_pada->format('d/m/Y H:i') }} ({{ $existing->pengunggah ? $existing->pengunggah->name : 'Sistem' }})</div>
                @if($existing->catatan_definisi)
                <div><strong>Catatan definisi:</strong> {{ $existing->catatan_definisi }}</div>
                @endif
            </div>
        </div>

        <div class="card" style="border-color: var(--pri);">
            <div style="font-size: 0.75rem; font-weight: 700; text-transform: uppercase; color: var(--pri); margin-bottom: 0.5rem;">
                Berkas Baru yang Akan Disimpan
            </div>
            <div style="display: flex; flex-direction: column; gap: 0.35rem; font-size: 0.85rem;">
                <div><strong>Tahun:</strong> {{ $pending['tahun'] }}</div>
                <div><strong>Berkas:</strong> <code>{{ $pending['nama_file'] }}</code></div>
                <div><strong>Sumber:</strong> {{ $pending['info']['sumber'] }}</div>
                <div><strong>Data contoh:</strong> {{ $pending['info']['is_sample'] ? 'Ya' : 'Tidak' }}</div>
                @if(!empty($pending['info']['catatan_definisi']))
                <div><strong>Catatan definisi:</strong> {{ $pending['info']['catatan_definisi'] }}</div>
                @endif
            </div>
        </div>
    </div>

    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
        <form method="POST" action="{{ route('impor.konfirmasi') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $pending['token'] }}">
            <button type="submit" class="btn btn-danger">
                Ya, Timpa Data Tahun {{ $pending['tahun'] }}
            </button>
        </form>

        <form method="POST" action="{{ route('impor.batal') }}">
            @csrf
            <button type="submit" class="btn btn-secondary">
                Batal &amp; Pertahankan Data Lama
            </button>
        </form>
    </div>
</div>
@endsection
