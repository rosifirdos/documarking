# Implementation Plan — VeriMark
## Sistem Arsip Dokumen & Bukti Digital Berbasis Fragile Watermarking (LSB)

> Referensi: `PRD.md` (Draft v1.0). Target: aplikasi web Python + Streamlit, cipher inti = LSB spatial fragile watermarking dengan tamper localization.
>
> Dokumen ini memecah pekerjaan menjadi **7 fase** dengan batas antarmuka (contract) yang jelas, sehingga fase-fase yang bertanda **[MODULAR]** dapat dikerjakan **secara terpisah / paralel** oleh orang atau sesi kerja berbeda.

---

## 0. Ringkasan Eksekutif

| Aspek | Keputusan |
| :--- | :--- |
| Bahasa | Python 3.10+ |
| UI Framework | **Streamlit** (`st.tabs` untuk 3 tab: Embed / Simulate Attack / Verify) |
| Library inti | `numpy` (bitwise + array), `Pillow` (I/O, tiling), `opencv-python` (attack sim, overlay) |
| Struktur | Modular: `core/` (algoritma murni) dipisah dari `app/` (UI) dan `tests/` |
| Target performa | Embed + extract ≤ 2 detik untuk 1024×1024 (vectorized NumPy) |
| Target kualitas | PSNR > 40 dB antara citra asli vs ber-watermark |

Prinsip desain: **algoritma dipisah dari UI, dan setiap fase menghasilkan modul dengan kontrak I/O eksplisit** (fungsi murni, array NumPy RGB `uint8`). Inilah yang membuat fase bisa dikerjakan modular.

---

## 0.1 Peta Fase & Ketergantungan

```
Fase 0 — Setup & Skeleton          (prasyarat semua fase)
   │
   ├──> Fase 1 — Algoritma Inti (Tiling + Embed + Metrik)
   │        │
   │        ├──> Fase 2 — Detector & Verifikasi (bergantung kontrak Fase 1)
   │        │
   │        └──> Fase 3 — Simulator Serangan   [MODULAR] ← bisa paralel dengan Fase 2
   │
   ├──> Fase 4 — Visualisasi Tamper Map        [MODULAR] ← hanya butuh kontrak Fase 2
   │
   ├──> Fase 5 — Antarmuka Web (Streamlit)     [MODULAR] ← bisa dimulai sejak awal
   │             dengan stub/mock core (kontrak didefinisikan di Fase 0)
   │
   └──> Fase 6 — Matriks Uji & Dokumentasi     [MODULAR] ← bisa berjalan paralel
                 setelah Fase 1–3 siap; penulisan kerangka laporan sejak awal
```

**Legenda kemodulan:**

| Fase | Bisa Paralel? | Syarat mulai |
| :-- | :-- | :-- |
| 0 — Setup & Skeleton | — | Tidak ada (kerjakan pertama) |
| 1 — Algoritma Inti | Tidak (fondasi) | Fase 0 |
| 2 — Detector | Tidak | Fase 1 |
| 3 — Simulator Serangan | ✅ **MODULAR** | Fase 0 + kontrak tipe array (bagian Fase 0) |
| 4 — Visualisasi Tamper Map | ✅ **MODULAR** | Fase 0 + kontrak `verify()` (bisa dummy dulu) |
| 5 — Antarmuka Web | ✅ **MODULAR** | Fase 0 + kontrak fungsi core (bisa mock) |
| 6 — Matriks Uji & Dokumentasi | ✅ **MODULAR** | Fase 0 (kerangka) → finalisasi setelah Fase 1–3 |

---

## 1. Struktur Proyek (dibentuk di Fase 0)

```
documarking/
├── PRD.md
├── IMPLEMENTATION_PLAN.md
├── requirements.txt
├── README.md
├── app/
│   └── main.py              # Entry point Streamlit (tab Embed / Attack / Verify)
├── core/
│   ├── __init__.py
│   ├── embedder.py          # Tiling watermark + penyisipan LSB
│   ├── detector.py          # Ekstraksi LSB, perbandingan, verifikasi
│   ├── metrics.py           # PSNR, BER
│   ├── attacks.py           # 4 skenario manipulasi (OpenCV)
│   └── visualize.py         # Tamper map overlay
├── assets/
│   └── sample_logo.png      # Logo watermark bawaan untuk demo
├── tests/
│   ├── test_embed_extract.py
│   ├── test_metrics.py
│   ├── test_attacks.py
│   └── test_attack_matrix.py
└── docs/
    └── hasil_pengujian.md   # Tabel PSNR & BER untuk laporan akhir
```

**Dependensi (`requirements.txt`):**
```
numpy
Pillow
opencv-python
streamlit
pytest
```

---

## Fase 0 — Setup & Skeleton (Prasyarat, ±0.5 hari)

**Output:** struktur folder sesuai Bagian 1, `requirements.txt` terpasang, venv aktif, `assets/sample_logo.png` dibuat.

**Deliverable terpenting Fase ini — KONTRAK ANTAR FASE** (disepakati di `core/__init__.py` sebagai type hints/docstring, agar Fase 3, 4, 5 bisa mulai paralel):

```python
# Konvensi global semua modul core:
# - Citra: np.ndarray, dtype uint8, shape (H, W, 3), urutan RGB (bukan BGR)
# - Watermark biner: np.ndarray, dtype uint8, shape (H, W), nilai {0, 1}
# - Semua fungsi murni (tanpa I/O file, tanpa UI)

embed(image: NDArray, wm: NDArray) -> NDArray
extract(image: NDArray) -> NDArray                    # (H, W) {0,1}
prepare_watermark(logo: NDArray, target_shape) -> NDArray
verify(image: NDArray, wm_ref: NDArray) -> VerificationResult
    # VerificationResult = dataclass(status: str, ber: float,
    #   wm_extracted: NDArray, xor_map: NDArray)
apply_attack(image: NDArray, kind: str, **params) -> NDArray
render_tamper_overlay(image: NDArray, xor_map: NDArray) -> NDArray
psnr(a: NDArray, b: NDArray) -> float
ber(extracted: NDArray, reference: NDArray) -> float
```

✅ **Selesai Fase 0 jika:** `pytest` berjalan (suite kosong hijau), kontrak terdokumentasi.

---

## Fase 1 — Algoritma Inti: Tiling, Embed, Metrik *(fondasi — tidak paralel)*

**Menangani:** FR-01.2, FR-01.3, FR-02.2 (parsial), NFR-1, NFR-2 · *Milestone PRD: Minggu 1*

### 1a. Persiapan Watermark (FR-01.2)
`prepare_watermark(logo_img, target_shape)`:
1. **Binarisasi** — grayscale → threshold Otsu (`cv2.threshold(..., THRESH_OTSU)`) → `{0, 1}`.
2. **Resize** logo ke ukuran satu tile, pertahankan aspek rasio dengan padding hitam (risiko tercatat di Bagian 7).
3. **Tiling** — `np.tile`/`np.resize` mengulang pola hingga menutupi `(H, W)`; anchor kiri-atas, tile tepi boleh terpotong. Tiling berulang penting: serangan lokal tetap merusak banyak salinan pola → tamper localization tetap bekerja.

### 1b. Penyisipan LSB (FR-01.3)
```python
# vectorized, tanpa loop per-piksel
img = image_rgb.astype(np.uint8)
flat = img.reshape(-1, 3)
bits = wm_binary.reshape(-1)
mask = np.uint8(0b11111110)            # nol-kan LSB
flat[:, 0] = (flat[:, 0] & mask) | bits.astype(np.uint8)
return flat.reshape(img.shape)
```
Keputusan desain: **hanya kanal R (index 0)** di-watermark → 1 bit/piksel, mapping tamper map 1:1 dengan posisi piksel; perubahan maks ±1 intensitas → PSNR ≈ 58 dB.

### 1c. Ekstraksi (FR-02.2)
```python
flat = image_rgb.reshape(-1, 3)
wm = (flat[:, 0] & np.uint8(0b00000001)).astype(np.uint8)
return wm.reshape(image_rgb.shape[:2])
```

### 1d. Metrik
`metrics.py`: `psnr()` (formula standar; identik → `inf`, ditampilkan "∞") dan `ber()`.

**Deliverables:** `core/embedder.py`, `core/metrics.py`, `tests/test_embed_extract.py`, `tests/test_metrics.py`, `assets/sample_logo.png`.

✅ **Definition of Done:** round-trip embed→extract pada citra acak menghasilkan BER = 0; dimensi & dtype sesuai kontrak; tiling terverifikasi di 4 kuadran; PSNR terukur > 40 dB; semua test hijau.

---

## Fase 2 — Detector & Verifikasi *(bergantung Fase 1)*

**Menangani:** FR-02.3, FR-02.4 · *Milestone PRD: Minggu 1–2*

`verify(image_test, wm_reference) -> VerificationResult`:
1. `extract()` → `wm_extracted`.
2. **XOR** `wm_extracted ^ wm_reference` → peta bit error per piksel.
3. **Tamper Rate / BER** = `sum(xor) / total_piksel × 100%`.
4. **Status:** `VERIFIED` jika BER == 0.0%, selain itu `TAMPERED` (FR-02.4).

Catatan UX (risiko): referensi berasal dari logo yang user unggah saat verify. Untuk demo kelas, sediakan opsi "verify tanpa logo" → tampilkan `wm_extracted` mentah; kerusakan pola tetap terlihat meski BER tak terhitung.

**Deliverables:** `core/detector.py`, penambahan `tests/test_embed_extract.py` (kasus citra termanipulasi → BER > 0).

✅ **Definition of Done:** status benar pada 2 kasus (utuh → VERIFIED; 1 piksel diubah → TAMPERED); `xor_map` akurat piksel-per-piksel.

---

## Fase 3 — Simulator Serangan 🧩 **[MODULAR — bisa paralel dengan Fase 2]**

**Menangani:** FR-03.1 · *Milestone PRD: Minggu 2*
**Bisa dikerjakan terpisah karena:** hanya butuh konvensi array RGB dari Fase 0 — tidak menyentuh embedder/detector sama sekali.

`core/attacks.py`, masing-masing fungsi `(image, params) -> attacked_image`, diakses via dispatcher `apply_attack(image, kind, **params)`:

| # | Attack | Implementasi | Parameter UI | Ekspektasi uji |
| :-- | :--- | :--- | :--- | :--- |
| 1 | **Deletion** | `cv2.rectangle`/poligon diisi solid | koordinat area (x, y, w, h) | BER > 0 terlokalisasi di area; luar area = 0 |
| 2 | **Insertion** | Tempel ROI citra lain / rectangle + `cv2.putText` | posisi + bentuk | BER > 0 tepat pada objek tempelan |
| 3 | **Brightness/Contrast** | `cv2.convertScaleAbs(img, alpha, beta)` | slider alpha (0.5–2.0), beta (−100..100) | BER > 0 **menyebar global** (Uji 4 PRD) |
| 4 | **Noise** | Salt & pepper (mask acak p% → 0/255); Gaussian (`np.random.normal` + `cv2.add`) | slider intensitas (%) | BER > 0 tersebar acak/global |

Semua bekerja pada array NumPy langsung — tanpa re-encode JPEG — agar yang terdeteksi murni efek manipulasi.

**Deliverables:** `core/attacks.py`, `tests/test_attacks.py`.

✅ **Definition of Done:** 4 serangan berjalan sesuai kontrak; uji Deletion pada citra ber-watermark menghasilkan xor_map yang nol di luar area serangan; parameter Brightness terkalibrasi agar mayoritas LSB kanal R berubah.

---

## Fase 4 — Visualisasi Tamper Map 🧩 **[MODULAR — hanya butuh kontrak Fase 2]**

**Menangani:** FR-02.5 · *Milestone PRD: Minggu 2*
**Bisa dikerjakan terpisah karena:** inputnya hanya `(citra, xor_map)` — saat Fase 2 belum selesai, bisa dikembangkan dengan xor_map dummy (array acak).

`core/visualize.py`: `render_tamper_overlay(image, xor_map)` → piksel `xor_map == 1` diberi overlay merah semi-transparan (`cv2.addWeighted`, mask merah, alpha ±0.4). Konversi RGB↔BGR hanya di sini (boundary OpenCV).

**Deliverables:** `core/visualize.py`, visual check manual (screenshot untuk laporan).

✅ **Definition of Done:** overlay merah tepat menutupi area manipulasi pada kasus uji Deletion/Insertion.

---

## Fase 5 — Antarmuka Web (Streamlit) 🧩 **[MODULAR — bisa dimulai sejak Fase 0]**

**Menangani:** FR-01.1, FR-01.4, FR-02.1, FR-03.2, NFR-3, NFR-4 · *Milestone PRD: Minggu 3*
**Bisa dikerjakan terpisah karena:** UI hanya memanggil kontrak fungsi Fase 0. Selama core belum siap, kembangkan UI dengan **mock functions** (mis. `embed` = identitas + noise kecil) lalu swap ke implementasi asli tanpa mengubah UI.

`app/main.py` — `st.set_page_config(page_title="VeriMark", layout="wide")`.

### Tab 1 — Embed
1. `st.file_uploader` citra asli (png/jpg/bmp) + logo: unggah sendiri **atau** `assets/sample_logo.png`.
2. Tombol **Embed Watermark** → `prepare_watermark` + `embed`.
3. Tampilan berdampingan (`st.columns`): asli vs ber-watermark + badge **PSNR: xx.xx dB**.
4. `st.download_button` — **selalu PNG** (NFR-3) + peringatan inline soal format lossy.

### Tab 2 — Simulate Attack
1. Upload citra ber-watermark (atau lanjut dari Tab 1 via `st.session_state`).
2. Pilih serangan (radio) + parameter (slider/input koordinat).
3. Tombol **Jalankan Serangan** → tampilkan hasil + unduh `.png` (FR-03.2) + tombol **"Kirim ke Verifikasi"** (simpan ke session state).

### Tab 3 — Verify
1. Upload citra uji + logo referensi (opsi "gunakan logo sampel").
2. Tombol **Verifikasi** → `verify` + `render_tamper_overlay`.
3. Output: badge 🟢 **ASLI (Verified)** / 🔴 **TERMANIPULASI (Tampered)** + BER; grid 3 gambar (watermark referensi | hasil ekstraksi | tamper map).
4. Sidebar: penjelasan metode + Batasan Sistem (Bab 9 PRD) untuk konteks demo.

**Deliverables:** `app/main.py`, `README.md` (cara menjalankan).

✅ **Definition of Done:** seluruh user flow Bab 4 PRD end-to-end di browser; hasil tab tidak hilang saat Streamlit re-run (state disimpan sebagai bytes di `st.session_state`).

---

## Fase 6 — Matriks Uji & Dokumentasi 🧩 **[MODULAR — kerangka bisa disusun sejak awal]**

**Menangani:** Bab 8 PRD + NFR-2 · *Milestone PRD: Minggu 4*
**Bisa dikerjakan terpisah karena:** kerangka laporan, tabel kosong, dan skrip otomasi uji bisa disusun sejak Fase 0; pengisian angka menunggu Fase 1–3.

### 6a. Otomasi (`tests/test_attack_matrix.py`)

| Uji | Skenario | Kriteria Lulus | Dicatat |
| :-- | :--- | :--- | :--- |
| 1 | Tanpa serangan (embed→verify) | BER = 0%, status ASLI, watermark utuh 100% | PSNR |
| 2 | Deletion | Tamper map terlokalisasi **tepat** di area dihapus; luar area BER = 0 | BER lokal vs global |
| 3 | Insertion | Tamper map terlokalisasi tepat pada objek tempelan | BER lokal |
| 4 | Brightness/Contrast | Kerusakan menyebar **global** | BER rata-rata |

Setiap uji dijalankan pada ≥ 3 citra uji (512×512 dan 1024×1024), waktu dicatat via `time.perf_counter`.

### 6b. Performa
Benchmark `embed` & `extract` pada 1024×1024×3, 10 run, rata-rata dicatat (target NFR-2 < 2 detik; operasi vectorized umumnya < 50 ms).

### 6c. Laporan (`docs/hasil_pengujian.md`)
Tabel PSNR & BER per skenario + screenshot (badge status, tamper map) + catatan batasan sistem (Bab 9 PRD).

✅ **Definition of Done:** matriks uji lengkap terisi, semua kriteria lulus, hasil reproducible via `pytest`, siap dipakai laporan akhir & demo.

---

## 2. Ringkasan Jadwal (penyemaian fase ke Milestone PRD)

| Milestone PRD | Fase dalam plan ini | Bisa paralel? |
| :-- | :--- | :--- |
| Minggu 1 | Fase 0 → Fase 1 → (mulai) Fase 2 | Fase 5 (UI+mock) & kerangka Fase 6 bisa jalan paralel |
| Minggu 2 | Fase 2, **Fase 3**, **Fase 4** | Fase 3 dan 4 paralel; Fase 5 menyusul dengan integrasi asli |
| Minggu 3 | Fase 5 (integrasi penuh) + uji menyeluruh | Fase 6 (otomasi) paralel |
| Minggu 4 | Fase 6 finalisasi (angka, screenshot, laporan) | — |

**Skenario tim 2 orang (contoh):**
- **Orang A (algoritma):** Fase 0 → 1 → 2 → 3 → 4.
- **Orang B (aplikasi):** bersamaan mengerjakan Fase 5 dengan mock → integrasi setelah Fase 1–2 → bantu Fase 6.
- Titik sinkron minimal: penyepakatan kontrak di Fase 0, dan integrasi di akhir Minggu 2.

---

## 3. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| User menyimpan/unggah ulang sebagai JPG → watermark rusak, "false tampered" | Kebingunan saat demo | Peringatan eksplisit di UI (sidebar Batasan Sistem); unduhan dipaksa `.png` |
| Brightness attack tidak merusak cukup banyak LSB | Uji 4 gagal | Kalibrasi parameter alpha/beta di Fase 3; gunakan operasi yang menghasilkan pembulatan (`convertScaleAbs`) |
| Streamlit re-run me-reset hasil antar-tab | Flow terputus | Simpan citra hasil sebagai bytes di `st.session_state`, bukan variabel lokal |
| OpenCV BGR vs Pillow RGB | Warna tamper map salah | Satu konvensi: core menerima & mengembalikan RGB; konversi hanya di boundary (Fase 4 & I/O) |
| Ukuran logo ≠ proporsional tile | Pola tiling terdistorsi | Resize ke tile dengan padding hitam penjaga aspek rasio (Fase 1) |
| Fase modular saling menunggu karena kontrak berubah | Paralelisasi gagal | Kontrak dikunci di Fase 0; perubahan kontrak wajib disepakati & diperbarui di `core/__init__.py` |

---

## 4. Urutan Eksekusi yang Disarankan (single developer)

1. **Fase 0** (hari 1): setup + kontrak + skeleton.
2. **Fase 1** (hari 1–3): core embed + metrik + test.
3. **Fase 2** (hari 3–4): detector + test.
4. **Fase 3** (hari 5–7): attacks + kalibrasi + test.
5. **Fase 4** (hari 7): visualisasi.
6. **Fase 5** (hari 8–11): UI 3 tab + integrasi.
7. **Fase 6** (hari 12–14): jalankan matriks uji, isi `docs/hasil_pengujian.md`, rapikan README & demo.

> Jika dikerjakan tim/paralel, ikuti legenda di Bagian 0.1: Fase 3, 4, 5, dan kerangka 6 adalah unit kerja mandiri yang hanya bergantung pada kontrak Fase 0.
