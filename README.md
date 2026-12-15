# VeriMark — Arsip Dokumen &amp; Bukti Digital Berbasis Fragile Watermarking (LSB)

Aplikasi web untuk menjaga **integritas dan keaslian citra digital serta dokumen PDF/DOCX**.
Pada citra, VeriMark memakai *invisible fragile watermarking* berbasis **Least Significant Bit
(LSB)** pada ranah spasial: logo watermark disisipkan ke bit LSB kanal merah, manipulasi
disimulasikan, lalu lokasi kerusakan dipetakan (*tamper localization*). Pada dokumen, logo yang
sama dirender sebagai **lapisan pola transparan (alpha 0)** di dalam PDF/DOCX dan dilengkapi
**penanda teks zero-width** pada DOCX untuk melacak kebocoran, dengan **registry JSON** sebagai
acuan hash keaslian.

Landing page, studio citra, dan studio dokumen berjalan pada **satu origin** (Laravel), tanpa
database, dan seluruh pemrosesan terjadi di server aplikasi sendiri.

> Dokumen acuan: [`PRD.md`](PRD.md) · Desain antarmuka: [`DESIGN.md`](DESIGN.md) · Catatan migrasi & benchmark citra: [`IMPLEMENTATION_PLAN_LARAVEL.md`](IMPLEMENTATION_PLAN_LARAVEL.md) · Rencana fitur dokumen: [`IMPLEMENTATION_PLAN_DOKUMEN.md`](IMPLEMENTATION_PLAN_DOKUMEN.md)

## Daftar Isi

- [Ringkasan](#ringkasan)
- [Cara Kerja](#cara-kerja)
- [Fitur Utama](#fitur-utama)
- [Antarmuka & Rute](#antarmuka--rute)
- [Mode Mandiri (tanpa urutan)](#mode-mandiri-tanpa-urutan)
- [Perlindungan Dokumen (PDF & DOCX)](#perlindungan-dokumen-pdf--docx)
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
| Bidang | Fragile watermarking LSB (citra), watermark tak terlihat & pelacakan zero-width (dokumen) |
| Bahasa / framework | PHP 8.4 · Laravel 13.46 · Blade |
| Pemrosesan citra | GD 2.1 (PNG lossless, tanpa driver eksternal) |
| Pemrosesan dokumen | FPDI ^2.6 + TCPDF (PDF), ZipArchive + DOMDocument (DOCX) |
| Basis data | Tidak ada — sesi `file`, cache `file`, artefak per sesi + registry JSON |
| Format masukan | Citra: PNG, JPG/JPEG, BMP, WebP · Dokumen: PDF, DOCX |
| Format keluaran | Citra: PNG (wajib lossless) · Dokumen: PDF/DOCX terlindungi |
| Ambang verifikasi | **BER 0% + hash cocok = VERIFIED**; pola berubah/hash tidak cocok = TAMPERED |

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
| **Perlindungan dokumen** | Watermark logo tak terlihat (pola transparan) pada PDF & DOCX + payload pola di metadata |
| **Penanda teks DOCX** | Zero-width characters (`U+2060`/`U+034F`) dengan frame ber-SYNC, CRC16, dan voting mayoritas |
| **Verifikasi dokumen** | Dua indikator terpisah: BER pola watermark + SHA-256 berkas terhadap registry (`VERIFIED`/`TAMPERED`/`UNREGISTERED`) |
| **Pelacakan kebocoran** | Tempel teks atau unggah DOCX untuk membaca `docId`, penerima, dan waktu terbit dari penanda zero-width |
| **Registry JSON** | Satu record per `docId` di `storage/app/document-registry/`, tanpa database |
| **Tanpa database** | Sesi, cache, artefak berbasis berkas; artefak sesi dibersihkan otomatis setelah 24 jam |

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

Rute studio dokumen (tautan **Dokumen** tersedia di landing page dan header studio):

| Metode | URI | Nama rute | Handler | Keterangan |
| :--- | :--- | :--- | :--- | :--- |
| GET | `/dokumen` | `dokumen.lindungi` | `DocumentController@index` | Formulir lindungi PDF/DOCX + hasil sesi |
| POST | `/dokumen/lindungi` | `dokumen.lindungi.store` | `DocumentController@store` | Sisipkan watermark, terbitkan registry, simpan artefak |
| GET | `/dokumen/verifikasi` | `dokumen.verifikasi` | `DocumentVerifyController@index` | Formulir & hasil verifikasi dokumen |
| POST | `/dokumen/verifikasi` | `dokumen.verifikasi.store` | `DocumentVerifyController@store` | Hitung BER, tamper map, cocokkan hash registry |
| GET | `/dokumen/lacak` | `dokumen.lacak` | `DocumentLeakTraceController@index` | Formulir pelacakan kebocoran |
| POST | `/dokumen/lacak` | `dokumen.lacak.store` | `DocumentLeakTraceController@store` | Ekstrak zero-width dari teks/DOCX lalu cocokkan registry |
| GET | `/dokumen/berkas/{artifact}` | `dokumen.file` | `DocumentFileController@show` | Tampilkan artefak sesi dokumen |
| GET | `/dokumen/berkas/{artifact}/unduh` | `dokumen.file.download` | `DocumentFileController@download` | Unduh dokumen terlindungi/artefak |
| POST | `/dokumen/reset` | `dokumen.reset` | `DocumentController@reset` | Kosongkan ruang kerja dokumen sesi |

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

## Perlindungan Dokumen (PDF & DOCX)

Fitur dokumen memakai logo yang **sama** dengan fitur citra. Pola logo dibentuk dengan
`Watermark::pattern()` (Otsu + tiling), dirender menjadi PNG RGBA dengan **alpha 0**, lalu
disimpan di dalam berkas bersama payload (`docId`, dimensi pola, hash pola, sidik jari logo,
waktu terbit, pemilik, penerima). Payload ini menjadi referensi verifikasi dan mapping penerima.

| Lapis | Media | Ikut saat teks disalin | Fungsi |
| :--- | :--- | :--- | :--- |
| Pola logo transparan | Gambar di halaman/header (alpha 0) | ❌ | Watermark tak terlihat, BER, tamper map |
| Zero-width text (DOCX) | Karakter tak terlihat di antara kata | ✅ | Pelacakan kebocoran (`docId` + penerima) |
| Registry JSON | Server | — | Otoritas hash & pemetaan penerima |

### Alur pengguna

1. **Lindungi** (`/dokumen`) — unggah PDF/DOCX + logo sampel/unggahan + data pemilik/penerima.
   Pola logo dibentuk sekali per dokumen, lalu:
   - **DOCX**: PNG pola masuk ke `word/media/verimark-pattern-{docId}.png` dan header default
     sebagai anchor `behindDoc="1"` dengan `<a:alphaModFix amt="0"/>`; `docProps/custom.xml`
     menyimpan `verimarkDocId`, pemilik, penerima, waktu terbit, dan dimensi pola; karakter
     zero-width disisipkan di teks `word/document.xml`.
   - **PDF**: setiap halaman diimpor ulang dengan FPDI, ditimpa gambar pola transparan, lalu
     payload & metadata ditulis ke XMP dan pola dilampirkan sebagai embedded file.
   - Hash `SHA-256` berkas final disimpan di registry, lalu dokumen terlindungi dapat diunduh.
2. **Verifikasi** (`/dokumen/verifikasi`) — pakai dokumen dari sesi atau unggah ulang beserta
   logo yang sama. Payload diekstrak, pola dibentuk ulang dari logo, lalu dihitung **BER** dan
   peta kerusakan (tamper map). Hash berkas dibandingkan dengan registry. UI menampilkan dua
   indikator terpisah: kondisi pola watermark dan integritas berkas.
3. **Lacak** (`/dokumen/lacak`) — tempel teks hasil salinan atau unggah DOCX. Karakter
   zero-width diekstrak, frame `[SYNC 16][VER 4][LEN 8][PAYLOAD n][CRC16]` didekode dengan
   voting mayoritas, lalu `docId` dicocokkan dengan registry untuk menampilkan penerima dan
   waktu terbit.

### Status verifikasi

| Kondisi | Status |
| :--- | :--- |
| Pola logo utuh (BER 0%) + hash cocok | `VERIFIED` |
| Pola berubah atau hash tidak cocok | `TAMPERED` |
| Payload/pola tidak ditemukan | `UNREGISTERED` |

Payload zero-width memuat `docId` (8 B, base32), `recipientHash` (6 B), `issuedAt` (4 B, menit
Unix), dan `logoFingerprint` (4 B dari SHA-256 logo). Satu bit dipetakan ke satu karakter:
`U+2060` (word joiner) = 0 dan `U+034F` (combining grapheme joiner) = 1. Keduanya nol lebar dan
tidak tampil sebagai glyph di Microsoft Word; Word membuang `U+200B`/`U+200C` saat teks
disalin, sedangkan `U+2063` tampil sebagai glyph kotak. Decoder tetap membaca pembawa lama
`U+200B`/`U+200C` dan `U+2063` untuk dokumen yang sudah terbit.

Frame diulang rapat di sepanjang teks (minimal ± 10 bit per kata, dibatasi 120.000 bit per
dokumen) sehingga potongan beberapa paragraf — sekitar 44 kata atau lebih — tetap memuat satu
frame utuh di posisi mana pun. Untuk potongan yang lebih pendek, gunakan opsi **Unggah DOCX**.

### Batasan format

- **PDF**: maksimal 200 halaman / 25 MB. PDF terenkripsi dan xref terkompresi ditolak dengan
  pesan jelas. Karena halaman diimpor ulang oleh FPDI, form, annotation, link, dan tagged PDF
  tidak dipertahankan. Zero-width untuk PDF belum tersedia (fase lanjutan).
- **DOCX**: paket ZIP dibatasi (5000 entry, 50 MB per-entry, 200 MB total uncompressed) untuk
  mencegah zip-bomb; hanya entry yang dikenal dibaca dan tidak pernah diekstrak ke disk. XML
  diparse dengan `DOMDocument` + `LIBXML_NONET`.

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
│   │   ├── Http/Controllers/         # Landing, Embed, Attack, Verify, File, Studio, Document*
│   │   └── Services/
│   │       ├── StudioWorkspace.php   # artefak citra + state.json per sesi
│   │       ├── Image/                # Raster, Otsu, Watermark, Attacks, Verifier, Metrics
│   │       └── Document/             # watermark PDF & DOCX
│   │           ├── DocumentType.php      # enum Pdf|Docx + deteksi magic/mime
│   │           ├── DocumentValidator.php # ukuran, tipe, batas ZIP (anti zip-bomb)
│   │           ├── DocumentWorkspace.php # artefak dokumen per sesi
│   │           ├── DocumentProtector.php # orkestrator penyisipan
│   │           ├── DocumentVerifier.php  # BER, tamper map, hash registry
│   │           ├── DocumentRegistry.php  # record JSON per docId
│   │           ├── PatternPayload.php    # encode/decode payload pola
│   │           ├── PatternImage.php      # pola → PNG transparan alpha 0
│   │           ├── Docx/DocxWatermarker.php  # header transparan + custom props
│   │           ├── Pdf/PdfWatermarker.php    # FPDI + TCPDF + XMP + embedded file
│   │           └── ZeroWidth/               # codec, payload, penyisip teks
│   ├── config/{watermark,document}.php
│   ├── resources/views/              # landing, layout, studio, dokumen (lindungi/verifikasi/lacak)
│   ├── public/{css,js,assets}/       # landing.css, studio.css, landing.js, studio.js
│   ├── routes/web.php
│   └── tests/{Unit,Feature}/         # tes citra + dokumen
├── file-uji/                         # bahan uji: foto truk + logo
├── docs/                             # arsip laporan & screenshot versi Python
├── PRD.md · DESIGN.md                # produk & desain
├── IMPLEMENTATION_PLAN_DOKUMEN.md    # rencana & arsitektur fitur dokumen
├── IMPLEMENTATION_PLAN.md            # rencana versi Python (arsip)
└── IMPLEMENTATION_PLAN_LARAVEL.md    # catatan migrasi + benchmark citra
```

## Menjalankan

Butuh **PHP 8.4+** dengan ekstensi **GD** (dukungan PNG/JPEG/WebP/BMP), **ZipArchive**,
**DOM**, serta **Composer**. Dependensi dokumen (`tecnickcom/tcpdf` dan `setasign/fpdi`)
terpasang otomatis lewat `composer install`.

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

Nilai dokumen diatur di [`web/config/document.php`](web/config/document.php), juga dapat
ditimpa lewat `.env`:

| Variabel | Default | Fungsi |
| :--- | :--- | :--- |
| `DOCUMENT_MAX_BYTES` | `26214400` (25 MB) | Batas ukuran unggahan PDF/DOCX |
| `DOCUMENT_MAX_PAGES` | `200` | Batas jumlah halaman PDF |
| `DOCUMENT_PATTERN_EDGE` | `800` | Sisi terpanjang pola logo yang dirender |

Nilai tetap di config dokumen:

| Kunci | Nilai | Fungsi |
| :--- | :--- | :--- |
| `max_zip_entries` | 5000 | Batas jumlah entry ZIP DOCX |
| `max_zip_entry_bytes` | 50 MB | Batas ukuran satu entry setelah dekompresi |
| `max_zip_uncompressed_bytes` | 200 MB | Batas total ukuran tidak terkompresi |
| `sample_logo` | `public/assets/sample-logo.png` | Logo bawaan |
| `workspace_ttl_hours` | 24 | Umur ruang kerja dokumen sebelum dibersihkan |
| `workspace_path` | `storage/app/document-workspace` | Lokasi artefak sesi dokumen |
| `registry_path` | `storage/app/document-registry` | Lokasi record registry permanen |

## Penyimpanan Artefak

### Citra

Semua hasil citra disimpan di `storage/app/workspace/{kunci-sesi}/`:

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

### Dokumen

Artefak sesi dokumen disimpan terpisah di `storage/app/document-workspace/{kunci-sesi}/`:

| Berkas | Isi |
| :--- | :--- |
| `source.{pdf\|docx}` | Dokumen asli yang diunggah |
| `protected.{pdf\|docx}` | Dokumen terlindungi siap diunduh |
| `pattern.png` | Visualisasi pola watermark |
| `logo.{png\|jpg\|jpeg\|webp\|bmp}` | Logo watermark yang dipakai sesi |
| `tamper.png` | Tamper map bila pola watermark rusak |
| `state.json` | Metadata dokumen, hasil verifikasi, dan hasil pelacakan |

Record registry bersifat **permanen** di `storage/app/document-registry/{docId}.json` (tidak
ikut dibersihkan TTL sesi). `docId` berformat `VM-` + 8 karakter base32 dan disanitasi
`[A-Za-z0-9]` sebelum dipakai sebagai nama berkas:

```json
{
  "docId": "VM-7F3K9Q2M",
  "issuedAt": "2026-12-15T10:00:00+07:00",
  "type": "docx",
  "owner": "PT Contoh Nusantara",
  "recipient": "Budi Santoso",
  "original": { "name": "kontrak.docx", "bytes": 1382, "sha256": "…" },
  "protected": { "bytes": 9618, "sha256": "…" },
  "pattern": { "width": 566, "height": 800, "sha256": "…", "logo": "…" },
  "zeroWidth": { "requested": true, "embedded": true }
}
```

`DocumentWorkspace` hanya melayani artefak daftar putih milik sesi pemanggil, dan
`DocumentFileController` memeriksa kepemilikan sesi sebelum menyajikan berkas.

## Pengujian

```bash
cd web
php artisan test --compact          # 143 tes, 546 asersi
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

Cakupan tes dokumen (`web/tests/Unit/Document/` dan `web/tests/Feature/Document*Test.php`):

| Berkas | Yang diuji |
| :--- | :--- |
| `DocumentTypeTest` | Deteksi PDF/DOCX dari magic bytes; ZIP non-DOCX ditolak |
| `PatternPayloadTest` · `PatternImageTest` | Encode/decode payload, validasi field, dimensi pola, PNG alpha 0, sidik jari logo |
| `ZeroWidthCodecTest` · `ZeroWidthPayloadTest` · `ZeroWidthWatermarkerTest` | Frame, CRC16, resync, voting mayoritas, ukuran payload, penyisipan idempoten & ekstraksi |
| `DocumentValidatorTest` | Ukuran, tipe, dan batas ZIP anti zip-bomb (entry, per-entry, total) |
| `DocxWatermarkerTest` | Header transparan, custom properties, XML paket valid, header dipakai ulang, tanpa duplikasi lapisan |
| `PdfWatermarkerTest` | Jumlah halaman tetap, XMP + embedded file, batas halaman, PDF terenkripsi ditolak |
| `DocumentProtectorTest` | Record registry, hash asli/final, `docId` unik per dokumen |
| `DocumentVerifierTest` | `VERIFIED`/`TAMPERED`/`UNREGISTERED`, BER & tamper map, edit 1 karakter, hapus payload/pola |
| `DocumentRegistryTest` · `DocumentWorkspaceTest` | Record JSON, sanitasi `docId`, isolasi & TTL ruang kerja |
| `DocumentFlowTest` | Alur UI lindungi/verifikasi/lacak, unduh berkas, reset, tamper map tersimpan |

Seluruh tes citra lama tetap lulus sebagai regresi.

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

### Dokumen

Diukur pada mesin pengembangan yang sama (PHP 8.4.26, GD 2.1.0, OPcache aktif lewat
`php -d opcache.enable_cli=1`) dengan logo sampel bawaan dan `pattern_edge = 800` (pola A4
566 × 800 px). DOCX berisi 50 paragraf (1.150 kata); PDF berisi 2 halaman A4:

| Skenario | Ukuran | Waktu | Hasil |
| :--- | :--- | :--- | :--- |
| Lindungi DOCX | 1,3 KB → 9,2 KB | ± 0,31 s | Pola 566 × 800 + zero-width tertanam |
| Verifikasi DOCX | 9,2 KB | ± 0,22 s | `VERIFIED`, BER 0% |
| Lacak DOCX (zero-width) | 9,2 KB | ± 0,03 s | `docId` ditemukan dari teks/DOCX |
| Lindungi PDF | 7,5 KB → 19,9 KB | ± 1,2 s | 2 halaman tetap, XMP + embedded file |
| Verifikasi PDF | 19,9 KB | ± 0,10 s | `VERIFIED`, BER 0% |
| Puncak memori | semua skenario | 24 MB | — |

Pemrosesan PDF lebih lama karena FPDI/TCPDF mengimpor dan menulis ulang setiap halaman. Sama
seperti fitur citra, angka di atas membutuhkan OPcache aktif; tanpa itu waktu dapat beberapa
kali lipat.

## Batasan & Catatan

**Citra**

- **PNG wajib** untuk keluaran. Menyimpan ulang ke JPEG merusak watermark dan memang akan
  terdeteksi sebagai manipulasi.
- **Tanpa toleransi**: ambang BER 0% berarti satu bit LSB yang berubah sudah cukup untuk
  menyatakan citra tidak utuh.
- **Logo adalah kunci pola**: verifikasi mandiri memerlukan logo yang sama dengan saat
  penyisipan.
- **Citra impor tidak diskalakan** agar bit LSB utuh; batasnya berupa penolakan, bukan
  pengecilan.

**Dokumen**

- **Edit teks tidak merusak lapisan logo**; deteksi perubahan konten bergantung pada hash
  registry. Hash bersifat *strict*: menyimpan ulang dokumen mengubah byte dan dianggap
  `TAMPERED`.
- **Lapisan transparan dapat dihapus** oleh tool optimasi; verifikasi gagal tertutup. Logo yang
  berbeda dari saat penerbitan juga membuat pola dianggap rusak.
- **Zero-width dapat dibuang sebagian aplikasi**; pelacakan bersifat pasif, dan PDF belum
  membawa penanda teks zero-width. Pembawa `U+2060`/`U+034F` tidak tampil dan bertahan saat
  disalin dari Microsoft Word. Dokumen lama dengan `U+200B`/`U+200C` kehilangan penanda saat
  teksnya disalin dari Word, dan dokumen dengan `U+2063` menampilkan glyph kotak; lindungi ulang
  dokumen lama atau lacak lewat unggah DOCX.
- **PDF di-render ulang** oleh FPDI sehingga form, annotation, link, dan tagged PDF hilang; PDF
  terenkripsi dan xref terkompresi ditolak. Batas: 200 halaman / 25 MB.
- **Verifikasi memerlukan server** (registry JSON) karena tidak ada pembuktian offline.

**Umum**

- **Bukan API publik**: antarmuka berupa halaman web; belum ada endpoint JSON.
- **Pemrosesan lokal**: tidak ada layanan pihak ketiga; berkas hanya berada di server aplikasi,
  artefak sesi dibersihkan setelah 24 jam, sedangkan record registry dokumen bersifat permanen.

## Riwayat Implementasi

Versi awal dibangun dengan Python, NumPy, Pillow, OpenCV, dan Streamlit. Implementasi tersebut
sudah dipensiunkan setelah migrasi ke Laravel selesai; rincian keputusan dan benchmark-nya ada
di [`IMPLEMENTATION_PLAN_LARAVEL.md`](IMPLEMENTATION_PLAN_LARAVEL.md), sedangkan laporan
pengujian versi lama tetap diarsipkan di [`docs/hasil_pengujian.md`](docs/hasil_pengujian.md)
beserta [`docs/screenshots/`](docs/screenshots).

Setelah fitur citra, ditambahkan **perlindungan dokumen PDF & DOCX** secara bertahap (fondasi,
pola & registry, DOCX, PDF, verifikasi, UI, lalu penutup berupa tes, Pint, tolok ukur, dan
dokumentasi). Rincian arsitektur dan keputusan ada di
[`IMPLEMENTATION_PLAN_DOKUMEN.md`](IMPLEMENTATION_PLAN_DOKUMEN.md).

## Dokumen

| Berkas | Isi |
| :--- | :--- |
| [`PRD.md`](PRD.md) | Kebutuhan produk, metrik, dan kriteria keberhasilan |
| [`DESIGN.md`](DESIGN.md) | Arah visual, tipografi, komponen, dan tata letak |
| [`IMPLEMENTATION_PLAN_LARAVEL.md`](IMPLEMENTATION_PLAN_LARAVEL.md) | Rencana migrasi citra, kontrak kelas, rute, benchmark |
| [`IMPLEMENTATION_PLAN_DOKUMEN.md`](IMPLEMENTATION_PLAN_DOKUMEN.md) | Rencana, arsitektur, dan batasan fitur dokumen PDF/DOCX |
| [`IMPLEMENTATION_PLAN.md`](IMPLEMENTATION_PLAN.md) | Rencana implementasi versi Python (arsip) |
| [`docs/hasil_pengujian.md`](docs/hasil_pengujian.md) | Laporan pengujian versi Python (arsip) |
