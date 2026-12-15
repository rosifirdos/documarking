# Design System & Landing Page Specification (`design.md`)
**Proyek:** VeriMark — Sistem Integritas & *Tamper Proofing* Bukti Digital  
**Referensi Visual:** Modern Clean Fintech/Tech Landing Page (*Ice-Blue Gradient*, *Layered Cutout Geometry*, *Floating UI Cards*)

---

## 1. Filosofi Desain & Arah Visual
Desain *landing page* VeriMark mengadopsi gaya **Clean Cyber-Trust** yang terinspirasi dari struktur tata letak pada referensi visual:
* **Latar Belakang Cerah & Bersih:** Dominasi warna putih bersih (`#FFFFFF`) dan gradasi biru es lembut (`#D7E6F5` ke `#F4F8FC`) memberikan kesan transparan, kredibel, dan modern.
* **Kontras Gelap Strategis:** Penggunaan blok warna biru dongker gelap (*Deep Navy* `#15324B`) pada bagian tengah bawah dan tombol utama menciptakan fokus visual yang tegas.
* **Geometri Bertingkat (*Notched & Cutout Containers*):** Menggunakan potongan kontainer bersudut membulat (*rounded cutouts*) serta elemen visual utama di tengah (*centerpiece*) yang menghubungkan bagian *Hero* dengan bagian statistik/metrik di bawahnya.
* **Efek Kaca & Kartu Melayang (*Floating Glassmorphic Cards*):** Menampilkan kartu-kartu kecil yang mengambang di sekitar objek utama untuk mengilustrasikan proses penyisipan bit LSB dan status verifikasi keaslian secara instan.

---

## 2. Slogan & Pesan Utama (*Campaign Copywriting*)
Untuk membangun kesadaran (*awareness*) pengguna terhadap risiko pembajakan, pencurian hak cipta, dan manipulasi karya citra digital, berikut adalah rangkaian slogan utama yang ditempatkan secara strategis pada halaman:

* **Slogan Utama (*Hero Headline*):**
  > **"Jaga Keaslian Setiap Piksel, Lindungi Karya Digital dari Pembajakan."**
* **Sub-Slogan Kesadaran (*Awareness Sub-headline*):**
  > *"Sekali citra tersebar di internet, jejak kepemilikan dan keasliannya rentan hilang. Tanamkan perlindungan tak kasat mata sebelum karya dan bukti digital Anda disalahgunakan."*
* **Slogan Pendukung (Untuk Bagian Edukasi / Banner Tengah):**
  1. *"Karya Digital Mudah Disalin, Tetapi Keasliannya Tak Tergantikan."*
  2. *"Tanpa Jejak Digital, Bukti dan Karya Anda Mudah Diklaim Orang Lain."*
  3. *"Invisible Protection, Visible Trust — Deteksi Manipulasi hingga ke Tingkat Bit."*

---

## 3. Palet Warna (*Color Palette*)

| Peran Warna | Nama Token | Kode Hex | Penggunaan |
| :--- | :--- | :--- | :--- |
| **Primary Dark** | `Deep Cyber Navy` | `#15324B` | Teks utama, kontainer blok *awareness*, header gelap |
| **Primary Accent** | `Electric Trust Blue` | `#2575FC` | Tombol CTA utama, ikon aktif, sorotan aksen |
| **Hero Gradient Top** | `Ice Mist Blue` | `#C9DFF2` | Latar atas bagian *Hero* |
| **Hero Gradient Bottom** | `Soft Cloud Blue` | `#EEF5FB` | Transisi latar *Hero* menuju section berikutnya |
| **Surface / Card** | `Pure White` | `#FFFFFF` | Latar halaman utama dan kartu fitur melayang |
| **Muted Text** | `Slate Gray` | `#5A6D80` | Paragraf deskripsi dan label sekunder |
| **Tamper Alert** | `Crimson Warning` | `#E63946` | Indikator simulasi serangan / status *TERMANIPULASI* |
| **Verified Badge** | `Emerald Safe` | `#10B981` | Indikator status *ASLI / VERIFIED* |

---

## 4. Tipografi (*Typography*)
Menggunakan kombinasi huruf sans-serif geometris yang tegas untuk judul besar (*display*) dan bersih untuk teks bacaan:
* **Display / Watermark Background Text:** `Plus Jakarta Sans` atau `Montserrat` (*ExtraBold / Black*, huruf kapital, *letter-spacing* lebar `0.08em`) — digunakan untuk teks raksasa semi-transparan di belakang objek utama (tulisan **`VERIMARK`**).
* **Heading (`H1`–`H3`):** `Plus Jakarta Sans` (*Bold*, *line-height* `1.2`).
* **Body & UI Labels:** `Inter` (*Regular / Medium*, *line-height* `1.6`).

---

## 5. Struktur Tata Letak Landing Page (*Page Wireframe & Sections*)

### Section 1: Navigation Bar (Minimalist Top Bar)
* **Kiri:** Logo ikon perisai piksel + teks **VERIMARK**.
* **Tengah:** Menu navigasi ringkas (`Cara Kerja`, `Uji Serangan`, `Edukasi HAKI`, `Tentang Metode`).
* **Kanan:** Tombol pil biru (`Mulai Proteksi →`) yang mengarah langsung ke aplikasi *Watermark Embedder*.

### Section 2: Hero Section (Terinspirasi Bagian Atas Referensi)
* **Latar Belakang:** Gradasi lembut `#C9DFF2` ke `#EEF5FB` dengan teks raksasa semi-transparan **`VERIMARK`** membentang di bagian belakang atas.
* **Visual Utama (*Centerpiece*):** Ilustrasi citra digital (misalnya karya fotografi/dokumen bukti) dengan efek pemindaian matriks piksel yang berada tepat di tengah, membelah batas bawah *Hero* dengan potongan geometris trapesium terbalik (*notched cutout*).
* **Elemen Melayang (*Floating Cards*):**
  * **Kartu Kiri:** Ikon matriks bit biner + judul *"Sisipkan Watermark Tanpa Merusak Visual"* serta deskripsi singkat perlindungan hak cipta & integritas.
  * **Badge Tengah Atas:** Avatar/ikon kreator & verifikator dengan label *"100% Pixel-Level Integrity"*.
  * **Kartu Kanan:** Pratinjau mini kartu sertifikat bukti digital berisi ID dokumen, status `LSB PROTECTED`, dan skor kualitas `PSNR > 45 dB`.
* **Call-to-Action & Slogan Utama (Di Bawah Centerpiece):**
  * Tombol pil putih dengan garis tepi tipis: `Lindungi Citra Sekarang →`
  * Teks kapital tegas: **"JAGA KEASLIAN SETIAP PIKSEL, LINDUNGI KARYA DIGITAL DARI PEMBAJAKAN."**
* **Baris Metrik Kiri & Kanan (Mengapit Centerpiece):**
  * **Sisi Kiri:** Ikon status + teks edukasi singkat: *"VeriMark membantu kreator dan penyimpan arsip mencegah klaim sepihak serta manipulasi bukti digital."* + tautan `PELAJARI CARA KERJA`.
  * **Sisi Kanan:** Badge kecil `TINGKAT DETEKSI` + angka besar **`99.9%`** (*Akurasi Lokalisasi Manipulasi Piksel*) + tautan `LIHAT HASIL UJI ↓`.

### Section 3: Fitur Utama & Alur Kerja (Layout Asimetris 2 Kolom)
* **Kolom Kiri:**
  * Judul Kapital: **"PROTEKSI DOKUMEN & KARYA CITRA SECARA TERSEMBUNYI"**
  * Paragraf penjelasan mengapa label *watermark* kasat mata di pojok gambar mudah dipotong (*cropping*), sedangkan metode *Fragile Watermarking* menyatu di dalam piksel citra.
  * Tautan aksi: `COBA SIMULATOR VERIFIKASI →`
* **Kolom Kanan:**
  * Bingkai aksen biru lembut berisi pratinjau antarmuka aplikasi (*Embed* & *Detect*) yang dikelilingi 3 kartu melayang (*floating badges*):
    1. `LSB EMBEDDER`: *Penyisipan Biner Tanpa Distorsi*
    2. `TAMPER DETECTOR`: *Deteksi Area Edit Otomatis*
    3. `STATUS: VERIFIED ✓`: *Keaslian Terbukti 100%*

### Section 4: Blok Kampanye Kesadaran Pembajakan Citra (*Dark Navy Cutout Banner*)
* **Struktur Visual (Mengikuti Blok Gelap Melengkung pada Referensi):**
  * Kontainer besar berwarna `Deep Cyber Navy` (`#15324B`) dengan sudut membulat (`border-radius: 28px`) dan lekukan setengah lingkaran (*concave notch*) di bagian atas tengah.
  * Tepat di dalam lekukan atas tengah terdapat ikon visual bola dunia digital / lensa keamanan berlapis piksel yang bercahaya.
* **Konten di Dalam Blok Gelap:**
  * **Judul Besar (Putih, Kapital):**
    > **"STOP PEMBAJAKAN & MANIPULASI CITRA DIGITAL"**
  * **Deskripsi Kesadaran (*Awareness*):**
    > *"Jutaan gambar di internet mudah diunduh, disunting, dan diklaim tanpa izin. Tanpa perlindungan yang melekat pada piksel, kreator kehilangan hak cipta dan bukti digital kehilangan validitasnya."*
  * **Tombol CTA Kontras:** Tombol pil transparan dengan garis tepi putih (`Uji Keaslian Gambar Anda →`).

### Section 5: Siapa yang Membutuhkan VeriMark (*Who We Serve* / *Use Cases*)
* **Judul Tengah:** **`UNTUK SIAPA VERIMARK DIRANCANG`**
* **Grid 3 Kartu Bersih:**
  1. **Fotografer & Ilustrator:** Mencegah pencurian karya dan pembajakan portofolio sebelum distribusi publik.
  2. **Arsiparis & Auditor Digital:** Menjaga keaslian foto bukti lapangan dan hasil *scan* dokumen dari rekayasa (*deletion/insertion*).
  3. **Mahasiswa & Peneliti Keamanan Siber:** Sarana pembelajaran dan pengujian langsung algoritma *fragile watermarking* serta analisis *tamper localization*.

### Section 6: Footer
* Ringkasan identitas proyek mata kuliah **Pengantar Keamanan Siber**, tautan cepat menuju modul aplikasi (*Embed*, *Simulate Attack*, *Verify*), serta pengingat hak cipta digital.

---

## 6. Panduan Interaksi & Responsivitas
* **Hover Effect:** Kartu melayang memiliki bayangan lembut (`box-shadow: 0 12px 32px rgba(21, 50, 75, 0.08)`) yang sedikit terangkat (`translateY(-4px)`) saat disentuh kursor.
* **Tampilan Mobile:** Lekukan geometris *Hero* dan blok *Dark Navy* menyesuaikan lebar layar menjadi susunan vertikal satu kolom tanpa memotong elemen teks utama.