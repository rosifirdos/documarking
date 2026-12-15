# VeriMark — Arsip Dokumen &amp; Bukti Digital Berbasis Fragile Watermarking (LSB)

Aplikasi web untuk menjaga **integritas dan keaslian citra digital** dengan *invisible fragile
watermarking* berbasis **Least Significant Bit (LSB)** pada ranah spasial. VeriMark menyisipkan
logo watermark ke bit LSB kanal merah, menyimulasikan manipulasi, lalu memetakan lokasi
kerusakan watermark (*tamper localization*).

Landing page dan studio berjalan pada **satu origin** (Laravel), tanpa database, dan seluruh
pemrosesan citra terjadi di server aplikasi sendiri.

> Dokumen acuan: [`PRD.md`](PRD.md) · Desain antarmuka: [`DESIGN.md`](DESIGN.md) · Catatan migrasi & benchmark: [`IMPLEMENTATION_PLAN_LARAVEL.md`](IMPLEMENTATION_PLAN_LARAVEL.md)

## Daftar Isi

- [Ringkasan](#ringkasan)
- [Cara Kerja](#cara-kerja)
- [Fitur Utama](#fitur-utama)
- [Antarmuka & Rute](#antarmuka--rute)
- [Mode Mandiri (tanpa urutan)](#mode-mandiri-tanpa-urutan)
- [Berkas Contoh (`file-uji/`)](#berkas-contoh-file-uji)
- [Struktur Proyek](#struktur-proyek)
- [Menjalankan](#menjalankan)
- [Konfigurasi](#konfigurasi)
- [Penyimpanan Artefak](#penyimpanan-artefak)
- [Pengujian](#pengujian)
- [Tolok Ukur](#tolok-ukur)
- [Batasan & Catatan](#batasan--catatan)
- [Riwayat Implementasi](#riwayat-implementasi)
- [Dokumen](#dokumen)

## Ringkasan

| Aspek | Keterangan |
| :--- | :--- |
| Bidang | Fragile watermarking LSB, tamper detection & localization |
| Bahasa / framework | PHP 8.4 · Laravel 13.46 · Blade |
| Pemrosesan citra | GD 2.1 (PNG lossless, tanpa driver eksternal) |
| Basis data | Tidak ada — sesi `file`, cache `file`, artefak PNG + JSON per sesi |
| Format masukan | PNG, JPG/JPEG, BMP, WebP |
| Format keluaran | PNG (wajib lossless) |
| Ambang verifikasi | **BER 0% = utuh**; satu bit berubah = termanipulasi |

## Cara Kerja

1. **Pola watermark** — logo diubah menjadi biner dengan ambang **Otsu**, lalu di-*tiling*
   hingga seukuran citra. Hasilnya satu bit per piksel, deterministik untuk logo + dimensi
   yang sama.
2. **Penyisipan** — bit pola ditulis ke **LSB kanal merah**. Perubahan maksimal 1 level per
   kanal sehingga tidak kasat mata (PSNR > 55 dB).
3. **Serangan** — deletion, insertion, brightness/contrast, atau noise merusak sebagian bit
   LSB. Kerusakan inilah yang nanti dilokalisasi.
4. **Verifikasi** — LSB diekstrak, dibandingkan dengan pola referensi, lalu dihitung
   **BER (Bit Error Rate)**, jumlah piksel rusak, dan peta XOR. Piksel yang berbeda ditandai
   merah pada *tamper map*.

Karena watermark bersifat *fragile*, tidak ada toleransi: kompresi ulang JPEG, penskalaan,
atau crop sekecil apa pun akan terdeteksi sebagai manipulasi.

## Fitur Utama

| Modul | Kemampuan |
| :--- | :--- |
| **Watermark Embedder** | Tiling logo + penyisipan LSB kanal merah, pratinjau berdampingan, PSNR, unduh PNG |
| **Attack Simulator** | 4 skenario: *deletion*, *insertion*, *brightness/contrast*, *noise* (salt & pepper / gaussian) |
| **Watermark Detector** | Ekstraksi LSB, Tamper Rate/BER, status **ASLI (VERIFIED)** vs **TERMANIPULASI (TAMPERED)** |
| **Tamper Map** | Overlay merah pada piksel rusak + mask biner mentah + watermark terekstrak |
| **Mode mandiri** | Langkah 2 dan 3 dapat dipakai langsung dengan unggahan citra + logo sendiri |
| **Status proses** | Tombol eksekusi terkunci, spinner, dan keterangan "sedang diproses" saat formulir dikirim |
| **Tanpa database** | Sesi, cache, dan artefak berbasis berkas; pembersihan otomatis setelah 24 jam |

## Antarmuka & Rute

| Metode | URI | Nama rute | Handler | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| GET | `/` | `landing` | `LandingController@index` | Landing page edukasi HAKI |
| GET | `/studio` | `studio.embed` | `EmbedController@index` | Formulir langkah 1 + hasil sesi |
| POST | `/studio/sisipkan` | `studio.embed.store` | `EmbedController@store` | Sisipkan watermark |
| GET | `/studio/serangan` | `studio.attack` | `AttackController@index` | Formulir langkah 2 |
| POST | `/studio/serangan` | `studio.attack.store` | `AttackController@store` | Terapkan serangan |
| GET | `/studio/verifikasi` | `studio.verify` | `VerifyController@index` | Formulir langkah 3 |
| POST | `/studio/verifikasi` | `studio.verify.store` | `VerifyController@store` | Periksa keaslian |
| GET | `/studio/berkas/{artifact}` | `studio.file` | `FileController@show` | Tampilkan artefak PNG |
| GET | `/studio/berkas/{artifact}/unduh` | `studio.file.download` | `FileController@download` | Unduh artefak PNG |
| POST | `/studio/reset` | `studio.reset` | `StudioController@reset` | Hapus ruang kerja sesi |

Halaman studio memakai *stepper* tiga langkah, panel formulir di kiri, dan panel hasil di kanan.
Tata letak diuji pada lebar 1440, 768, dan 390 px tanpa overflow.

## Mode Mandiri (tanpa urutan)

Ketiga langkah dapat dibuka dan dipakai **tanpa harus urut dari langkah 1**.

- **Langkah 1** selalu mandiri: unggah citra apa pun + logo sampel/unggahan.
- **Langkah 2 dan 3** menerima **unggahan citra ber-watermark sendiri** beserta **logo** yang
  dipakai saat penyisipan. Pola referensi dibentuk ulang dari logo dengan
  `Watermark::pattern()` sehingga identik dengan hasil langkah 1.
- Bila artefak langkah sebelumnya sudah ada di sesi, pilihan **"dari sesi"** tetap tersedia dan
  terpilih otomatis; pilihan itu dinonaktifkan bila artefaknya belum ada.
- Citra impor langkah 2/3 **tidak diperkecil** karena penskalaan merusak bit LSB. Ukuran
  dibatasi ± 4 juta piksel (`WATERMARK_MAX_PIXELS`) dan ditolak dengan pesan jelas bila
  melebihi.

Konsekuensi yang disengaja: pola dibentuk dari logo, jadi logo yang berbeda dari saat
penyisipan akan menghasilkan `TAMPERED` — sistem tidak dapat membedakan "logo salah" dari
"citra diubah" tanpa referensi asli.

## Berkas Contoh (`file-uji/`)

Folder [`file-uji/`](file-uji) berisi bahan uji nyata (foto + logo) yang bisa langsung dipakai:

| Berkas | Dimensi | Ukuran | Peran |
| :--- | :--- | :--- | :--- |
| [`gambar-truk.jpg`](file-uji/gambar-truk.jpg) | 1920 × 1080 | ± 410 KB | Citra yang dilindungi |
| [`logo-upgris.png`](file-uji/logo-upgris.png) | 300 × 397 | ± 47 KB | Logo watermark |

Contoh pemakaian:

1. Buka `/studio`, unggah `gambar-truk.jpg`, pilih **logo unggahan** → `logo-upgris.png`.
   Citra akan diperkecil ke sisi terpanjang 1400 px (menjadi 1400 × 788) agar pemrosesan cepat.
2. Unduh PNG ber-watermark dari panel hasil.
3. (Opsional) Buka `/studio/serangan`, unggah PNG tadi + `logo-upgris.png`, lalu pilih skenario.
4. (Opsional) Buka `/studio/verifikasi`, unggah PNG + logo yang sama untuk melihat status.

## Struktur Proyek

```
documarking/
├── web/                              # aplikasi Laravel
│   ├── app/
│   │   ├── Http/Controllers/         # Landing, Embed, Attack, Verify, File, Studio
│   │   └── Services/
│   │       ├── StudioWorkspace.php   # artefak + state.json per sesi
│   │       └── Image/
│   │           ├── Raster.php        # muat/simpan GD, batas piksel, resize
│   │           ├── Otsu.php          # ambang biner logo
│   │           ├── Watermark.php     # pattern(), embed(), extract()
│   │           ├── Attacks.php       # empat skenario manipulasi
│   │           ├── Verifier.php      # verify(), overlay(), mask()
│   │           └── Metrics.php       # PSNR, BER
│   ├── config/watermark.php          # batas pemrosesan, TTL, logo sampel
│   ├── resources/views/              # landing + layout + 3 halaman studio
│   ├── public/{css,js,assets}/       # landing.css, studio.css, landing.js, studio.js
│   ├── routes/web.php
│   └── tests/Feature/StudioFlowTest.php
├── file-uji/                         # bahan uji: foto truk + logo
├── docs/                             # arsip laporan & screenshot versi Python
├── PRD.md · DESIGN.md                # produk & desain
├── IMPLEMENTATION_PLAN.md            # rencana versi Python (arsip)
└── IMPLEMENTATION_PLAN_LARAVEL.md    # catatan migrasi + benchmark
```

## Menjalankan

Butuh **PHP 8.4+** dengan ekstensi **GD** (dukungan PNG/JPEG/WebP/BMP), serta **Composer**.

```bash
cd web
composer install
cp .env.example .env      # Windows: copy .env.example .env
php artisan key:generate
php artisan serve
```

Buka <http://127.0.0.1:8000>.

Tidak diperlukan database, Node.js, atau build frontend: aset disajikan langsung dari
`public/`. Sesi, cache, dan antrean memakai driver `file`.

## Konfigurasi

Nilai citra diatur di [`web/config/watermark.php`](web/config/watermark.php) dan dapat
ditimpa lewat `.env`:

| Variabel | Default | Fungsi |
| :--- | :--- | :--- |
| `WATERMARK_MAX_EDGE` | `1400` | Sisi terpanjang citra langkah 1; lebih dari ini diperkecil |
| `WATERMARK_MAX_PIXELS` | `4000000` | Anggaran piksel citra impor langkah 2/3 (tanpa penskalaan) |

Nilai tetap di config:

| Kunci | Nilai | Fungsi |
| :--- | :--- | :--- |
| `max_bytes` | 12 MB | Batas ukuran unggahan citra (logo 4 MB) |
| `sample_logo` | `public/assets/sample-logo.png` | Logo bawaan |
| `workspace_ttl_hours` | 24 | Umur ruang kerja sebelum dibersihkan |
| `overlay_alpha` | 0.4 | Kepekatan overlay tamper map |

## Penyimpanan Artefak

Semua hasil disimpan di `storage/app/workspace/{kunci-sesi}/`:

| Berkas | Isi |
| :--- | :--- |
| `original.png` | Citra asli (setelah normalisasi & resize) |
| `reference.png` | Visualisasi pola watermark |
| `reference.bits` | Pola bit mentah (1 byte/piksel) — acuan verifikasi |
| `embedded.png` | Citra ber-watermark |
| `attacked.png` | Citra hasil simulasi serangan |
| `overlay.png` | Tamper map (piksel rusak ditandai merah) |
| `mask.png` | Mask biner kerusakan |
| `extracted.png` | Watermark hasil ekstraksi |
| `test-reference.png` | Pola referensi yang dipakai saat verifikasi |
| `state.json` | Metadata tiap langkah (BER, PSNR, parameter, waktu) |

Direktori sesi memakai ID sesi yang disanitasi; nama artefak divalidasi daftar putih, dan
`FileController` hanya melayani workspace milik sesi pemanggil. Ruang kerja yang lebih tua dari
24 jam dibersihkan otomatis setiap kali workspace dibuka.

## Pengujian

```bash
cd web
php artisan test --compact          # 15 tes, 92 asersi
vendor/bin/pint --dirty --format agent
```

Cakupan [`tests/Feature/StudioFlowTest.php`](web/tests/Feature/StudioFlowTest.php):

| Kelompok | Yang diuji |
| :--- | :--- |
| Landing | Halaman render dan CTA menuju studio |
| Langkah 1 | PSNR > 40 dB, format berkas tak didukung ditolak |
| Langkah 2 | Deletion merusak watermark, keempat jenis serangan terdeteksi (`BER > 0`) |
| Langkah 3 | Citra utuh `VERIFIED` (BER 0%), citra terserang `TAMPERED`, dimensi tidak cocok ditolak |
| Mode mandiri | Langkah 2/3 terbuka tanpa langkah 1, serangan & verifikasi dari unggahan + logo, citra kebesaran ditolak |
| Reset | Ruang kerja sesi benar-benar kosong |

## Tolok Ukur

Citra sintetis berpola sama seperti pengujian, diukur ulang pada mesin pengembangan
(PHP 8.4.26, GD 2.1.0, OPcache aktif):

| Skenario | Ukuran | Waktu | Mutu |
| :--- | :--- | :--- | :--- |
| Embed + PSNR | 640 × 480 | ± 0,29 s | PSNR 55,91 dB |
| Embed + PSNR | 1024 × 1024 | ± 0,93 s | PSNR 55,91 dB |
| Embed + PSNR | 1400 × 788 (`file-uji`) | ± 0,98 s | PSNR 55,92 dB |
| Verifikasi | 1024 × 1024 | ± 0,15 s | `VERIFIED`, BER 0,000% |
| Serangan + verifikasi | 1024 × 1024 | ± 0,23 s | `TAMPERED`, BER ± 4,04% |
| Puncak memori | 1024 × 1024 | 56 MB | — |

Target PRD terpenuhi: PSNR > 40 dB, embed 1024 × 1024 < 2 detik, dan BER 0% untuk citra utuh.

> Angka di atas diukur lewat CLI dengan OPcache aktif. Pada `php artisan serve` OPcache untuk
> CLI nonaktif, sehingga embed citra `file-uji` (1400 × 788) memakan ± 3,6 detik pada
> permintaan pertama. Aktifkan OPcache di server produksi agar mendekati angka di atas.
> Ketiga tombol eksekusi sudah menampilkan status proses, jadi durasi ini tidak terasa seperti
> halaman macet.

## Batasan & Catatan

- **PNG wajib** untuk keluaran. Menyimpan ulang ke JPEG merusak watermark dan memang akan
  terdeteksi sebagai manipulasi.
- **Tanpa toleransi**: ambang BER 0% berarti satu bit LSB yang berubah sudah cukup untuk
  menyatakan citra tidak utuh.
- **Logo adalah kunci pola**: verifikasi mandiri memerlukan logo yang sama dengan saat
  penyisipan.
- **Citra impor tidak diskalakan** agar bit LSB utuh; batasnya berupa penolakan, bukan
  pengecilan.
- **Bukan API publik**: antarmuka berupa halaman web; belum ada endpoint JSON atau penyimpanan
  permanen.
- **Pemrosesan lokal**: tidak ada layanan pihak ketiga; berkas hanya berada di server aplikasi
  dan dibersihkan setelah 24 jam.

## Riwayat Implementasi

Versi awal dibangun dengan Python, NumPy, Pillow, OpenCV, dan Streamlit. Implementasi tersebut
sudah dipensiunkan setelah migrasi ke Laravel selesai; rincian keputusan dan benchmark-nya ada
di [`IMPLEMENTATION_PLAN_LARAVEL.md`](IMPLEMENTATION_PLAN_LARAVEL.md), sedangkan laporan
pengujian versi lama tetap diarsipkan di [`docs/hasil_pengujian.md`](docs/hasil_pengujian.md)
beserta [`docs/screenshots/`](docs/screenshots).

## Dokumen

| Berkas | Isi |
| :--- | :--- |
| [`PRD.md`](PRD.md) | Kebutuhan produk, metrik, dan kriteria keberhasilan |
| [`DESIGN.md`](DESIGN.md) | Arah visual, tipografi, komponen, dan tata letak |
| [`IMPLEMENTATION_PLAN_LARAVEL.md`](IMPLEMENTATION_PLAN_LARAVEL.md) | Rencana migrasi, kontrak kelas, rute, benchmark |
| [`IMPLEMENTATION_PLAN.md`](IMPLEMENTATION_PLAN.md) | Rencana implementasi versi Python (arsip) |
| [`docs/hasil_pengujian.md`](docs/hasil_pengujian.md) | Laporan pengujian versi Python (arsip) |
