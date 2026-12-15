@extends('layouts.studio')

@section('title', 'Verifikasi Keaslian — VeriMark Studio')

@section('studio')
    <div class="studio-intro">
        <div>
            <span class="eyebrow eyebrow--tiny">Langkah 03 — Verifikasi</span>
            <h1>Periksa keaslian &amp; lokalisasi manipulasi</h1>
            <p>
                Bit LSB diekstrak kembali, lalu dibandingkan dengan pola referensi. Satu bit yang
                berbeda sudah cukup untuk menyatakan citra tidak lagi utuh.
            </p>
        </div>
        <a class="btn btn-ghost btn-sm" href="{{ route('studio.attack') }}">Kembali ke langkah 2</a>
    </div>

    <div class="studio-grid">
        <section class="panel" aria-labelledby="verify-form-title">
            <div class="panel-head">
                <h2 id="verify-form-title">Pilih citra uji</h2>
                <p>Citra uji wajib memiliki dimensi yang sama persis dengan citra ber-watermark.</p>
            </div>

            <form class="panel-body" method="POST" action="{{ route('studio.verify.store') }}" enctype="multipart/form-data">
                @csrf

                <div class="field">
                    <span class="label">Sumber citra</span>
                    <div class="choice-row">
                        <label class="choice">
                            <input type="radio" name="source" value="session" @checked(old('source', 'session') === 'session') data-verify-source />
                            <span class="choice-title">Dari sesi</span>
                            <span class="choice-sub">Hasil langkah sebelumnya</span>
                        </label>
                        <label class="choice">
                            <input type="radio" name="source" value="upload" @checked(old('source') === 'upload') data-verify-source />
                            <span class="choice-title">Unggah berkas</span>
                            <span class="choice-sub">Citra uji dari luar</span>
                        </label>
                    </div>
                </div>

                <div class="field" data-verify-panel="session">
                    <label class="label" for="from">Citra dalam sesi</label>
                    <select class="select" id="from" name="from">
                        @if ($hasEmbedded)
                            <option value="embedded" @selected(old('from', $hasAttacked ? 'attacked' : 'embedded') === 'embedded')>Citra ber-watermark (langkah 1)</option>
                        @endif
                        @if ($hasAttacked)
                            <option value="attacked" @selected(old('from', 'attacked') === 'attacked')>Citra hasil serangan (langkah 2)</option>
                        @endif
                    </select>
                    <span class="hint">Memeriksa citra asli ber-watermark seharusnya menghasilkan BER 0%.</span>
                </div>

                <div class="field" data-verify-panel="upload" style="display: none;">
                    <label class="label" for="verify-image">Berkas citra uji</label>
                    <label class="dropzone" for="verify-image">
                        <input id="verify-image" name="image" type="file" accept=".png,.jpg,.jpeg,.bmp,.webp" data-file-input />
                        <span class="dropzone-inner">
                            <span class="dropzone-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 16V5" />
                                    <path d="m7.5 9.5 4.5-4.5 4.5 4.5" />
                                    <path d="M4.5 15v3a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3" />
                                </svg>
                            </span>
                            <span>
                                <span class="dropzone-title">Pilih berkas citra uji</span>
                                <span class="dropzone-sub">PNG atau BMP paling aman · tanpa kompresi ulang</span>
                            </span>
                        </span>
                    </label>
                    <span class="file-name" data-file-name hidden></span>
                </div>

                <div class="panel-foot" style="margin: 18px -22px -22px;">
                    <button class="btn btn-primary" type="submit">
                        Periksa keaslian
                        <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
                    </button>
                </div>
            </form>
        </section>

        <div>
            @if (isset($state['verification']))
                @php($verification = $state['verification'])
                @php($isVerified = $verification['status'] === 'VERIFIED')

                <section class="panel" aria-labelledby="verify-result-title">
                    <div class="panel-head">
                        <h2 id="verify-result-title">Keputusan verifikasi</h2>
                        <p>
                            {{ $isVerified
                                ? 'Seluruh bit watermark cocok dengan referensi. Tidak ada piksel yang dimodifikasi.'
                                : 'Sebagian bit watermark tidak cocok. Citra dinyatakan termanipulasi.' }}
                        </p>
                    </div>

                    <div class="panel-body">
                        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                            <span class="status-badge {{ $isVerified ? 'status-badge--verified' : 'status-badge--tampered' }}">
                                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    @if ($isVerified)
                                        <path d="m5 12.5 4.2 4.2L19 7" />
                                    @else
                                        <path d="M6 6l12 12M18 6 6 18" />
                                    @endif
                                </svg>
                                {{ $isVerified ? 'Asli · verified' : 'Termanipulasi' }}
                            </span>
                            <span class="hint" style="margin:0;">{{ $verification['source'] }} · {{ \Illuminate\Support\Carbon::parse($verification['at'])->format('H:i') }}</span>
                        </div>

                        <div class="stat-row">
                            <div class="stat">
                                <span class="stat-label">Tamper rate</span>
                                <span class="stat-value {{ $isVerified ? 'stat-value--good' : 'stat-value--bad' }}">
                                    {{ number_format($verification['ber'], 2, ',', '.') }}%
                                </span>
                                <span class="stat-note">target 0,00%</span>
                            </div>
                            <div class="stat">
                                <span class="stat-label">Piksel rusak</span>
                                <span class="stat-value">{{ number_format($verification['tampered_pixels'], 0, ',', '.') }}</span>
                                <span class="stat-note">dari {{ number_format($verification['total_pixels'], 0, ',', '.') }} piksel</span>
                            </div>
                            <div class="stat">
                                <span class="stat-label">Status</span>
                                <span class="stat-value {{ $isVerified ? 'stat-value--good' : 'stat-value--bad' }}" style="font-size:15px;">
                                    {{ $verification['status'] }}
                                </span>
                                <span class="stat-note">ambang BER 0%</span>
                            </div>
                        </div>

                        <div class="panel-foot" style="margin: 18px -22px -22px;">
                            <a class="btn btn-primary btn-sm" href="{{ $workspace->downloadUrl('overlay') }}">Unduh tamper map</a>
                            <a class="btn btn-ghost btn-sm" href="{{ $workspace->downloadUrl('extracted') }}">Unduh watermark terekstrak</a>
                        </div>
                    </div>
                </section>

                <section class="panel" aria-labelledby="overlay-title">
                    <div class="panel-head">
                        <h2 id="overlay-title">Peta area rusak</h2>
                        <p>Overlay merah menempel persis pada piksel yang berubah, sehingga bentuk manipulasi terlihat jelas.</p>
                    </div>
                    <div class="panel-body">
                        <div class="preview-frame preview-frame--tall">
                            <img src="{{ $workspace->url('overlay') }}" alt="Tamper map: overlay merah pada piksel yang rusak." />
                        </div>
                        <div class="legend">
                            <span><i class="swatch-red"></i>Bit watermark berubah</span>
                            <span><i class="swatch-dark"></i>Utuh</span>
                        </div>
                    </div>
                </section>

                <section class="panel" aria-labelledby="pattern-compare-title">
                    <div class="panel-head">
                        <h2 id="pattern-compare-title">Watermark terekstrak vs referensi</h2>
                        <p>Pola referensi berasal dari logo yang disisipkan pada langkah 1.</p>
                    </div>
                    <div class="panel-body">
                        <div class="compare">
                            <figure>
                                <div class="preview-frame preview-frame--tall">
                                    <img src="{{ $workspace->url('extracted') }}" alt="Watermark hasil ekstraksi bit LSB." />
                                </div>
                                <figcaption class="preview-caption">
                                    <span>Terekstrak</span>
                                    <span>LSB</span>
                                </figcaption>
                            </figure>
                            <figure>
                                <div class="preview-frame preview-frame--tall">
                                    <img src="{{ $workspace->url('reference') }}" alt="Pola watermark referensi." />
                                </div>
                                <figcaption class="preview-caption">
                                    <span>Referensi</span>
                                    <span>asli</span>
                                </figcaption>
                            </figure>
                        </div>
                    </div>
                </section>
            @else
                <section class="panel">
                    <div class="panel-head">
                        <h2>Belum ada hasil verifikasi</h2>
                        <p>Pilih sumber citra lalu jalankan pemeriksaan untuk melihat status dan peta kerusakan.</p>
                    </div>
                    <div class="panel-body">
                        <div class="empty-preview">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M12 3.4 5.6 5.7v5.1c0 4.1 2.7 7.5 6.4 8.8 3.7-1.3 6.4-4.7 6.4-8.8V5.7z" />
                                <path d="m9.2 11.8 2 2 3.8-4" />
                            </svg>
                            <p>Verifikasi akan membandingkan setiap bit watermark dengan pola referensi pada sesi ini.</p>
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
