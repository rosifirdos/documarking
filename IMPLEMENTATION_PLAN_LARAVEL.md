# Implementation Plan — Migrasi VeriMark ke Laravel

> Dokumen acuan: [`PRD.md`](PRD.md) (algoritma & kriteria) · [`DESIGN.md`](DESIGN.md) (desain landing) · [`IMPLEMENTATION_PLAN.md`](IMPLEMENTATION_PLAN.md) (rencana versi Python) · [`IMPLEMENTATION_PLAN_LARAVEL.md`](IMPLEMENTATION_PLAN_LARAVEL.md) (dokumen ini)
>
> **Status: selesai & terverifikasi.** Implementasi Python/Streamlit dipensiunkan; Laravel menjadi satu-satunya aplikasi aktif.

---

## 0. Ringkasan Eksekutif

| Aspek | Sebelum | Sesudah |
| :--- | :--- | :--- |
| Bahasa | Python 3.10+ | PHP 8.4.26 |
| Framework UI | Streamlit (`st.tabs`) | Laravel 13.46.0 + Blade |
| Pemrosesan citra | NumPy · Pillow · OpenCV | GD 2.1.0 (bundled PHP) |
| Halaman publik | `landing/index.html` statis (server terpisah) | Rute `/` di aplikasi yang sama |
| Basis data | — | Tidak ada (sesi + berkas) |
| Origin | 2 origin (landing + Streamlit :8501) | 1 origin |
| Penyimpanan state | `st.session_state` (hilang saat refresh) | PNG + JSON per sesi di `storage/app/workspace/` |
| Pengujian | `pytest` (118 kasus matriks uji) | PHPUnit (12 kasus, 72 asertion) |

Alasan utama migrasi: satu bahasa, satu proses deploy, satu origin — sehingga tombol CTA landing bisa langsung masuk ke studio tanpa konfigurasi URL aplikasi, dan artefak antar-langkah tidak lagi hilang ketika halaman dimuat ulang.

---

## 1. Keputusan Arsitektur

| # | Keputusan | Alasan |
| :-- | :--- | :--- |
| 1 | Laravel diletakkan di subdirektori `web/` | Repo tetap menyimpan `PRD.md`, `DESIGN.md`, dan laporan versi Python selama masa transisi; root dokumen tidak tercampur `artisan`/`vendor`. |
| 2 | Mesin citra = **GD**, bukan Imagick | Imagick tidak tersedia di lingkungan target. GD 2.1.0 mendukung PNG/JPEG/WebP/BMP/AVIF, cukup untuk seluruh kebutuhan pipeline. |
| 3 | Pola watermark disimpan sebagai **string byte biner** (1 byte/piksel) | Array PHP bersarang menghabiskan ~16× memori per elemen. String 1 byte/piksel membuat 1024×1024 hanya 1 MB. |
| 4 | Artefak disimpan sebagai **PNG di disk**, bukan di memori sesi | Sesi Laravel berbasis cookie; citra 1024×1024 tidak layak diserialisasi ke session store. |
| 5 | Pola referensi juga disimpan mentah (`reference.bits`) | Menjamin verifikasi memakai pola bit yang identik dengan saat penyisipan, tidak bergantung pada pembacaan ulang PNG. |
| 6 | Tanpa basis data | Tidak ada entitas yang perlu dipersistenkan jangka panjang; semuanya turunan dari unggahan pengguna. |
| 7 | Antarmuka studio memakai token desain landing (`--navy`, `--blue`, ice gradient) | Menghilangkan lompatan visual antara landing dan aplikasi. Tema teal Streamlit ditinggalkan. |
| 8 | Bahasa antarmuka Indonesia, istilah teknis tetap Inggris | Konsisten dengan `DESIGN.md` dan naskah PRD. |

---

## 2. Struktur Proyek (target akhir)

```
documarking/
├── PRD.md · DESIGN.md · README.md
├── IMPLEMENTATION_PLAN.md              # rencana versi Python (arsip)
├── IMPLEMENTATION_PLAN_LARAVEL.md      # dokumen ini
└── web/                                # SATU-SATUNYA aplikasi aktif
    ├── app/
    │   ├── Http/Controllers/
    │   │   ├── LandingController.php   # GET /
    │   │   ├── StudioController.php    # POST /studio/reset
    │   │   ├── EmbedController.php     # GET/POST /studio
    │   │   ├── AttackController.php    # GET/POST /studio/serangan
    │   │   ├── VerifyController.php    # GET/POST /studio/verifikasi
    │   │   └── FileController.php      # GET /studio/berkas/{artifact}
    │   └── Services/
    │       ├── StudioWorkspace.php     # direktori sesi, artefak, state JSON
    │       └── Image/
    │           ├── Raster.php          # I/O + normalisasi GD
    │           ├── Otsu.php            # ambang biner logo
    │           ├── Watermark.php       # pola, embed, extract
    │           ├── Metrics.php         # PSNR, BER
    │           ├── Verifier.php        # verify, overlay, mask
    │           └── Attacks.php         # 4 skenario manipulasi
    ├── config/watermark.php
    ├── resources/views/
    │   ├── landing.blade.php
    │   ├── layouts/{site,studio}.blade.php
    │   └── studio/{embed,attack,verify}.blade.php
    ├── public/{css,js,assets}/
    ├── routes/web.php
    └── tests/Feature/StudioFlowTest.php
```

---

## 3. Peta Modul Python → PHP

| Modul Python | Padanan PHP | Status |
| :--- | :--- | :-- |
| `core/embedder.py` — `prepare_watermark`, `embed` | `Watermark::pattern()`, `Watermark::embed()` | ✅ |
| `core/detector.py` — `extract`, `verify` | `Watermark::extract()`, `Verifier::verify()` | ✅ |
| `core/metrics.py` — `psnr`, `ber` | `Metrics::psnr()`, `Metrics::ber()` | ✅ |
| `core/attacks.py` — 4 skenario | `Attacks::apply()` + `deletion/insertion/brightness/noise` | ✅ |
| `core/visualize.py` — tamper overlay | `Verifier::overlay()`, `Verifier::mask()` | ✅ |
| `app/main.py` — 3 tab Streamlit | 6 controller + 4 view + `studio.js` | ✅ |
| `st.session_state` | `StudioWorkspace` (berkas + `state.json`) | ✅ |
| `landing/index.html` | `resources/views/landing.blade.php` + `public/css/landing.css` | ✅ |
| `tests/*` (118 kasus) | `tests/Feature/StudioFlowTest.php` (10 kasus alur + 2 bawaan) | ✅ cakupan inti |

Catatan: matriks uji Python menguji setiap kombinasi parameter serangan secara terpisah. Versi PHP memverifikasi **setiap jenis serangan menghasilkan BER > 0** plus alur penuh embed → attack → verify, karena parameter serangan bukan bagian dari kontrak algoritma yang perlu diuji ulang satu per satu.

---

## 4. Kontrak Layanan

### 4.1 `App\Services\Image\*`

```php
// Konvensi: GdImage truecolor, urutan kanal RGB.
// Pola biner: string biner panjang width*height, tiap byte 0x00 atau 0x01.

Watermark::pattern(GdImage $logo, int $width, int $height): string   // Otsu + tiling
Watermark::embed(GdImage $image, string $pattern): GdImage           // tulis LSB kanal R
Watermark::extract(GdImage $image): string                           // baca LSB kanal R
Watermark::renderPattern(string $pattern, int $w, int $h): GdImage   // pratinjau pola

Verifier::verify(GdImage $image, string $reference): array
    // ['status' => 'VERIFIED'|'TAMPERED', 'ber' => float,
    //  'tampered_pixels' => int, 'total_pixels' => int,
    //  'extracted' => string, 'xor' => string]
Verifier::overlay(GdImage $image, string $xor, float $alpha): GdImage
Verifier::mask(GdImage $reference, string $xor): GdImage

Attacks::apply(GdImage $image, string $kind, array $params = []): GdImage
    // kind: deletion | insertion | brightness | noise
    // default: alpha 1.5 · beta 25 · mode salt_pepper · amount 0.08 · seed 2024

Metrics::psnr(GdImage $a, GdImage $b): float
Metrics::ber(string $extracted, string $reference): float
```

Keputusan ambang: **BER 0% = utuh**. Watermark bersifat *fragile* — perubahan satu bit LSB sudah sah dianggap manipulasi. Tidak ada toleransi, sesuai PRD.

### 4.2 `App\Services\StudioWorkspace`

| Metode | Fungsi |
| :--- | :--- |
| `forSession(string $id)` | Membuka direktori `storage/app/workspace/{hash}/` |
| `put/get(string $artifact, ...)` | Menyimpan/membaca artefak PNG (`original`, `reference`, `embedded`, `attacked`, `overlay`, `mask`, `extracted`) |
| `putRaw/getRaw(string $name, ...)` | Menyimpan bit mentah (`reference.bits`) |
| `state()/saveState()/mergeState()` | `state.json` berisi metadata tiap langkah |
| `url()/downloadUrl()` | URL `studio.file` / `studio.file.download` |
| `flush()` | Reset langkah 1–3 |
| `prune(int $ttlHours)` | Hapus workspace kedaluwarsa (bawaan 24 jam) |

Nama artefak divalidasi dengan regex `[A-Za-z0-9._-]+` sehingga parameter rute tidak bisa dipakai untuk path traversal.

### 4.3 Rute

| Method | URI | Name | Controller |
| :--- | :--- | :--- | :--- |
| GET | `/` | `landing` | `LandingController@index` |
| GET | `/studio` | `studio.embed` | `EmbedController@index` |
| POST | `/studio/sisipkan` | `studio.embed.store` | `EmbedController@store` |
| GET | `/studio/serangan` | `studio.attack` | `AttackController@index` |
| POST | `/studio/serangan` | `studio.attack.store` | `AttackController@store` |
| GET | `/studio/verifikasi` | `studio.verify` | `VerifyController@index` |
| POST | `/studio/verifikasi` | `studio.verify.store` | `VerifyController@store` |
| GET | `/studio/berkas/{artifact}` | `studio.file` | `FileController@show` |
| GET | `/studio/berkas/{artifact}/unduh` | `studio.file.download` | `FileController@download` |
| POST | `/studio/reset` | `studio.reset` | `StudioController@reset` |

Langkah 2 dan 3 melakukan *guard*: bila belum ada artefak `embedded`, pengguna dialihkan ke `/studio` dengan pesan status.

---

## 5. Fase Migrasi

### Fase 0 — Fondasi Laravel ✅
- `composer create-project laravel/laravel web` → Laravel 13.46.0 di `web/`.
- Laravel Boost dipasang untuk pedoman internal (`php artisan boost:install --guidelines`).
- `.env`: `SESSION_DRIVER=file`, `CACHE_STORE=file`, `QUEUE_CONNECTION=sync`, `APP_NAME=VeriMark`, `APP_TIMEZONE=Asia/Jakarta`, `WATERMARK_MAX_EDGE=1400`.
- `config/watermark.php`: `max_edge`, `max_bytes`, `sample_logo`, `workspace_ttl_hours`, `overlay_alpha`.

**Kriteria selesai:** `php artisan about` bersih, `php artisan route:list` hanya berisi rute VeriMark.

### Fase 1 — Mesin citra ✅
- Port `Raster`, `Otsu`, `Watermark`, `Metrics` ke GD.
- Benchmark loop 1 juta piksel ≈ 0,12 detik → pipeline 1024×1024 masih jauh di bawah target 2 detik.
- Pola disimpan 1 byte/piksel untuk menekan memori.

**Kriteria selesai:** embed lalu extract menghasilkan bit identik (`BER 0%`) pada citra sintetis.

### Fase 2 — Verifikasi & serangan ✅
- `Verifier::verify()` mengembalikan status/BER/piksel rusak + string XOR.
- `Verifier::overlay()` menempelkan merah hanya pada piksel yang bit-nya berubah; `Verifier::mask()` menampilkan peta biner mentah.
- `Attacks` mengimplementasikan deletion, insertion, brightness, noise (salt-pepper & Gaussian, seed deterministik).

**Kriteria selesai:** setiap jenis serangan menghasilkan `BER > 0` dan `status = TAMPERED`.

### Fase 3 — Persistensi sesi ✅
- `StudioWorkspace` mengelola direktori per sesi, artefak PNG, bit mentah, dan `state.json`.
- `prune()` dipanggil saat workspace dibuka untuk membersihkan sesi kedaluwarsa.

**Kriteria selesai:** alur tiga langkah bertahan setelah refresh/reload halaman.

### Fase 4 — Controller & rute ✅
- Enam controller; validasi unggahan memakai aturan `mimes` + batas `max_bytes`.
- `VerifyController` menolak citra uji yang jumlah pikselnya berbeda dari panjang pola referensi.

**Kriteria selesai:** `php artisan route:list --except-vendor` menampilkan 10 rute tanpa error.

### Fase 5 — Antarmuka ✅
- `landing.blade.php` hasil konversi mekanis dari `landing/index.html`; CTA memakai `route('studio.embed')`.
- `public/js/landing.js` dibersihkan dari penanganan `?app=` (kini satu origin).
- `layouts/studio.blade.php` + tiga view studio: stepper, panel form, pratinjau berdampingan, stat tile, alert flash/validasi, empty state.
- `studio.css` memakai token landing; `studio.js` menangani nama berkas, pemilihan sumber logo, panel parameter serangan, sinkronisasi slider↔input angka, dan sumber citra verifikasi.

**Kriteria selesai:** tidak ada overflow horizontal atau teks terpotong pada 1440 / 1024 / 768 / 390 px.

### Fase 6 — Pengujian & dokumentasi ✅
- `tests/Feature/StudioFlowTest.php`: 10 kasus (landing, PSNR, format ditolak, 4 serangan, verifikasi utuh, verifikasi termanipulasi, dimensi salah, guard langkah, reset).
- `vendor/bin/pint` bersih.
- `README.md` diperbarui untuk alur Laravel.

**Kriteria selesai:** `php artisan test` hijau seluruhnya.

### Fase 7 — Pembersihan kode Python ✅
Dijalankan pada commit `ac1ae79` setelah commit migrasi `f021dbe` dibuat sebagai titik rollback. Lihat Bagian 7.

---

## 6. Hasil Verifikasi

Pengujian otomatis:

```
php artisan test --compact
→ 12 tes lulus · 72 asertion
```

Benchmark (mesin pengembangan, GD 2.1.0):

| Skenario | Ukuran | Waktu | Mutu |
| :--- | :--- | :--- | :--- |
| Embed + PSNR | 640 × 480 | ± 156 ms | PSNR 55,62 dB |
| Embed + PSNR | 1024 × 1024 | ± 279 ms | PSNR 55,98 dB |
| Verifikasi | 1024 × 1024 | ± 50 ms | VERIFIED, BER 0,000% |
| Serangan + verifikasi | 1024 × 1024 | ± 80 ms | TAMPERED, BER ≈ 4% |
| Puncak memori | 1024 × 1024 | 54 MB | — |

Semua target PRD terpenuhi: PSNR > 40 dB, embed ≤ 2 detik, BER 0% untuk citra utuh.

Uji manual di browser (Playwright, server `php artisan serve`):

1. `/` merender landing lengkap, CTA mengarah ke `/studio`.
2. `/studio` → unggah PNG 640×480 + logo sampel → PSNR 55,62 dB, tiga pratinjau tampil.
3. `/studio/serangan` → deletion → BER 4,24%, 13.032 piksel rusak, overlay + mask tampil.
4. `/studio/verifikasi` → sumber `attacked` → **TERMANIPULASI**; sumber `embedded` → **ASLI · VERIFIED**.

---

## 7. Pembersihan Kode Python (sudah dijalankan)

Urutan yang dipakai agar dapat dibatalkan lewat git:

```bash
git add -A && git commit -m "feat: migrasi VeriMark ke Laravel (web/)"   # f021dbe — titik rollback

# 1. Hapus implementasi Python
git rm -r app core tests scripts tools landing
git rm conftest.py requirements.txt
Remove-Item -Recurse -Force .pytest_cache, __pycache__, .streamlit, .venv

# 2. Pertahankan aset & dokumen
#    assets/sample_logo.png  → sudah disalin ke web/public/assets/
#    docs/hasil_pengujian.md → arsip laporan versi Python
#    PRD.md, DESIGN.md, IMPLEMENTATION_PLAN.md → referensi

# 3. Perbarui README (hapus bagian "Implementasi Referensi (Python)")
git commit -m "chore: hapus implementasi Python setelah migrasi Laravel"  # ac1ae79
```

Yang **tidak** dihapus: `PRD.md`, `DESIGN.md`, `IMPLEMENTATION_PLAN.md`, `docs/hasil_pengujian.md`, `docs/screenshots/`, `assets/sample_logo.png`, dan seluruh `web/`.

Entri `__pycache__/`, `.venv/`, dan `.pytest_cache/` di `.gitignore` root sengaja dibiarkan sebagai pengaman, meskipun tidak lagi relevan untuk kode aktif. Satu penyesuaian tambahan: pola `.env.*` pada `.gitignore` root menutupi `web/.env.example`, sehingga ditambahkan negasi `!*.env.example` agar berkas contoh konfigurasi Laravel tetap ikut ter-commit.

---

## 8. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| GD tidak punya AVIF/WebP di server lain | Unggahan gagal | `Raster::load()` memeriksa tipe nyata; validasi controller membatasi ke PNG/JPG/BMP/WebP, dan `composer.json` mencantumkan `ext-gd`. |
| Memori PHP habis pada citra besar | 500 | `WATERMARK_MAX_EDGE=1400` membatasi hasil; unggahan dibatasi `max_bytes`. Pola 1 byte/piksel menekan puncak ke 54 MB. |
| Berkas workspace menumpuk | Disk penuh | `prune()` berbasis TTL 24 jam pada setiap pembukaan workspace. |
| Artefak sesi bocor antar pengguna | Kebocoran data | Direktori memakai hash ID sesi; nama artefak divalidasi regex; `FileController` hanya melayani workspace milik sesi pemanggil. |
| Rekompresi JPEG merusak watermark | Pengguna mengira bug | Peringatan eksplisit di UI dan README: ekspor wajib PNG lossless. |
| Sesi hilang (cookie dibersihkan) | Alur terputus | Guard mengalihkan ke langkah 1 dengan pesan, bukan error 500. |

---

## 9. Definition of Done

- [x] Laravel 13.46.0 berjalan dari `web/` pada satu origin.
- [x] Landing `/` mempertahankan desain dan naskah `DESIGN.md`.
- [x] Alur embed → attack → verify berfungsi end-to-end di browser.
- [x] PSNR > 40 dB; BER 0% pada citra utuh; BER > 0 pada semua serangan.
- [x] Tanpa basis data; hanya sesi + berkas.
- [x] `php artisan test` hijau (12/12).
- [x] `vendor/bin/pint` bersih.
- [x] Implementasi Python dihapus setelah commit rollback tersedia (Fase 7).
