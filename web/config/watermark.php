<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Batas pemrosesan
    |--------------------------------------------------------------------------
    | Citra yang lebih besar dari ini diperkecil lebih dulu agar waktu proses
    | tetap wajar. PRD menargetkan citra hingga 1024 × 1024 piksel.
    */
    'max_edge' => (int) env('WATERMARK_MAX_EDGE', 1400),

    'max_bytes' => 12 * 1024 * 1024,

    /*
    |--------------------------------------------------------------------------
    | Anggaran piksel untuk citra impor
    |--------------------------------------------------------------------------
    | Langkah 2 dan 3 menerima citra ber-watermark yang sudah jadi. Citra
    | seperti itu tidak boleh diperkecil lagi karena penskalaan merusak bit
    | LSB, jadi ukurannya dibatasi agar pemrosesan tetap aman.
    */
    'max_pixels' => (int) env('WATERMARK_MAX_PIXELS', 4_000_000),

    /*
    |--------------------------------------------------------------------------
    | Logo watermark bawaan
    |--------------------------------------------------------------------------
    */
    'sample_logo' => public_path('assets/sample-logo.png'),

    /*
    |--------------------------------------------------------------------------
    | Penyimpanan artefak per sesi
    |--------------------------------------------------------------------------
    | Semua PNG hasil proses disimpan di storage/app/workspace/{session}.
    | Berkas lama dibersihkan otomatis agar disk tidak menumpuk.
    */
    'workspace_ttl_hours' => 24,

    'overlay_alpha' => 0.4,
];
