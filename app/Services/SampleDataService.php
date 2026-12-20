<?php

namespace App\Services;

use App\Models\CatatanSorotan;
use App\Models\IndikatorPendidikan;
use App\Models\IndikatorUmum;
use App\Models\IndikatorUmur;
use App\Models\RiwayatCatatan;
use App\Models\StrukturPekerjaan;
use App\Models\SumberBuku;
use App\Models\TemuanValidasi;
use App\Models\TptTahunan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SampleDataService
{
    /**
     * Memuat data contoh lengkap untuk tahun 2022, 2023, 2024, data TPT 2020-2021,
     * temuan validasi, akun uji, dan catatan sorotan.
     */
    public function seedSampleData(): void
    {
        DB::transaction(function () {
            // Hapus data contoh lama jika ada
            $this->clearSampleData();

            // 1. Akun Uji
            $admin = User::firstOrCreate(
                ['email' => 'admin@sikerja.palembang.go.id'],
                [
                    'name' => 'Administrator BPS',
                    'username' => 'admin',
                    'password' => Hash::make('admin123'),
                    'peran' => 'admin',
                    'status_aktif' => true,
                ]
            );

            $pegawai = User::firstOrCreate(
                ['email' => 'pegawai@sikerja.palembang.go.id'],
                [
                    'name' => 'Ahmad Fauzi (Pegawai BPS)',
                    'username' => 'pegawai',
                    'password' => Hash::make('pegawai123'),
                    'peran' => 'pegawai',
                    'status_aktif' => true,
                ]
            );

            // 2. Sumber Buku (2022, 2023, 2024)
            SumberBuku::create([
                'tahun' => 2022,
                'nama_berkas' => 'Statistik_Ketenagakerjaan_Kota_Palembang_2022.pdf',
                'status_impor' => 'selesai',
                'diunggah_oleh' => $pegawai->id,
                'tanggal_unggah' => '2023-01-15 09:30:00',
                'is_sample' => true,
            ]);
            SumberBuku::create([
                'tahun' => 2023,
                'nama_berkas' => 'Statistik_Ketenagakerjaan_Kota_Palembang_2023.pdf',
                'status_impor' => 'selesai',
                'diunggah_oleh' => $pegawai->id,
                'tanggal_unggah' => '2024-01-20 10:15:00',
                'is_sample' => true,
            ]);
            SumberBuku::create([
                'tahun' => 2024,
                'nama_berkas' => 'Statistik_Ketenagakerjaan_Kota_Palembang_2024.pdf',
                'status_impor' => 'selesai',
                'diunggah_oleh' => $pegawai->id,
                'tanggal_unggah' => '2025-01-18 14:00:00',
                'is_sample' => true,
            ]);

            // 3. TPT Tahunan untuk 2020 dan 2021 (Historis Sakernas)
            $tptHistory = [
                ['tahun' => 2020, 'gender' => 'semua', 'tpt' => 9.86],
                ['tahun' => 2020, 'gender' => 'laki-laki', 'tpt' => 10.01],
                ['tahun' => 2020, 'gender' => 'perempuan', 'tpt' => 9.64],
                ['tahun' => 2021, 'gender' => 'semua', 'tpt' => 10.11],
                ['tahun' => 2021, 'gender' => 'laki-laki', 'tpt' => 10.37],
                ['tahun' => 2021, 'gender' => 'perempuan', 'tpt' => 9.74],
                ['tahun' => 2022, 'gender' => 'semua', 'tpt' => 8.20],
                ['tahun' => 2022, 'gender' => 'laki-laki', 'tpt' => 9.14],
                ['tahun' => 2022, 'gender' => 'perempuan', 'tpt' => 6.76],
                ['tahun' => 2023, 'gender' => 'semua', 'tpt' => 7.49],
                ['tahun' => 2023, 'gender' => 'laki-laki', 'tpt' => 7.45],
                ['tahun' => 2023, 'gender' => 'perempuan', 'tpt' => 7.56],
                ['tahun' => 2024, 'gender' => 'semua', 'tpt' => 6.98],
                ['tahun' => 2024, 'gender' => 'laki-laki', 'tpt' => 8.09],
                ['tahun' => 2024, 'gender' => 'perempuan', 'tpt' => 5.11],
            ];
            foreach ($tptHistory as $th) {
                TptTahunan::updateOrCreate(
                    ['tahun' => $th['tahun'], 'jenis_kelamin' => $th['gender']],
                    ['tpt' => $th['tpt'], 'is_sample' => true]
                );
            }

            // 4. Indikator Umum (2022, 2023, 2024)
            // 2022: UK 1.322.343, AK 852.659, BK 782.729, PG 69.930, SP 17.580, PW 135.651, Inf 35,07%, <35 21,39%, >=41 59,60%
            IndikatorUmum::create([
                'tahun' => 2022,
                'usia_kerja_l' => 663816,
                'usia_kerja_p' => 658527,
                'usia_kerja_total' => 1322343,
                'angkatan_kerja_l' => 504774,
                'angkatan_kerja_p' => 347885,
                'angkatan_kerja_total' => 852659,
                'bekerja_l' => 458638,
                'bekerja_p' => 324091,
                'bekerja_total' => 782729,
                'penganggur_l' => 46136,
                'penganggur_p' => 23794,
                'penganggur_total' => 69930,
                'bukan_ak_sekolah' => 176210,
                'bukan_ak_rt' => 245124,
                'bukan_ak_lainnya' => 48350,
                'pekerja_informal_l' => 158220,
                'pekerja_informal_p' => 116283,
                'pekerja_informal_total' => 274503, // 35.07%
                'bekerja_kurang_35_l' => 83713,
                'bekerja_kurang_35_p' => 83713,
                'bekerja_kurang_35_total' => 167426, // 21.39%
                'bekerja_lebih_40_l' => 284568,
                'bekerja_lebih_40_p' => 181938,
                'bekerja_lebih_40_total' => 466506, // 59.60%
                'is_sample' => true,
            ]);

            // 2023: UK 1.267.288, AK 855.506, BK 791.405, PG 64.101, SP 20.458, PW 158.617, Inf 36,14%, <35 20,91%, >=41 61,61%
            IndikatorUmum::create([
                'tahun' => 2023,
                'usia_kerja_l' => 636179,
                'usia_kerja_p' => 631109,
                'usia_kerja_total' => 1267288,
                'angkatan_kerja_l' => 507315,
                'angkatan_kerja_p' => 348191,
                'angkatan_kerja_total' => 855506,
                'bekerja_l' => 469520,
                'bekerja_p' => 321885,
                'bekerja_total' => 791405,
                'penganggur_l' => 37795,
                'penganggur_p' => 26306,
                'penganggur_total' => 64101,
                'bukan_ak_sekolah' => 152840,
                'bukan_ak_rt' => 220192,
                'bukan_ak_lainnya' => 38750,
                'pekerja_informal_l' => 165888,
                'pekerja_informal_p' => 120126,
                'pekerja_informal_total' => 286014, // 36.14%
                'bekerja_kurang_35_l' => 82741,
                'bekerja_kurang_35_p' => 82742,
                'bekerja_kurang_35_total' => 165483, // 20.91%
                'bekerja_lebih_40_l' => 297426,
                'bekerja_lebih_40_p' => 190159,
                'bekerja_lebih_40_total' => 487585, // 61.61%
                'is_sample' => true,
            ]);

            // 2024: UK 1.279.448, AK 800.219, BK 744.367, PG 55.852, SP 52.451, PW 119.107, Inf 33,99%, <35 20,22%, >=41 62,54%
            IndikatorUmum::create([
                'tahun' => 2024,
                'usia_kerja_l' => 642283,
                'usia_kerja_p' => 637165,
                'usia_kerja_total' => 1279448,
                'angkatan_kerja_l' => 479331,
                'angkatan_kerja_p' => 320888,
                'angkatan_kerja_total' => 800219,
                'bekerja_l' => 440554,
                'bekerja_p' => 303813,
                'bekerja_total' => 744367,
                'penganggur_l' => 38777,
                'penganggur_p' => 17075,
                'penganggur_total' => 55852,
                'bukan_ak_sekolah' => 182100,
                'bukan_ak_rt' => 248900,
                'bukan_ak_lainnya' => 48229,
                'pekerja_informal_l' => 146745,
                'pekerja_informal_p' => 106265,
                'pekerja_informal_total' => 253010, // 33.99%
                'bekerja_kurang_35_l' => 75255,
                'bekerja_kurang_35_p' => 75256,
                'bekerja_kurang_35_total' => 150511, // 20.22%
                'bekerja_lebih_40_l' => 283971,
                'bekerja_lebih_40_p' => 181556,
                'bekerja_lebih_40_total' => 465527, // 62.54%
                'is_sample' => true,
            ]);

            // 5. Indikator Umur (11 kelompok umur per tahun)
            $kelompokUmurList = config('sikerja.kelompok_umur');
            $this->seedIndikatorUmur($kelompokUmurList);

            // 6. Indikator Pendidikan (6 kelompok per tahun)
            $kelompokPendidikanList = config('sikerja.kelompok_pendidikan');
            $this->seedIndikatorPendidikan($kelompokPendidikanList);

            // 7. Struktur Pekerjaan (status, jam, lapangan)
            $this->seedStrukturPekerjaan();

            // 8. Temuan Validasi
            $this->seedTemuanValidasi($pegawai);

            // 9. Contoh Catatan Sorotan Awal
            CatatanSorotan::create([
                'kunci' => '2024|semua|SEMUA|SEMUA',
                'tahun' => 2024,
                'jenis_kelamin' => 'semua',
                'kelompok_umur' => 'SEMUA',
                'kelompok_pendidikan' => 'SEMUA',
                'teks' => 'TPT Kota Palembang pada tahun 2024 turun 0,51 poin menjadi 6,98%, namun setengah penganggur melonjak drastis bertambah 31.993 orang (+156,38%) menjadi 52.451 orang. Perbaikan indikator pengangguran terbuka perlu dibaca bersamaan dengan penurunan TPAK ke 62,54% dan lonjakan pekerja tidak penuh.',
                'diedit_oleh' => $pegawai->id,
                'diedit_pada' => now()->subDays(2),
                'is_sample' => true,
            ]);
        });
    }

    /**
     * Hapus semua data contoh dari database.
     */
    public function clearSampleData(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF;');
        }

        RiwayatCatatan::whereHas('catatanSorotan', function ($q) {
            $q->where('is_sample', true);
        })->delete();

        CatatanSorotan::where('is_sample', true)->delete();
        TemuanValidasi::where('is_sample', true)->delete();
        TptTahunan::where('is_sample', true)->delete();
        StrukturPekerjaan::where('is_sample', true)->delete();
        IndikatorUmum::where('is_sample', true)->delete();
        IndikatorPendidikan::where('is_sample', true)->delete();
        IndikatorUmur::where('is_sample', true)->delete();
        SumberBuku::where('is_sample', true)->delete();

        if (DB::getDriverName() === 'mysql') {
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = ON;');
        }
    }

    private function seedIndikatorUmur(array $kelompokUmur): void
    {
        // Distribusi realistis umur untuk 2022, 2023, 2024 (semua total prop = 1.00)
        $distribusi = [
            '15-19' => ['prop_ak' => 0.05, 'prop_pg' => 0.26, 'sp_prop' => 0.09, 'pw_prop' => 0.08, 'prop_uk' => 0.11, 'tpak_l' => 38.5, 'tpak_p' => 24.2],
            '20-24' => ['prop_ak' => 0.14, 'prop_pg' => 0.35, 'sp_prop' => 0.16, 'pw_prop' => 0.15, 'prop_uk' => 0.12, 'tpak_l' => 76.2, 'tpak_p' => 58.4],
            '25-29' => ['prop_ak' => 0.15, 'prop_pg' => 0.16, 'sp_prop' => 0.14, 'pw_prop' => 0.13, 'prop_uk' => 0.11, 'tpak_l' => 93.1, 'tpak_p' => 64.0],
            '30-34' => ['prop_ak' => 0.14, 'prop_pg' => 0.07, 'sp_prop' => 0.13, 'pw_prop' => 0.12, 'prop_uk' => 0.10, 'tpak_l' => 96.4, 'tpak_p' => 61.2],
            '35-39' => ['prop_ak' => 0.13, 'prop_pg' => 0.05, 'sp_prop' => 0.12, 'pw_prop' => 0.12, 'prop_uk' => 0.10, 'tpak_l' => 97.5, 'tpak_p' => 59.8],
            '40-44' => ['prop_ak' => 0.12, 'prop_pg' => 0.04, 'sp_prop' => 0.11, 'pw_prop' => 0.11, 'prop_uk' => 0.10, 'tpak_l' => 97.2, 'tpak_p' => 57.5],
            '45-49' => ['prop_ak' => 0.10, 'prop_pg' => 0.03, 'sp_prop' => 0.09, 'pw_prop' => 0.10, 'prop_uk' => 0.09, 'tpak_l' => 95.8, 'tpak_p' => 54.1],
            '50-54' => ['prop_ak' => 0.08, 'prop_pg' => 0.02, 'sp_prop' => 0.07, 'pw_prop' => 0.08, 'prop_uk' => 0.08, 'tpak_l' => 90.2, 'tpak_p' => 48.0],
            '55-59' => ['prop_ak' => 0.05, 'prop_pg' => 0.01, 'sp_prop' => 0.05, 'pw_prop' => 0.06, 'prop_uk' => 0.07, 'tpak_l' => 79.5, 'tpak_p' => 38.5],
            '60-64' => ['prop_ak' => 0.03, 'prop_pg' => 0.007, 'sp_prop' => 0.03, 'pw_prop' => 0.04, 'prop_uk' => 0.06, 'tpak_l' => 58.2, 'tpak_p' => 26.2],
            '65+' => ['prop_ak' => 0.01, 'prop_pg' => 0.003, 'sp_prop' => 0.01, 'pw_prop' => 0.01, 'prop_uk' => 0.06, 'tpak_l' => 32.1, 'tpak_p' => 14.0],
        ];

        $yearsData = [
            2022 => ['ak' => 852659, 'pg' => 69930, 'sp' => 17580, 'pw' => 135651, 'uk' => 1322343],
            2023 => ['ak' => 855506, 'pg' => 64101, 'sp' => 20458, 'pw' => 158617, 'uk' => 1267288],
            2024 => ['ak' => 800219, 'pg' => 55852, 'sp' => 52451, 'pw' => 119107, 'uk' => 1279448],
        ];

        foreach ($yearsData as $th => $totals) {
            $totalAkAssigned = 0;
            $totalPgAssigned = 0;
            $totalSpAssigned = 0;
            $totalPwAssigned = 0;
            $totalUkAssigned = 0;

            $items = array_keys($distribusi);
            $lastItem = end($items);

            foreach ($distribusi as $ku => $cfg) {
                if ($ku === $lastItem) {
                    $ak = max(0, $totals['ak'] - $totalAkAssigned);
                    $pg = max(0, $totals['pg'] - $totalPgAssigned);
                    $sp = max(0, $totals['sp'] - $totalSpAssigned);
                    $pw = max(0, $totals['pw'] - $totalPwAssigned);
                    $uk = max(0, $totals['uk'] - $totalUkAssigned);
                } else {
                    $ak = (int) round($totals['ak'] * $cfg['prop_ak']);
                    $pg = (int) round($totals['pg'] * $cfg['prop_pg']);
                    $sp = (int) round($totals['sp'] * $cfg['sp_prop']);
                    $pw = (int) round($totals['pw'] * $cfg['pw_prop']);
                    $uk = (int) round($totals['uk'] * $cfg['prop_uk']);

                    $totalAkAssigned += $ak;
                    $totalPgAssigned += $pg;
                    $totalSpAssigned += $sp;
                    $totalPwAssigned += $pw;
                    $totalUkAssigned += $uk;
                }

                $akL = (int) round($ak * 0.59);
                $akP = $ak - $akL;
                $pgL = (int) round($pg * 0.62);
                $pgP = $pg - $pgL;
                $ukL = (int) round($uk * 0.50);
                $ukP = $uk - $ukL;

                $tpakTot = $uk > 0 ? round(($ak / $uk) * 100, 2) : 0;

                IndikatorUmur::create([
                    'tahun' => $th,
                    'kelompok_umur' => $ku,
                    'angkatan_kerja_l' => $akL,
                    'angkatan_kerja_p' => $akP,
                    'angkatan_kerja_total' => $ak,
                    'penganggur_l' => $pgL,
                    'penganggur_p' => $pgP,
                    'penganggur_total' => $pg,
                    'usia_kerja_l' => $ukL,
                    'usia_kerja_p' => $ukP,
                    'usia_kerja_total' => $uk,
                    'tpak_l' => $cfg['tpak_l'],
                    'tpak_p' => $cfg['tpak_p'],
                    'tpak_total' => $tpakTot,
                    'setengah_penganggur' => $sp,
                    'paruh_waktu' => $pw,
                    'is_sample' => true,
                ]);
            }
        }
    }

    private function seedIndikatorPendidikan(array $kelompokPendidikan): void
    {
        $distribusi = [
            '≤ SD' => ['prop_bk' => 0.18, 'prop_pg' => 0.08],
            'SMP' => ['prop_bk' => 0.16, 'prop_pg' => 0.12],
            'SMA' => ['prop_bk' => 0.31, 'prop_pg' => 0.38],
            'SMK' => ['prop_bk' => 0.14, 'prop_pg' => 0.22],
            'Diploma I/II/III' => ['prop_bk' => 0.04, 'prop_pg' => 0.05],
            'Universitas' => ['prop_bk' => 0.17, 'prop_pg' => 0.15],
        ];

        $yearsData = [
            2022 => ['bk' => 782729, 'pg' => 69930, 'ak' => 852659, 'uk' => 1322343],
            2023 => ['bk' => 791405, 'pg' => 64101, 'ak' => 855506, 'uk' => 1267288],
            2024 => ['bk' => 744367, 'pg' => 55852, 'ak' => 800219, 'uk' => 1279448],
        ];

        foreach ($yearsData as $th => $totals) {
            $totalBk = 0;
            $totalPg = 0;
            $items = array_keys($distribusi);
            $lastItem = end($items);

            foreach ($distribusi as $kp => $cfg) {
                if ($kp === $lastItem) {
                    $bk = $totals['bk'] - $totalBk;
                    $pg = $totals['pg'] - $totalPg;
                } else {
                    $bk = (int) round($totals['bk'] * $cfg['prop_bk']);
                    $pg = (int) round($totals['pg'] * $cfg['prop_pg']);
                    $totalBk += $bk;
                    $totalPg += $pg;
                }

                $ak = $bk + $pg;
                $uk = (int) round($ak * 1.55);

                $bkL = (int) round($bk * 0.58);
                $bkP = $bk - $bkL;
                $pgL = (int) round($pg * 0.60);
                $pgP = $pg - $pgL;
                $akL = $bkL + $pgL;
                $akP = $bkP + $pgP;
                $ukL = (int) round($uk * 0.50);
                $ukP = $uk - $ukL;

                IndikatorPendidikan::create([
                    'tahun' => $th,
                    'kelompok_pendidikan' => $kp,
                    'penduduk_bekerja_l' => $bkL,
                    'penduduk_bekerja_p' => $bkP,
                    'penduduk_bekerja_total' => $bk,
                    'penganggur_l' => $pgL,
                    'penganggur_p' => $pgP,
                    'penganggur_total' => $pg,
                    'angkatan_kerja_l' => $akL,
                    'angkatan_kerja_p' => $akP,
                    'angkatan_kerja_total' => $ak,
                    'usia_kerja_l' => $ukL,
                    'usia_kerja_p' => $ukP,
                    'usia_kerja_total' => $uk,
                    'is_sample' => true,
                ]);
            }
        }
    }

    private function seedStrukturPekerjaan(): void
    {
        $yearsData = [
            2022 => 782729,
            2023 => 791405,
            2024 => 744367,
        ];

        // 1. Status Pekerjaan (6 kategori)
        $statusKat = [
            1 => ['kat' => 'Berusaha sendiri', 'prop' => 0.20],
            2 => ['kat' => 'Berusaha dibantu pekerja tidak tetap/tidak dibayar', 'prop' => 0.12],
            3 => ['kat' => 'Berusaha dibantu pekerja tetap/dibayar', 'prop' => 0.04],
            4 => ['kat' => 'Buruh/karyawan/pegawai', 'prop' => 0.52],
            5 => ['kat' => 'Pekerja bebas', 'prop' => 0.07],
            6 => ['kat' => 'Pekerja keluarga/tidak dibayar', 'prop' => 0.05],
        ];

        // 2. Jam Kerja (6 kategori)
        $jamKat = [
            1 => ['kat' => '0 (Sementara tidak bekerja)', 'prop' => 0.02],
            2 => ['kat' => '1-14 jam', 'prop' => 0.04],
            3 => ['kat' => '15-24 jam', 'prop' => 0.06],
            4 => ['kat' => '25-34 jam', 'prop' => 0.09],
            5 => ['kat' => '35-40 jam', 'prop' => 0.18],
            6 => ['kat' => '41 jam atau lebih', 'prop' => 0.61],
        ];

        // 3. Lapangan Usaha (3 kategori)
        $lapKat = [
            1 => ['kat' => 'Pertanian', 'prop' => 0.03],
            2 => ['kat' => 'Industri', 'prop' => 0.18],
            3 => ['kat' => 'Jasa', 'prop' => 0.79],
        ];

        foreach ($yearsData as $th => $totalBekerja) {
            // Status
            $this->seedStrukturSubtype($th, 'status', $statusKat, $totalBekerja, true);
            // Jam
            $this->seedStrukturSubtype($th, 'jam', $jamKat, $totalBekerja, true);
            // Lapangan Usaha: Khusus 2024, tabel identik dengan 2023 (total 791.405) sehingga is_valid = false
            if ($th === 2024) {
                // Diisi angka duplikat 2023, is_valid = false
                $this->seedStrukturSubtype($th, 'lapangan', $lapKat, 791405, false);
            } else {
                $this->seedStrukturSubtype($th, 'lapangan', $lapKat, $totalBekerja, true);
            }
        }
    }

    private function seedStrukturSubtype(int $tahun, string $jenis, array $kategoriList, int $totalTarget, bool $isValid): void
    {
        $assigned = 0;
        $totalItems = count($kategoriList);
        $i = 0;

        foreach ($kategoriList as $urutan => $item) {
            $i++;
            if ($i === $totalItems) {
                $jml = $totalTarget - $assigned;
            } else {
                $jml = (int) round($totalTarget * $item['prop']);
                $assigned += $jml;
            }

            $jmlL = (int) round($jml * 0.58);
            $jmlP = $jml - $jmlL;

            StrukturPekerjaan::create([
                'tahun' => $tahun,
                'jenis' => $jenis,
                'kategori' => $item['kat'],
                'urutan' => $urutan,
                'jumlah_l' => $jmlL,
                'jumlah_p' => $jmlP,
                'jumlah_total' => $jml,
                'is_valid' => $isValid,
                'is_sample' => true,
            ]);
        }
    }

    private function seedTemuanValidasi(User $pegawai): void
    {
        $temuanList = [
            [
                'tahun' => '2022',
                'tabel' => 'T3 vs T4',
                'deskripsi' => 'Angkatan kerja tercatat 852.659 pada Tabel 3 namun tertulis 852.759 pada Tabel 4 (terindikasi salah ketik pada buku publikasi).',
                'status' => 'selisih',
                'ditinjau_oleh' => $pegawai->id,
                'catatan' => 'Sistem menggunakan angka 852.659 sesuai konsistensi penjumlahan rincian umur.',
            ],
            [
                'tahun' => '2022',
                'tabel' => 'T9 vs T13',
                'deskripsi' => 'Total pekerja tercatat 782.729 pada Tabel 9 vs 785.429 pada Tabel 13.',
                'status' => 'selisih',
                'ditinjau_oleh' => $pegawai->id,
                'catatan' => 'Digunakan angka rujukan 782.729.',
            ],
            [
                'tahun' => '2022',
                'tabel' => 'T11 vs T5',
                'deskripsi' => 'Kolom TPT perempuan per kelompok umur tidak cocok dengan perbandingan jumlah penganggur terhadap angkatan kerja.',
                'status' => 'selisih',
                'ditinjau_oleh' => $pegawai->id,
                'catatan' => 'TPT dihitung ulang langsung dari pembagian penganggur / angkatan kerja.',
            ],
            [
                'tahun' => '2022',
                'tabel' => 'T14',
                'deskripsi' => 'Jumlah setengah penganggur (17.580) + pekerja paruh waktu (135.651) = 153.231, berbeda dari total pekerja tidak penuh yang dicantumkan 179.075.',
                'status' => 'selisih',
                'ditinjau_oleh' => null,
                'catatan' => null,
            ],
            [
                'tahun' => '2024',
                'tabel' => 'T9 vs T4',
                'deskripsi' => 'Tabel lapangan usaha 2024 identik dengan publikasi 2023 (total 791.405, padahal penduduk bekerja 2024 adalah 744.367).',
                'status' => 'selisih',
                'ditinjau_oleh' => $pegawai->id,
                'catatan' => 'Tabel dinonaktifkan sementara dari tampilan publik sampai diperoleh koreksi data resmi BPS.',
            ],
            [
                'tahun' => '2023, 2024',
                'tabel' => 'T6',
                'deskripsi' => 'Kolom "Jumlah" pada Tabel 6 publikasi berisi angka penduduk bekerja, bukan angkatan kerja.',
                'status' => 'perlu_cek',
                'ditinjau_oleh' => $pegawai->id,
                'catatan' => 'Angkatan kerja dihitung sebagai penduduk bekerja + penganggur.',
            ],
            [
                'tahun' => '2022-2023',
                'tabel' => 'T1',
                'deskripsi' => 'Penduduk usia kerja turun dari 1.322.343 ke 1.267.288, mempengaruhi perbandingan TPAK antar tahun.',
                'status' => 'perlu_cek',
                'ditinjau_oleh' => null,
                'catatan' => null,
            ],
            [
                'tahun' => '2022-2024',
                'tabel' => 'T6, T12',
                'deskripsi' => 'Jenjang pendidikan berbeda tiap edisi buku (8 kategori pada 2022, 11 pada 2023, 6 pada 2024), disatukan menjadi 6 kelompok.',
                'status' => 'perlu_cek',
                'ditinjau_oleh' => $pegawai->id,
                'catatan' => 'Penggabungan kelompok pendidikan selesai diadaptasi ke 6 kategori standar.',
            ],
            [
                'tahun' => '2023',
                'tabel' => 'T3 vs T4',
                'deskripsi' => 'Angkatan kerja 855.506 konsisten antar tabel.',
                'status' => 'lolos',
                'ditinjau_oleh' => null,
                'catatan' => null,
            ],
            [
                'tahun' => '2024',
                'tabel' => 'T3 vs T4',
                'deskripsi' => 'Angkatan kerja 800.219 konsisten antar tabel.',
                'status' => 'lolos',
                'ditinjau_oleh' => null,
                'catatan' => null,
            ],
        ];

        foreach ($temuanList as $t) {
            TemuanValidasi::create([
                'tahun' => $t['tahun'],
                'tabel' => $t['tabel'],
                'deskripsi' => $t['deskripsi'],
                'status' => $t['status'],
                'ditinjau_oleh' => $t['ditinjau_oleh'],
                'catatan_tinjauan' => $t['catatan'],
                'is_sample' => true,
            ]);
        }
    }
}
