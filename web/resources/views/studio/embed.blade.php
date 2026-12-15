@extends('layouts.studio')

@section('title', 'Sisipkan Watermark — VeriMark Studio')

@section('studio')
    <div class="studio-intro">
        <div>
            <span class="eyebrow eyebrow--tiny">Langkah 01 — Embedder</span>
            <h1>Sisipkan perlindungan tak kasat mata</h1>
            <p>
                Logo diubah menjadi pola biner, digandakan hingga seukuran citra, lalu disisipkan
                ke bit Least Significant Bit kanal merah. Satu piksel menyimpan satu bit sehingga
                lokasi manipulasi nanti bisa dipetakan presisi.
            </p>
        </div>
    </div>

    <div class="studio-grid">
        <section class="panel" aria-labelledby="embed-form-title">
            <div class="panel-head">
                <h2 id="embed-form-title">Unggah citra &amp; logo</h2>
                <p>PNG, JPG, BMP, atau WebP. Citra besar diperkecil hingga sisi terpanjang {{ config('watermark.max_edge') }} piksel.</p>
            </div>

            <form class="panel-body" method="POST" action="{{ route('studio.embed.store') }}" enctype="multipart/form-data" data-busy-form>
                @csrf

                <div class="field">
                    <label class="label" for="image">Citra yang dilindungi</label>
                    <label class="dropzone" for="image">
                        <input id="image" name="image" type="file" accept=".png,.jpg,.jpeg,.bmp,.webp" required data-file-input />
                        <span class="dropzone-inner">
                            <span class="dropzone-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 16V5" />
                                    <path d="m7.5 9.5 4.5-4.5 4.5 4.5" />
                                    <path d="M4.5 15v3a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3" />
                                </svg>
                            </span>
                            <span>
                                <span class="dropzone-title">Klik untuk memilih berkas citra</span>
                                <span class="dropzone-sub">Maksimal 12 MB · hasil akhir selalu PNG lossless</span>
                            </span>
                        </span>
                    </label>
                    <span class="file-name" data-file-name hidden></span>
                </div>

                <div class="field">
                    <span class="label">Logo watermark</span>
                    <div class="choice-row">
                        <label class="choice">
                            <input type="radio" name="logo_source" value="sample" @checked(old('logo_source', 'sample') === 'sample') data-logo-source />
                            <span class="choice-title">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M12 3.4 5.6 5.7v5.1c0 4.1 2.7 7.5 6.4 8.8 3.7-1.3 6.4-4.7 6.4-8.8V5.7z" />
                                </svg>
                                Logo sampel
                            </span>
                            <span class="choice-sub">Perisai VeriMark bawaan</span>
                        </label>
                        <label class="choice">
                            <input type="radio" name="logo_source" value="upload" @checked(old('logo_source') === 'upload') data-logo-source />
                            <span class="choice-title">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3.5" y="4.5" width="17" height="15" rx="2.5" />
                                    <path d="m4 16 4.8-4.8a2 2 0 0 1 2.8 0L20 19.5" />
                                    <circle cx="15.5" cy="9" r="1.6" />
                                </svg>
                                Unggah logo
                            </span>
                            <span class="choice-sub">PNG/JPG, idealnya hitam-putih</span>
                        </label>
                    </div>

                    <div class="logo-swatch {{ old('logo_source') === 'upload' ? 'is-visible' : '' }}" data-logo-upload>
                        <img src="{{ asset('assets/sample-logo.png') }}" alt="" aria-hidden="true" />
                        <span>Pilih berkas logo pada unggahan di bawah.</span>
                    </div>

                    <div data-logo-upload style="margin-top:12px; display: none;">
                        <label class="label" for="logo">Berkas logo</label>
                        <input class="input" id="logo" name="logo" type="file" accept=".png,.jpg,.jpeg,.bmp,.webp" />
                        @error('logo')
                            <span class="hint">{{ $message }}</span>
                        @enderror
                    </div>
                </div>

                <div class="panel-foot" style="margin: 18px -22px -22px; border-radius: 0;">
                    <button class="btn btn-primary" type="submit" data-busy-button data-busy-label="Menyisipkan watermark…">
                        <span data-busy-text>Sisipkan watermark</span>
                        <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
                        <svg class="i-spinner" viewBox="0 0 20 20" aria-hidden="true" fill="none"><circle cx="10" cy="10" r="7.5" stroke="currentColor" stroke-width="2" opacity="0.25" /><path d="M17.5 10A7.5 7.5 0 0 0 10 2.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
                    </button>
                    <span class="busy-note" data-busy-status role="status" aria-live="polite"></span>
                    <span class="hint" style="margin:0;">Proses berjalan lokal, tanpa mengunggah ke server pihak ketiga.</span>
                </div>
            </form>
        </section>

        <div>
            <section class="panel" aria-labelledby="embed-result-title">
                <div class="panel-head">
                    <h2 id="embed-result-title">Hasil penyisipan</h2>
                    <p>Perbandingan citra asli dan citra ber-watermark. Perbedaan intensitas maksimal satu tingkat per piksel.</p>
                </div>

                <div class="panel-body">
                    @if (isset($state['image']))
                        @php($isImported = (bool) ($state['image']['imported'] ?? false))

                        <div class="compare" @if ($isImported) style="grid-template-columns: 1fr;" @endif>
                            @unless ($isImported)
                                <figure>
                                    <div class="preview-frame">
                                        <img src="{{ $workspace->url('original') }}" alt="Citra asli sebelum disisipi watermark." />
                                    </div>
                                    <figcaption class="preview-caption">
                                        <span>Citra asli</span>
                                        <span>{{ $state['image']['width'] }} × {{ $state['image']['height'] }}</span>
                                    </figcaption>
                                </figure>
                            @endunless
                            <figure>
                                <div class="preview-frame">
                                    <img src="{{ $workspace->url('embedded') }}" alt="Citra setelah disisipi watermark LSB." />
                                </div>
                                <figcaption class="preview-caption">
                                    <span>{{ $isImported ? 'Citra impor' : 'Ber-watermark' }}</span>
                                    <span>{{ $isImported ? 'dari unggahan langkah 2' : 'LSB kanal R' }}</span>
                                </figcaption>
                            </figure>
                        </div>

                        <div class="stat-row">
                            <div class="stat">
                                <span class="stat-label">PSNR</span>
                                <span class="stat-value {{ is_null($state['image']['psnr']) && ! $isImported ? 'stat-value--good' : '' }}">
                                    @if ($isImported)
                                        —
                                    @else
                                        {{ is_null($state['image']['psnr']) ? '∞' : number_format($state['image']['psnr'], 2, ',', '.') . ' dB' }}
                                    @endif
                                </span>
                                <span class="stat-note">{{ $isImported ? 'tidak diukur untuk citra impor' : 'Target > 40 dB' }}</span>
                            </div>
                            <div class="stat">
                                <span class="stat-label">Piksel</span>
                                <span class="stat-value">{{ number_format($state['image']['width'] * $state['image']['height'], 0, ',', '.') }}</span>
                                <span class="stat-note">Satu bit per piksel</span>
                            </div>
                            <div class="stat">
                                <span class="stat-label">Waktu proses</span>
                                <span class="stat-value">{{ $isImported ? '—' : ($state['image']['duration_ms'] ?? 0).' ms' }}</span>
                                <span class="stat-note">{{ $state['image']['name'] ?? '' }}</span>
                            </div>
                        </div>

                        @if (($state['image']['source_width'] ?? 0) > $state['image']['width'])
                            <p class="hint" style="margin-top:12px;">
                                Citra asli {{ $state['image']['source_width'] }} × {{ $state['image']['source_height'] }} piksel
                                diperkecil menjadi {{ $state['image']['width'] }} × {{ $state['image']['height'] }} piksel agar pemrosesan tetap cepat.
                            </p>
                        @endif

                        <div class="panel-foot" style="margin: 18px -22px -22px;">
                            <a class="btn btn-primary btn-sm" href="{{ $workspace->downloadUrl('embedded') }}">Unduh PNG ber-watermark</a>
                            <a class="btn btn-ghost btn-sm" href="{{ route('studio.attack') }}">Lanjut uji serangan</a>
                        </div>
                    @else
                        <div class="empty-preview">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3.5" y="4.5" width="17" height="15" rx="2.5" />
                                <path d="m4 16 4.8-4.8a2 2 0 0 1 2.8 0L20 19.5" />
                                <circle cx="15.5" cy="9" r="1.6" />
                            </svg>
                            <p>Belum ada citra yang diproses. Unggah citra pada panel kiri untuk melihat perbandingan dan nilai PSNR.</p>
                        </div>
                    @endif
                </div>
            </section>

            @if ($workspace->exists('reference'))
                <section class="panel" aria-labelledby="pattern-title">
                    <div class="panel-head">
                        <h2 id="pattern-title">Pola watermark yang disisipkan</h2>
                        <p>Logo biner hasil ambang Otsu, di-tiling 4 × 4 ke seluruh bidang citra. Pola inilah yang menjadi referensi verifikasi.</p>
                    </div>
                    <div class="panel-body">
                        <div class="compare" style="grid-template-columns: 1fr;">
                            <figure>
                                <div class="preview-frame preview-frame--tall">
                                    <img src="{{ $workspace->url('reference') }}" alt="Pola biner watermark yang disisipkan." />
                                </div>
                                <figcaption class="preview-caption">
                                    <span>Pola referensi</span>
                                    <span>putih = bit 1</span>
                                </figcaption>
                            </figure>
                        </div>
                    </div>
                </section>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/studio.js') }}" defer></script>
@endpush
