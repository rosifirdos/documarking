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

## Teknologi

- Python 3.10+ · NumPy · Pillow · OpenCV · Streamlit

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

## Status

🚧 Sedang dalam pengembangan — lihat [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md) untuk pembagian fase & jadwal.
