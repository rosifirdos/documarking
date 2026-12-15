# Rencana Implementasi — Watermarking Dokumen (PDF & DOCX)

Dokumen ini merinci penambahan fitur perlindungan dokumen pada VeriMark: watermark
**tak terlihat** berbasis **logo yang sama** dengan fitur citra, verifikasi keaslian, dan
pelacakan kebocoran melalui penanda teks *zero-width*.

> Dokumen terkait: [`README.md`](README.md) · [`PRD.md`](PRD.md) · [`DESIGN.md`](DESIGN.md)

## 1. Keputusan yang dikunci

| Aspek | Keputusan |
| :--- | :--- |
| Format | PDF + DOCX |
| Watermark | Tak terlihat; logo sampel/unggahan yang sama dengan fitur citra |
| Pola | `Watermark::pattern()` (Otsu + tiling) dirender sebagai PNG transparan |
| Pembawa di berkas | Lapisan gambar alpha 0 + payload pola + metadata `docId` |
| Pembeda per penerima | `docId` unik + registry |
| Pelacakan salin-tempel | Zero-width characters — **DOCX** (PDF menyusul) |
| Keaslian | Watermark layer (BER) + `SHA-256` berkas final di registry JSON |
| Registry | File JSON per `docId` (tanpa database) |
| Dependensi | `tecnickcom/tcpdf` + `setasign/fpdi` ^2.6 |

## 2. Model perlindungan

| Lapis | Media | Ikut saat teks disalin | Fungsi |
| :--- | :--- | :--- | :--- |
| Pola logo transparan | Gambar di halaman/header (alpha 0) | ❌ | Watermark tak terlihat, BER, tamper map |
| Zero-width text (DOCX) | Karakter tak terlihat di antara kata | ✅ | Pelacakan kebocoran (docId + penerima) |
| Registry JSON | Server | — | Otoritas hash & pemetaan penerima |

Dokumen tetap bisa dibuka, diedit, dan teksnya disalin. Setelah diedit, hash berubah dan
verifikasi menyatakan `TAMPERED` — sifat *fragile* yang disengaja.

### Status verifikasi

| Kondisi | Status |
| :--- | :--- |
| Pola logo utuh (BER 0%) + hash cocok | `VERIFIED` |
| Pola berubah atau hash tidak cocok | `TAMPERED` |
| Payload/pola tidak ditemukan | `UNREGISTERED` |

UI menampilkan dua indikator terpisah: kondisi watermark dan kondisi integritas berkas.

## 3. Alur pengguna

```
[LINDUNGI]  Unggah PDF/DOCX + logo + data pemilik/penerima
              → pola logo → PNG transparan (alpha 0)
              → DOCX: sisip ke header + zero-width pada teks
              → PDF: sisip lapisan + XMP/embedded payload
              → hash SHA-256 berkas final → registry
              → unduh dokumen terlindungi

[VERIFIKASI] Unggah dokumen + logo (atau dari sesi)
              → ekstrak payload pola → bentuk ulang pola dari logo
              → BER + tamper map
              → bandingkan hash dengan registry
              → VERIFIED / TAMPERED / UNREGISTERED

[LACAK]     Tempel teks atau unggah DOCX
              → ekstrak karakter zero-width → decode frame
              → tampilkan docId, penerima, waktu terbit
```

## 4. Arsitektur

```
web/app/Services/Document/
├── DocumentType.php              # enum Pdf|Docx + deteksi magic/mime
├── DocumentValidator.php         # ukuran, tipe, batas zip (anti zip-bomb)
├── DocumentWorkspace.php         # artefak per sesi (terpisah dari citra)
├── DocumentProtector.php         # orkestrator penyisipan
├── DocumentVerifier.php          # BER + hash registry
├── DocumentRegistry.php          # record JSON per docId
├── PatternPayload.php            # encode/decode payload pola + metadata
├── WatermarkSpec.php             # nilai input pengguna
├── ZeroWidth/
│   ├── Codec.php                 # SYNC, CRC16, voting mayoritas
│   └── Payload.php               # docId, recipientHash, issuedAt, logoFingerprint
├── Docx/
│   ├── DocxWatermarker.php       # header transparan + custom properties
│   └── ZeroWidthWatermarker.php  # sisip karakter ZW ke document.xml
└── Pdf/
    └── PdfWatermarker.php        # FPDI + TCPDF + alpha 0 + XMP

web/app/Http/Controllers/
├── DocumentController.php
├── DocumentVerifyController.php
├── DocumentLeakTraceController.php
└── DocumentFileController.php

web/config/document.php
web/resources/views/dokumen/{lindungi,verifikasi,lacak}.blade.php
web/tests/{Unit,Feature}/Document*Test.php
```

`StudioWorkspace`, `Watermark`, `Verifier`, dan `Metrics` (fitur citra) **dipakai ulang tanpa
diubah**, sehingga seluruh tes citra tetap hijau.

## 5. Detail per format

### PDF

1. Pola logo dibuat sekali per dokumen: `Watermark::pattern($logo, w, h)` dengan resolusi
   `config('document.pattern_edge')`.
2. Pola dirender menjadi PNG RGBA dengan **alpha 0** (`Watermark::renderPattern()` + alpha).
3. Setiap halaman diimpor dengan FPDI, lalu gambar digambar menutupi halaman memakai
   `setAlpha(0)`; opsional dibungkus `startLayer('VeriMark', print, view=false)`.
4. Payload pola + metadata ditulis ke XMP (`setExtraXMP`) dan/atau embedded file
   (`EmbedFileFromString`).
5. Batas: maksimal 200 halaman / 25 MB. PDF terenkripsi dan xref terkompresi ditolak dengan
   pesan jelas. Form, annotation, link, dan tagged PDF tidak dipertahankan.

### DOCX

1. Pola logo yang sama dirender sebagai PNG transparan (`word/media/verimark-pattern.png`).
2. Gambar dimasukkan ke header default sebagai anchor `behindDoc="1"` dengan
   `<a:alphaModFix amt="0"/>`, ukuran mengikuti `w:pgSz`.
3. Header dibuat otomatis bila belum ada (relasi + `[Content_Types].xml`).
4. `docProps/custom.xml` menyimpan `verimarkDocId`, pemilik, penerima, `issuedAt`, dimensi pola.
5. Teks: karakter zero-width disisipkan setelah setiap kata pada `word/document.xml`.
6. Keamanan ZIP: batas entry (5000), ukuran per-entry (50 MB), total uncompressed (200 MB);
   hanya entry yang dikenal dibaca, tidak pernah diekstrak ke disk.
7. XML dibaca dengan `DOMDocument` + `LIBXML_NONET`, input pengguna di-escape.

## 6. Penanda teks zero-width (DOCX)

- Satu karakter ZW per batas kata: `U+200B` = bit 0, `U+200C` = bit 1.
- Frame diulang sepanjang teks agar potongan mana pun bisa didekode:

```
[SYNC 16][VER 4][LEN 8][PAYLOAD n][CRC16]
```

- Payload (± 22 byte):

| Field | Ukuran | Isi |
| :--- | :--- | :--- |
| `docId` | 8 B | ID dokumen (base32) |
| `recipientHash` | 6 B | Hash penerima (nama lengkap di registry) |
| `issuedAt` | 4 B | Unix time (menit) |
| `logoFingerprint` | 4 B | 4 byte pertama SHA-256 pola logo |

- Dekode: ambil karakter ZW → cari SYNC → baca frame → CRC → voting mayoritas → `docId`.
- Kapasitas: ± 220 bit per frame; dokumen 1.000 kata ≈ 4 frame.

## 7. Registry

`storage/app/document-registry/{docId}.json`:

```json
{
  "docId": "VM-5F2K9Q2M",
  "file": { "name": "kontrak.pdf", "bytes": 384211, "mime": "application/pdf" },
  "owner": "PT Contoh Nusantara",
  "recipient": "Budi Santoso",
  "issuedAt": "2026-12-15T10:00:00+07:00",
  "sourceHash": "sha256 berkas asli",
  "protectedHash": "sha256 berkas final",
  "layers": { "logo": true, "zeroWidth": true },
  "session": "fingerprint sesi penerbit"
}
```

`docId` disanitasi `[A-Za-z0-9]` sebelum dipakai sebagai nama berkas.

## 8. Rute

| Metode | URI | Nama |
| :--- | :--- | :--- |
| GET | `/dokumen` | `dokumen.lindungi` |
| POST | `/dokumen/lindungi` | `dokumen.lindungi.store` |
| GET | `/dokumen/verifikasi` | `dokumen.verifikasi` |
| POST | `/dokumen/verifikasi` | `dokumen.verifikasi.store` |
| GET/POST | `/dokumen/lacak` | `dokumen.lacak(.store)` |
| GET | `/dokumen/berkas/{artifact}` | `dokumen.file` |
| GET | `/dokumen/berkas/{artifact}/unduh` | `dokumen.file.download` |
| POST | `/dokumen/reset` | `dokumen.reset` |

UI memakai `layouts/studio.blade.php` dan CSS yang sudah ada, dengan tautan **Dokumen** pada
landing page dan header studio.

## 9. Fase implementasi

| Fase | Isi | Kriteria selesai | Estimasi |
| :--- | :--- | :--- | :--- |
| **0. Fondasi** | `config/document.php`, `DocumentType`, `DocumentValidator`, `DocumentWorkspace` | Tipe terdeteksi dari isi berkas; ukuran & zip-bomb ditolak; artefak sesi tersimpan | 1 hari |
| **1. Pola & registry** | `PatternPayload`, PNG transparan, `DocumentRegistry` | Payload encode/decode, record tersimpan & terbaca | 1 hari |
| **2. DOCX** | Header transparan + media PNG + custom props + zero-width | DOCX valid, watermark & penanda teks terpasang | 3–4 hari |
| **3. PDF** | FPDI + lapisan alpha 0/OCG + XMP + embedded file | Jumlah halaman sama, payload terbaca | 2–3 hari |
| **4. Verifikasi** | `DocumentVerifier`, BER + tamper map, hash registry | Asli `VERIFIED`, 1 byte diubah `TAMPERED` | 2 hari |
| **5. UI** | Form logo, halaman lindungi/verifikasi/lacak, navigasi | Alur lengkap & responsif | 1–2 hari |
| **6. Penutup** | Tes, Pint, benchmark, README | Semua tes lulus | 1 hari |

Total inti: **± 11–14 hari kerja**. PDF zero-width menjadi fase lanjutan terpisah
(best-effort, +1,5 hari).

## 10. Pengujian

- **Unit:** deteksi tipe dari magic bytes, ZIP non-DOCX ditolak, encode/decode ZW, CRC, resync.
- **Feature:** DOCX tetap terbuka & XML valid; PDF jumlah halaman tetap; verifikasi asli vs
  termanipulasi; hapus payload → `UNREGISTERED`; batas ukuran/zip-bomb.
- **Regresi:** seluruh tes fitur citra lama tetap lulus.

## 11. Batasan

1. Mengedit teks tidak merusak lapisan logo; deteksi konten bergantung pada hash registry.
2. Hash bersifat strict: menyimpan ulang dokumen mengubah byte dan dianggap `TAMPERED`.
3. Lapisan transparan dapat dihapus oleh tool optimasi; verifikasi gagal tertutup.
4. Zero-width dapat dibuang sebagian aplikasi; pelacakan bersifat pasif.
5. PDF di-render ulang oleh FPDI sehingga form/annotation/link hilang.
6. Verifikasi memerlukan server (registry); tidak ada pembuktian offline.
