@extends('layouts.studio')

@section('title', 'Uji Serangan — VeriMark Studio')

@section('studio')
    <div class="studio-intro">
        <div>
            <span class="eyebrow eyebrow--tiny">Langkah 02 — Attack Lab</span>
            <h1>Simulasikan manipulasi citra</h1>
            <p>
                Empat skenario manipulasi diuji langsung pada citra ber-watermark. Langkah ini bisa
                dipakai sendiri: unggah citra hasil watermark Anda beserta logonya, tanpa perlu
                melewati langkah 1 lebih dulu.
            </p>
        </div>
        <a class="btn btn-ghost btn-sm" href="{{ route('studio.embed') }}">Buka langkah 1</a>
    </div>

    <div class="studio-grid">
        <section class="panel" aria-labelledby="attack-form-title">
            <div class="panel-head">
                <h2 id="attack-form-title">Pilih jenis manipulasi</h2>
                <p>Parameter bawaan sudah dikalibrasi agar kerusakan watermark terdeteksi jelas.</p>
            </div>

            <form class="panel-body" method="POST" action="{{ route('studio.attack.store') }}" enctype="multipart/form-data" data-busy-form>
                @csrf

                <div class="field">
                    <span class="label">Citra ber-watermark</span>
                    <div class="choice-row">
                        <label class="choice">
                            <input type="radio" name="image_source" value="session" @checked(old('image_source', $hasEmbedded ? 'session' : 'upload') === 'session') @disabled(! $hasEmbedded) data-attack-image-source />
                            <span class="choice-title">Dari sesi</span>
                            <span class="choice-sub">{{ $hasEmbedded ? 'Hasil langkah 1' : 'Belum ada citra di sesi' }}</span>
                        </label>
                        <label class="choice">
                            <input type="radio" name="image_source" value="upload" @checked(old('image_source', $hasEmbedded ? 'session' : 'upload') === 'upload') data-attack-image-source />
                            <span class="choice-title">Unggah citra</span>
                            <span class="choice-sub">PNG ber-watermark milik Anda</span>
                        </label>
                    </div>
                </div>

                <div class="field" data-attack-source="session" @if (! $hasEmbedded) style="display: none;" @endif>
                    <span class="label">Citra dari sesi</span>
                    <span class="hint" style="margin-top: 0;">
                        {{ $hasEmbedded
                            ? ($state['image']['name'] ?? 'Citra ber-watermark').' — '.($state['image']['width'] ?? '?').' × '.($state['image']['height'] ?? '?').' piksel'
                            : 'Belum ada citra ber-watermark pada sesi ini.' }}
                    </span>
                </div>

                <div class="field" data-attack-source="upload" @if ($hasEmbedded) style="display: none;" @endif>
                    <label class="label" for="attack-image">Berkas citra ber-watermark</label>
                    <label class="dropzone" for="attack-image">
                        <input id="attack-image" name="image" type="file" accept=".png,.jpg,.jpeg,.bmp,.webp" data-file-input />
                        <span class="dropzone-inner">
                            <span class="dropzone-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 16V5" />
                                    <path d="m7.5 9.5 4.5-4.5 4.5 4.5" />
                                    <path d="M4.5 15v3a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3" />
                                </svg>
                            </span>
                            <span>
                                <span class="dropzone-title">Pilih citra uji</span>
                                <span class="dropzone-sub">Hasil langkah 1 atau citra ber-watermark lain</span>
                            </span>
                        </span>
                    </label>
                    <span class="file-name" data-file-name hidden></span>
                    <span class="hint">Citra tidak diperkecil agar bit LSB tetap utuh (maksimal {{ number_format((int) config('watermark.max_pixels'), 0, ',', '.') }} piksel).</span>
                </div>

                <div class="field">
                    <span class="label">Pola referensi</span>
                    <div class="choice-row">
                        <label class="choice">
                            <input type="radio" name="reference_source" value="session" @checked(old('reference_source', $hasReference ? 'session' : 'logo') === 'session') @disabled(! $hasReference) data-attack-reference />
                            <span class="choice-title">Dari sesi</span>
                            <span class="choice-sub">{{ $hasReference ? 'Pola hasil langkah 1' : 'Belum ada pola di sesi' }}</span>
                        </label>
                        <label class="choice">
                            <input type="radio" name="reference_source" value="logo" @checked(old('reference_source', $hasReference ? 'session' : 'logo') === 'logo') data-attack-reference />
                            <span class="choice-title">Unggah logo</span>
                            <span class="choice-sub">Pola dibentuk ulang dari logo</span>
                        </label>
                    </div>
                </div>

                <div class="field" data-attack-reference-panel="logo" @if ($hasReference) style="display: none;" @endif>
                    <label class="label" for="attack-logo">Berkas logo watermark</label>
                    <input class="input" id="attack-logo" name="logo" type="file" accept=".png,.jpg,.jpeg,.bmp,.webp" />
                    <span class="hint">Gunakan logo yang sama seperti saat watermark disisipkan; pola dihitung ulang sesuai ukuran citra.</span>
                </div>

                <div class="field">
                    <span class="label">Skenario</span>
                    <div class="attack-grid">
                        <label class="attack-card">
                            <input type="radio" name="kind" value="deletion" @checked(old('kind', $state['attack']['kind'] ?? 'deletion') === 'deletion') required data-attack-kind />
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3.8" y="3.8" width="16.4" height="16.4" rx="2.4" />
                                <path d="M8.6 8.6h6.8v6.8H8.6z" fill="currentColor" stroke="none" />
                            </svg>
                            <span>
                                <strong>Deletion</strong>
                                <span>Tutup area dengan kotak solid.</span>
                            </span>
                        </label>

                        <label class="attack-card">
                            <input type="radio" name="kind" value="insertion" @checked(old('kind', $state['attack']['kind'] ?? '') === 'insertion') data-attack-kind />
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3.5" y="4.5" width="17" height="15" rx="2.5" />
                                <path d="M12 8.6v6.8M8.6 12h6.8" />
                            </svg>
                            <span>
                                <strong>Insertion</strong>
                                <span>Tempel objek baru berlabel.</span>
                            </span>
                        </label>

                        <label class="attack-card">
                            <input type="radio" name="kind" value="brightness" @checked(old('kind', $state['attack']['kind'] ?? '') === 'brightness') data-attack-kind />
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="4" />
                                <path d="M12 3.4v2.1M12 18.5v2.1M3.4 12h2.1M18.5 12h2.1M5.9 5.9l1.5 1.5M16.6 16.6l1.5 1.5M18.1 5.9l-1.5 1.5M7.4 16.6l-1.5 1.5" />
                            </svg>
                            <span>
                                <strong>Brightness</strong>
                                <span>Ubah kontras dan kecerahan.</span>
                            </span>
                        </label>

                        <label class="attack-card">
                            <input type="radio" name="kind" value="noise" @checked(old('kind', $state['attack']['kind'] ?? '') === 'noise') data-attack-kind />
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M5 5h.01M9.5 4h.01M15 5.5h.01M19.5 7h.01M4.5 10h.01M8 9h.01M13 10.5h.01M18 11h.01M5.5 14h.01M10 15h.01M15 13.5h.01M19 16h.01M4 19h.01M9 18.5h.01M14 19h.01M18.5 19.5h.01" />
                            </svg>
                            <span>
                                <strong>Noise</strong>
                                <span>Salt-pepper atau Gaussian.</span>
                            </span>
                        </label>
                    </div>
                </div>

                <div class="attack-panel" data-attack-panel="deletion">
                    <div class="field">
                        <span class="label">Area yang dihapus</span>
                        <div class="inline-fields">
                            <input class="input" type="number" name="box_x" min="0" placeholder="x" value="{{ old('box_x') }}" />
                            <input class="input" type="number" name="box_y" min="0" placeholder="y" value="{{ old('box_y') }}" />
                            <input class="input" type="number" name="box_w" min="0" placeholder="lebar" value="{{ old('box_w') }}" />
                            <input class="input" type="number" name="box_h" min="0" placeholder="tinggi" value="{{ old('box_h') }}" />
                        </div>
                        <span class="hint">Kosongkan untuk memakai area tengah seperempat citra.</span>
                    </div>
                </div>

                <div class="attack-panel" data-attack-panel="insertion">
                    <div class="field">
                        <span class="label">Objek baru</span>
                        <div class="inline-fields">
                            <input class="input" type="number" name="box_x" min="0" placeholder="x" value="{{ old('box_x') }}" />
                            <input class="input" type="number" name="box_y" min="0" placeholder="y" value="{{ old('box_y') }}" />
                            <input class="input" type="number" name="box_w" min="0" placeholder="lebar" value="{{ old('box_w') }}" />
                            <input class="input" type="number" name="box_h" min="0" placeholder="tinggi" value="{{ old('box_h') }}" />
                        </div>
                        <span class="hint">Kosongkan untuk memakai area tengah seperempat citra.</span>
                    </div>
                    <div class="field">
                        <label class="label" for="text">Label objek</label>
                        <input class="input" id="text" name="text" type="text" maxlength="24" value="{{ old('text', 'INSERTED') }}" />
                    </div>
                </div>

                <div class="attack-panel" data-attack-panel="brightness">
                    <div class="field">
                        <label class="label" for="alpha">Kontras (alpha)</label>
                        <div class="range-row">
                            <input id="alpha" type="range" name="alpha" min="0.5" max="2" step="0.1" value="{{ old('alpha', 1.5) }}" data-range-target="alpha-value" />
                            <input class="input" id="alpha-value" type="number" min="0.1" max="3" step="0.1" value="{{ old('alpha', 1.5) }}" data-range-source="alpha" />
                        </div>
                        <span class="hint">1,0 = kontras tetap.</span>
                    </div>
                    <div class="field">
                        <label class="label" for="beta">Kecerahan (beta)</label>
                        <div class="range-row">
                            <input id="beta" type="range" name="beta" min="-100" max="100" step="1" value="{{ old('beta', 25) }}" data-range-target="beta-value" />
                            <input class="input" id="beta-value" type="number" min="-255" max="255" step="1" value="{{ old('beta', 25) }}" data-range-source="beta" />
                        </div>
                        <span class="hint">Nilai positif menambah terang seluruh piksel.</span>
                    </div>
                </div>

                <div class="attack-panel" data-attack-panel="noise">
                    <div class="field">
                        <label class="label" for="mode">Model noise</label>
                        <select class="select" id="mode" name="mode">
                            <option value="salt_pepper" @selected(old('mode', 'salt_pepper') === 'salt_pepper')>Salt &amp; pepper</option>
                            <option value="gaussian" @selected(old('mode') === 'gaussian')>Gaussian</option>
                        </select>
                    </div>
                    <div class="field">
                        <label class="label" for="amount">Intensitas</label>
                        <div class="range-row">
                            <input id="amount" type="range" name="amount" min="0.01" max="0.30" step="0.01" value="{{ old('amount', 0.08) }}" data-range-target="amount-value" />
                            <input class="input" id="amount-value" type="number" min="0" max="1" step="0.01" value="{{ old('amount', 0.08) }}" data-range-source="amount" />
                        </div>
                        <span class="hint">Proporsi piksel yang diubah (salt-pepper) atau skala sigma (Gaussian).</span>
                    </div>
                    <div class="field">
                        <label class="label" for="seed">Seed acak</label>
                        <input class="input" id="seed" name="seed" type="number" min="0" max="999999" value="{{ old('seed', 2024) }}" />
                        <span class="hint">Seed sama menghasilkan pola noise yang sama.</span>
                    </div>
                </div>

                <div class="panel-foot" style="margin: 18px -22px -22px;">
                    <button class="btn btn-primary" type="submit" data-busy-button data-busy-label="Menerapkan serangan…">
                        <span data-busy-text>Terapkan serangan</span>
                        <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
                        <svg class="i-spinner" viewBox="0 0 20 20" aria-hidden="true" fill="none"><circle cx="10" cy="10" r="7.5" stroke="currentColor" stroke-width="2" opacity="0.25" /><path d="M17.5 10A7.5 7.5 0 0 0 10 2.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
                    </button>
                    <span class="busy-note" data-busy-status role="status" aria-live="polite"></span>
                </div>
            </form>
        </section>

        <div>
            <section class="panel" aria-labelledby="attack-result-title">
                <div class="panel-head">
                    <h2 id="attack-result-title">Hasil manipulasi</h2>
                    <p>Area merah adalah piksel yang bit watermark-nya berubah, bukan sekadar perbedaan warna.</p>
                </div>

                <div class="panel-body">
                    @if ($workspace->exists('attacked'))
                        <div class="compare">
                            <figure>
                                <div class="preview-frame preview-frame--tall">
                                    <img src="{{ $workspace->url('attacked') }}" alt="Citra setelah simulasi manipulasi." />
                                </div>
                                <figcaption class="preview-caption">
                                    <span>{{ $state['attack']['label'] ?? 'Termanipulasi' }}</span>
                                    <span>PNG</span>
                                </figcaption>
                            </figure>
                            <figure>
                                <div class="preview-frame preview-frame--tall">
                                    <img src="{{ $workspace->url('overlay') }}" alt="Overlay merah pada piksel yang rusak." />
                                </div>
                                <figcaption class="preview-caption">
                                    <span>Tamper overlay</span>
                                    <span>α {{ config('watermark.overlay_alpha') }}</span>
                                </figcaption>
                            </figure>
                        </div>

                        <div class="stat-row">
                            <div class="stat">
                                <span class="stat-label">BER</span>
                                <span class="stat-value {{ ($state['attack']['ber'] ?? 0) > 0 ? 'stat-value--bad' : 'stat-value--good' }}">
                                    {{ number_format($state['attack']['ber'] ?? 0, 2, ',', '.') }}%
                                </span>
                                <span class="stat-note">bit rusak / total bit</span>
                            </div>
                            <div class="stat">
                                <span class="stat-label">Piksel rusak</span>
                                <span class="stat-value">{{ number_format($state['attack']['tampered_pixels'] ?? 0, 0, ',', '.') }}</span>
                                <span class="stat-note">terlokalisasi</span>
                            </div>
                            <div class="stat">
                                <span class="stat-label">Skenario</span>
                                <span class="stat-value" style="font-size:15px;">{{ $state['attack']['label'] ?? '—' }}</span>
                                <span class="stat-note">{{ $state['attack']['params']['mode'] ?? '' }}</span>
                            </div>
                        </div>

                        <div class="legend">
                            <span><i class="swatch-red"></i>Piksel termanipulasi</span>
                            <span><i class="swatch-dark"></i>Watermark utuh</span>
                        </div>

                        <div class="panel-foot" style="margin: 18px -22px -22px;">
                            <a class="btn btn-primary btn-sm" href="{{ $workspace->downloadUrl('attacked') }}">Unduh citra uji</a>
                            <a class="btn btn-ghost btn-sm" href="{{ route('studio.verify') }}">Periksa keaslian</a>
                        </div>
                    @else
                        <div class="compare">
                            <figure>
                                @if ($hasEmbedded)
                                    <div class="preview-frame">
                                        <img src="{{ $workspace->url('embedded') }}" alt="Citra ber-watermark sebelum dimanipulasi." />
                                    </div>
                                    <figcaption class="preview-caption">
                                        <span>Citra ber-watermark</span>
                                        <span>acuan</span>
                                    </figcaption>
                                @else
                                    <div class="empty-preview">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M12 16V5" />
                                            <path d="m7.5 9.5 4.5-4.5 4.5 4.5" />
                                            <path d="M4.5 15v3a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3" />
                                        </svg>
                                        <p>Unggah citra ber-watermark di panel kiri untuk mulai menguji serangan.</p>
                                    </div>
                                    <figcaption class="preview-caption">
                                        <span>Citra ber-watermark</span>
                                        <span>belum ada</span>
                                    </figcaption>
                                @endif
                            </figure>
                            <figure>
                                <div class="empty-preview">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M12 3.5v4M12 16.5v4M3.5 12h4M16.5 12h4" />
                                        <circle cx="12" cy="12" r="3.4" />
                                    </svg>
                                    <p>Pilih skenario di panel kiri, lalu terapkan untuk melihat area yang rusak.</p>
                                </div>
                            </figure>
                        </div>
                    @endif
                </div>
            </section>

            @if ($workspace->exists('mask'))
                <section class="panel" aria-labelledby="mask-title">
                    <div class="panel-head">
                        <h2 id="mask-title">Peta biner kerusakan</h2>
                        <p>Representasi mentah XOR antara watermark terekstraksi dan referensi. Merah berarti bit berbeda.</p>
                    </div>
                    <div class="panel-body">
                        <div class="preview-frame preview-frame--tall">
                            <img src="{{ $workspace->url('mask') }}" alt="Peta biner piksel yang rusak." />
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
