# VeriMark Landing Page

Halaman *landing* statis untuk VeriMark, dibangun sesuai spesifikasi
[`../DESIGN.md`](../DESIGN.md). Tidak membutuhkan build step — cukup HTML, CSS,
dan JavaScript.

## Menjalankan

```bash
# dari root repo
python -m http.server 8080 --directory landing
```

Buka <http://localhost:8080>.

Alternatif: buka `landing/index.html` langsung di browser.

## Menghubungkan ke aplikasi Streamlit

Semua tombol aksi (`Mulai Proteksi`, `Lindungi Citra Sekarang`, modul di footer)
mengarah ke <http://localhost:8501>. Jalankan aplikasi utama lebih dulu:

```bash
streamlit run app/main.py
```

Jika aplikasi berjalan di alamat lain, tambahkan parameter `?app=` saat membuka
landing page, misalnya:

```text
http://localhost:8080/?app=https://verimark.example.com
```

URL tersebut juga bisa diubah permanen lewat konstanta `APP_URL` di
[`script.js`](script.js).

## Struktur

```text
landing/
├── index.html              # Semua section (nav, hero, fitur, banner, use case, footer)
├── styles.css              # Token desain & layout responsif
├── script.js               # Menu seluler, scroll reveal, simulasi uji serangan
└── assets/
    └── evidence.svg        # Ilustrasi citra untuk hero & pratinjau aplikasi
```

## Catatan interaksi

- **Uji Serangan** — tombol `Citra asli` / `Setelah serangan` pada pratinjau
  aplikasi menampilkan simulasi status `VERIFIED` vs `TERMANIPULASI` beserta
  tamper map. Ini murni ilustrasi UI, bukan analisis file pengguna.
- Animasi *scroll reveal* dan pemindaian dimatikan otomatis saat pengguna
  mengaktifkan `prefers-reduced-motion`.
