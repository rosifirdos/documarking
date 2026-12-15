# VeriMark — Sistem Arsip Dokumen & Bukti Digital Berbasis Fragile Watermarking (LSB)

Aplikasi web untuk menjaga **integritas & keaslian citra digital** menggunakan *invisible fragile watermarking* berbasis **Least Significant Bit (LSB)** pada ranah spasial, lengkap dengan simulator uji serangan dan pemetaan lokasi manipulasi (*tamper localization*).

> Dokumen acuan: [`PRD.md`](PRD.md) · Desain antarmuka: [`DESIGN.md`](DESIGN.md) · Rencana migrasi: [`IMPLEMENTATION_PLAN_LARAVEL.md`](IMPLEMENTATION_PLAN_LARAVEL.md)

## Fitur Utama

| Modul | Kemampuan |
| :--- | :--- |
| **Watermark Embedder** | Penyisipan logo watermark biner (di-*tiling* seukuran citra) ke bit LSB kanal merah |
| **Watermark Detector** | Ekstraksi LSB, hitung Tamper Rate / BER, status ASLI vs TERMANIPULASI |
| **Attack Simulator** | 4 skenario: deletion, insertion, brightness/contrast, noise |
| **Tamper Map** | Overlay merah pada area watermark yang rusak |

## Antarmuka Aplikasi

Aplikasi Laravel memiliki satu halaman landing dan tiga langkah studio:

| Halaman | Alur |
| :--- | :--- |
| **`/`** | Landing page kampanye edukasi HAKI; tombol aksi menuju studio. |
| **`/studio`** | Unggah citra + logo → tiling & sisip LSB → pratinjau berdampingan + PSNR → unduh `.png`. |
| **`/studio/serangan`** | Citra dari sesi **atau unggahan sendiri** + logo → pilih deletion / insertion / brightness / noise → lihat BER & tamper map. |
| **`/studio/verifikasi`** | Citra dari sesi **atau unggahan sendiri** + logo → status **ASLI / TERMANIPULASI**, BER, overlay, dan perbandingan watermark. |

Ketiga langkah dapat dipakai **tanpa urutan**. Langkah 2 dan 3 menerima citra ber-watermark
dan logo watermark secara langsung; pola referensi dibentuk ulang dari logo (deterministik,
hasilnya identik dengan langkah 1). Bila langkah 1 sudah dijalankan, hasilnya tetap tersedia
sebagai pilihan "dari sesi".

Artefak antar-langkah disimpan sebagai PNG di `storage/app/workspace/{sesi}/`, sehingga
alur tetap konsisten meskipun halaman dimuat ulang. Pola referensi disimpan sebagai
bit mentah (`reference.bits`), menjamin verifikasi memakai pola yang sama persis
dengan saat penyisipan.

## Menjalankan

Butuh **PHP 8.4+** dengan ekstensi GD, serta Composer.

```bash
cd web
composer install
cp .env.example .env   # Windows: copy .env.example .env
php artisan key:generate
php artisan serve
```

Buka <http://127.0.0.1:8000>.

Tidak diperlukan database: sesi, cache, dan antrean memakai driver `file`
(lihat `.env`). PNG hasil proses disimpan sementara di `storage/app/workspace`
dan dibersihkan otomatis setelah 24 jam.

## Teknologi

- **Bahasa & framework:** PHP 8.4 · Laravel 13.46 · Blade
- **Pemrosesan citra:** GD 2.1 (`imagecreatefromstring`, PNG lossless, tanpa driver eksternal)
- **Penyimpanan:** berkas saja — sesi `file`, cache `file`, artefak PNG + JSON per sesi
- **Pengujian:** PHPUnit 12 + `laravel/pint`

## Pengujian

```bash
cd web
php artisan test --compact
```

`tests/Feature/StudioFlowTest.php` menguji: penyisipan LSB dengan PSNR > 40 dB,
penolakan format berkas, keempat jenis serangan, verifikasi citra utuh (BER 0%),
verifikasi citra termanipulasi, penolakan dimensi yang tidak cocok, dan reset sesi.

Hasil pengukuran pada mesin pengembangan:

| Metrik | Hasil |
| :--- | :--- |
| PSNR citra 640 × 480 | 55,62 dB |
| PSNR citra 1024 × 1024 | 55,98 dB |
| Embed 1024 × 1024 | ± 280 ms (target < 2 detik) |
| Verifikasi 1024 × 1024 | ± 50 ms |
| BER citra utuh | 0,00% (VERIFIED) |
| BER deletion (area tengah 25%) | ± 4% (TAMPERED) |

> Sistem mewajibkan ekspor `.png` (lossless). Menyimpan ulang ke `.jpg` akan
> merusak watermark dan terdeteksi sebagai manipulasi — batasan yang memang
> disengaja oleh metode LSB fragile watermarking.

## Riwayat Implementasi

Versi awal proyek ini dibangun dengan Python, NumPy, Pillow, OpenCV, dan Streamlit.
Implementasi tersebut sudah dipensiunkan setelah migrasi ke Laravel selesai;
rincian keputusan dan hasil benchmark-nya terdokumentasi di
[`IMPLEMENTATION_PLAN_LARAVEL.md`](IMPLEMENTATION_PLAN_LARAVEL.md). Laporan hasil
pengujian versi lama tetap diarsipkan di
[`docs/hasil_pengujian.md`](docs/hasil_pengujian.md).

