<?php

// config/tasq.php
// ============================================================
// Konstanta konfigurasi TasQ
// ============================================================

return [

    /*
    |--------------------------------------------------------------------------
    | Daftar Kategori Tugas
    |--------------------------------------------------------------------------
    */
    'kategori' => [
        'Umum',
        'Akademik',
        'Keuangan',
        'Design',
        'Operasional',
        'Teknis',
        'Marketing',
    ],

    /*
    |--------------------------------------------------------------------------
    | Daftar Jabatan untuk Leader Organisasi
    |--------------------------------------------------------------------------
    */
    'jabatan' => [
        'Manager',
        'Team Leader IT',
        'Team Leader Marketing',
        'Team Leader Operasional',
        'Koordinator Proyek',
        'Ketua Divisi',
    ],

    /*
    |--------------------------------------------------------------------------
    | Opsi Hapus Otomatis (hari)
    |--------------------------------------------------------------------------
    */
    'auto_delete_options' => [
        0  => 'Tidak dihapus',
        1  => '1 hari setelah selesai',
        3  => '3 hari setelah selesai',
        7  => '7 hari setelah selesai',
        30 => '30 hari setelah selesai',
    ],

];
