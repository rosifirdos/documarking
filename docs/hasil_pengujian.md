# Hasil Pengujian VeriMark (Fase 6)

> Dokumen ini **dihasilkan otomatis** oleh `python scripts/generate_report.py`
> dari eksekusi nyata `core.embedder`, `core.detector`, `core.attacks`, dan
> `core.metrics`. Jangan mengedit angka secara manual — jalankan ulang skrip
> bila implementasi berubah. Assertion yang sama juga tersedia sebagai
> `pytest tests/test_attack_matrix.py`.

✅ **Seluruh kriteria lulus.**

## 1. Lingkungan Pengujian

| Komponen | Nilai |
| :--- | :--- |
| Waktu eksekusi | 2026-12-15 16:24:37 |
| Python | 3.10.0 |
| NumPy | 2.2.6 |
| OpenCV | 5.1.0 |
| Pillow | 12.3.0 |
| Platform | Windows-10-10.0.26300-SP0 |

## 2. Setup Pengujian

| Aspek | Nilai |
| :--- | :--- |
| Citra uji | 4 citra sintetis deterministik (512×512 dan 1024×1024) |
| Watermark | `assets/sample_logo.png` → `prepare_watermark` (Otsu + tiling) |
| Kanal disisipi | LSB kanal **R** (1 bit/piksel) |
| Serangan lokal | `box = (w/8, h/8, w/2, h/3)`, isi solid / teks `FORGED` |
| Brightness default | `alpha=1.5`, `beta=25.0` |
| PSNR | `10·log10(255² / MSE)`, identik → ∞ |
| BER | `jumlah bit XOR / total piksel × 100%` |
| Waktu | `time.perf_counter` — embed+verify (Uji 1), serangan+verifikasi (Uji 2–4) |

**Citra uji:**

| Nama | Ukuran | Karakteristik |
| :--- | :--- | :--- |
| `foto_gradasi_512` | 512×512 | Gradasi dua arah + blok warna + noise halus |
| `foto_tekstur_512` | 512×512 | Tekstur multi-skala (kasus terburuk untuk PSNR) |
| `dokumen_pindai_1024` | 1024×1024 | Scan dokumen: kertas terang, baris teks, stempel |
| `foto_tekstur_1024` | 1024×1024 | Tekstur multi-skala resolusi tinggi |

## 3. Matriks Uji (PRD Bab 8)

### Uji 1 — Tanpa Serangan (kualitas & integritas)

| Citra | Ukuran | PSNR (dB) | BER (%) | Status |
| :--- | :--- | ---: | ---: | :--- |
| `foto_gradasi_512` | 512×512 | 55.91 | 0.00 | VERIFIED |
| `foto_tekstur_512` | 512×512 | 55.89 | 0.00 | VERIFIED |
| `dokumen_pindai_1024` | 1024×1024 | 56.26 | 0.00 | VERIFIED |
| `foto_tekstur_1024` | 1024×1024 | 55.92 | 0.00 | VERIFIED |

PSNR berkisar **55.89–56.26 dB** (target NFR-1 > 40 dB)
dan watermark terekstraksi **utuh 100%** (BER 0%) pada semua citra.

### Uji 2 — Deletion Attack

| Citra | Ukuran | Status | BER global (%) | BER lokal (%) | BER luar (%) | Waktu (ms) |
| :--- | :--- | :--- | ---: | ---: | ---: | ---: |
| `foto_gradasi_512` | 512×512 | TAMPERED | 2.35 | 14.13 | 0.00 | 1.7 |
| `foto_tekstur_512` | 512×512 | TAMPERED | 2.35 | 14.13 | 0.00 | 1.6 |
| `dokumen_pindai_1024` | 1024×1024 | TAMPERED | 2.35 | 14.11 | 0.00 | 6.3 |
| `foto_tekstur_1024` | 1024×1024 | TAMPERED | 2.35 | 14.11 | 0.00 | 12.7 |

Tampak **BER luar = 0.00%** di semua citra: kerusakan watermark terkurung
tepat di area yang dihapus, sehingga tamper localization presisi.

### Uji 3 — Insertion Attack

| Citra | Ukuran | Status | BER global (%) | BER lokal (%) | BER luar (%) | Waktu (ms) |
| :--- | :--- | :--- | ---: | ---: | ---: | ---: |
| `foto_gradasi_512` | 512×512 | TAMPERED | 2.48 | 14.92 | 0.00 | 6.4 |
| `foto_tekstur_512` | 512×512 | TAMPERED | 2.48 | 14.92 | 0.00 | 1.6 |
| `dokumen_pindai_1024` | 1024×1024 | TAMPERED | 2.41 | 14.49 | 0.00 | 9.2 |
| `foto_tekstur_1024` | 1024×1024 | TAMPERED | 2.41 | 14.49 | 0.00 | 12.5 |

Objek tempelan (`FORGED`) hanya merusak bit di area objek; piksel lain tetap
utuh (BER luar 0.00%).

### Uji 4 — Brightness/Contrast Attack

| Citra | Ukuran | Status | BER global (%) | Kuadran K1 (%) | K2 (%) | K3 (%) | K4 (%) |
| :--- | :--- | :--- | ---: | ---: | ---: | ---: | ---: |
| `foto_gradasi_512` | 512×512 | TAMPERED | 62.55 | 58.11 | 64.80 | 58.10 | 69.17 |
| `foto_tekstur_512` | 512×512 | TAMPERED | 64.52 | 63.71 | 64.60 | 64.29 | 65.47 |
| `dokumen_pindai_1024` | 1024×1024 | TAMPERED | 72.68 | 73.63 | 78.65 | 65.08 | 73.38 |
| `foto_tekstur_1024` | 1024×1024 | TAMPERED | 64.42 | 64.73 | 64.24 | 64.38 | 64.32 |

Kerusakan **menyebar global**: BER tinggi dan keempat kuadran ikut rusak —
kebalikan dari serangan deletion/insertion yang terlokalisasi.

## 4. Ringkasan Kriteria Kelulusan

| Uji | Kriteria | Hasil | Status |
| :--- | :--- | :--- | :--- |
| Uji 1 — Tanpa serangan | Status VERIFIED, BER 0%, watermark utuh; PSNR > 40 dB | 4/4 citra VERIFIED, BER 0%, PSNR 55.89–56.26 dB | ✅ Lulus |
| Uji 2 — Deletion | TAMPERED, XOR 0% di luar area, area serangan rusak ≥ 5% | 4/4 citra terlokalisasi, BER lokal 14.11–14.13% | ✅ Lulus |
| Uji 3 — Insertion | TAMPERED, XOR 0% di luar area, area serangan rusak ≥ 5% | 4/4 citra terlokalisasi, BER lokal 14.49–14.92% | ✅ Lulus |
| Uji 4 — Brightness/Contrast | TAMPERED, BER ≥ 40%, tiap kuadran ≥ 25% | BER global 62.55–72.68%, kuadran terendah 58.10% | ✅ Lulus |
| NFR-2 — Performa | Rata-rata embed+extract 1024² < 2 dtk (10 run) | 8.99 ms (embed 6.79 ms + extract 2.20 ms) | ✅ Lulus |

## 5. Benchmark Performa (NFR-2)

Benchmark `embed` dan `extract` pada **1024×1024×3**, 
**10 run** berurutan (watermark disiapkan di luar timing):

| Operasi | Rata-rata (ms) | Min (ms) | Maks (ms) |
| :--- | ---: | ---: | ---: |
| `embed` | 6.79 | 5.05 | 9.32 |
| `extract` | 2.20 | 1.26 | 4.67 |
| **Total embed + extract** | **8.99** | — | — |

Target NFR-2 adalah **< 2 detik**; hasil terukur ±
**0.009 detik**, yaitu ±
**223× lebih cepat**
dari target.

## 6. Bukti Visual (Tamper Map & Antarmuka)

### Deletion

![Tamper map deletion](screenshots/matrix_deletion_localized.png)

*Panel kiri → kanan: citra ber-watermark, hasil serangan, tamper map merah. Area merah menandai bit LSB yang berbeda dari referensi (BER tercantum di panel ketiga).*

### Insertion

![Tamper map insertion](screenshots/matrix_insertion_localized.png)

*Panel kiri → kanan: citra ber-watermark, hasil serangan, tamper map merah. Area merah menandai bit LSB yang berbeda dari referensi (BER tercantum di panel ketiga).*

### Brightness/Contrast

![Tamper map brightness](screenshots/matrix_brightness_global.png)

*Panel kiri → kanan: citra ber-watermark, hasil serangan, tamper map merah. Area merah menandai bit LSB yang berbeda dari referensi (BER tercantum di panel ketiga).*

### Demo antarmuka (Fase 4)

![Demo tamper overlay](screenshots/tamper_overlay_demo.png)

*Tangkapan tamper map dari demo Fase 4 — konsisten dengan bukti matriks di atas.*

### Tangkapan Antarmuka Aplikasi

#### Tab Embed — kualitas penyisipan

![Tab Embed — kualitas penyisipan](screenshots/ui_embed_psnr.png)

*Citra asli vs ber-watermark berdampingan, badge PSNR 55,91 dB, dan unduhan yang dipaksa `.png`.*

#### Tab Verify — citra utuh

![Tab Verify — citra utuh](screenshots/ui_verify_asli.png)

*Badge hijau ASLI (Verified), BER 0,000%, tamper map kosong — Uji 1 melalui antarmuka.*

#### Tab Verify — citra termanipulasi

![Tab Verify — citra termanipulasi](screenshots/ui_verify_termanipulasi.png)

*Badge merah TERMANIPULASI setelah deletion; tamper map menandai piksel yang berubah dari referensi.*

## 7. Reproduksi

```bash
# Matriks uji + benchmark sebagai assertion otomatis
pytest tests/test_attack_matrix.py -v

# Seluruh suite
pytest

# Regenerasi laporan ini + bukti visual
python scripts/generate_report.py
```

Angka pada dokumen ini dapat berubah sedikit antar mesin (terutama waktu
eksekusi), tetapi **status kelulusan kriteria harus tetap sama**.

## 8. Batasan Sistem (PRD Bab 9)

1. **Fragile by design** — mengubah 1 bit LSB kanal R sudah cukup untuk
   memicu status `TAMPERED`. Ini fitur, bukan bug: sistem membuktikan
   integritas, bukan ketahanan terhadap kompresi.
2. **Lossy compression merusak watermark** — menyimpan ulang ke `.jpg`/`.webp`
   atau mengunggah ke platform yang mengompresi otomatis akan memicu *false
   tampered*. Aplikasi karena itu mewajibkan unduhan **PNG** (NFR-3).
3. **Bukan Perlindungan Copyright** — watermark tidak bertahan terhadap
   *resize*, *crop*, atau kompresi berat; sistem tidak dirancang untuk
   atribusi kepemilikan.
4. **Referensi watermark harus sama** — verifikasi membutuhkan logo referensi
   yang identik dengan saat embed (aplikasi menyediakan opsi "Referensi sesi
   Embed"). Tanpa referensi, sistem hanya dapat menampilkan watermark hasil
   ekstraksi mentah.
5. **Tamper localization 1:1** — karena 1 bit per piksel pada satu kanal,
   resolusi lokalisasi sama dengan resolusi piksel citra, tetapi sistem tidak
   dapat membedakan *jenis* manipulasi.
6. **Watermark tidak terlihat, bukan terenkripsi** — pola LSB dapat
   diekstraksi siapa pun yang mengetahui metode ini; tidak ada kunci rahasia.

## 9. Catatan

- Waktu eksekusi diukur pada mesin yang sama dengan pengujian; variasi
  antar mesin wajar terjadi.
- Untuk demo kelas, gunakan citra 1024×1024 agar tamper map terlihat jelas
  dan tetap jauh di bawah batas 2 detik.
- Tangkapan antarmuka pada Bab 6 memakai citra demo 512×512 dan kotak
  serangan default UI, sehingga angka BER-nya berbeda dari tabel matriks
  (status ASLI/TERMANIPULASI tetap sama).
