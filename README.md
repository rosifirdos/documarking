# VeriMark — Sistem Arsip Dokumen & Bukti Digital Berbasis Fragile Watermarking (LSB)

Aplikasi web untuk menjaga **integritas & keaslian citra digital** menggunakan *invisible fragile watermarking* berbasis **Least Significant Bit (LSB)** pada ranah spasial, lengkap dengan simulator uji serangan dan pemetaan lokasi manipulasi (*tamper localization*).

> Dokumen acuan: [`PRD.md`](PRD.md) · Rencana pengerjaan: [`IMPLEMENTATION_PLAN.md`](IMPLEMENTATION_PLAN.md)

## Fitur Utama

| Modul | Kemampuan |
| :--- | :--- |
| **Watermark Embedder** | Penyisipan logo watermark biner (di-*tiling* seukuran citra) ke bit LSB piksel |
| **Watermark Detector** | Ekstraksi LSB, hitung Tamper Rate / BER, status ASLI vs TERMANIPULASI |
| **Attack Simulator** | 4 skenario: deletion, insertion, brightness/contrast, noise |
| **Tamper Map** | Overlay merah pada area watermark yang rusak |

## Antarmuka Aplikasi

Aplikasi memiliki tiga tab yang saling terhubung:

| Tab | Alur |
| :--- | :--- |
| **Embed** | Unggah citra + logo → tiling & sisip LSB → pratinjau berdampingan + PSNR → unduh `.png`. |
| **Simulate Attack** | Pakai citra dari sesi Embed → pilih deletion / insertion / brightness / noise → unduh atau **Kirim ke Verifikasi**. |
| **Verify** | Pilih citra uji + referensi → status **ASLI / TERMANIPULASI**, BER, dan tamper map 3-panel. |

Hasil antar-tab disimpan sebagai PNG `bytes` di `st.session_state`, sehingga tidak
hilang saat Streamlit me-render ulang halaman. Opsi **Referensi sesi Embed**
menjamin pola watermark yang dipakai saat verifikasi identik dengan saat embed.

Tampilan memakai tema gelap kustom: token desain & komponen ada di
[`app/theme.py`](app/theme.py), sedangkan warna dasar Streamlit diatur di
[`.streamlit/config.toml`](.streamlit/config.toml).

## Teknologi

- Python 3.10+ · NumPy · Pillow · OpenCV · Streamlit

## Catatan Simulator Serangan

- **Brightness/contrast** memakai default `alpha=1.5`, `beta=25` yang sengaja cukup kuat agar mayoritas bit LSB kanal R berubah (BER ±66%), sesuai target Fase 3. Efek visualnya memang mencolok (banyak piksel ter-*clip*) — bukan bug.
- **Noise** punya dua mode: `salt_pepper` (`amount` = proporsi piksel yang diubah) dan `gaussian` (`sigma` eksplisit; bila kosong, `sigma = amount × 255`).
- Semua serangan bekerja langsung pada array NumPy (tanpa re-encode JPEG), tidak memutasi citra input, dan menerima warna dalam urutan **RGB**.

## Cara Menjalankan

```bash
# 1. Clone repo
git clone https://github.com/rosifirdos/documarking.git
cd documarking

# 2. Siapkan environment
python -m venv .venv
.venv\Scripts\activate        # Windows
# source .venv/bin/activate   # Linux/macOS

# 3. Install dependensi
pip install -r requirements.txt

# 4. Jalankan aplikasi
streamlit run app/main.py
```

> **Catatan:** Sistem ini mewajibkan ekspor `.png` (lossless). Menyimpan ulang ke `.jpg` akan merusak watermark dan terdeteksi sebagai manipulasi — ini batasan yang memang disengaja oleh metode LSB fragile watermarking.

## Pengujian & Laporan Hasil

Seluruh matriks uji PRD Bab 8 (tanpa serangan + 4 skenario serangan) dan
benchmark NFR-2 tersedia sebagai assertion otomatis:

```bash
# Matriks uji + benchmark
pytest tests/test_attack_matrix.py -v

# Seluruh suite (118 test)
pytest
```

Laporan hasil pengujian untuk laporan akhir ada di
[`docs/hasil_pengujian.md`](docs/hasil_pengujian.md) lengkap dengan tabel
PSNR/BER per skenario, benchmark waktu, dan bukti visual tamper map. Angka di
dalamnya dihasilkan otomatis oleh:

```bash
python scripts/generate_report.py
```

Skrip tersebut menjalankan harness `tools/attack_matrix.py` pada 4 citra uji
deterministik (512×512 dan 1024×1024) dengan watermark
`assets/sample_logo.png`, lalu menulis ulang laporan Markdown, angka mentah
(`docs/hasil_pengujian.json`), dan screenshot ke `docs/screenshots/`. Test
`test_documented_numbers_match_current_run` memastikan angka yang
terdokumentasi tetap sinkron dengan implementasi saat ini.

## Status

✅ **Fase 0–6 selesai** — core watermarking, detector, simulator serangan,
tamper map, antarmuka web 3 tab, serta matriks uji otomatis dan dokumentasi
hasil pengujian.

Hasil ringkas pada mesin pengujian: PSNR 55.89–56.26 dB (target > 40 dB),
BER 0% untuk citra utuh, tamper localization presisi (BER luar area = 0%),
brightness global (BER 62.55–72.68%), dan embed+extract 1024² ± 5 ms
(target < 2 detik).
