@extends(auth()->check() ? 'layouts.app' : 'layouts.public')

@section('title', 'Tabel Statistik — ' . config('app.name'))

@section('content')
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
            <strong>Data contoh:</strong> angka pada halaman ini hanya untuk uji tampilan, bukan data resmi BPS Kota Palembang.
        </span>
    </div>
    @endif

    <!-- Page Header -->
    <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem;">
        <div>
            <h1 style="font-size: 1.6rem; font-weight: 700; margin: 0 0 0.25rem 0; color: var(--ink);">
                Tabel Statistik Sakernas
            </h1>
            <p style="margin: 0; color: var(--mut); font-size: 0.9rem;">
                8 Tabel Resmi Publikasi Statistik Ketenagakerjaan Kota Palembang
            </p>
        </div>
    </div>

    <!-- Filter Pemilih Tabel & Tahun -->
    <div class="filter-card">
        <form method="GET" action="{{ route('tabel-statistik') }}">
            <div style="display: grid; grid-template-columns: 2fr 1fr auto; gap: 1rem; align-items: flex-end;">
                <!-- Pemilih Tabel -->
                <div class="filter-group">
                    <label for="select-tabel" class="filter-label">Pilih Tabel Statistik</label>
                    <select name="tabel" id="select-tabel" class="filter-select">
                        @foreach($daftarTabel as $num => $nama)
                        <option value="{{ $num }}" {{ $nomorTabel == $num ? 'selected' : '' }}>
                            Tabel {{ $num }}. {{ $nama }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <!-- Pemilih Tahun -->
                <div class="filter-group">
                    <label for="select-tahun" class="filter-label">Tahun Publikasi</label>
                    <select name="tahun" id="select-tahun" class="filter-select">
                        @foreach($availableYears as $y)
                        <option value="{{ $y }}" {{ $tahun == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Tombol Tampilkan -->
                <div>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">
                        <span>Tampilkan Tabel</span>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- Tampilan Tabel Statistik -->
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1rem; padding-bottom: 0.75rem; border-bottom: 1px solid var(--line);">
            <div>
                <h2 style="font-size: 1.15rem; font-weight: 700; color: var(--ink); margin: 0;">
                    Tabel {{ $nomorTabel }}. {{ $judulTabel }}
                </h2>
                <div style="font-size: 0.8rem; color: var(--mut); margin-top: 0.2rem;">
                    Kota Palembang, Sakernas Agustus {{ $tahun }}
                </div>
            </div>
            <div style="font-size: 0.8rem; color: var(--mut); font-style: italic;">
                Sumber data: BPS Kota Palembang
            </div>
        </div>

        <!-- Warning jika ada temuan selisih -->
        @if(isset($tabelData['warning']) && $tabelData['warning'])
        <div style="background-color: var(--wnb); border: 1px solid var(--wn); color: var(--ink); padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.85rem; margin-bottom: 1rem;">
            <strong>Peringatan Temuan Validasi:</strong> {{ $tabelData['warning'] }}
        </div>
        @endif

        @if(!empty($tabelData['rows']))
        <div class="stat-table-wrapper">
            <table class="stat-table">
                <thead>
                    <tr>
                        @foreach($tabelData['headers'] as $index => $h)
                        <th class="{{ $index > 0 ? 'num-col' : '' }}">{{ $h }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($tabelData['rows'] as $r)
                    <tr>
                        @foreach($r as $index => $cell)
                        <td class="{{ $index > 0 ? 'num-col' : '' }}">{{ $cell }}</td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
                @if(isset($tabelData['total']) && !empty($tabelData['total']))
                <tfoot>
                    <tr>
                        @foreach($tabelData['total'] as $index => $cell)
                        <td class="{{ $index > 0 ? 'num-col' : '' }}">{{ $cell }}</td>
                        @endforeach
                    </tr>
                </tfoot>
                @endif
            </table>
        </div>
        @else
        <div style="text-align: center; padding: 2rem; color: var(--mut);">
            Data tabel tidak ditemukan untuk tahun {{ $tahun }}.
        </div>
        @endif
    </div>

</div>
</div>
@endsection
