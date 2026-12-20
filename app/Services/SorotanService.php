<?php

namespace App\Services;

use App\Models\CatatanSorotan;
use App\Models\RiwayatCatatan;
use App\Models\User;

class SorotanService
{
    protected IndikatorService $indikatorService;

    public function __construct(IndikatorService $indikatorService)
    {
        $this->indikatorService = $indikatorService;
    }

    /**
     * Dapatkan kunci unik filter untuk catatan.
     */
    public function makeKey(int $tahun, string $gender = 'semua', ?string $umur = null, ?string $pendidikan = null): string
    {
        $g = strtolower($gender ?: 'semua');
        $u = $umur ?: 'SEMUA';
        $p = $pendidikan ?: 'SEMUA';

        return "{$tahun}|{$g}|{$u}|{$p}";
    }

    /**
     * Dapatkan catatan sorotan untuk kombinasi filter tertentu.
     */
    public function getSorotan(int $tahun, string $gender = 'semua', ?string $umur = null, ?string $pendidikan = null): array
    {
        $kunci = $this->makeKey($tahun, $gender, $umur, $pendidikan);
        $custom = CatatanSorotan::with('editor')->where('kunci', $kunci)->first();

        if ($custom && ! empty($custom->teks)) {
            $editorName = $custom->editor ? $custom->editor->name : 'Pegawai BPS';
            $tanggal = $custom->diedit_pada ? $custom->diedit_pada->format('d M Y, H:i') : $custom->updated_at->format('d M Y');

            return [
                'kunci' => $kunci,
                'teks' => $custom->teks,
                'is_edited' => true,
                'label_status' => "Diedit oleh {$editorName} · {$tanggal}",
                'editor_name' => $editorName,
                'diedit_pada' => $tanggal,
            ];
        }

        // Generate teks otomatis
        $autoText = $this->generateAutomaticText($tahun, $gender, $umur, $pendidikan);

        return [
            'kunci' => $kunci,
            'teks' => $autoText,
            'is_edited' => false,
            'label_status' => __('messages.draf_otomatis'),
            'editor_name' => null,
            'diedit_pada' => null,
        ];
    }

    /**
     * Simpan catatan yang diedit manusia.
     */
    public function saveSorotan(string $kunci, string $teks, User $user, bool $isSample = false): CatatanSorotan
    {
        $parts = explode('|', $kunci);
        $tahun = (int) ($parts[0] ?? date('Y'));
        $gender = $parts[1] ?? 'semua';
        $umur = $parts[2] ?? 'SEMUA';
        $pendidikan = $parts[3] ?? 'SEMUA';

        $catatan = CatatanSorotan::updateOrCreate(
            ['kunci' => $kunci],
            [
                'tahun' => $tahun,
                'jenis_kelamin' => $gender,
                'kelompok_umur' => $umur,
                'kelompok_pendidikan' => $pendidikan,
                'teks' => $teks,
                'diedit_oleh' => $user->id,
                'diedit_pada' => now(),
                'is_sample' => $isSample,
            ]
        );

        // Simpan riwayat perubahan
        RiwayatCatatan::create([
            'catatan_sorotan_id' => $catatan->id,
            'teks' => $teks,
            'diubah_oleh' => $user->id,
        ]);

        return $catatan;
    }

    /**
     * Kembalikan catatan ke otomatis (hapus catatan buatan manusia).
     */
    public function resetToAutomatic(string $kunci): bool
    {
        return (bool) CatatanSorotan::where('kunci', $kunci)->delete();
    }

    /**
     * Buat draf kalimat otomatis berdasarkan data indikator.
     */
    private function generateAutomaticText(int $tahun, string $gender, ?string $umur, ?string $pendidikan): string
    {
        if ($tahun <= 2022) {
            return "Pada tahun {$tahun}, Tingkat Pengangguran Terbuka (TPT) tercatat 8,20%. Silakan pilih tahun 2023 atau 2024 pada filter di atas untuk melihat perbandingan tren dan perkembangan indikator ketenagakerjaan tahunan secara lengkap.";
        }

        $kpi = $this->indikatorService->getKpiUtama($tahun, $gender, $umur, $pendidikan);
        if (empty($kpi)) {
            return 'Data indikator ketenagakerjaan untuk kombinasi filter ini belum tersedia dalam sistem.';
        }

        $tpt = $kpi['tpt'] ?? null;
        $sp = $kpi['setengah_penganggur'] ?? null;
        $tpak = $kpi['tpak'] ?? null;
        $bekerja = $kpi['penduduk_bekerja'] ?? null;

        $tptVal = $tpt['formatted'] ?? '-';
        $tptDiff = $tpt['selisih']['selisih'] ?? 0;
        $spDiff = $sp['selisih']['selisih'] ?? 0;

        // Kasus setengah penganggur tidak tersedia
        if (! ($sp['available'] ?? false)) {
            $filterName = ! empty($pendidikan) ? "pendidikan {$pendidikan}" : "jenis kelamin {$gender}";
            $kalimat = "Pada filter {$filterName}, indikator setengah penganggur tidak dirinci oleh BPS. Tingkat Pengangguran Terbuka (TPT) berada pada {$tptVal}";
            if ($tpt && isset($tpt['selisih']['label'])) {
                $kalimat .= " ({$tpt['selisih']['label']} dibanding tahun lalu)";
            }
            if ($tpak && isset($tpak['selisih']['label'])) {
                $kalimat .= ", dengan TPAK {$tpak['formatted']} ({$tpak['selisih']['label']}).";
            } else {
                $kalimat .= '.';
            }

            return $kalimat;
        }

        // Kasus TPT turun namun setengah penganggur naik (contoh nyata 2024)
        if ($tptDiff < 0 && $spDiff > 0) {
            $tptPoin = number_format(abs($tptDiff), 2, ',', '.');
            $spOrang = number_format(abs($spDiff), 0, ',', '.');
            $spTotal = $sp['formatted'] ?? '-';

            $kalimat = "TPT tampak membaik dengan penurunan {$tptPoin} poin menjadi {$tptVal}, namun di sisi lain setengah penganggur mengalami lonjakan signifikan bertambah {$spOrang} orang menjadi {$spTotal} orang.";

            if ($tpak && isset($tpak['selisih']['selisih']) && $tpak['selisih']['selisih'] < 0) {
                $tpakPoin = number_format(abs($tpak['selisih']['selisih']), 2, ',', '.');
                $kalimat .= " Hal ini diiringi penurunan TPAK sebesar {$tpakPoin} poin menjadi {$tpak['formatted']}, mengindikasikan sebagian penurunan pengangguran terbuka dipengaruhi oleh berkurangnya partisipasi kerja aktif atau pergeseran ke pekerjaan tidak penuh.";
            }

            return $kalimat;
        }

        // Kasus umum
        $parts = [];
        if ($tpt && isset($tpt['selisih']['label'])) {
            $statusTpt = $tptDiff < 0 ? 'turun' : 'naik';
            $parts[] = "TPT {$statusTpt} menjadi {$tptVal} ({$tpt['selisih']['label']})";
        }
        if ($bekerja && isset($bekerja['selisih']['label'])) {
            $parts[] = "penduduk bekerja tercatat {$bekerja['formatted']} orang ({$bekerja['selisih']['label']})";
        }
        if ($tpak && isset($tpak['selisih']['label'])) {
            $parts[] = "TPAK berada pada level {$tpak['formatted']} ({$tpak['selisih']['label']})";
        }

        return 'Pada tahun '.$tahun.', '.implode(', ', $parts).'.';
    }
}
