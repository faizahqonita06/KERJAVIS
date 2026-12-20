<?php

namespace App\Services;

use App\Models\DataKetenagakerjaan;
use App\Models\ImporTahun;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

class ExcelImporService
{
    private const REQUIRED_SHEETS = [
        'Petunjuk',
        'Info',
        'Utama',
        'Umur',
        'Pendidikan',
        'Pekerjaan',
        'Cek',
    ];

    /**
     * Validasi dan parsing file Excel tanpa menyimpan ke database.
     *
     * @return array{valid: bool, errors: array<int, string>, data: array<string, mixed>|null}
     */
    public function parseAndValidate(string $filePath): array
    {
        $errors = [];

        try {
            $spreadsheet = IOFactory::load($filePath);
        } catch (Throwable $e) {
            return [
                'valid' => false,
                'errors' => ['Berkas Excel tidak dapat dibaca. Pastikan berkas berformat .xlsx yang valid.'],
                'data' => null,
            ];
        }

        // 1. Cek kelengkapan nama sheet
        $sheetMap = [];
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $sheetName = trim($sheet->getTitle());
            $sheetMap[$sheetName] = $sheet;
        }

        $missingSheets = [];
        foreach (self::REQUIRED_SHEETS as $required) {
            if (! isset($sheetMap[$required])) {
                $missingSheets[] = $required;
            }
        }

        if (! empty($missingSheets)) {
            $errors[] = 'Sheet tidak lengkap. Sheet yang hilang: '.implode(', ', $missingSheets).'.';

            return [
                'valid' => false,
                'errors' => $errors,
                'data' => null,
            ];
        }

        // 2. Parse tiap sheet data berdasarkan nama sheet & teks label
        $info = $this->parseInfoSheet($sheetMap['Info'], $errors);
        $utama = $this->parseUtamaSheet($sheetMap['Utama'], $errors);
        $umur = $this->parseUmurSheet($sheetMap['Umur'], $errors);
        $pendidikan = $this->parsePendidikanSheet($sheetMap['Pendidikan'], $errors);
        $pekerjaan = $this->parsePekerjaanSheet($sheetMap['Pekerjaan'], $errors);

        // 3. Validasi konsistensi lintas sheet (hanya jika data inti terbaca)
        if ($utama !== null && $umur !== null && $pendidikan !== null && $pekerjaan !== null) {
            $this->validateConsistency($utama, $umur, $pendidikan, $pekerjaan, $errors);
        }

        if (! empty($errors)) {
            return [
                'valid' => false,
                'errors' => $errors,
                'data' => null,
            ];
        }

        return [
            'valid' => true,
            'errors' => [],
            'data' => [
                'info' => $info,
                'utama' => $utama,
                'umur' => $umur,
                'pendidikan' => $pendidikan,
                'pekerjaan' => $pekerjaan,
            ],
        ];
    }

    /**
     * Simpan data hasil parse yang sudah valid ke database dalam satu transaksi.
     */
    public function saveParsedData(array $parsedData, string $namaFile, ?User $user = null): ImporTahun
    {
        return DB::transaction(function () use ($parsedData, $namaFile, $user) {
            $info = $parsedData['info'];
            $tahun = (int) $info['tahun'];

            // Hapus data lama tahun bersangkutan bila menimpa (cascade menghapus data_ketenagakerjaan)
            ImporTahun::where('tahun', $tahun)->delete();

            $imporTahun = ImporTahun::create([
                'tahun' => $tahun,
                'nama_file' => $namaFile,
                'sumber' => $info['sumber'],
                'catatan_definisi' => $info['catatan_definisi'],
                'is_sample' => $info['is_sample'],
                'diunggah_oleh' => $user?->id,
                'diunggah_pada' => now(),
            ]);

            $now = now();
            $rowsToInsert = [];

            // 1. Utama
            foreach ($parsedData['utama'] as $metrik => $genders) {
                foreach (['laki_laki', 'perempuan'] as $jk) {
                    $rowsToInsert[] = [
                        'impor_tahun_id' => $imporTahun->id,
                        'tahun' => $tahun,
                        'kelompok_data' => 'utama',
                        'kategori' => 'total',
                        'jenis_kelamin' => $jk,
                        'metrik' => $metrik,
                        'nilai' => $genders[$jk],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            // 2. Umur
            foreach ($parsedData['umur'] as $kelompokUmur => $genders) {
                foreach (['laki_laki', 'perempuan'] as $jk) {
                    foreach (['usia_kerja', 'angkatan_kerja', 'penduduk_bekerja'] as $metrik) {
                        $rowsToInsert[] = [
                            'impor_tahun_id' => $imporTahun->id,
                            'tahun' => $tahun,
                            'kelompok_data' => 'umur',
                            'kategori' => $kelompokUmur,
                            'jenis_kelamin' => $jk,
                            'metrik' => $metrik,
                            'nilai' => $genders[$jk][$metrik],
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
            }

            // 3. Pendidikan
            foreach ($parsedData['pendidikan'] as $kelompokPendidikan => $vals) {
                foreach (['angkatan_kerja', 'penduduk_bekerja'] as $metrik) {
                    $rowsToInsert[] = [
                        'impor_tahun_id' => $imporTahun->id,
                        'tahun' => $tahun,
                        'kelompok_data' => 'pendidikan',
                        'kategori' => $kelompokPendidikan,
                        'jenis_kelamin' => 'total',
                        'metrik' => $metrik,
                        'nilai' => $vals[$metrik],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            // 4. Pekerjaan (lapangan_usaha, status_pekerjaan, jam_kerja)
            foreach ($parsedData['pekerjaan'] as $kelompokKode => $kategoriValues) {
                foreach ($kategoriValues as $kategori => $jumlah) {
                    $rowsToInsert[] = [
                        'impor_tahun_id' => $imporTahun->id,
                        'tahun' => $tahun,
                        'kelompok_data' => $kelompokKode,
                        'kategori' => $kategori,
                        'jenis_kelamin' => 'total',
                        'metrik' => 'jumlah',
                        'nilai' => $jumlah,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }

            DataKetenagakerjaan::insert($rowsToInsert);

            return $imporTahun;
        });
    }

    /**
     * Validasi dan langsung simpan jika valid.
     *
     * @return array{valid: bool, errors: array<int, string>, impor_tahun: ImporTahun|null}
     */
    public function importFile(string $filePath, string $namaFile, ?User $user = null): array
    {
        $result = $this->parseAndValidate($filePath);
        if (! $result['valid'] || $result['data'] === null) {
            return [
                'valid' => false,
                'errors' => $result['errors'],
                'impor_tahun' => null,
            ];
        }

        $imporTahun = $this->saveParsedData($result['data'], $namaFile, $user);

        return [
            'valid' => true,
            'errors' => [],
            'impor_tahun' => $imporTahun,
        ];
    }

    private function parseInfoSheet(Worksheet $sheet, array &$errors): array
    {
        $rows = $this->sheetToRows($sheet);
        $byLabel = [];

        foreach ($rows as $rowNum => $row) {
            $label = $this->cleanLabel($row[0] ?? null);
            if ($label !== '') {
                $byLabel[$label] = [
                    'row' => $rowNum,
                    'value' => $row[1] ?? null,
                ];
            }
        }

        // Tahun data
        $tahun = null;
        if (! isset($byLabel['Tahun data'])) {
            $errors[] = 'Sheet Info: label "Tahun data" tidak ditemukan.';
        } else {
            $rawTahun = $byLabel['Tahun data']['value'];
            $rowNum = $byLabel['Tahun data']['row'];
            $tahunInt = $this->parseStrictInteger($rawTahun);
            if ($tahunInt === null || $tahunInt < 2000 || $tahunInt > 2100) {
                $errors[] = "Sheet Info baris {$rowNum} (Tahun data): tahun harus berupa bilangan bulat antara 2000 dan 2100.";
            } else {
                $tahun = $tahunInt;
            }
        }

        // Sumber data
        $sumber = '';
        if (! isset($byLabel['Sumber data'])) {
            $errors[] = 'Sheet Info: label "Sumber data" tidak ditemukan.';
        } else {
            $rawSumber = $this->cleanLabel($byLabel['Sumber data']['value']);
            $rowNum = $byLabel['Sumber data']['row'];
            if ($rawSumber === '') {
                $errors[] = "Sheet Info baris {$rowNum} (Sumber data): tidak boleh kosong.";
            } else {
                $sumber = $rawSumber;
            }
        }

        // Catatan perubahan definisi/metode (opsional)
        $catatan = null;
        if (isset($byLabel['Catatan perubahan definisi/metode (opsional)'])) {
            $rawCatatan = $this->cleanLabel($byLabel['Catatan perubahan definisi/metode (opsional)']['value']);
            $catatan = $rawCatatan !== '' ? $rawCatatan : null;
        }

        // Apakah ini data contoh?
        $isSample = false;
        if (! isset($byLabel['Apakah ini data contoh?'])) {
            $errors[] = 'Sheet Info: label "Apakah ini data contoh?" tidak ditemukan.';
        } else {
            $rawSample = mb_strtolower($this->cleanLabel($byLabel['Apakah ini data contoh?']['value']));
            $rowNum = $byLabel['Apakah ini data contoh?']['row'];
            if ($rawSample === 'ya') {
                $isSample = true;
            } elseif ($rawSample === 'tidak') {
                $isSample = false;
            } else {
                $errors[] = "Sheet Info baris {$rowNum} (Apakah ini data contoh?): nilai harus \"Ya\" atau \"Tidak\".";
            }
        }

        return [
            'tahun' => $tahun,
            'sumber' => $sumber,
            'catatan_definisi' => $catatan,
            'is_sample' => $isSample,
        ];
    }

    private function parseUtamaSheet(Worksheet $sheet, array &$errors): ?array
    {
        $rows = $this->sheetToRows($sheet);
        $headerRowNum = $this->findHeaderRow($rows, 'Indikator');

        if ($headerRowNum === null) {
            $errors[] = 'Sheet Utama: baris header "Indikator" tidak ditemukan.';

            return null;
        }

        $colMap = $this->mapHeaderColumns($rows[$headerRowNum]);
        $colL = $colMap['Laki-laki'] ?? null;
        $colP = $colMap['Perempuan'] ?? null;

        if ($colL === null || $colP === null) {
            $errors[] = 'Sheet Utama: kolom "Laki-laki" dan/atau "Perempuan" tidak ditemukan pada baris header.';

            return null;
        }

        $expectedMap = config('sikerja.utama_metrik', []);
        $parsed = [];

        foreach ($rows as $rowNum => $row) {
            if ($rowNum <= $headerRowNum) {
                continue;
            }

            $label = $this->cleanLabel($row[0] ?? null);
            if ($label === '') {
                continue;
            }

            // Bagian indikator turunan berada di bawah bagian input
            if (str_starts_with(mb_strtolower($label), 'indikator turunan')) {
                break;
            }

            // Baris rumus pengangguran terbuka diabaikan (dihitung sendiri)
            if ($label === 'Pengangguran terbuka') {
                continue;
            }

            if (! array_key_exists($label, $expectedMap)) {
                $errors[] = "Sheet Utama baris {$rowNum}: label indikator \"{$label}\" tidak dikenal.";

                continue;
            }

            $metrik = $expectedMap[$label];
            if (isset($parsed[$metrik])) {
                $errors[] = "Sheet Utama baris {$rowNum}: indikator \"{$label}\" duplikat.";

                continue;
            }

            $valL = $this->validateNonNegativeInteger($row[$colL] ?? null, "Sheet Utama baris {$rowNum} ({$label} — Laki-laki)", $errors);
            $valP = $this->validateNonNegativeInteger($row[$colP] ?? null, "Sheet Utama baris {$rowNum} ({$label} — Perempuan)", $errors);

            if ($valL !== null && $valP !== null) {
                $parsed[$metrik] = [
                    'laki_laki' => $valL,
                    'perempuan' => $valP,
                ];
            }
        }

        foreach ($expectedMap as $label => $metrik) {
            if (! isset($parsed[$metrik])) {
                $errors[] = "Sheet Utama: indikator \"{$label}\" hilang atau tidak lengkap.";
            }
        }

        return count($parsed) === count($expectedMap) ? $parsed : null;
    }

    private function parseUmurSheet(Worksheet $sheet, array &$errors): ?array
    {
        $rows = $this->sheetToRows($sheet);
        $headerRowNum = $this->findHeaderRow($rows, 'Kelompok umur');

        if ($headerRowNum === null) {
            $errors[] = 'Sheet Umur: baris header "Kelompok umur" tidak ditemukan.';

            return null;
        }

        $colMap = $this->mapHeaderColumns($rows[$headerRowNum]);
        $requiredCols = [
            'Penduduk usia kerja Laki-laki' => ['usia_kerja', 'laki_laki'],
            'Penduduk usia kerja Perempuan' => ['usia_kerja', 'perempuan'],
            'Angkatan kerja Laki-laki' => ['angkatan_kerja', 'laki_laki'],
            'Angkatan kerja Perempuan' => ['angkatan_kerja', 'perempuan'],
            'Penduduk bekerja Laki-laki' => ['penduduk_bekerja', 'laki_laki'],
            'Penduduk bekerja Perempuan' => ['penduduk_bekerja', 'perempuan'],
        ];

        $colIndex = [];
        foreach ($requiredCols as $headerName => $spec) {
            if (! isset($colMap[$headerName])) {
                $errors[] = "Sheet Umur: kolom \"{$headerName}\" tidak ditemukan pada baris header.";
            } else {
                $colIndex[$headerName] = $colMap[$headerName];
            }
        }

        if (count($colIndex) !== count($requiredCols)) {
            return null;
        }

        $validUmur = config('sikerja.kelompok_umur', []);
        $parsed = [];

        foreach ($rows as $rowNum => $row) {
            if ($rowNum <= $headerRowNum) {
                continue;
            }

            $label = $this->cleanLabel($row[0] ?? null);
            if ($label === '' || mb_strtolower($label) === 'total') {
                continue;
            }

            if (! in_array($label, $validUmur, true)) {
                $errors[] = "Sheet Umur baris {$rowNum}: kelompok umur \"{$label}\" tidak dikenal.";

                continue;
            }

            if (isset($parsed[$label])) {
                $errors[] = "Sheet Umur baris {$rowNum}: kelompok umur \"{$label}\" duplikat.";

                continue;
            }

            $entry = ['laki_laki' => [], 'perempuan' => []];
            $rowValid = true;

            foreach ($requiredCols as $headerName => [$metrik, $jk]) {
                $val = $this->validateNonNegativeInteger(
                    $row[$colIndex[$headerName]] ?? null,
                    "Sheet Umur baris {$rowNum} ({$label} — {$headerName})",
                    $errors
                );
                if ($val === null) {
                    $rowValid = false;
                } else {
                    $entry[$jk][$metrik] = $val;
                }
            }

            if ($rowValid) {
                $parsed[$label] = $entry;
            }
        }

        foreach ($validUmur as $ku) {
            if (! isset($parsed[$ku])) {
                $errors[] = "Sheet Umur: kelompok umur \"{$ku}\" hilang atau tidak lengkap.";
            }
        }

        return count($parsed) === count($validUmur) ? $parsed : null;
    }

    private function parsePendidikanSheet(Worksheet $sheet, array &$errors): ?array
    {
        $rows = $this->sheetToRows($sheet);
        $headerRowNum = $this->findHeaderRow($rows, 'Kelompok pendidikan');

        if ($headerRowNum === null) {
            $errors[] = 'Sheet Pendidikan: baris header "Kelompok pendidikan" tidak ditemukan.';

            return null;
        }

        $colMap = $this->mapHeaderColumns($rows[$headerRowNum]);
        $colAk = $colMap['Angkatan kerja'] ?? null;
        $colBk = $colMap['Penduduk bekerja'] ?? null;

        if ($colAk === null || $colBk === null) {
            $errors[] = 'Sheet Pendidikan: kolom "Angkatan kerja" dan/atau "Penduduk bekerja" tidak ditemukan pada baris header.';

            return null;
        }

        $validPendidikan = config('sikerja.kelompok_pendidikan', []);
        $parsed = [];

        foreach ($rows as $rowNum => $row) {
            if ($rowNum <= $headerRowNum) {
                continue;
            }

            $label = $this->cleanLabel($row[0] ?? null);
            if ($label === '' || mb_strtolower($label) === 'total') {
                continue;
            }

            if (! in_array($label, $validPendidikan, true)) {
                $errors[] = "Sheet Pendidikan baris {$rowNum}: kelompok pendidikan \"{$label}\" tidak dikenal.";

                continue;
            }

            if (isset($parsed[$label])) {
                $errors[] = "Sheet Pendidikan baris {$rowNum}: kelompok pendidikan \"{$label}\" duplikat.";

                continue;
            }

            $ak = $this->validateNonNegativeInteger($row[$colAk] ?? null, "Sheet Pendidikan baris {$rowNum} ({$label} — Angkatan kerja)", $errors);
            $bk = $this->validateNonNegativeInteger($row[$colBk] ?? null, "Sheet Pendidikan baris {$rowNum} ({$label} — Penduduk bekerja)", $errors);

            if ($ak !== null && $bk !== null) {
                $parsed[$label] = [
                    'angkatan_kerja' => $ak,
                    'penduduk_bekerja' => $bk,
                ];
            }
        }

        foreach ($validPendidikan as $kp) {
            if (! isset($parsed[$kp])) {
                $errors[] = "Sheet Pendidikan: kelompok pendidikan \"{$kp}\" hilang atau tidak lengkap.";
            }
        }

        return count($parsed) === count($validPendidikan) ? $parsed : null;
    }

    private function parsePekerjaanSheet(Worksheet $sheet, array &$errors): ?array
    {
        $rows = $this->sheetToRows($sheet);
        $headerRowNum = $this->findHeaderRow($rows, 'Kelompok');

        if ($headerRowNum === null) {
            $errors[] = 'Sheet Pekerjaan: baris header "Kelompok" tidak ditemukan.';

            return null;
        }

        $colMap = $this->mapHeaderColumns($rows[$headerRowNum]);
        $colKelompok = $colMap['Kelompok'] ?? null;
        $colKategori = $colMap['Kategori'] ?? null;
        $colJumlah = $colMap['Jumlah (orang)'] ?? null;

        if ($colKelompok === null || $colKategori === null || $colJumlah === null) {
            $errors[] = 'Sheet Pekerjaan: kolom "Kelompok", "Kategori", atau "Jumlah (orang)" tidak ditemukan pada baris header.';

            return null;
        }

        $kelompokMap = config('sikerja.pekerjaan_kelompok', []);
        $parsed = [
            'lapangan_usaha' => [],
            'status_pekerjaan' => [],
            'jam_kerja' => [],
        ];

        foreach ($rows as $rowNum => $row) {
            if ($rowNum <= $headerRowNum) {
                continue;
            }

            $kelompokLabel = $this->cleanLabel($row[$colKelompok] ?? null);
            $kategoriLabel = $this->cleanLabel($row[$colKategori] ?? null);

            if ($kelompokLabel === '' && $kategoriLabel === '') {
                continue;
            }

            if (mb_strtolower($kelompokLabel) === 'total') {
                continue;
            }

            if (! array_key_exists($kelompokLabel, $kelompokMap)) {
                $errors[] = "Sheet Pekerjaan baris {$rowNum}: kelompok \"{$kelompokLabel}\" tidak dikenal.";

                continue;
            }

            $kelompokKode = $kelompokMap[$kelompokLabel];
            $validCategories = config("sikerja.{$kelompokKode}", []);

            if (! in_array($kategoriLabel, $validCategories, true)) {
                $errors[] = "Sheet Pekerjaan baris {$rowNum} ({$kelompokLabel}): kategori \"{$kategoriLabel}\" tidak dikenal.";

                continue;
            }

            if (isset($parsed[$kelompokKode][$kategoriLabel])) {
                $errors[] = "Sheet Pekerjaan baris {$rowNum} ({$kelompokLabel}): kategori \"{$kategoriLabel}\" duplikat.";

                continue;
            }

            $jumlah = $this->validateNonNegativeInteger(
                $row[$colJumlah] ?? null,
                "Sheet Pekerjaan baris {$rowNum} ({$kelompokLabel} — {$kategoriLabel})",
                $errors
            );

            if ($jumlah !== null) {
                $parsed[$kelompokKode][$kategoriLabel] = $jumlah;
            }
        }

        $allComplete = true;
        foreach ($kelompokMap as $kelompokLabel => $kelompokKode) {
            foreach (config("sikerja.{$kelompokKode}", []) as $expectedKategori) {
                if (! isset($parsed[$kelompokKode][$expectedKategori])) {
                    $errors[] = "Sheet Pekerjaan ({$kelompokLabel}): kategori \"{$expectedKategori}\" hilang atau tidak lengkap.";
                    $allComplete = false;
                }
            }
        }

        return $allComplete ? $parsed : null;
    }

    private function validateConsistency(
        array $utama,
        array $umur,
        array $pendidikan,
        array $pekerjaan,
        array &$errors
    ): void {
        $utamaUsiaL = $utama['usia_kerja']['laki_laki'];
        $utamaUsiaP = $utama['usia_kerja']['perempuan'];
        $utamaUsiaTotal = $utamaUsiaL + $utamaUsiaP;

        $utamaAkL = $utama['angkatan_kerja']['laki_laki'];
        $utamaAkP = $utama['angkatan_kerja']['perempuan'];
        $utamaAkTotal = $utamaAkL + $utamaAkP;

        $utamaBkL = $utama['penduduk_bekerja']['laki_laki'];
        $utamaBkP = $utama['penduduk_bekerja']['perempuan'];
        $utamaBkTotal = $utamaBkL + $utamaBkP;

        // Batas logis pada Utama
        if ($utamaBkTotal > $utamaAkTotal) {
            $errors[] = "Sheet Utama: jumlah Penduduk bekerja ({$this->fmt($utamaBkTotal)}) melebihi Angkatan kerja ({$this->fmt($utamaAkTotal)}).";
        }
        if ($utamaAkTotal > $utamaUsiaTotal) {
            $errors[] = "Sheet Utama: jumlah Angkatan kerja ({$this->fmt($utamaAkTotal)}) melebihi Penduduk usia kerja ({$this->fmt($utamaUsiaTotal)}).";
        }

        // Total dari sheet Umur
        $umurUsiaL = 0;
        $umurUsiaP = 0;
        $umurAkL = 0;
        $umurAkP = 0;
        $umurBkL = 0;
        $umurBkP = 0;

        foreach ($umur as $ku => $genders) {
            $umurUsiaL += $genders['laki_laki']['usia_kerja'];
            $umurUsiaP += $genders['perempuan']['usia_kerja'];
            $umurAkL += $genders['laki_laki']['angkatan_kerja'];
            $umurAkP += $genders['perempuan']['angkatan_kerja'];
            $umurBkL += $genders['laki_laki']['penduduk_bekerja'];
            $umurBkP += $genders['perempuan']['penduduk_bekerja'];

            if ($genders['laki_laki']['penduduk_bekerja'] > $genders['laki_laki']['angkatan_kerja']) {
                $errors[] = "Sheet Umur ({$ku} — Laki-laki): penduduk bekerja melebihi angkatan kerja.";
            }
            if ($genders['perempuan']['penduduk_bekerja'] > $genders['perempuan']['angkatan_kerja']) {
                $errors[] = "Sheet Umur ({$ku} — Perempuan): penduduk bekerja melebihi angkatan kerja.";
            }
        }

        $umurUsiaTotal = $umurUsiaL + $umurUsiaP;
        $umurAkTotal = $umurAkL + $umurAkP;
        $umurBkTotal = $umurBkL + $umurBkP;

        if ($utamaUsiaTotal !== $umurUsiaTotal || $utamaUsiaL !== $umurUsiaL || $utamaUsiaP !== $umurUsiaP) {
            $errors[] = "Konsistensi Utama vs Umur (Penduduk usia kerja): Utama = {$this->fmt($utamaUsiaTotal)} (L: {$this->fmt($utamaUsiaL)}, P: {$this->fmt($utamaUsiaP)}), total sheet Umur = {$this->fmt($umurUsiaTotal)} (L: {$this->fmt($umurUsiaL)}, P: {$this->fmt($umurUsiaP)}).";
        }

        if ($utamaAkTotal !== $umurAkTotal || $utamaAkL !== $umurAkL || $utamaAkP !== $umurAkP) {
            $errors[] = "Konsistensi Utama vs Umur (Angkatan kerja): Utama = {$this->fmt($utamaAkTotal)} (L: {$this->fmt($utamaAkL)}, P: {$this->fmt($utamaAkP)}), total sheet Umur = {$this->fmt($umurAkTotal)} (L: {$this->fmt($umurAkL)}, P: {$this->fmt($umurAkP)}).";
        }

        if ($utamaBkTotal !== $umurBkTotal || $utamaBkL !== $umurBkL || $utamaBkP !== $umurBkP) {
            $errors[] = "Konsistensi Utama vs Umur (Penduduk bekerja): Utama = {$this->fmt($utamaBkTotal)} (L: {$this->fmt($utamaBkL)}, P: {$this->fmt($utamaBkP)}), total sheet Umur = {$this->fmt($umurBkTotal)} (L: {$this->fmt($umurBkL)}, P: {$this->fmt($umurBkP)}).";
        }

        // Total dari sheet Pendidikan
        $pendAkTotal = 0;
        $pendBkTotal = 0;
        foreach ($pendidikan as $kp => $vals) {
            $pendAkTotal += $vals['angkatan_kerja'];
            $pendBkTotal += $vals['penduduk_bekerja'];

            if ($vals['penduduk_bekerja'] > $vals['angkatan_kerja']) {
                $errors[] = "Sheet Pendidikan ({$kp}): penduduk bekerja ({$this->fmt($vals['penduduk_bekerja'])}) melebihi angkatan kerja ({$this->fmt($vals['angkatan_kerja'])}).";
            }
        }

        if ($utamaAkTotal !== $pendAkTotal) {
            $errors[] = "Konsistensi Utama vs Pendidikan (Angkatan kerja): Utama = {$this->fmt($utamaAkTotal)}, total sheet Pendidikan = {$this->fmt($pendAkTotal)}.";
        }

        if ($utamaBkTotal !== $pendBkTotal) {
            $errors[] = "Konsistensi Utama vs Pendidikan (Penduduk bekerja): Utama = {$this->fmt($utamaBkTotal)}, total sheet Pendidikan = {$this->fmt($pendBkTotal)}.";
        }

        // Total dari sheet Pekerjaan
        $totalLapangan = array_sum($pekerjaan['lapangan_usaha']);
        $totalStatus = array_sum($pekerjaan['status_pekerjaan']);
        $totalJam = array_sum($pekerjaan['jam_kerja']);

        if ($totalLapangan !== $utamaBkTotal) {
            $errors[] = "Konsistensi Pekerjaan (Lapangan usaha) vs Utama: total Lapangan usaha = {$this->fmt($totalLapangan)}, harus sama dengan Penduduk bekerja = {$this->fmt($utamaBkTotal)}.";
        }

        if ($totalStatus !== $utamaBkTotal) {
            $errors[] = "Konsistensi Pekerjaan (Status pekerjaan) vs Utama: total Status pekerjaan = {$this->fmt($totalStatus)}, harus sama dengan Penduduk bekerja = {$this->fmt($utamaBkTotal)}.";
        }

        if ($totalJam > $utamaBkTotal) {
            $errors[] = "Konsistensi Pekerjaan (Jam kerja) vs Utama: total Jam kerja = {$this->fmt($totalJam)}, tidak boleh melebihi Penduduk bekerja = {$this->fmt($utamaBkTotal)}.";
        }

        // Kualitas kerja <= Penduduk bekerja
        $spTotal = $utama['setengah_penganggur']['laki_laki'] + $utama['setengah_penganggur']['perempuan'];
        $pwTotal = $utama['paruh_waktu']['laki_laki'] + $utama['paruh_waktu']['perempuan'];
        $infTotal = $utama['pekerja_informal']['laki_laki'] + $utama['pekerja_informal']['perempuan'];

        if ($spTotal > $utamaBkTotal) {
            $errors[] = "Sheet Utama (Setengah penganggur): jumlah ({$this->fmt($spTotal)}) tidak boleh melebihi Penduduk bekerja ({$this->fmt($utamaBkTotal)}).";
        }

        if ($pwTotal > $utamaBkTotal) {
            $errors[] = "Sheet Utama (Pekerja paruh waktu): jumlah ({$this->fmt($pwTotal)}) tidak boleh melebihi Penduduk bekerja ({$this->fmt($utamaBkTotal)}).";
        }

        if ($infTotal > $utamaBkTotal) {
            $errors[] = "Sheet Utama (Pekerja informal): jumlah ({$this->fmt($infTotal)}) tidak boleh melebihi Penduduk bekerja ({$this->fmt($utamaBkTotal)}).";
        }
    }

    /**
     * Ubah worksheet menjadi array 1-based baris => 0-based kolom nilai mentah.
     *
     * @return array<int, array<int, mixed>>
     */
    private function sheetToRows(Worksheet $sheet): array
    {
        $raw = $sheet->toArray(null, false, false, false);
        $indexed = [];
        foreach ($raw as $idx => $row) {
            $indexed[$idx + 1] = $row;
        }

        return $indexed;
    }

    private function findHeaderRow(array $rows, string $firstColExpected): ?int
    {
        foreach ($rows as $rowNum => $row) {
            if ($this->cleanLabel($row[0] ?? null) === $firstColExpected) {
                return $rowNum;
            }
        }

        return null;
    }

    /**
     * @return array<string, int>
     */
    private function mapHeaderColumns(array $headerRow): array
    {
        $map = [];
        foreach ($headerRow as $colIdx => $text) {
            $clean = $this->cleanLabel($text);
            if ($clean !== '') {
                $map[$clean] = $colIdx;
            }
        }

        return $map;
    }

    private function cleanLabel(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $str = (string) $value;
        // Normalisasi spasi ganda/newline menjadi satu spasi dan trim awal/akhir
        $str = preg_replace('/\s+/u', ' ', $str) ?? $str;

        return trim($str);
    }

    private function parseStrictInteger(mixed $value): ?int
    {
        if ($value === null || is_bool($value)) {
            return null;
        }

        if (is_int($value)) {
            return $value;
        }

        if (is_float($value)) {
            if (is_nan($value) || is_infinite($value) || floor($value) !== $value) {
                return null;
            }

            return (int) $value;
        }

        $str = trim((string) $value);
        if ($str === '' || str_starts_with($str, '=')) {
            return null;
        }

        if (! preg_match('/^-?\d+$/', $str)) {
            return null;
        }

        return (int) $str;
    }

    private function validateNonNegativeInteger(mixed $value, string $context, array &$errors): ?int
    {
        if ($value === null || (is_string($value) && trim($value) === '')) {
            $errors[] = "{$context}: tidak boleh kosong (isi 0 jika nilainya nol).";

            return null;
        }

        $intVal = $this->parseStrictInteger($value);
        if ($intVal === null || $intVal < 0) {
            $errors[] = "{$context}: harus berupa bilangan bulat ≥ 0.";

            return null;
        }

        return $intVal;
    }

    private function fmt(int $number): string
    {
        return number_format($number, 0, ',', '.');
    }
}
