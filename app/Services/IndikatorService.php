<?php

namespace App\Services;

use App\Models\IndikatorPendidikan;
use App\Models\IndikatorUmum;
use App\Models\IndikatorUmur;
use App\Models\StrukturPekerjaan;
use App\Models\SumberBuku;
use App\Models\TptTahunan;

class IndikatorService
{
    /**
     * Dapatkan daftar tahun yang sudah diimpor (descending).
     */
    public function getAvailableYears(): array
    {
        $years = SumberBuku::pluck('tahun')->toArray();
        if (empty($years)) {
            $years = IndikatorUmum::pluck('tahun')->toArray();
        }

        rsort($years);

        return array_values(array_unique($years));
    }

    /**
     * Cek apakah terdapat data contoh di dalam database.
     */
    public function hasSampleData(): bool
    {
        return SumberBuku::where('is_sample', true)->exists()
            || IndikatorUmum::where('is_sample', true)->exists()
            || IndikatorUmur::where('is_sample', true)->exists();
    }

    /**
     * Hitung 4 KPI Utama sesuai filter.
     *
     * @deprecated Tidak lagi dipakai pada halaman Ringkasan baru (digantikan RingkasanService).
     */
    public function getKpiUtama(int $tahun, string $gender = 'semua', ?string $umur = null, ?string $pendidikan = null): array
    {
        $current = $this->aggregateData($tahun, $gender, $umur, $pendidikan);
        $prevYear = $tahun - 1;
        $previous = $this->aggregateData($prevYear, $gender, $umur, $pendidikan);

        // Jika tidak ada data sama sekali di tahun bersangkutan
        if (! $current) {
            return [];
        }

        // TPT
        $tptCurrent = $current['angkatan_kerja'] > 0
            ? ($current['penganggur'] / $current['angkatan_kerja']) * 100
            : null;

        $tptPrev = null;
        if ($previous && $previous['angkatan_kerja'] > 0) {
            $tptPrev = ($previous['penganggur'] / $previous['angkatan_kerja']) * 100;
        } elseif ($prevYear === 2021 && empty($umur) && empty($pendidikan)) {
            // Pembanding 2021 untuk TPT dari tpt_tahunan
            $tptPrevRow = TptTahunan::where('tahun', 2021)->where('jenis_kelamin', $gender)->first();
            if ($tptPrevRow) {
                $tptPrev = (float) $tptPrevRow->tpt;
            }
        }

        // Setengah Penganggur
        // Aturan: Hanya tersedia untuk jenis kelamin 'semua' dan filter umur (atau tanpa filter umur/pendidikan)
        $setengahPenganggurAvailable = ($gender === 'semua' && empty($pendidikan));
        $setengahCurrent = $setengahPenganggurAvailable ? $current['setengah_penganggur'] : null;
        $setengahPrev = ($setengahPenganggurAvailable && $previous) ? $previous['setengah_penganggur'] : null;

        // Penduduk Bekerja
        $bekerjaCurrent = $current['penduduk_bekerja'];
        $bekerjaPrev = $previous ? $previous['penduduk_bekerja'] : null;

        // TPAK
        $tpakCurrent = ($current['usia_kerja'] > 0)
            ? ($current['angkatan_kerja'] / $current['usia_kerja']) * 100
            : null;
        $tpakPrev = ($previous && $previous['usia_kerja'] > 0)
            ? ($previous['angkatan_kerja'] / $previous['usia_kerja']) * 100
            : null;

        return [
            'tpt' => [
                'nilai' => $tptCurrent,
                'formatted' => $tptCurrent !== null ? number_format($tptCurrent, 2, ',', '.').'%' : '-',
                'selisih' => $this->hitungSelisih($tptCurrent, $tptPrev, 'turun_baik', 'persen_poin'),
            ],
            'setengah_penganggur' => [
                'available' => $setengahPenganggurAvailable,
                'nilai' => $setengahCurrent,
                'formatted' => $setengahPenganggurAvailable
                    ? ($setengahCurrent !== null ? number_format($setengahCurrent, 0, ',', '.') : '-')
                    : __('messages.tidak_tersedia_filter'),
                'selisih' => $setengahPenganggurAvailable
                    ? $this->hitungSelisih($setengahCurrent, $setengahPrev, 'turun_baik', 'orang')
                    : null,
            ],
            'penduduk_bekerja' => [
                'nilai' => $bekerjaCurrent,
                'formatted' => $bekerjaCurrent !== null ? number_format($bekerjaCurrent, 0, ',', '.') : '-',
                'selisih' => $this->hitungSelisih($bekerjaCurrent, $bekerjaPrev, 'naik_baik', 'orang'),
            ],
            'tpak' => [
                'nilai' => $tpakCurrent,
                'formatted' => $tpakCurrent !== null ? number_format($tpakCurrent, 2, ',', '.').'%' : '-',
                'selisih' => $this->hitungSelisih($tpakCurrent, $tpakPrev, 'naik_baik', 'persen_poin'),
            ],
        ];
    }

    /**
     * Hitung 4 KPI Kualitas Kerja.
     */
    public function getKualitasKerja(int $tahun, string $gender = 'semua'): array
    {
        $currentUmum = IndikatorUmum::where('tahun', $tahun)->first();
        $prevUmum = IndikatorUmum::where('tahun', $tahun - 1)->first();

        if (! $currentUmum) {
            return [];
        }

        $bekerjaKey = match ($gender) {
            'laki-laki' => 'bekerja_l',
            'perempuan' => 'bekerja_p',
            default => 'bekerja_total',
        };

        $informalKey = match ($gender) {
            'laki-laki' => 'pekerja_informal_l',
            'perempuan' => 'pekerja_informal_p',
            default => 'pekerja_informal_total',
        };

        $kurang35Key = match ($gender) {
            'laki-laki' => 'bekerja_kurang_35_l',
            'perempuan' => 'bekerja_kurang_35_p',
            default => 'bekerja_kurang_35_total',
        };

        $lebih40Key = match ($gender) {
            'laki-laki' => 'bekerja_lebih_40_l',
            'perempuan' => 'bekerja_lebih_40_p',
            default => 'bekerja_lebih_40_total',
        };

        $bekerjaC = (int) $currentUmum->$bekerjaKey;
        $bekerjaP = $prevUmum ? (int) $prevUmum->$bekerjaKey : 0;

        // 1. Pekerja Informal (%)
        $informalC = $bekerjaC > 0 ? ((int) $currentUmum->$informalKey / $bekerjaC) * 100 : null;
        $informalP = ($prevUmum && $bekerjaP > 0) ? ((int) $prevUmum->$informalKey / $bekerjaP) * 100 : null;

        // 2. Bekerja < 35 jam (%)
        $kurang35C = $bekerjaC > 0 ? ((int) $currentUmum->$kurang35Key / $bekerjaC) * 100 : null;
        $kurang35P = ($prevUmum && $bekerjaP > 0) ? ((int) $prevUmum->$kurang35Key / $bekerjaP) * 100 : null;

        // 3. Bekerja >= 41 jam (%)
        $lebih40C = $bekerjaC > 0 ? ((int) $currentUmum->$lebih40Key / $bekerjaC) * 100 : null;
        $lebih40P = ($prevUmum && $bekerjaP > 0) ? ((int) $prevUmum->$lebih40Key / $bekerjaP) * 100 : null;

        // 4. Paruh Waktu (orang) - hanya untuk jenis kelamin 'semua'
        $paruhWaktuAvailable = ($gender === 'semua');
        $paruhWaktuC = null;
        $paruhWaktuP = null;
        if ($paruhWaktuAvailable) {
            $paruhWaktuC = IndikatorUmur::where('tahun', $tahun)->sum('paruh_waktu');
            if ($prevUmum) {
                $paruhWaktuP = IndikatorUmur::where('tahun', $tahun - 1)->sum('paruh_waktu');
            }
        }

        return [
            'pekerja_informal' => [
                'nilai' => $informalC,
                'formatted' => $informalC !== null ? number_format($informalC, 2, ',', '.').'%' : '-',
                'selisih' => $this->hitungSelisih($informalC, $informalP, 'turun_baik', 'persen_poin'),
            ],
            'bekerja_kurang_35' => [
                'nilai' => $kurang35C,
                'formatted' => $kurang35C !== null ? number_format($kurang35C, 2, ',', '.').'%' : '-',
                'selisih' => $this->hitungSelisih($kurang35C, $kurang35P, 'turun_baik', 'persen_poin'),
            ],
            'bekerja_lebih_40' => [
                'nilai' => $lebih40C,
                'formatted' => $lebih40C !== null ? number_format($lebih40C, 2, ',', '.').'%' : '-',
                'selisih' => $this->hitungSelisih($lebih40C, $lebih40P, 'netral', 'persen_poin'),
            ],
            'paruh_waktu' => [
                'available' => $paruhWaktuAvailable,
                'nilai' => $paruhWaktuC,
                'formatted' => $paruhWaktuAvailable
                    ? ($paruhWaktuC !== null ? number_format($paruhWaktuC, 0, ',', '.') : '-')
                    : __('messages.tidak_tersedia_filter'),
                'selisih' => $paruhWaktuAvailable
                    ? $this->hitungSelisih($paruhWaktuC, $paruhWaktuP, 'netral', 'orang')
                    : null,
            ],
        ];
    }

    /**
     * Dapatkan profil menurut kelompok umur dan jenis kelamin (TPAK, TKK, atau TPT).
     */
    public function getProfilUmurKelamin(int $tahun, string $indikator = 'tpak'): array
    {
        $records = IndikatorUmur::where('tahun', $tahun)->get()->keyBy('kelompok_umur');
        $kelompokUmurList = config('sikerja.kelompok_umur', []);

        $result = [];
        foreach ($kelompokUmurList as $ku) {
            $row = $records->get($ku);
            $nilaiL = 0.0;
            $nilaiP = 0.0;

            if ($row) {
                if ($indikator === 'tpak') {
                    $nilaiL = (float) ($row->tpak_l ?? 0);
                    $nilaiP = (float) ($row->tpak_p ?? 0);
                } elseif ($indikator === 'tpt') {
                    $nilaiL = $row->angkatan_kerja_l > 0 ? ($row->penganggur_l / $row->angkatan_kerja_l) * 100 : 0;
                    $nilaiP = $row->angkatan_kerja_p > 0 ? ($row->penganggur_p / $row->angkatan_kerja_p) * 100 : 0;
                } elseif ($indikator === 'tkk') {
                    $tptL = $row->angkatan_kerja_l > 0 ? ($row->penganggur_l / $row->angkatan_kerja_l) * 100 : 0;
                    $tptP = $row->angkatan_kerja_p > 0 ? ($row->penganggur_p / $row->angkatan_kerja_p) * 100 : 0;
                    $nilaiL = 100 - $tptL;
                    $nilaiP = 100 - $tptP;
                }
            }

            $result[] = [
                'kelompok_umur' => $ku,
                'nilai_l' => round($nilaiL, 2),
                'nilai_p' => round($nilaiP, 2),
                'label_l' => number_format($nilaiL, 2, ',', '.').'%',
                'label_p' => number_format($nilaiP, 2, ',', '.').'%',
            ];
        }

        return $result;
    }

    /**
     * Dapatkan rincian TPT menurut Umur dan Pendidikan, lengkap dengan penanda tahun sebelumnya.
     */
    public function getRincianKelompok(int $tahun): array
    {
        // 1. Menurut Umur
        $umurCur = IndikatorUmur::where('tahun', $tahun)->get()->keyBy('kelompok_umur');
        $umurPrev = IndikatorUmur::where('tahun', $tahun - 1)->get()->keyBy('kelompok_umur');

        $rincianUmur = [];
        foreach (config('sikerja.kelompok_umur', []) as $ku) {
            $cur = $umurCur->get($ku);
            $prev = $umurPrev->get($ku);

            $tptC = ($cur && $cur->angkatan_kerja_total > 0)
                ? round(($cur->penganggur_total / $cur->angkatan_kerja_total) * 100, 2)
                : 0.0;
            $tptP = ($prev && $prev->angkatan_kerja_total > 0)
                ? round(($prev->penganggur_total / $prev->angkatan_kerja_total) * 100, 2)
                : null;

            $rincianUmur[] = [
                'kelompok' => $ku,
                'tpt' => $tptC,
                'tpt_prev' => $tptP,
                'formatted' => number_format($tptC, 2, ',', '.').'%',
                'formatted_prev' => $tptP !== null ? number_format($tptP, 2, ',', '.').'%' : null,
            ];
        }

        // 2. Menurut Pendidikan (6 kelompok)
        $pendCur = IndikatorPendidikan::where('tahun', $tahun)->get()->keyBy('kelompok_pendidikan');
        $pendPrev = IndikatorPendidikan::where('tahun', $tahun - 1)->get()->keyBy('kelompok_pendidikan');

        $rincianPendidikan = [];
        foreach (config('sikerja.kelompok_pendidikan', []) as $kp) {
            $cur = $pendCur->get($kp);
            $prev = $pendPrev->get($kp);

            $tptC = ($cur && $cur->angkatan_kerja_total > 0)
                ? round(($cur->penganggur_total / $cur->angkatan_kerja_total) * 100, 2)
                : 0.0;
            $tptP = ($prev && $prev->angkatan_kerja_total > 0)
                ? round(($prev->penganggur_total / $prev->angkatan_kerja_total) * 100, 2)
                : null;

            $rincianPendidikan[] = [
                'kelompok' => $kp,
                'tpt' => $tptC,
                'tpt_prev' => $tptP,
                'formatted' => number_format($tptC, 2, ',', '.').'%',
                'formatted_prev' => $tptP !== null ? number_format($tptP, 2, ',', '.').'%' : null,
            ];
        }

        return [
            'umur' => $rincianUmur,
            'pendidikan' => $rincianPendidikan,
        ];
    }

    /**
     * Dapatkan data Struktur Pekerjaan (status, jam kerja, lapangan usaha).
     */
    public function getStrukturPekerjaan(int $tahun): array
    {
        $types = ['status', 'jam', 'lapangan'];
        $result = [];

        foreach ($types as $type) {
            $items = StrukturPekerjaan::where('tahun', $tahun)
                ->where('jenis', $type)
                ->orderBy('urutan')
                ->get();

            $prevItems = StrukturPekerjaan::where('tahun', $tahun - 1)
                ->where('jenis', $type)
                ->get()
                ->keyBy('kategori');

            // Cek keabsahan (validitas) tabel. Bila is_valid = false, jangan tampilkan grafiknya
            $hasInvalid = $items->contains('is_valid', false);

            $totalCurrent = $items->sum('jumlah_total');
            $totalPrev = $prevItems->sum('jumlah_total');

            $categories = [];
            foreach ($items as $item) {
                $pctC = $totalCurrent > 0 ? round(($item->jumlah_total / $totalCurrent) * 100, 2) : 0.0;
                $prevItem = $prevItems->get($item->kategori);
                $pctP = ($prevItem && $totalPrev > 0)
                    ? round(($prevItem->jumlah_total / $totalPrev) * 100, 2)
                    : null;

                $categories[] = [
                    'kategori' => $item->kategori,
                    'jumlah' => $item->jumlah_total,
                    'persen' => $pctC,
                    'persen_prev' => $pctP,
                    'formatted' => number_format($pctC, 2, ',', '.').'%',
                    'formatted_prev' => $pctP !== null ? number_format($pctP, 2, ',', '.').'%' : null,
                ];
            }

            $result[$type] = [
                'valid' => ! $hasInvalid && $items->isNotEmpty(),
                'pesan' => $hasInvalid
                    ? 'Tabel lapangan usaha 2024 tidak ditampilkan karena terdapat temuan selisih data duplikat pada publikasi BPS.'
                    : null,
                'items' => $categories,
            ];
        }

        return $result;
    }

    /**
     * Dapatkan 8 Tabel Statistik Sakernas.
     */
    public function getTabelStatistik(int $nomorTabel, int $tahun): array
    {
        return match ($nomorTabel) {
            1 => $this->tabelIndikatorUtama($tahun),
            2 => $this->tabelTpakUmurKelamin($tahun),
            3 => $this->tabelPenganggurTptUmur($tahun),
            4 => $this->tabelPenganggurTptPendidikan($tahun),
            5 => $this->tabelSetengahPenganggurParuhWaktu($tahun),
            6 => $this->tabelStrukturByJenis($tahun, 'status'),
            7 => $this->tabelStrukturByJenis($tahun, 'jam'),
            8 => $this->tabelStrukturByJenis($tahun, 'lapangan'),
            default => ['headers' => [], 'rows' => [], 'total' => null],
        };
    }

    private function aggregateData(int $tahun, string $gender, ?string $umur, ?string $pendidikan): ?array
    {
        // Jika filter pendidikan aktif
        if (! empty($pendidikan)) {
            $query = IndikatorPendidikan::where('tahun', $tahun)->where('kelompok_pendidikan', $pendidikan);
            $row = $query->first();
            if (! $row) {
                return null;
            }

            $akKey = match ($gender) {
                'laki-laki' => 'angkatan_kerja_l',
                'perempuan' => 'angkatan_kerja_p',
                default => 'angkatan_kerja_total',
            };
            $pgKey = match ($gender) {
                'laki-laki' => 'penganggur_l',
                'perempuan' => 'penganggur_p',
                default => 'penganggur_total',
            };
            $bkKey = match ($gender) {
                'laki-laki' => 'penduduk_bekerja_l',
                'perempuan' => 'penduduk_bekerja_p',
                default => 'penduduk_bekerja_total',
            };
            $ukKey = match ($gender) {
                'laki-laki' => 'usia_kerja_l',
                'perempuan' => 'usia_kerja_p',
                default => 'usia_kerja_total',
            };

            return [
                'angkatan_kerja' => (int) $row->$akKey,
                'penganggur' => (int) $row->$pgKey,
                'penduduk_bekerja' => (int) $row->$bkKey,
                'usia_kerja' => (int) $row->$ukKey,
                'setengah_penganggur' => null, // Tidak tersedia untuk pendidikan
            ];
        }

        // Jika filter umur aktif
        if (! empty($umur)) {
            $query = IndikatorUmur::where('tahun', $tahun)->where('kelompok_umur', $umur);
            $row = $query->first();
            if (! $row) {
                return null;
            }

            $akKey = match ($gender) {
                'laki-laki' => 'angkatan_kerja_l',
                'perempuan' => 'angkatan_kerja_p',
                default => 'angkatan_kerja_total',
            };
            $pgKey = match ($gender) {
                'laki-laki' => 'penganggur_l',
                'perempuan' => 'penganggur_p',
                default => 'penganggur_total',
            };
            $ukKey = match ($gender) {
                'laki-laki' => 'usia_kerja_l',
                'perempuan' => 'usia_kerja_p',
                default => 'usia_kerja_total',
            };

            $ak = (int) $row->$akKey;
            $pg = (int) $row->$pgKey;

            return [
                'angkatan_kerja' => $ak,
                'penganggur' => $pg,
                'penduduk_bekerja' => $ak - $pg,
                'usia_kerja' => (int) $row->$ukKey,
                'setengah_penganggur' => $gender === 'semua' ? (int) $row->setengah_penganggur : null,
            ];
        }

        // Filter Umum (tanpa rincian umur atau pendidikan)
        $umum = IndikatorUmum::where('tahun', $tahun)->first();
        if (! $umum) {
            return null;
        }

        $akKey = match ($gender) {
            'laki-laki' => 'angkatan_kerja_l',
            'perempuan' => 'angkatan_kerja_p',
            default => 'angkatan_kerja_total',
        };
        $pgKey = match ($gender) {
            'laki-laki' => 'penganggur_l',
            'perempuan' => 'penganggur_p',
            default => 'penganggur_total',
        };
        $bkKey = match ($gender) {
            'laki-laki' => 'bekerja_l',
            'perempuan' => 'bekerja_p',
            default => 'bekerja_total',
        };
        $ukKey = match ($gender) {
            'laki-laki' => 'usia_kerja_l',
            'perempuan' => 'usia_kerja_p',
            default => 'usia_kerja_total',
        };

        $setengahTotal = ($gender === 'semua')
            ? IndikatorUmur::where('tahun', $tahun)->sum('setengah_penganggur')
            : null;

        return [
            'angkatan_kerja' => (int) $umum->$akKey,
            'penganggur' => (int) $umum->$pgKey,
            'penduduk_bekerja' => (int) $umum->$bkKey,
            'usia_kerja' => (int) $umum->$ukKey,
            'setengah_penganggur' => $setengahTotal,
        ];
    }

    private function hitungSelisih(?float $current, ?float $previous, string $arah, string $satuan): ?array
    {
        if ($current === null || $previous === null) {
            return null;
        }

        $diff = $current - $previous;
        $isSame = abs($diff) < 0.0001;

        $status = 'netral';
        if (! $isSame) {
            if ($arah === 'turun_baik') {
                $status = ($diff < 0) ? 'membaik' : 'memburuk';
            } elseif ($arah === 'naik_baik') {
                $status = ($diff > 0) ? 'membaik' : 'memburuk';
            }
        }

        // Format label selisih
        $diffStr = '';
        if ($satuan === 'persen_poin') {
            $prefix = $diff > 0 ? '+' : '';
            $diffStr = $prefix.number_format($diff, 2, ',', '.').' poin';
        } elseif ($satuan === 'orang') {
            $prefix = $diff > 0 ? '+' : '';
            $pctChange = $previous > 0 ? ($diff / $previous) * 100 : null;
            $pctStr = $pctChange !== null
                ? ' ('.($pctChange > 0 ? '+' : '').number_format($pctChange, 2, ',', '.').'%)'
                : ' ('.__('messages.dari_nol').')';
            $diffStr = $prefix.number_format($diff, 0, ',', '.').' orang'.$pctStr;
        }

        return [
            'selisih' => $diff,
            'status' => $status, // membaik, memburuk, netral
            'label' => $diffStr,
            'arah_panah' => $diff > 0 ? 'up' : ($diff < 0 ? 'down' : 'equal'),
        ];
    }

    // --- Detail 8 Tabel Statistik ---

    private function tabelIndikatorUtama(int $tahun): array
    {
        $u = IndikatorUmum::where('tahun', $tahun)->first();
        if (! $u) {
            return ['headers' => [], 'rows' => [], 'keterangan' => 'Data tidak ditemukan'];
        }

        $tptL = $u->angkatan_kerja_l > 0 ? ($u->penganggur_l / $u->angkatan_kerja_l) * 100 : 0;
        $tptP = $u->angkatan_kerja_p > 0 ? ($u->penganggur_p / $u->angkatan_kerja_p) * 100 : 0;
        $tptT = $u->angkatan_kerja_total > 0 ? ($u->penganggur_total / $u->angkatan_kerja_total) * 100 : 0;

        $tpakL = $u->usia_kerja_l > 0 ? ($u->angkatan_kerja_l / $u->usia_kerja_l) * 100 : 0;
        $tpakP = $u->usia_kerja_p > 0 ? ($u->angkatan_kerja_p / $u->usia_kerja_p) * 100 : 0;
        $tpakT = $u->usia_kerja_total > 0 ? ($u->angkatan_kerja_total / $u->usia_kerja_total) * 100 : 0;

        $headers = ['Indikator', 'Laki-laki', 'Perempuan', 'Total'];
        $rows = [
            ['Penduduk Usia Kerja (15+)', number_format($u->usia_kerja_l, 0, ',', '.'), number_format($u->usia_kerja_p, 0, ',', '.'), number_format($u->usia_kerja_total, 0, ',', '.')],
            ['Angkatan Kerja', number_format($u->angkatan_kerja_l, 0, ',', '.'), number_format($u->angkatan_kerja_p, 0, ',', '.'), number_format($u->angkatan_kerja_total, 0, ',', '.')],
            ['Penduduk Bekerja', number_format($u->bekerja_l, 0, ',', '.'), number_format($u->bekerja_p, 0, ',', '.'), number_format($u->bekerja_total, 0, ',', '.')],
            ['Penganggur', number_format($u->penganggur_l, 0, ',', '.'), number_format($u->penganggur_p, 0, ',', '.'), number_format($u->penganggur_total, 0, ',', '.')],
            ['Tingkat Partisipasi Angkatan Kerja (TPAK)', number_format($tpakL, 2, ',', '.').'%', number_format($tpakP, 2, ',', '.').'%', number_format($tpakT, 2, ',', '.').'%'],
            ['Tingkat Pengangguran Terbuka (TPT)', number_format($tptL, 2, ',', '.').'%', number_format($tpakP !== null ? $tptP : 0, 2, ',', '.').'%', number_format($tptT, 2, ',', '.').'%'],
        ];

        return ['headers' => $headers, 'rows' => $rows];
    }

    private function tabelTpakUmurKelamin(int $tahun): array
    {
        $headers = ['Kelompok Umur', 'Angkatan Kerja (L)', 'Angkatan Kerja (P)', 'Angkatan Kerja (Total)', 'TPAK Laki-laki (%)', 'TPAK Perempuan (%)', 'TPAK Total (%)'];
        $rows = [];
        $records = IndikatorUmur::where('tahun', $tahun)->get();

        foreach ($records as $r) {
            $rows[] = [
                $r->kelompok_umur,
                number_format($r->angkatan_kerja_l, 0, ',', '.'),
                number_format($r->angkatan_kerja_p, 0, ',', '.'),
                number_format($r->angkatan_kerja_total, 0, ',', '.'),
                number_format((float) $r->tpak_l, 2, ',', '.').'%',
                number_format((float) $r->tpak_p, 2, ',', '.').'%',
                number_format((float) $r->tpak_total, 2, ',', '.').'%',
            ];
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    private function tabelPenganggurTptUmur(int $tahun): array
    {
        $headers = ['Kelompok Umur', 'Penganggur Laki-laki', 'Penganggur Perempuan', 'Penganggur Total', 'TPT Laki-laki (%)', 'TPT Perempuan (%)', 'TPT Total (%)'];
        $rows = [];
        $records = IndikatorUmur::where('tahun', $tahun)->get();

        foreach ($records as $r) {
            $tptL = $r->angkatan_kerja_l > 0 ? ($r->penganggur_l / $r->angkatan_kerja_l) * 100 : 0;
            $tptP = $r->angkatan_kerja_p > 0 ? ($r->penganggur_p / $r->angkatan_kerja_p) * 100 : 0;
            $tptT = $r->angkatan_kerja_total > 0 ? ($r->penganggur_total / $r->angkatan_kerja_total) * 100 : 0;

            $rows[] = [
                $r->kelompok_umur,
                number_format($r->penganggur_l, 0, ',', '.'),
                number_format($r->penganggur_p, 0, ',', '.'),
                number_format($r->penganggur_total, 0, ',', '.'),
                number_format($tptL, 2, ',', '.').'%',
                number_format($tptP, 2, ',', '.').'%',
                number_format($tptT, 2, ',', '.').'%',
            ];
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    private function tabelPenganggurTptPendidikan(int $tahun): array
    {
        $headers = ['Tingkat Pendidikan', 'Penduduk Bekerja', 'Penganggur', 'Angkatan Kerja', 'TPT (%)'];
        $rows = [];
        $records = IndikatorPendidikan::where('tahun', $tahun)->get();

        foreach ($records as $r) {
            $tpt = $r->angkatan_kerja_total > 0 ? ($r->penganggur_total / $r->angkatan_kerja_total) * 100 : 0;
            $rows[] = [
                $r->kelompok_pendidikan,
                number_format($r->penduduk_bekerja_total, 0, ',', '.'),
                number_format($r->penganggur_total, 0, ',', '.'),
                number_format($r->angkatan_kerja_total, 0, ',', '.'),
                number_format($tpt, 2, ',', '.').'%',
            ];
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    private function tabelSetengahPenganggurParuhWaktu(int $tahun): array
    {
        $headers = ['Kelompok Umur', 'Setengah Penganggur', 'Pekerja Paruh Waktu', 'Jumlah Pekerja Tidak Penuh'];
        $rows = [];
        $records = IndikatorUmur::where('tahun', $tahun)->get();

        $totS = 0;
        $totP = 0;
        foreach ($records as $r) {
            $sp = (int) $r->setengah_penganggur;
            $pw = (int) $r->paruh_waktu;
            $totS += $sp;
            $totP += $pw;

            $rows[] = [
                $r->kelompok_umur,
                number_format($sp, 0, ',', '.'),
                number_format($pw, 0, ',', '.'),
                number_format($sp + $pw, 0, ',', '.'),
            ];
        }

        $total = [
            'Total',
            number_format($totS, 0, ',', '.'),
            number_format($totP, 0, ',', '.'),
            number_format($totS + $totP, 0, ',', '.'),
        ];

        return ['headers' => $headers, 'rows' => $rows, 'total' => $total];
    }

    private function tabelStrukturByJenis(int $tahun, string $jenis): array
    {
        $namaJenis = match ($jenis) {
            'status' => 'Status Pekerjaan Utama',
            'jam' => 'Jam Kerja per Minggu',
            'lapangan' => 'Lapangan Usaha Utama',
        };

        $items = StrukturPekerjaan::where('tahun', $tahun)
            ->where('jenis', $jenis)
            ->orderBy('urutan')
            ->get();

        $headers = [$namaJenis, 'Laki-laki', 'Perempuan', 'Total'];
        $rows = [];
        $totL = 0;
        $totP = 0;
        $totT = 0;

        $hasInvalid = $items->contains('is_valid', false);

        foreach ($items as $item) {
            $totL += $item->jumlah_l;
            $totP += $item->jumlah_p;
            $totT += $item->jumlah_total;

            $rows[] = [
                $item->kategori,
                number_format($item->jumlah_l, 0, ',', '.'),
                number_format($item->jumlah_p, 0, ',', '.'),
                number_format($item->jumlah_total, 0, ',', '.'),
            ];
        }

        $total = [
            'Total',
            number_format($totL, 0, ',', '.'),
            number_format($totP, 0, ',', '.'),
            number_format($totT, 0, ',', '.'),
        ];

        return [
            'headers' => $headers,
            'rows' => $rows,
            'total' => $total,
            'valid' => ! $hasInvalid,
            'warning' => $hasInvalid
                ? 'Catatan validasi: Angka pada tabel ini terindikasi duplikasi pada publikasi resmi (total tidak sesuai dengan jumlah penduduk bekerja).'
                : null,
        ];
    }
}
