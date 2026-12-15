<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Batas pemrosesan dokumen
    |--------------------------------------------------------------------------
    | Dokumen yang diunggah dibatasi ukurannya agar pemrosesan PDF/DOCX tetap
    | wajar. PDF juga dibatasi jumlah halamannya saat impor.
    */
    'max_bytes' => (int) env('DOCUMENT_MAX_BYTES', 25 * 1024 * 1024),

    'max_pages' => (int) env('DOCUMENT_MAX_PAGES', 200),

    /*
    |--------------------------------------------------------------------------
    | Resolusi pola watermark
    |--------------------------------------------------------------------------
    | Pola logo dibentuk pada resolusi tetap, lalu direntangkan mengikuti
    | ukuran halaman. Resolusi kecil menjaga payload tetap ringkas.
    */
    'pattern_edge' => (int) env('DOCUMENT_PATTERN_EDGE', 800),

    /*
    |--------------------------------------------------------------------------
    | Pengaman paket OOXML
    |--------------------------------------------------------------------------
    | DOCX adalah arsip ZIP. Batas berikut mencegah zip-bomb saat paket dibaca
    | maupun ditulis ulang.
    */
    'max_zip_entries' => 5000,

    'max_zip_entry_bytes' => 50 * 1024 * 1024,

    'max_zip_uncompressed_bytes' => 200 * 1024 * 1024,

    /*
    |--------------------------------------------------------------------------
    | Logo watermark bawaan
    |--------------------------------------------------------------------------
    */
    'sample_logo' => public_path('assets/sample-logo.png'),

    /*
    |--------------------------------------------------------------------------
    | Penyimpanan artefak & registry
    |--------------------------------------------------------------------------
    | Artefak per sesi dibersihkan setelah TTL. Registry dokumen bersifat
    | permanen karena menjadi acuan verifikasi keaslian.
    */
    'workspace_ttl_hours' => 24,

    'workspace_path' => storage_path('app/document-workspace'),

    'registry_path' => storage_path('app/document-registry'),
];
