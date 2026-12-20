<?php

namespace App\Services;

use App\Models\DataKetenagakerjaan;
use App\Models\ImporTahun;
use Illuminate\Support\Collection;

class RingkasanService
{
    /**
     * Hitung persentase umum (pembilang / penyebut * 100).
     * Mengembalikan null jika salah satu null atau penyebut <= 0.
     */
    public function hitungPersen(int|float|null $pembilang, int|float|null $penyebut): ?float
    {
        if ($pembilang === null || $penyebut === null || $penyebut <= 0) {
            return null;
        }

        return ($pembilang / $penyebut) * 100;
    }

    /**
     * TPAK = angkatan kerja / penduduk usia kerja * 100.
     */
    public function hitungTpak(?int $angkatanKerja, ?int $usiaKerja): ?float
    {
        return $this->hitungPersen($angkatanKerja, $usiaKerja);
    }

    /**
     * TPT = (angkatan kerja - penduduk bekerja) / angkatan kerja * 100.
     */
    public function hitungTpt(?int $angkatanKerja, ?int $pendudukBekerja): ?float
    {
        if ($angkatanKerja === null || $pendudukBekerja === null || $angkatanKerja <= 0) {
            return null;
        }

        $penganggur = $angkatanKerja - $pendudukBekerja;

        return ($penganggur / $angkatanKerja) * 100;
    }

    /**
     * TKK = penduduk bekerja / angkatan kerja * 100.
     */
    public function hitungTkk(?int $angkatanKerja, ?int $pendudukBekerja): ?float
    {
        return $this->hitungPersen($pendudukBekerja, $angkatanKerja);
    }

    /**
     * Persentase indikator kualitas kerja terhadap penduduk bekerja.
     */
    public function hitungPersenTerhadapBekerja(?int $nilai, ?int $pendudukBekerja): ?float
    {
        return $this->hitungPersen($nilai, $pendudukBekerja);
    }

    /**
     * Hitung persentase tiap kategori dalam satu kelompok struktur pekerjaan.
     *
     * @param  array<string, int|null>  $nilaiPerKategori
     * @return array<string, float|null>
     */
    public function hitungStrukturPersen(array $nilaiPerKategori): array
    {
        $total = 0;
        $hasValue = false;

        foreach ($nilaiPerKategori as $nilai) {
            if ($nilai !== null) {
                $total += $nilai;
                $hasValue = true;
            }
        }

        $hasil = [];
        foreach ($nilaiPerKategori as $kategori => $nilai) {
            if (! $hasValue || $nilai === null || $total <= 0) {
                $hasil[$kategori] = null;
            } else {
                $hasil[$kategori] = ($nilai / $total) * 100;
            }
        }

        return $hasil;
    }

    /**
     * Hitung selisih poin persentase (pp) antara nilai utama dan pembanding.
     */
    public function hitungSelisihPoin(?float $utama, ?float $pembanding): ?float
    {
        if ($utama === null || $pembanding === null) {
            return null;
        }

        return $utama - $pembanding;
    }

    /**
     * Hitung persentase perubahan jumlah orang antara nilai utama dan pembanding.
     */
    public function hitungPersenPerubahan(?int $utama, ?int $pembanding): ?float
    {
        if ($utama === null || $pembanding === null || $pembanding <= 0) {
            return null;
        }

        return (($utama - $pembanding) / $pembanding) * 100;
    }

    /**
     * Apakah ada tahun impor yang ditandai sebagai data contoh.
     */
    public function hasSampleData(): bool
    {
        return ImporTahun::where('is_sample', true)->exists();
    }

    /**
     * Susun satu payload JSON lengkap semua tahun untuk halaman Ringkasan.
     */
    public function buildDashboardPayload(): array
    {
        $imporList = ImporTahun::orderBy('tahun', 'asc')->get();

        $categories = [
            'umur' => config('sikerja.kelompok_umur', []),
            'pendidikan' => config('sikerja.kelompok_pendidikan', []),
            'lapangan_usaha' => config('sikerja.lapangan_usaha', []),
            'status_pekerjaan' => config('sikerja.status_pekerjaan', []),
            'jam_kerja' => config('sikerja.jam_kerja', []),
        ];

        if ($imporList->isEmpty()) {
            return [
                'years' => [],
                'has_sample_data' => false,
                'categories' => $categories,
                'meta' => [],
                'by_year' => [],
            ];
        }

        $years = $imporList->pluck('tahun')->map(fn ($y) => (int) $y)->values()->all();
        $hasSampleData = $imporList->contains('is_sample', true);

        // Muat seluruh baris data ketenagakerjaan dalam satu query
        $allRows = DataKetenagakerjaan::whereIn('tahun', $years)->get();
        $rowsByYear = $allRows->groupBy('tahun');

        $meta = [];
        $byYear = [];

        foreach ($imporList as $impor) {
            $tahun = (int) $impor->tahun;
            $meta[$tahun] = [
                'tahun' => $tahun,
                'sumber' => $impor->sumber,
                'catatan_definisi' => $impor->catatan_definisi,
                'is_sample' => (bool) $impor->is_sample,
                'nama_file' => $impor->nama_file,
                'diunggah_pada' => $impor->diunggah_pada ? $impor->diunggah_pada->format('d M Y, H:i') : null,
            ];

            $yearRows = $rowsByYear->get($tahun, collect());
            $byYear[$tahun] = $this->buildYearData($yearRows, $categories);
        }

        return [
            'years' => $years,
            'has_sample_data' => $hasSampleData,
            'categories' => $categories,
            'meta' => $meta,
            'by_year' => $byYear,
        ];
    }

    /**
     * Tentukan state awal filter & tab Ringkasan berdasarkan query string URL dan daftar tahun di DB.
     */
    public function resolveInitialState(array $payload, array $query = []): array
    {
        $years = $payload['years'] ?? [];
        if (empty($years)) {
            return [
                'tahunUtama' => null,
                'tahunPembanding' => '',
                'jenisKelamin' => 'semua',
                'indikatorTren' => 'tpt',
                'trenDari' => null,
                'trenSampai' => null,
                'indikatorUmur' => 'tpak',
                'tabStruktur' => 'lapangan_usaha',
            ];
        }

        $latestYear = (int) end($years);
        $requestedUtama = isset($query['tahun']) && is_numeric($query['tahun']) ? (int) $query['tahun'] : null;
        $tahunUtama = ($requestedUtama !== null && in_array($requestedUtama, $years, true))
            ? $requestedUtama
            : $latestYear;

        // Default pembanding: tahun tepat sebelum tahunUtama di daftar tahun tersedia
        $idxUtama = array_search($tahunUtama, $years, true);
        $defaultPembanding = '';
        if (count($years) >= 2) {
            if ($idxUtama !== false && $idxUtama > 0) {
                $defaultPembanding = (string) $years[$idxUtama - 1];
            }
        }

        if (array_key_exists('banding', $query)) {
            $rawBanding = trim((string) $query['banding']);
            if ($rawBanding === '' || $rawBanding === 'none' || $rawBanding === 'tidak') {
                $tahunPembanding = '';
            } elseif (is_numeric($rawBanding) && in_array((int) $rawBanding, $years, true)) {
                $tahunPembanding = (string) ((int) $rawBanding);
            } else {
                $tahunPembanding = $defaultPembanding;
            }
        } else {
            $tahunPembanding = $defaultPembanding;
        }

        if (count($years) <= 1) {
            $tahunPembanding = '';
        }

        $rawJk = strtolower(trim((string) ($query['jk'] ?? $query['gender'] ?? 'semua')));
        if ($rawJk === 'laki-laki') {
            $rawJk = 'laki_laki';
        }
        $jenisKelamin = in_array($rawJk, ['semua', 'laki_laki', 'perempuan'], true) ? $rawJk : 'semua';

        $rawTren = strtolower(trim((string) ($query['tren'] ?? 'tpt')));
        $indikatorTren = in_array($rawTren, ['tpt', 'tpak', 'tkk'], true) ? $rawTren : 'tpt';

        // Rentang default tren: maksimal 5 tahun terakhir
        $defaultDari = (int) $years[max(0, count($years) - 5)];
        $defaultSampai = $latestYear;

        $reqDari = isset($query['dari']) && is_numeric($query['dari']) ? (int) $query['dari'] : null;
        $reqSampai = isset($query['sampai']) && is_numeric($query['sampai']) ? (int) $query['sampai'] : null;

        $trenDari = ($reqDari !== null && in_array($reqDari, $years, true)) ? $reqDari : $defaultDari;
        $trenSampai = ($reqSampai !== null && in_array($reqSampai, $years, true)) ? $reqSampai : $defaultSampai;
        if ($trenDari > $trenSampai) {
            $trenDari = $defaultDari;
            $trenSampai = $defaultSampai;
        }

        $rawUmurInd = strtolower(trim((string) ($query['umur_ind'] ?? 'tpak')));
        $indikatorUmur = in_array($rawUmurInd, ['tpak', 'tkk', 'tpt'], true) ? $rawUmurInd : 'tpak';

        $rawTab = strtolower(trim((string) ($query['tab'] ?? 'lapangan_usaha')));
        $tabStruktur = in_array($rawTab, ['lapangan_usaha', 'status_pekerjaan', 'jam_kerja', 'kualitas_kerja'], true)
            ? $rawTab
            : 'lapangan_usaha';

        return [
            'tahunUtama' => $tahunUtama,
            'tahunPembanding' => $tahunPembanding,
            'jenisKelamin' => $jenisKelamin,
            'indikatorTren' => $indikatorTren,
            'trenDari' => $trenDari,
            'trenSampai' => $trenSampai,
            'indikatorUmur' => $indikatorUmur,
            'tabStruktur' => $tabStruktur,
        ];
    }

    /**
     * Susun ringkasan indikator terhitung untuk satu tahun.
     */
    private function buildYearData(Collection $yearRows, array $categories): array
    {
        $byGroup = $yearRows->groupBy('kelompok_data');

        // 1. Utama (semua, laki_laki, perempuan)
        $utamaRows = $byGroup->get('utama', collect());
        $utamaByGender = $this->buildUtamaByGender($utamaRows);

        // 2. Umur (semua, laki_laki, perempuan) per 11 kelompok
        $umurRows = $byGroup->get('umur', collect());
        $umurByGender = $this->buildUmurByGender($umurRows, $categories['umur']);

        // 3. Pendidikan (total L+P) per kelompok
        $pendidikanRows = $byGroup->get('pendidikan', collect());
        $pendidikanList = $this->buildPendidikan($pendidikanRows, $categories['pendidikan']);

        // 4. Struktur pekerjaan (dalam persen, tanpa angka orang)
        $struktur = [
            'lapangan_usaha' => $this->buildStrukturGroup(
                $byGroup->get('lapangan_usaha', collect()),
                $categories['lapangan_usaha']
            ),
            'status_pekerjaan' => $this->buildStrukturGroup(
                $byGroup->get('status_pekerjaan', collect()),
                $categories['status_pekerjaan']
            ),
            'jam_kerja' => $this->buildStrukturGroup(
                $byGroup->get('jam_kerja', collect()),
                $categories['jam_kerja']
            ),
        ];

        return [
            'utama' => $utamaByGender,
            'umur' => $umurByGender,
            'pendidikan' => $pendidikanList,
            'struktur' => $struktur,
        ];
    }

    private function buildUtamaByGender(Collection $rows): array
    {
        $metriks = [
            'usia_kerja',
            'angkatan_kerja',
            'penduduk_bekerja',
            'setengah_penganggur',
            'paruh_waktu',
            'pekerja_informal',
        ];

        // Indeks: [jenis_kelamin][metrik] => int
        $raw = [
            'laki_laki' => [],
            'perempuan' => [],
        ];

        foreach ($rows as $row) {
            if (in_array($row->jenis_kelamin, ['laki_laki', 'perempuan'], true)) {
                $raw[$row->jenis_kelamin][$row->metrik] = (int) $row->nilai;
            }
        }

        // Hitung 'semua' sebagai L + P (kecuali jika salah satu hilang seluruhnya)
        $raw['semua'] = [];
        foreach ($metriks as $m) {
            $hasL = array_key_exists($m, $raw['laki_laki']);
            $hasP = array_key_exists($m, $raw['perempuan']);
            if ($hasL && $hasP) {
                $raw['semua'][$m] = $raw['laki_laki'][$m] + $raw['perempuan'][$m];
            } elseif ($hasL || $hasP) {
                $raw['semua'][$m] = ($raw['laki_laki'][$m] ?? 0) + ($raw['perempuan'][$m] ?? 0);
            }
        }

        $result = [];
        foreach (['semua', 'laki_laki', 'perempuan'] as $gender) {
            $uk = $raw[$gender]['usia_kerja'] ?? null;
            $ak = $raw[$gender]['angkatan_kerja'] ?? null;
            $bk = $raw[$gender]['penduduk_bekerja'] ?? null;
            $sp = $raw[$gender]['setengah_penganggur'] ?? null;
            $pw = $raw[$gender]['paruh_waktu'] ?? null;
            $inf = $raw[$gender]['pekerja_informal'] ?? null;

            $result[$gender] = [
                'usia_kerja' => $uk,
                'angkatan_kerja' => $ak,
                'penduduk_bekerja' => $bk,
                'tpak' => $this->roundNullable($this->hitungTpak($ak, $uk)),
                'tpt' => $this->roundNullable($this->hitungTpt($ak, $bk)),
                'tkk' => $this->roundNullable($this->hitungTkk($ak, $bk)),
                'pct_setengah_penganggur' => $this->roundNullable($this->hitungPersenTerhadapBekerja($sp, $bk)),
                'pct_paruh_waktu' => $this->roundNullable($this->hitungPersenTerhadapBekerja($pw, $bk)),
                'pct_informal' => $this->roundNullable($this->hitungPersenTerhadapBekerja($inf, $bk)),
            ];
        }

        return $result;
    }

    private function buildUmurByGender(Collection $rows, array $kelompokUmur): array
    {
        // Indeks: [kategori][jenis_kelamin][metrik] => int
        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row->kategori][$row->jenis_kelamin][$row->metrik] = (int) $row->nilai;
        }

        $result = [
            'semua' => [],
            'laki_laki' => [],
            'perempuan' => [],
        ];

        foreach ($kelompokUmur as $ku) {
            $entry = $indexed[$ku] ?? [];
            foreach (['semua', 'laki_laki', 'perempuan'] as $gender) {
                if ($gender === 'semua') {
                    $uk = $this->sumGenderMetric($entry, 'usia_kerja');
                    $ak = $this->sumGenderMetric($entry, 'angkatan_kerja');
                    $bk = $this->sumGenderMetric($entry, 'penduduk_bekerja');
                } else {
                    $uk = $entry[$gender]['usia_kerja'] ?? null;
                    $ak = $entry[$gender]['angkatan_kerja'] ?? null;
                    $bk = $entry[$gender]['penduduk_bekerja'] ?? null;
                }

                $result[$gender][] = [
                    'kategori' => $ku,
                    'tpak' => $this->roundNullable($this->hitungTpak($ak, $uk)),
                    'tkk' => $this->roundNullable($this->hitungTkk($ak, $bk)),
                    'tpt' => $this->roundNullable($this->hitungTpt($ak, $bk)),
                ];
            }
        }

        return $result;
    }

    private function buildPendidikan(Collection $rows, array $kelompokPendidikan): array
    {
        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row->kategori][$row->metrik] = (int) $row->nilai;
        }

        $result = [];
        foreach ($kelompokPendidikan as $kp) {
            $ak = $indexed[$kp]['angkatan_kerja'] ?? null;
            $bk = $indexed[$kp]['penduduk_bekerja'] ?? null;

            $result[] = [
                'kategori' => $kp,
                'tpt' => $this->roundNullable($this->hitungTpt($ak, $bk)),
            ];
        }

        return $result;
    }

    private function buildStrukturGroup(Collection $rows, array $kategoriList): array
    {
        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row->kategori] = (int) $row->nilai;
        }

        $nilaiMap = [];
        foreach ($kategoriList as $kat) {
            $nilaiMap[$kat] = $indexed[$kat] ?? null;
        }

        $persenMap = $this->hitungStrukturPersen($nilaiMap);

        $result = [];
        foreach ($kategoriList as $kat) {
            $result[] = [
                'kategori' => $kat,
                'persen' => $this->roundNullable($persenMap[$kat] ?? null),
            ];
        }

        return $result;
    }

    private function sumGenderMetric(array $entry, string $metrik): ?int
    {
        $hasL = isset($entry['laki_laki'][$metrik]);
        $hasP = isset($entry['perempuan'][$metrik]);

        if (! $hasL && ! $hasP) {
            return null;
        }

        return ($entry['laki_laki'][$metrik] ?? 0) + ($entry['perempuan'][$metrik] ?? 0);
    }

    private function roundNullable(?float $value, int $precision = 2): ?float
    {
        return $value === null ? null : round($value, $precision);
    }
}
