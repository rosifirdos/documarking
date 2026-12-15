@extends('layouts.site')

@section('title', 'VeriMark — Jaga Keaslian Citra & Dokumen Digital')
@section('description', 'VeriMark adalah sistem integritas dan tamper proofing bukti digital untuk citra dan dokumen. Sisipkan fragile watermarking LSB pada gambar serta watermark transparan pada PDF & DOCX, lalu deteksi manipulasi hingga tingkat piksel dan berkas.')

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
            <a href="#modul">Modul</a>
          </nav>
    
          <div class="nav-action">
            <button class="btn btn-primary btn-nav nav-dropdown-toggle" type="button" id="nav-proteksi-toggle" aria-expanded="false" aria-controls="nav-proteksi-menu" aria-haspopup="true">
              Mulai Proteksi
              <svg class="i-chevron" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5.5 7.5 4.5 4.5 4.5-4.5" /></svg>
            </button>
            <div class="nav-dropdown" id="nav-proteksi-menu" hidden>
              <a class="nav-dropdown__item" href="{{ route('studio.embed') }}">
                <span class="nav-dropdown__icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><rect x="3.5" y="4.5" width="17" height="15" rx="2.5" /><path d="m4 16 4.8-4.8a2 2 0 0 1 2.8 0L20 19.5" /><circle cx="15.5" cy="9" r="1.6" /></svg>
                </span>
                <span class="nav-dropdown__copy">
                  <strong>Citra Digital</strong>
                  <small>PNG, JPG, WebP · watermark LSB</small>
                </span>
              </a>
              <a class="nav-dropdown__item" href="{{ route('dokumen.lindungi') }}">
                <span class="nav-dropdown__icon nav-dropdown__icon--doc" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 3.2h7.2l4 4v13.6h-11.2z" /><path d="M13.7 3.2v4h4" /><path d="M9.2 12h5.6M9.2 15.2h4.2" /></svg>
                </span>
                <span class="nav-dropdown__copy">
                  <strong>Dokumen PDF &amp; DOCX</strong>
                  <small>Watermark transparan + SHA-256</small>
                </span>
              </a>
            </div>
          </div>
    
          <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="mobile-menu" aria-label="Buka menu navigasi">
            <span></span><span></span><span></span>
          </button>
        </div>
    
        <div class="mobile-menu" id="mobile-menu" hidden>
          <nav aria-label="Navigasi seluler">
            <a href="#cara-kerja">Cara Kerja</a>
            <a href="#modul">Modul</a>
            <div class="mobile-proteksi">
              <span class="mobile-proteksi__label">Mulai Watermarking</span>
              <a class="btn btn-primary" href="{{ route('studio.embed') }}">
                <svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"><rect x="3.5" y="4.5" width="17" height="15" rx="2.5" /><path d="m4 16 4.8-4.8a2 2 0 0 1 2.8 0L20 19.5" /><circle cx="15.5" cy="9" r="1.6" /></svg>
                Citra Digital
              </a>
              <a class="btn btn-outline-navy" href="{{ route('dokumen.lindungi') }}">
                <svg class="btn-icon" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 3.2h7.2l4 4v13.6h-11.2z" /><path d="M13.7 3.2v4h4" /><path d="M9.2 12h5.6M9.2 15.2h4.2" /></svg>
                Dokumen PDF &amp; DOCX
              </a>
            </div>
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
              <p>VeriMark membantu kreator, arsiparis, dan auditor mencegah klaim sepihak serta manipulasi citra dan dokumen bukti digital.</p>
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
                <span class="integrity-badge__text"><strong>100%</strong> Integritas Piksel &amp; Dokumen</span>
              </div>
    
              <figure class="hero-photo">
                <div class="hero-photo__frame">
                  <img src="{{ asset('assets/evidence.svg') }}" width="900" height="720" alt="Ilustrasi citra pegunungan biru es sebagai contoh karya digital yang dilindungi watermark, mewakili perlindungan citra dan dokumen." fetchpriority="high" decoding="async" />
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
                <h3>Sisipkan Watermark Tanpa Merusak Tampilan</h3>
                <p>Pola biner masuk ke bit LSB kanal merah untuk citra, atau lapisan transparan penuh di setiap halaman PDF &amp; DOCX — tak kasat mata tanpa mengubah tampilan.</p>
                <span class="micro-meta"><i class="dot dot--green" aria-hidden="true"></i>PSNR 56.12 dB · BER 0%</span>
              </article>
    
              <article class="float-card float-card--right">
                <div class="cert-head">
                  <span class="cert-title">
                    <svg viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M10 2.4 4.6 4.5v4.2c0 3.4 2.2 6.2 5.4 7.3 3.2-1.1 5.4-3.9 5.4-7.3V4.5z" /><path d="m7.7 9.5 1.7 1.7 3.2-3.4" /></svg>
                    Sertifikat Integritas
                  </span>
                  <span class="cert-id">VM-0142</span>
                </div>
                <div class="cert-row"><span>Status</span><strong class="pill pill--green">LSB + SHA-256</strong></div>
                <div class="cert-row"><span>Kualitas</span><strong class="mono">PSNR &gt; 45 dB</strong></div>
                <div class="cert-row"><span>Cakupan</span><strong>Citra &amp; Dokumen</strong></div>
                <div class="cert-foot">
                  <svg viewBox="0 0 16 16" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 8.4 3 3 7-7" /></svg>
                  Integritas piksel &amp; berkas terverifikasi
                </div>
              </article>
            </div>
    
            <aside class="hero-aside hero-aside--right reveal" style="--d: 200ms">
              <span class="eyebrow eyebrow--tiny">Tingkat Deteksi</span>
              <div class="big-metric" aria-label="99.9 persen akurasi lokalisasi manipulasi piksel">99.9<span>%</span></div>
              <p>Akurasi lokalisasi<br />manipulasi piksel citra</p>
              <a class="text-link" href="#uji-serangan">
                Lihat hasil uji
                <svg viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10 4v11M5.5 11 10 15.5 14.5 11" /></svg>
              </a>
            </aside>
          </div>
    
          <div class="container hero-foot reveal" style="--d: 260ms">
            <div class="hero-cta">
              <a class="btn btn-white btn-lg" href="{{ route('studio.embed') }}">
                Lindungi Citra Sekarang
                <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
              </a>
              <a class="btn btn-outline-navy btn-lg" href="{{ route('dokumen.lindungi') }}">
                Lindungi Dokumen Sekarang
                <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
              </a>
            </div>
            <h1 class="hero-title" id="hero-title">Jaga Keaslian Setiap Piksel &amp; Halaman Dokumen, Lindungi Karya Digital dari Pembajakan.</h1>
            <p class="hero-sub">Sekali citra atau dokumen tersebar di internet, jejak kepemilikan dan keasliannya rentan hilang. VeriMark menanamkan perlindungan tak kasat mata pada piksel gambar serta halaman PDF &amp; DOCX sebelum karya dan bukti digital Anda disalahgunakan.</p>
            <div class="hero-formats" aria-label="Format yang didukung">
              <span class="format-chip"><i class="dot dot--blue" aria-hidden="true"></i>Citra · PNG, JPG, WebP</span>
              <span class="format-chip"><i class="dot dot--green" aria-hidden="true"></i>Dokumen · PDF &amp; DOCX</span>
            </div>
          </div>
          <div class="hero-cut" aria-hidden="true"></div>
        </section>
    
        <!-- ============================== CARA KERJA ============================== -->
        <section class="section work" id="cara-kerja" aria-labelledby="work-title">
          <div class="container work-grid">
            <div class="work-copy reveal" id="tentang-metode">
              <h2 class="h-upper" id="work-title">Proteksi Dokumen &amp; Karya Citra Secara Tersembunyi</h2>
              <p>Label watermark yang tercetak di pojok gambar atau footer dokumen mudah hilang begitu karya dipotong, diperkecil, atau halaman disusun ulang. VeriMark memindahkan perlindungan itu <strong>ke dalam berkas</strong>: pola biner fragil ditanam pada bit Least Significant citra, sementara dokumen PDF &amp; DOCX membawa lapisan pola transparan penuh di setiap halaman.</p>
              <p>Saat berkas diperiksa, pola diekstraksi dan dibandingkan dengan referensi. Pada citra, perbedaan sekecil satu bit sudah cukup untuk menandai lokasi manipulasi. Pada dokumen, selisih pola (BER) dan kecocokan hash SHA-256 di registry menentukan status <strong>VERIFIED</strong> atau <strong>TAMPERED</strong>.</p>
    
              <ul class="method-list">
                <li>
                  <span class="method-icon" aria-hidden="true">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6"><rect x="2.6" y="2.6" width="5.2" height="5.2" rx="1.2" /><rect x="12.2" y="2.6" width="5.2" height="5.2" rx="1.2" fill="currentColor" fill-opacity=".16" /><rect x="2.6" y="12.2" width="5.2" height="5.2" rx="1.2" fill="currentColor" fill-opacity=".16" /><rect x="12.2" y="12.2" width="5.2" height="5.2" rx="1.2" /></svg>
                  </span>
                  <span><strong>LSB kanal merah (citra)</strong> — satu bit per piksel, pergeseran warna hanya ±1 tingkat.</span>
                </li>
                <li>
                  <span class="method-icon" aria-hidden="true">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M5.5 2.8h6.2l3.3 3.3v11.1h-9.5z" /><path d="M11.7 2.8v3.3h3.3" /><path d="M7.8 10h4.9M7.8 12.7h3.6" /></svg>
                  </span>
                  <span><strong>Lapisan transparan PDF &amp; DOCX</strong> — logo diubah menjadi pola biner dan dirender alpha 0 di tiap halaman.</span>
                </li>
                <li>
                  <span class="method-icon" aria-hidden="true">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M3.5 10h13M6.2 6.8h7.6M6.2 13.2h7.6" /><circle cx="10" cy="10" r="1.1" fill="currentColor" /></svg>
                  </span>
                  <span><strong>Zero-width text (DOCX)</strong> — penanda tak terlihat di antara kata untuk melacak salinan yang bocor.</span>
                </li>
                <li>
                  <span class="method-icon" aria-hidden="true">
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="9" r="5.4" /><path d="m13 13 4 4" /><path d="m6.7 9.2 1.5 1.5 2.6-3" /></svg>
                  </span>
                  <span><strong>Verifikasi XOR &amp; SHA-256</strong> — selisih bit dipetakan sebagai area termanipulasi; hash berkas dicocokkan dengan registry.</span>
                </li>
              </ul>
    
              <a class="text-link text-link--lg" href="{{ route('studio.verify') }}">
                Coba verifikasi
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
                    <div class="demo-modes" role="group" aria-label="Pilih media demo">
                      <button type="button" class="mode-btn is-active" data-mode="image" aria-pressed="true">Citra</button>
                      <button type="button" class="mode-btn" data-mode="document" aria-pressed="false">Dokumen</button>
                    </div>

                    <div class="app-preview__img" id="preview-stage" data-studio-image="{{ route('studio.embed') }}" data-studio-document="{{ route('dokumen.lindungi') }}">
                      <div class="demo-media demo-media--image" data-demo-view="image">
                        <img id="demo-image" src="{{ asset('assets/evidence.svg') }}" width="900" height="720" alt="Pratinjau citra di dalam antarmuka VeriMark." loading="lazy" decoding="async" />
                        <span class="tamper-box tamper-box--a" aria-hidden="true"></span>
                        <span class="tamper-box tamper-box--b" aria-hidden="true"></span>
                        <span class="tamper-box tamper-box--c" aria-hidden="true"></span>
                      </div>

                      <div class="demo-media demo-media--doc" data-demo-view="document" hidden>
                        <div class="doc-page" aria-hidden="true">
                          <span class="doc-kicker">PERJANJIAN KERJA SAMA</span>
                          <span class="doc-line doc-line--title"></span>
                          <span class="doc-line"></span>
                          <span class="doc-line doc-line--w80"></span>
                          <span class="doc-line"></span>
                          <span class="doc-line doc-line--w60"></span>
                          <span class="doc-line"></span>
                          <span class="doc-line doc-line--w75"></span>
                          <span class="doc-sign"><span></span><span></span></span>
                        </div>
                        <span class="doc-layer-chip">alpha 0 · watermark layer</span>
                        <span class="tamper-box tamper-box--a" aria-hidden="true"></span>
                        <span class="tamper-box tamper-box--b" aria-hidden="true"></span>
                        <span class="tamper-box tamper-box--c" aria-hidden="true"></span>
                      </div>

                      <span class="preview-scan" aria-hidden="true"></span>
                      <span class="preview-file" id="preview-file">citra_01.png</span>
                      <span class="preview-state" id="preview-state">
                        <i class="dot dot--green" aria-hidden="true"></i>
                        <span>ASLI · VERIFIED</span>
                      </span>
                    </div>
    
                    <div class="demo-switch" role="group" aria-label="Simulasi perubahan media">
                      <button type="button" class="demo-btn is-active" data-demo="clean" aria-pressed="true">Media asli</button>
                      <button type="button" class="demo-btn" data-demo="attacked" aria-pressed="false">Setelah diubah</button>
                    </div>
                  </div>
    
                  <div class="app-panel">
                    <div class="app-panel__head">
                      <span class="app-logo" aria-hidden="true">V</span>
                      <div>
                        <strong id="app-panel-title">Watermark LSB</strong>
                        <small id="app-panel-file">logo-verimark.png</small>
                      </div>
                    </div>
                    <dl class="app-stats">
                      <div><dt>Status</dt><dd id="stat-status">VERIFIED</dd></div>
                      <div><dt id="stat-label-ber">BER</dt><dd id="stat-ber">0.000%</dd></div>
                      <div><dt id="stat-label-extra">PSNR</dt><dd id="stat-extra">56.12 dB</dd></div>
                    </dl>
                    <a class="btn btn-primary btn-block" id="demo-cta" href="{{ route('studio.embed') }}">
                      <span id="demo-cta-label">Buka Studio Citra</span>
                      <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
                    </a>
                    <p class="app-note" id="demo-note">Pratinjau demo. Unggah citra Anda di studio untuk hasil nyata.</p>
                  </div>
                </div>
                <p class="sr-only" id="demo-live" role="status" aria-live="polite"></p>
              </div>
    
              <div class="mini-badge mini-badge--embed">
                <span class="mini-icon mini-icon--blue" aria-hidden="true">
                  <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2.5" y="2.5" width="4" height="4" rx=".9" /><rect x="8" y="2.5" width="4" height="4" rx=".9" fill="currentColor" fill-opacity=".2" /><rect x="13.5" y="2.5" width="4" height="4" rx=".9" /><rect x="2.5" y="8" width="4" height="4" rx=".9" fill="currentColor" fill-opacity=".2" /><rect x="8" y="8" width="4" height="4" rx=".9" /><rect x="13.5" y="8" width="4" height="4" rx=".9" fill="currentColor" fill-opacity=".2" /><rect x="2.5" y="13.5" width="4" height="4" rx=".9" /><rect x="8" y="13.5" width="4" height="4" rx=".9" /><rect x="13.5" y="13.5" width="4" height="4" rx=".9" /></svg>
                </span>
                <span><strong>INVISIBLE WATERMARK</strong><small>LSB citra · lapisan alpha-0 dokumen</small></span>
              </div>
    
              <div class="mini-badge mini-badge--tamper">
                <span class="mini-icon mini-icon--red" aria-hidden="true">
                  <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="10" r="6.2" /><path d="M10 1.8v2.4M10 15.8v2.4M1.8 10h2.4M15.8 10h2.4" /><path d="m8 8 4 4M12 8l-4 4" /></svg>
                </span>
                <span><strong>TAMPER DETECTOR</strong><small>Edit piksel &amp; perubahan hash dokumen</small></span>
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

        <!-- ============================== MODUL ============================== -->
        <section class="section modules" id="modul" aria-labelledby="modules-title">
          <div class="container">
            <header class="section-head reveal">
              <h2 class="h-upper" id="modules-title">Citra Digital &amp; Dokumen dalam Satu Platform</h2>
              <p>Pilih alur sesuai berkas Anda. Keduanya memakai pola logo yang sama sebagai watermark tak kasat mata dengan mekanisme verifikasi yang disesuaikan.</p>
            </header>

            <div class="module-grid">
              <article class="module-card reveal" style="--d: 40ms">
                <div class="module-head">
                  <span class="module-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><rect x="3.5" y="4.5" width="17" height="15" rx="2.5" /><path d="m4 16 4.8-4.8a2 2 0 0 1 2.8 0L20 19.5" /><circle cx="15.5" cy="9" r="1.6" /></svg>
                  </span>
                  <span class="module-badge">Studio Citra</span>
                </div>
                <h3>Perlindungan Citra Digital</h3>
                <p>Fragile watermarking LSB pada kanal merah untuk foto, ilustrasi, dan bukti lapangan — dengan peta lokalisasi manipulasi hingga tingkat piksel.</p>
                <ul class="module-list">
                  <li>Format PNG, JPG, dan WebP</li>
                  <li>PSNR &gt; 45 dB, tampilan nyaris tanpa perubahan</li>
                  <li>Tamper map untuk perubahan brightness, deletion, insertion</li>
                  <li>Verifikasi BER dan simulasi perubahan interaktif</li>
                </ul>
                <div class="module-actions">
                  <a class="btn btn-primary" href="{{ route('studio.embed') }}">
                    Buka Studio Citra
                    <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
                  </a>
                  <a class="text-link" href="{{ route('studio.verify') }}">Verifikasi citra</a>
                </div>
              </article>

              <article class="module-card module-card--doc reveal" style="--d: 120ms">
                <div class="module-head">
                  <span class="module-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M6.5 3.2h7.2l4 4v13.6h-11.2z" /><path d="M13.7 3.2v4h4" /><path d="M9.2 12h5.6M9.2 15.2h4.2" /></svg>
                  </span>
                  <span class="module-badge module-badge--doc">Studio Dokumen</span>
                </div>
                <h3>Perlindungan Dokumen PDF &amp; DOCX</h3>
                <p>Watermark transparan penuh di setiap halaman plus registry SHA-256, dilengkapi pelacakan kebocoran lewat penanda teks zero-width pada DOCX.</p>
                <ul class="module-list">
                  <li>PDF &amp; DOCX maks. 25 MB, hingga 200 halaman</li>
                  <li>Lapisan alpha 0 — dokumen tetap bisa dibuka &amp; diedit</li>
                  <li>Zero-width text melacak salinan teks DOCX</li>
                  <li>Verifikasi BER pola + kecocokan hash registry</li>
                </ul>
                <div class="module-actions">
                  <a class="btn btn-primary" href="{{ route('dokumen.lindungi') }}">
                    Buka Studio Dokumen
                    <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
                  </a>
                  <a class="text-link" href="{{ route('dokumen.lacak') }}">Lacak kebocoran</a>
                </div>
              </article>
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
                <h2 class="h-upper banner-title" id="awareness-title">Stop Pembajakan &amp; Manipulasi Citra dan Dokumen Digital</h2>
                <p class="banner-copy">Gambar dan dokumen di internet mudah diunduh, disunting, lalu diklaim tanpa izin. Tanpa perlindungan yang melekat pada piksel dan halaman berkas, kreator kehilangan hak cipta dan bukti digital kehilangan validitasnya.</p>
    
                <ul class="banner-quotes">
                  <li>
                    <svg viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 11.5c0-3 1.6-5.3 4.4-6.5l.7 1.5c-1.6.8-2.4 1.9-2.5 3.2h2.1v4.6H4zM12 11.5c0-3 1.6-5.3 4.4-6.5l.7 1.5c-1.6.8-2.4 1.9-2.5 3.2h2.1v4.6H12z" /></svg>
                    Karya dan dokumen digital mudah disalin, tetapi keasliannya tak tergantikan.
                  </li>
                  <li>
                    <svg viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M10 2.6 5.2 4.4v4.7c0 3.2 2 5.9 4.8 6.9 2.8-1 4.8-3.7 4.8-6.9V4.4z" /><path d="M10 7v3.2M10 12.6v.2" /></svg>
                    Tanpa jejak digital, gambar serta dokumen Anda mudah diklaim atau diubah orang lain.
                  </li>
                  <li>
                    <svg viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="9" r="5.2" /><path d="m12.8 12.8 4 4" /><path d="m6.8 9.2 1.4 1.4 2.4-2.8" /></svg>
                    Invisible protection, visible trust — deteksi manipulasi piksel dan perubahan hash dokumen.
                  </li>
                </ul>
    
                <div class="banner-actions">
                  <a class="btn btn-outline-light btn-lg" href="{{ route('studio.embed') }}">
                    Lindungi Citra Anda
                    <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
                  </a>
                  <a class="btn btn-outline-light btn-lg" href="{{ route('dokumen.lindungi') }}">
                    Lindungi Dokumen Anda
                    <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
                  </a>
                </div>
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
              <h2 class="h-upper" id="audience-title">Untuk Siapa VeriMark Dirancang</h2>
              <p>Tiga kelompok yang paling sering menghadapi risiko klaim sepihak dan manipulasi citra maupun dokumen bukti digital.</p>
            </header>
    
            <div class="audience-grid">
              <article class="audience-card reveal" style="--d: 40ms">
                <span class="audience-index" aria-hidden="true">01</span>
                <span class="audience-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M3.5 8.6h3.1L8.4 6h7.2l1.8 2.6h3.1a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1h-17a1 1 0 0 1-1-1v-9a1 1 0 0 1 1-1Z" /><circle cx="12" cy="13.7" r="3.4" /></svg>
                </span>
                <h3>Fotografer &amp; Ilustrator</h3>
                <p>Mencegah pencurian karya dan pembajakan portofolio gambar sebelum distribusi publik.</p>
                <div class="tag-row"><span>Portofolio</span><span>Karya cetak</span></div>
              </article>
    
              <article class="audience-card reveal" style="--d: 120ms">
                <span class="audience-index" aria-hidden="true">02</span>
                <span class="audience-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"><path d="M4 7.5h16v12H4z" /><path d="M4 7.5 6.4 4h11.2L20 7.5" /><path d="M9.5 12.5h5M9.5 15.5h3" stroke-linecap="round" /></svg>
                </span>
                <h3>Arsiparis, Legal &amp; Auditor Digital</h3>
                <p>Menjaga keaslian foto bukti lapangan dan dokumen PDF/DOCX seperti kontrak, laporan, serta hasil scan dari penyuntingan diam-diam.</p>
                <div class="tag-row"><span>PDF &amp; DOCX</span><span>Bukti lapangan</span><span>Lacak bocor</span></div>
              </article>
    
              <article class="audience-card reveal" style="--d: 200ms">
                <span class="audience-index" aria-hidden="true">03</span>
                <span class="audience-icon" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3.2 3.8 7.5v5c0 4.4 3.4 7.8 8.2 9.1 4.8-1.3 8.2-4.7 8.2-9.1v-5z" /><path d="m8.3 12.1 2.4 2.4 4.9-5.3" /></svg>
                </span>
                <h3>Mahasiswa &amp; Peneliti Keamanan Siber</h3>
                <p>Sarana pembelajaran fragile watermarking citra, watermark dokumen, serta pelacakan kebocoran berbasis zero-width text.</p>
                <div class="tag-row"><span>Riset LSB</span><span>Zero-width</span><span>Lab keamanan</span></div>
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
            <p>Sistem integritas &amp; tamper proofing citra dan dokumen digital berbasis <em>fragile watermarking</em> LSB, lapisan transparan PDF/DOCX, dan penanda teks zero-width.</p>
            <span class="footer-course">Proyek mata kuliah · Pengantar Keamanan Siber</span>
          </div>
    
          <nav class="footer-col" aria-label="Modul aplikasi">
            <h3>Modul Aplikasi</h3>
            <a href="{{ route('studio.embed') }}">Studio Citra</a>
            <a href="{{ route('dokumen.lindungi') }}">Studio Dokumen</a>
            <a href="{{ route('dokumen.verifikasi') }}">Verifikasi Dokumen</a>
            <a href="{{ route('dokumen.lacak') }}">Lacak Kebocoran</a>
          </nav>
    
          <nav class="footer-col" aria-label="Tautan halaman">
            <h3>Jelajahi</h3>
            <a href="#cara-kerja">Cara Kerja</a>
            <a href="#modul">Modul Proteksi</a>
            <a href="#uji-serangan">Cek Perubahan</a>
            <a href="#edukasi">Edukasi HAKI</a>
          </nav>
    
          <div class="footer-col footer-note">
            <h3>Catatan Penting</h3>
            <p>Simpan hasil citra sebagai <strong>PNG</strong>. Kompresi JPG/WebP mengubah bit LSB dan terbaca sebagai manipulasi.</p>
            <p>Dokumen PDF &amp; DOCX tetap dapat dibuka dan diedit; setiap perubahan mengubah hash registry.</p>
            <p class="footer-metrics">PSNR 55.89–56.26 dB · BER 0% · SHA-256 registry</p>
          </div>
        </div>
    
        <div class="container footer-bottom">
          <p>© <span id="year">2026</span> VeriMark. Hak cipta atas karya dan dokumen digital tetap milik penciptanya.</p>
          <p>Dibangun dengan PHP · Laravel · GD · FPDI/TCPDF · SQLite</p>
        </div>
      </footer>
@endsection

@push('scripts')
    <script src="{{ asset('js/landing.js') }}" defer></script>
@endpush
