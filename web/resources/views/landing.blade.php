@extends('layouts.site')

@section('title', 'VeriMark — Jaga Keaslian Setiap Piksel')
@section('description', 'VeriMark adalah sistem integritas dan tamper proofing bukti digital berbasis fragile watermarking LSB. Sisipkan perlindungan tak kasat mata, lokalisasi manipulasi hingga tingkat piksel.')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}" />
@endpush

@section('content')
    <a class="skip-link" href="#main">Lewati ke konten utama</a>
    
      <!-- ============================== NAV ============================== -->
      <header class="site-header" id="top">
        <div class="nav-shell">
          <a class="brand" href="#top" aria-label="VeriMark, kembali ke atas">
            <span class="brand-mark" aria-hidden="true">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round">
                <path d="M12 2.7 5 5.3v5.5c0 4.4 2.9 8.1 7 9.5 4.1-1.4 7-5.1 7-9.5V5.3z" />
                <rect x="9.1" y="9.1" width="2.6" height="2.6" fill="#A8D8F8" stroke="none" />
                <rect x="12.3" y="9.1" width="2.6" height="2.6" fill="#FFFFFF" stroke="none" />
                <rect x="9.1" y="12.3" width="2.6" height="2.6" fill="#FFFFFF" stroke="none" />
                <rect x="12.3" y="12.3" width="2.6" height="2.6" fill="#6FD0FF" stroke="none" />
              </svg>
            </span>
            <span class="brand-name">VERIMARK</span>
          </a>
    
          <nav class="nav-links" aria-label="Navigasi utama">
            <a href="#cara-kerja">Cara Kerja</a>
            <a href="#uji-serangan">Uji Serangan</a>
            <a href="#edukasi">Edukasi HAKI</a>
            <a href="#tentang-metode">Tentang Metode</a>
            <a href="{{ route('dokumen.lindungi') }}">Dokumen</a>
          </nav>
    
          <a class="btn btn-primary btn-nav" href="{{ route('studio.embed') }}">
            Mulai Proteksi
            <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
          </a>
    
          <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="mobile-menu" aria-label="Buka menu navigasi">
            <span></span><span></span><span></span>
          </button>
        </div>
    
        <div class="mobile-menu" id="mobile-menu" hidden>
          <nav aria-label="Navigasi seluler">
            <a href="#cara-kerja">Cara Kerja</a>
            <a href="#uji-serangan">Uji Serangan</a>
            <a href="#edukasi">Edukasi HAKI</a>
            <a href="#tentang-metode">Tentang Metode</a>
            <a href="{{ route('dokumen.lindungi') }}">Dokumen</a>
            <a class="btn btn-primary" href="{{ route('studio.embed') }}">Mulai Proteksi</a>
          </nav>
        </div>
      </header>
    
      <main id="main">
        <!-- ============================== HERO ============================== -->
        <section class="hero" aria-labelledby="hero-title">
          <div class="hero-watermark" aria-hidden="true">VERIMARK</div>
          <div class="hero-glow hero-glow--one" aria-hidden="true"></div>
          <div class="hero-glow hero-glow--two" aria-hidden="true"></div>
    
          <div class="container hero-grid">
            <aside class="hero-aside hero-aside--left reveal" style="--d: 120ms">
              <span class="aside-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M12 3.2 5.6 5.6v5.1c0 4.1 2.7 7.5 6.4 8.8 3.7-1.3 6.4-4.7 6.4-8.8V5.6z" />
                  <path d="m9.2 11.8 2 2 3.8-4" />
                </svg>
              </span>
              <p>VeriMark membantu kreator dan penyimpan arsip mencegah klaim sepihak serta manipulasi bukti digital.</p>
              <a class="text-link" href="#cara-kerja">
                Pelajari cara kerja
                <svg viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
              </a>
            </aside>
    
            <div class="hero-stage reveal" style="--d: 0ms">
              <div class="integrity-badge">
                <span class="avatar-stack" aria-hidden="true">
                  <span class="avatar avatar--a">RA</span>
                  <span class="avatar avatar--b">KD</span>
                  <span class="avatar avatar--icon">
                    <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m3.4 8.4 3 3 6-6.4" /></svg>
                  </span>
                </span>
                <span class="integrity-badge__text"><strong>100%</strong> Pixel-Level Integrity</span>
              </div>
    
              <figure class="hero-photo">
                <div class="hero-photo__frame">
                  <img src="{{ asset('assets/evidence.svg') }}" width="900" height="720" alt="Ilustrasi citra pegunungan biru es sebagai contoh karya digital yang dilindungi watermark." fetchpriority="high" decoding="async" />
                  <span class="scan-grid" aria-hidden="true"></span>
                  <span class="scan-beam" aria-hidden="true"></span>
                  <span class="hud hud--tl" aria-hidden="true"></span>
                  <span class="hud hud--tr" aria-hidden="true"></span>
                  <span class="hud hud--bl" aria-hidden="true"></span>
                  <span class="hud hud--br" aria-hidden="true"></span>
    
                  <span class="photo-chip photo-chip--file">
                    <svg viewBox="0 0 16 16" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M9.5 2H4.5A1.5 1.5 0 0 0 3 3.5v9A1.5 1.5 0 0 0 4.5 14h7a1.5 1.5 0 0 0 1.5-1.5V5.5z" /><path d="M9.5 2v3.5H13" /></svg>
                    EVIDENCE_0142.png
                  </span>
                  <span class="photo-chip photo-chip--meta">4096 × 3072 px · PNG lossless</span>
                  <span class="photo-chip photo-chip--scan"><i aria-hidden="true"></i>SCANNING LSB</span>
                </div>
              </figure>
    
              <article class="float-card float-card--left">
                <span class="card-icon card-icon--blue" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                    <rect x="3.5" y="3.5" width="4.2" height="4.2" rx="1" />
                    <rect x="9.9" y="3.5" width="4.2" height="4.2" rx="1" fill="currentColor" fill-opacity=".18" />
                    <rect x="16.3" y="3.5" width="4.2" height="4.2" rx="1" />
                    <rect x="3.5" y="9.9" width="4.2" height="4.2" rx="1" fill="currentColor" fill-opacity=".18" />
                    <rect x="9.9" y="9.9" width="4.2" height="4.2" rx="1" />
                    <rect x="16.3" y="9.9" width="4.2" height="4.2" rx="1" fill="currentColor" fill-opacity=".18" />
                    <rect x="3.5" y="16.3" width="4.2" height="4.2" rx="1" />
                    <rect x="9.9" y="16.3" width="4.2" height="4.2" rx="1" />
                    <rect x="16.3" y="16.3" width="4.2" height="4.2" rx="1" />
                  </svg>
                </span>
                <h3>Sisipkan Watermark Tanpa Merusak Visual</h3>
                <p>Pola biner masuk ke bit LSB kanal merah — hak cipta dan integritas tetap terbaca mesin tanpa mengubah tampilan citra.</p>
                <span class="micro-meta"><i class="dot dot--green" aria-hidden="true"></i>PSNR 56.12 dB</span>
              </article>
    
              <article class="float-card float-card--right">
                <div class="cert-head">
                  <span class="cert-title">
                    <svg viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M10 2.4 4.6 4.5v4.2c0 3.4 2.2 6.2 5.4 7.3 3.2-1.1 5.4-3.9 5.4-7.3V4.5z" /><path d="m7.7 9.5 1.7 1.7 3.2-3.4" /></svg>
                    Sertifikat Bukti
                  </span>
                  <span class="cert-id">VM-0142</span>
                </div>
                <div class="cert-row"><span>Status</span><strong class="pill pill--green">LSB PROTECTED</strong></div>
                <div class="cert-row"><span>Kualitas</span><strong class="mono">PSNR &gt; 45 dB</strong></div>
                <div class="cert-row"><span>Pemilik</span><strong>Arsip Digital</strong></div>
                <div class="cert-foot">
                  <svg viewBox="0 0 16 16" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 8.4 3 3 7-7" /></svg>
                  Integritas piksel terverifikasi
                </div>
              </article>
            </div>
    
            <aside class="hero-aside hero-aside--right reveal" style="--d: 200ms">
              <span class="eyebrow eyebrow--tiny">Tingkat Deteksi</span>
              <div class="big-metric" aria-label="99.9 persen akurasi lokalisasi manipulasi piksel">99.9<span>%</span></div>
              <p>Akurasi lokalisasi<br />manipulasi piksel</p>
              <a class="text-link" href="#uji-serangan">
                Lihat hasil uji
                <svg viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 4v11M5.5 11 10 15.5 14.5 11" /></svg>
              </a>
            </aside>
          </div>
    
          <div class="container hero-foot reveal" style="--d: 260ms">
            <a class="btn btn-white btn-lg" href="{{ route('studio.embed') }}">
              Lindungi Citra Sekarang
              <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
            </a>
            <h1 class="hero-title" id="hero-title">Jaga Keaslian Setiap Piksel, Lindungi Karya Digital dari Pembajakan.</h1>
            <p class="hero-sub">Sekali citra tersebar di internet, jejak kepemilikan dan keasliannya rentan hilang. Tanamkan perlindungan tak kasat mata sebelum karya dan bukti digital Anda disalahgunakan.</p>
          </div>
          <div class="hero-cut" aria-hidden="true"></div>
        </section>
    
        <!-- ============================== CARA KERJA ============================== -->
        <section class="section work" id="cara-kerja" aria-labelledby="work-title">
          <div class="container work-grid">
            <div class="work-copy reveal" id="tentang-metode">
              <span class="eyebrow"><i class="eyebrow__dot" aria-hidden="true"></i>Fitur Utama · Fragile Watermarking</span>
              <h2 class="h-upper" id="work-title">Proteksi Dokumen &amp; Karya Citra Secara Tersembunyi</h2>
              <p>Label watermark yang tercetak di pojok gambar mudah hilang begitu karya dipotong, diperkecil, atau ditempel ulang. VeriMark memindahkan perlindungan itu <strong>ke dalam piksel</strong>: pola biner fragil ditanam pada bit Least Significant, sehingga tetap tak kasat mata namun sulit dihilangkan tanpa jejak.</p>
              <p>Saat citra diperiksa, pola tersebut diekstraksi dan dibandingkan dengan referensi. Perbedaan sekecil satu bit sudah cukup untuk menandai lokasi manipulasi — bukan sekadar menilai “asli” atau “palsu”.</p>
    
              <ul class="method-list">
                <li>
                  <span class="method-icon" aria-hidden="true">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="2.6" y="2.6" width="5.2" height="5.2" rx="1.2" /><rect x="12.2" y="2.6" width="5.2" height="5.2" rx="1.2" fill="currentColor" fill-opacity=".16" /><rect x="2.6" y="12.2" width="5.2" height="5.2" rx="1.2" fill="currentColor" fill-opacity=".16" /><rect x="12.2" y="12.2" width="5.2" height="5.2" rx="1.2" /></svg>
                  </span>
                  <span><strong>LSB kanal merah</strong> — satu bit per piksel, pergeseran warna hanya ±1 tingkat.</span>
                </li>
                <li>
                  <span class="method-icon" aria-hidden="true">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M3 14.6 7.2 8l3 4 2.2-3 4.6 5.6z" /><circle cx="6.4" cy="5.6" r="1.7" /></svg>
                  </span>
                  <span><strong>Otsu &amp; tiling</strong> — logo diubah menjadi pola biner, lalu diulang seukuran citra.</span>
                </li>
                <li>
                  <span class="method-icon" aria-hidden="true">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="9" r="5.4" /><path d="m13 13 4 4" /><path d="m6.7 9.2 1.5 1.5 2.6-3" /></svg>
                  </span>
                  <span><strong>Verifikasi XOR</strong> — selisih bit dipetakan sebagai area termanipulasi.</span>
                </li>
              </ul>
    
              <a class="text-link text-link--lg" href="#uji-serangan">
                Coba simulator verifikasi
                <svg viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
              </a>
            </div>
    
            <div class="work-visual reveal" id="uji-serangan" style="--d: 140ms">
              <div class="app-frame">
                <div class="app-chrome">
                  <span class="chrome-dots" aria-hidden="true"><i></i><i></i><i></i></span>
                  <span class="chrome-url">verimark.app/studio</span>
                  <span class="chrome-tag">DEMO</span>
                </div>
    
                <div class="app-tabs">
                  <span class="app-tab is-active">Embed</span>
                  <span class="app-tab">Simulate</span>
                  <span class="app-tab">Verify</span>
                </div>
    
                <div class="app-body">
                  <div class="app-preview">
                    <div class="app-preview__img" id="preview-stage">
                      <img src="{{ asset('assets/evidence.svg') }}" width="900" height="720" alt="Pratinjau citra di dalam antarmuka VeriMark." loading="lazy" decoding="async" />
                      <span class="preview-scan" aria-hidden="true"></span>
                      <span class="tamper-box tamper-box--a" aria-hidden="true"></span>
                      <span class="tamper-box tamper-box--b" aria-hidden="true"></span>
                      <span class="tamper-box tamper-box--c" aria-hidden="true"></span>
                      <span class="preview-file">citra_01.png</span>
                      <span class="preview-state" id="preview-state">
                        <i class="dot dot--green" aria-hidden="true"></i>
                        <span>ASLI · VERIFIED</span>
                      </span>
                    </div>
    
                    <div class="demo-switch" role="group" aria-label="Simulasi uji serangan">
                      <button type="button" class="demo-btn is-active" data-demo="clean" aria-pressed="true">Citra asli</button>
                      <button type="button" class="demo-btn" data-demo="attacked" aria-pressed="false">Setelah serangan</button>
                    </div>
                  </div>
    
                  <div class="app-panel">
                    <div class="app-panel__head">
                      <span class="app-logo" aria-hidden="true">V</span>
                      <div>
                        <strong>Watermark LSB</strong>
                        <small>logo-verimark.png</small>
                      </div>
                    </div>
                    <dl class="app-stats">
                      <div><dt>Status</dt><dd id="stat-status">VERIFIED</dd></div>
                      <div><dt>BER</dt><dd id="stat-ber">0.000%</dd></div>
                      <div><dt>PSNR</dt><dd>56.12 dB</dd></div>
                    </dl>
                    <a class="btn btn-primary btn-block" href="{{ route('studio.embed') }}">
                      Buka Studio
                      <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
                    </a>
                    <p class="app-note">Pratinjau demo. Unggah citra Anda di studio untuk hasil nyata.</p>
                  </div>
                </div>
                <p class="sr-only" id="demo-live" role="status" aria-live="polite"></p>
              </div>
    
              <div class="mini-badge mini-badge--embed">
                <span class="mini-icon mini-icon--blue" aria-hidden="true">
                  <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2.5" y="2.5" width="4" height="4" rx=".9" /><rect x="8" y="2.5" width="4" height="4" rx=".9" fill="currentColor" fill-opacity=".2" /><rect x="13.5" y="2.5" width="4" height="4" rx=".9" /><rect x="2.5" y="8" width="4" height="4" rx=".9" fill="currentColor" fill-opacity=".2" /><rect x="8" y="8" width="4" height="4" rx=".9" /><rect x="13.5" y="8" width="4" height="4" rx=".9" fill="currentColor" fill-opacity=".2" /><rect x="2.5" y="13.5" width="4" height="4" rx=".9" /><rect x="8" y="13.5" width="4" height="4" rx=".9" /><rect x="13.5" y="13.5" width="4" height="4" rx=".9" /></svg>
                </span>
                <span><strong>LSB EMBEDDER</strong><small>Penyisipan biner tanpa distorsi</small></span>
              </div>
    
              <div class="mini-badge mini-badge--tamper">
                <span class="mini-icon mini-icon--red" aria-hidden="true">
                  <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="10" r="6.2" /><path d="M10 1.8v2.4M10 15.8v2.4M1.8 10h2.4M15.8 10h2.4" /><path d="m8 8 4 4M12 8l-4 4" /></svg>
                </span>
                <span><strong>TAMPER DETECTOR</strong><small>Deteksi area edit otomatis</small></span>
              </div>
    
              <div class="mini-badge mini-badge--status" id="float-status">
                <span class="mini-icon mini-icon--green" aria-hidden="true">
                  <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m4.4 10.4 3.6 3.6 7.6-8" /></svg>
                </span>
                <span><strong id="float-status-title">STATUS: VERIFIED ✓</strong><small id="float-status-sub">Keaslian terbukti 100%</small></span>
              </div>
            </div>
          </div>
        </section>
    
        <!-- ============================== EDUKASI / DARK BANNER ============================== -->
        <section class="section awareness" id="edukasi" aria-labelledby="awareness-title">
          <div class="container">
            <div class="banner reveal">
              <div class="banner-notch" aria-hidden="true"></div>
              <div class="banner-emblem" aria-hidden="true">
                <span class="emblem-orbit"></span>
                <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round">
                  <circle cx="24" cy="24" r="15.5" />
                  <path d="M8.5 24h31M24 8.5c4.4 4 7 9.6 7 15.5S28.4 35.5 24 39.5c-4.4-4-7-9.6-7-15.5S19.6 12.5 24 8.5Z" />
                  <path d="M11.5 16.5c3.6 1.8 8 2.8 12.5 2.8s8.9-1 12.5-2.8M11.5 31.5c3.6-1.8 8-2.8 12.5-2.8s8.9 1 12.5 2.8" stroke-opacity=".7" />
                  <g fill="#8BD9FF" stroke="none">
                    <rect x="21" y="17" width="2.4" height="2.4" />
                    <rect x="24.4" y="17" width="2.4" height="2.4" opacity=".45" />
                    <rect x="21" y="20.4" width="2.4" height="2.4" opacity=".45" />
                    <rect x="24.4" y="20.4" width="2.4" height="2.4" />
                    <rect x="27.8" y="20.4" width="2.4" height="2.4" opacity=".7" />
                  </g>
                </svg>
              </div>
    
              <div class="banner-inner">
                <span class="eyebrow eyebrow--light">Edukasi HAKI</span>
                <h2 class="h-upper banner-title" id="awareness-title">Stop Pembajakan &amp; Manipulasi Citra Digital</h2>
                <p class="banner-copy">Jutaan gambar di internet mudah diunduh, disunting, dan diklaim tanpa izin. Tanpa perlindungan yang melekat pada piksel, kreator kehilangan hak cipta dan bukti digital kehilangan validitasnya.</p>
    
                <ul class="banner-quotes">
                  <li>
                    <svg viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 11.5c0-3 1.6-5.3 4.4-6.5l.7 1.5c-1.6.8-2.4 1.9-2.5 3.2h2.1v4.6H4zM12 11.5c0-3 1.6-5.3 4.4-6.5l.7 1.5c-1.6.8-2.4 1.9-2.5 3.2h2.1v4.6H12z" /></svg>
                    Karya digital mudah disalin, tetapi keasliannya tak tergantikan.
                  </li>
                  <li>
                    <svg viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M10 2.6 5.2 4.4v4.7c0 3.2 2 5.9 4.8 6.9 2.8-1 4.8-3.7 4.8-6.9V4.4z" /><path d="M10 7v3.2M10 12.6v.2" /></svg>
                    Tanpa jejak digital, bukti dan karya Anda mudah diklaim orang lain.
                  </li>
                  <li>
                    <svg viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="9" r="5.2" /><path d="m12.8 12.8 4 4" /><path d="m6.8 9.2 1.4 1.4 2.4-2.8" /></svg>
                    Invisible protection, visible trust — deteksi manipulasi hingga ke tingkat bit.
                  </li>
                </ul>
    
                <a class="btn btn-outline-light btn-lg" href="{{ route('studio.embed') }}">
                  Uji Keaslian Gambar Anda
                  <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
                </a>
              </div>
    
              <span class="banner-pixel banner-pixel--a" aria-hidden="true"></span>
              <span class="banner-pixel banner-pixel--b" aria-hidden="true"></span>
              <span class="banner-pixel banner-pixel--c" aria-hidden="true"></span>
              <span class="banner-pixel banner-pixel--d" aria-hidden="true"></span>
            </div>
          </div>
        </section>
    
        <!-- ============================== USE CASES ============================== -->
        <section class="section audience" aria-labelledby="audience-title">
          <div class="container">
            <header class="section-head reveal">
              <span class="eyebrow">Who We Serve</span>
              <h2 class="h-upper" id="audience-title">Untuk Siapa VeriMark Dirancang</h2>
              <p>Tiga kelompok yang paling sering menghadapi risiko klaim sepihak dan manipulasi bukti digital.</p>
            </header>
    
            <div class="audience-grid">
              <article class="audience-card reveal" style="--d: 40ms">
                <span class="audience-index" aria-hidden="true">01</span>
                <span class="audience-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M3.5 8.6h3.1L8.4 6h7.2l1.8 2.6h3.1a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1h-17a1 1 0 0 1-1-1v-9a1 1 0 0 1 1-1Z" /><circle cx="12" cy="13.7" r="3.4" /></svg>
                </span>
                <h3>Fotografer &amp; Ilustrator</h3>
                <p>Mencegah pencurian karya dan pembajakan portofolio sebelum distribusi publik.</p>
                <div class="tag-row"><span>Portofolio</span><span>Karya cetak</span></div>
              </article>
    
              <article class="audience-card reveal" style="--d: 120ms">
                <span class="audience-index" aria-hidden="true">02</span>
                <span class="audience-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M4 7.5h16v12H4z" /><path d="M4 7.5 6.4 4h11.2L20 7.5" /><path d="M9.5 12.5h5M9.5 15.5h3" stroke-linecap="round" /></svg>
                </span>
                <h3>Arsiparis &amp; Auditor Digital</h3>
                <p>Menjaga keaslian foto bukti lapangan dan hasil scan dokumen dari rekayasa deletion atau insertion.</p>
                <div class="tag-row"><span>Bukti lapangan</span><span>Scan dokumen</span></div>
              </article>
    
              <article class="audience-card reveal" style="--d: 200ms">
                <span class="audience-index" aria-hidden="true">03</span>
                <span class="audience-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.2 3.8 7.5v5c0 4.4 3.4 7.8 8.2 9.1 4.8-1.3 8.2-4.7 8.2-9.1v-5z" /><path d="m8.3 12.1 2.4 2.4 4.9-5.3" /></svg>
                </span>
                <h3>Mahasiswa &amp; Peneliti Keamanan Siber</h3>
                <p>Sarana pembelajaran dan pengujian langsung algoritma fragile watermarking serta analisis tamper localization.</p>
                <div class="tag-row"><span>Riset LSB</span><span>Lab keamanan</span></div>
              </article>
            </div>
          </div>
        </section>
      </main>
    
      <!-- ============================== FOOTER ============================== -->
      <footer class="site-footer">
        <div class="container footer-grid">
          <div class="footer-brand">
            <a class="brand brand--footer" href="#top" aria-label="VeriMark, kembali ke atas">
              <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round">
                  <path d="M12 2.7 5 5.3v5.5c0 4.4 2.9 8.1 7 9.5 4.1-1.4 7-5.1 7-9.5V5.3z" />
                  <rect x="9.1" y="9.1" width="2.6" height="2.6" fill="#A8D8F8" stroke="none" />
                  <rect x="12.3" y="9.1" width="2.6" height="2.6" fill="#FFFFFF" stroke="none" />
                  <rect x="9.1" y="12.3" width="2.6" height="2.6" fill="#FFFFFF" stroke="none" />
                  <rect x="12.3" y="12.3" width="2.6" height="2.6" fill="#6FD0FF" stroke="none" />
                </svg>
              </span>
              <span class="brand-name">VERIMARK</span>
            </a>
            <p>Sistem integritas &amp; tamper proofing bukti digital berbasis <em>fragile watermarking</em> LSB.</p>
            <span class="footer-course">Proyek mata kuliah · Pengantar Keamanan Siber</span>
          </div>
    
          <nav class="footer-col" aria-label="Modul aplikasi">
            <h3>Modul Aplikasi</h3>
            <a href="{{ route('studio.embed') }}">Watermark Embedder</a>
            <a href="{{ route('studio.embed') }}">Attack Simulator</a>
            <a href="{{ route('studio.embed') }}">Verify &amp; Tamper Map</a>
          </nav>
    
          <nav class="footer-col" aria-label="Tautan halaman">
            <h3>Jelajahi</h3>
            <a href="#cara-kerja">Cara Kerja</a>
            <a href="#uji-serangan">Uji Serangan</a>
            <a href="#edukasi">Edukasi HAKI</a>
            <a href="#tentang-metode">Tentang Metode</a>
          </nav>
    
          <div class="footer-col footer-note">
            <h3>Catatan Penting</h3>
            <p>Simpan hasil sebagai <strong>PNG</strong>. Kompresi JPG/WebP mengubah bit LSB dan terbaca sebagai manipulasi.</p>
            <p class="footer-metrics">PSNR 55.89–56.26 dB · BER 0% pada citra utuh</p>
          </div>
        </div>
    
        <div class="container footer-bottom">
          <p>© <span id="year">2026</span> VeriMark. Hak cipta atas karya digital tetap milik penciptanya.</p>
          <p>Dibangun dengan PHP · Laravel · GD · SQLite</p>
        </div>
      </footer>
@endsection

@push('scripts')
    <script src="{{ asset('js/landing.js') }}" defer></script>
@endpush
