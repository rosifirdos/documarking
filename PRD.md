# Product Requirements Document (PRD)
## Sistem Arsip Dokumen & Bukti Digital Berbasis *Fragile Watermarking* (LSB)

| Atribut | Keterangan |
| :--- | :--- |
| **Nama Proyek** | VeriMark — Sistem Integritas & *Tamper Proofing* Bukti Digital |
| **Mata Kuliah** | Pengantar Keamanan Siber (Materi: *Digital Watermarking*) |
| **Metode Utama** | *Invisible Fragile Watermarking* — Ranah Spasial (*Least Significant Bit* / LSB) |
| **Target Platform** | Aplikasi Web Interaktif (Python + Streamlit/Gradio) |
| **Status Dokumen** | Draft v1.0 |

---

## 1. Latar Belakang & Masalah
Citra dan dokumen digital memiliki karakteristik yang memudahkan duplikasi identik, distribusi cepat melalui internet, serta penyuntingan menggunakan perangkat lunak pengolahan citra. Dalam konteks penyimpanan bukti lapangan maupun arsip dokumen penting, hal ini menimbulkan risiko keamanan informasi berupa:
1. **Manipulasi Konten (*Tampering*):** Pihak tidak berwenang dapat menghapus objek (*deletion*), menyisipkan objek baru (*insertion*), atau mengubah pencahayaan/kontras tanpa meninggalkan jejak visual yang jelas.
2. **Kelemahan Label Konvensional:** Penanda hak cipta atau label kasat mata (*visible label*) di tepi gambar mudah dipotong (*cropping*) atau ditutupi.
3. **Kebutuhan Pembuktian Integritas:** Diperlukan mekanisme penyisipan informasi tersembunyi (*invisible watermark*) yang menyatu dengan piksel citra dan akan rusak apabila citra dimodifikasi.

---

## 2. Tujuan Proyek
1. Mengimplementasikan algoritma *fragile watermarking* berbasis metode *Least Significant Bit* (LSB) pada ranah spasial untuk menjaga integritas dan keaslian citra digital.
2. Membangun aplikasi web prototipe yang memiliki modul penyisipan (*Watermark Embedder*), modul verifikasi (*Watermark Detector*), dan simulator uji serangan (*Attack Simulator*).
3. Mendemonstrasikan kemampuan sistem dalam mendeteksi serta memetakan lokasi manipulasi (*tamper localization*) pada berbagai skenario serangan citra.

---

## 3. Ruang Lingkup (*Scope*)
### Dalam Ruang Lingkup (*In-Scope*)
* Penyisipan watermark citra biner (logo/pola berulang seukuran citra target) ke dalam bit LSB piksel citra.
* Ekstraksi watermark dari citra ber-watermark untuk memverifikasi integritasnya.
* Visualisasi perbandingan antara watermark asli, watermark hasil ekstraksi, dan peta lokasi piksel yang dimodifikasi.
* Simulasi serangan manipulasi dasar (*deletion*, *insertion*, *brightness/contrast*, dan *noise*).
* Dukungan penyimpanan keluaran dalam format *lossless* (`.png`).

### Di Luar Ruang Lingkup (*Out-of-Scope*)
* *Robust watermarking* berbasis transformasi frekuensi (DCT/DWT) untuk ketahanan terhadap kompresi JPEG atau *resizing*.
* Manajemen autentikasi multi-pengguna tingkat lanjut (*role-based access control* skala produksi) dan penyimpanan *cloud* terenkripsi.

---

## 4. Alur Pengguna (*User Flow*)

```
[1. Mode Registrasi / Embed]
Unggah Citra Asli + Pilih Logo Watermark ──> Sistem Tiling & Sisipkan LSB ──> Unduh Citra Ber-watermark (.png)

[2. Mode Simulasi Serangan (Opsional)]
Unggah Citra Ber-watermark ──> Pilih Jenis Manipulasi (Deletion / Insertion / Brightness / Noise) ──> Unduh Citra Termanipulasi

[3. Mode Verifikasi / Detect]
Unggah Citra Uji ──> Ekstraksi Bit LSB ──> Bandingkan dengan Watermark Referensi ──> Tampilkan Status (ASLI / TERMANIPULASI) & Peta Area Rusak
```

---

## 5. Kebutuhan Fungsional (*Functional Requirements*)

### FR-01: Modul Penyisipan Watermark (*Watermark Embedder*)
* **FR-01.1:** Pengguna dapat mengunggah citra bukti digital (format `.png`, `.jpg`, `.bmp`) dan memilih/mengunggah logo watermark biner.
* **FR-01.2:** Sistem secara otomatis mengonversi watermark menjadi citra biner (hitam-putih) dan menggandakannya (*tiling* / *copy-paste*) agar dimensinya sama persis dengan citra target.
* **FR-01.3:** Sistem menyisipkan bit-bit watermark ke bit LSB pada piksel citra target tanpa mengubah tampilan visual secara signifikan.
* **FR-01.4:** Sistem menyediakan pratinjau berdampingan (citra asli vs. citra ber-watermark) serta tombol unduh dalam format *lossless* (`.png`).

### FR-02: Modul Verifikasi & Deteksi Manipulasi (*Watermark Detector*)
* **FR-02.1:** Pengguna dapat mengunggah citra uji (`.png` / `.bmp`) untuk diperiksa keasliannya.
* **FR-02.2:** Sistem mengekstrak bit LSB dari setiap piksel dan menyusunnya kembali menjadi citra watermark.
* **FR-02.3:** Sistem membandingkan watermark hasil ekstraksi dengan pola watermark referensi untuk menghitung persentase kerusakan piksel (*Tamper Rate* / *Bit Error Rate*).
* **FR-02.4:** Sistem menampilkan status verifikasi secara jelas:
  * **ASLI (*Verified*):** Jika tingkat kerusakan $= 0\%$.
  * **TERMANIPULASI (*Tampered*):** Jika tingkat kerusakan $> 0\%$.
* **FR-02.5:** Sistem menampilkan peta visual area manipulasi (*tamper map* / *overlay* merah pada area watermark yang rusak).

### FR-03: Simulator Serangan (*Attack Testing Lab*)
* **FR-03.1:** Pengguna dapat menguji citra ber-watermark langsung di dalam aplikasi menggunakan empat skenario manipulasi:
  1. *Deletion Attack* (menghapus/menutup area tertentu pada citra).
  2. *Insertion Attack* (menambahkan objek/bentuk baru ke dalam citra).
  3. *Brightness / Contrast Attack* (mengubah nilai kecerahan atau kontras citra).
  4. *Noise Attack* (menambahkan *salt-and-pepper* atau *Gaussian noise*).
* **FR-03.2:** Hasil manipulasi dapat langsung dikirim ke modul verifikasi atau diunduh sebagai bahan uji laporan.

---

## 6. Kebutuhan Non-Fungsional (*Non-Functional Requirements*)
1. **Kualitas Visual (*Imperceptibility*):** Perbedaan antara citra asli dan citra ber-watermark tidak boleh terlihat oleh mata manusia (nilai $\text{PSNR} > 40\text{ dB}$).
2. **Kecepatan Pemrosesan:** Proses penyisipan dan ekstraksi untuk citra beresolusi hingga $1024 \times 1024$ piksel harus selesai dalam waktu $< 2$ detik menggunakan operasi array vektor (`NumPy`).
3. **Integritas Penyimpanan:** Sistem wajib mewajibkan ekspor format `.png` untuk mencegah hilangnya data LSB akibat kompresi *lossy*.
4. **Kemudahan Penggunaan:** Antarmuka web dapat dijalankan secara lokal maupun daring dengan navigasi tab yang jelas untuk keperluan demonstrasi di kelas.

---

## 7. Arsitektur & Spesifikasi Teknis

| Komponen | Teknologi / Library | Peran Teknis |
| :--- | :--- | :--- |
| **Bahasa Pemrograman** | Python 3.10+ | Logika utama aplikasi dan pemrosesan data |
| **Operasi Bitwise & Matriks** | `NumPy` | Manipulasi array piksel `uint8`, operasi bit LSB, perhitungan metrik PSNR & BER |
| **I/O & Manajemen Citra** | `Pillow` (`PIL`) | Pembacaan file, konversi citra biner, *tiling* watermark, penyimpanan `.png` lossless |
| **Simulasi & Visualisasi** | `OpenCV` (`cv2`) | Simulasi manipulasi citra (*drawing*, *brightness*, *noise*) dan pembuatan *tamper overlay* |
| **Antarmuka Pengguna** | `Streamlit` / `Gradio` | Antarmuka web interaktif berbasis tab (*Embed*, *Simulate Attack*, *Verify*) |

---

## 8. Metrik Evaluasi & Skenario Pengujian
Untuk membuktikan keberhasilan proyek pada laporan akhir, pengujian dilakukan terhadap metrik dan skenario berikut:

1. **Metrik Kualitas Citra:**
   * **PSNR (*Peak Signal-to-Noise Ratio*):** Mengukur kemiripan visual citra asli dan citra ber-watermark.
2. **Metrik Deteksi Manipulasi:**
   * **BER (*Bit Error Rate*):** Rasio bit watermark yang berubah setelah manipulasi terhadap total bit watermark.
3. **Matriks Uji Skenario:**
   * **Uji 1 (Tanpa Serangan):** $\text{BER} = 0\%$, watermark terekstraksi utuh $100\%$.
   * **Uji 2 (*Deletion Attack*):** Kerusakan watermark terlokalisasi tepat pada bentuk area yang dihapus.
   * **Uji 3 (*Insertion Attack*):** Kerusakan watermark terlokalisasi tepat pada objek baru yang ditempel.
   * **Uji 4 (*Brightness/Contrast Attack*):** Kerusakan watermark menyebar secara global pada citra.

---

## 9. Batasan Sistem (*Known Limitations*)
* Metode *fragile watermarking* berbasis LSB sangat sensitif terhadap perubahan nilai piksel sekecil apa pun. Penyimpanan ulang ke format kompresi *lossy* (seperti `.jpg`) atau pengiriman melalui platform yang mengompresi gambar otomatis akan merusak watermark dan terdeteksi sebagai manipulasi.
* Sistem ini dirancang khusus untuk **pembuktian keaslian dan integritas (*tamper proofing*)**, bukan untuk perlindungan *copyright* terhadap distribusi ulang yang mengalami *resizing* atau kompresi berat.

---

## 10. Lini Masa Pengerjaan (*Milestones*)
* **Minggu 1:** Perancangan algoritma LSB (*tiling*, *embed*, *extract*) dan pengujian skrip inti di Python (`NumPy` + `Pillow`).
* **Minggu 2:** Implementasi modul simulasi serangan dan visualisasi *tamper localization* (`OpenCV`).
* **Minggu 3:** Integrasi ke antarmuka web (`Streamlit`/`Gradio`) serta pengujian seluruh matriks skenario.
* **Minggu 4:** Penyusunan laporan akhir, dokumentasi hasil pengujian (PSNR & BER), dan persiapan presentasi demo.