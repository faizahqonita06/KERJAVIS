<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Master Definisi Klasifikasi Statistik KerjaVis Palembang
    |--------------------------------------------------------------------------
    | Sumber tunggal daftar kategori resmi untuk importer Excel dan halaman
    | Ringkasan. Bukan angka statistik, melainkan definisi klasifikasi baku.
    */

    'kelompok_umur' => [
        '15–19',
        '20–24',
        '25–29',
        '30–34',
        '35–39',
        '40–44',
        '45–49',
        '50–54',
        '55–59',
        '60–64',
        '65+',
    ],

    // Sesuai template Excel resmi (docs/template/*.xlsx) yang membagi pendidikan ke 6 kelompok baku.
    'kelompok_pendidikan' => [
        '≤ SD',
        'SMP',
        'SMA',
        'SMK',
        'Diploma I–III',
        'Universitas (D-IV/S1/S2/S3)',
    ],

    'lapangan_usaha' => [
        'Pertanian',
        'Industri',
        'Jasa',
    ],

    'status_pekerjaan' => [
        'Berusaha sendiri',
        'Berusaha dibantu pekerja tidak tetap/tidak dibayar',
        'Berusaha dibantu pekerja tetap/dibayar',
        'Buruh/karyawan/pegawai',
        'Pekerja bebas',
        'Pekerja keluarga/tidak dibayar',
    ],

    'jam_kerja' => [
        '≥ 41 jam',
        '35–40 jam',
        '1–34 jam',
    ],

    // Pemetaan label sheet Utama (kolom A) -> kode metrik di database
    'utama_metrik' => [
        'Penduduk usia kerja (15+)' => 'usia_kerja',
        'Angkatan kerja' => 'angkatan_kerja',
        'Penduduk bekerja' => 'penduduk_bekerja',
        'Setengah penganggur' => 'setengah_penganggur',
        'Pekerja paruh waktu' => 'paruh_waktu',
        'Pekerja informal' => 'pekerja_informal',
    ],

    // Pemetaan label kelompok pada sheet Pekerjaan (kolom A) -> kode kelompok_data
    'pekerjaan_kelompok' => [
        'Lapangan usaha' => 'lapangan_usaha',
        'Status pekerjaan' => 'status_pekerjaan',
        'Jam kerja' => 'jam_kerja',
    ],

    // Dipertahankan untuk halaman Tabel Statistik
    'tabel_statistik' => [
        1 => 'Indikator utama menurut jenis kelamin',
        2 => 'TPAK menurut kelompok umur dan jenis kelamin',
        3 => 'Penganggur dan TPT menurut kelompok umur',
        4 => 'Penganggur dan TPT menurut pendidikan',
        5 => 'Setengah penganggur dan pekerja paruh waktu menurut kelompok umur',
        6 => 'Penduduk bekerja menurut status pekerjaan',
        7 => 'Penduduk bekerja menurut jam kerja',
        8 => 'Penduduk bekerja menurut lapangan usaha',
    ],
];
