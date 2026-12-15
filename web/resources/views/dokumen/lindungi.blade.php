@extends('layouts.dokumen')

@section('title', 'Lindungi Dokumen — VeriMark Studio')

@section('dokumen')
    <div class="studio-intro">
        <div>
            <span class="eyebrow eyebrow--tiny">Langkah 01 — Lindungi Dokumen</span>
            <h1>Lindungi PDF &amp; DOCX tanpa mengubah tampilan</h1>
            <p>
                Logo yang sama diubah menjadi pola biner dan dirender sebagai lapisan transparan penuh
                (alpha 0) di setiap halaman. Dokumen tetap bisa dibuka, diedit, dan teksnya disalin.
                Untuk DOCX, setiap kata juga membawa penanda teks zero-width untuk pelacakan kebocoran.
            </p>
        </div>
        <a class="btn btn-ghost btn-sm" href="{{ route('dokumen.verifikasi') }}">Ke verifikasi</a>
    </div>

    <div class="studio-grid">
        <section class="panel" aria-labelledby="document-form-title">
            <div class="panel-head">
                <h2 id="document-form-title">Unggah dokumen &amp; logo</h2>
                <p>PDF atau DOCX, maksimal {{ rtrim(rtrim(number_format((int) config('document.max_bytes') / 1048576, 1, ',', '.'), '0'), ',') }} MB dan {{ (int) config('document.max_pages') }} halaman untuk PDF.</p>
            </div>

            <form class="panel-body" method="POST" action="{{ route('dokumen.lindungi.store') }}" enctype="multipart/form-data" data-busy-form>
                @csrf

                <div class="field">
                    <label class="label" for="document">Dokumen yang dilindungi</label>
                    <label class="dropzone" for="document">
                        <input id="document" name="document" type="file" accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required data-file-input />
                        <span class="dropzone-inner">
                            <span class="dropzone-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 16V5" />
                                    <path d="m7.5 9.5 4.5-4.5 4.5 4.5" />
                                    <path d="M4.5 15v3a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3" />
                                </svg>
                            </span>
                            <span>
                                <span class="dropzone-title">Klik untuk memilih berkas PDF atau DOCX</span>
                                <span class="dropzone-sub">Maksimal {{ rtrim(rtrim(number_format((int) config('document.max_bytes') / 1048576, 1, ',', '.'), '0'), ',') }} MB · tipe dideteksi dari isi berkas</span>
                            </span>
                        </span>
                    </label>
                    <span class="file-name" data-file-name hidden></span>
                    @error('document')
                        <span class="hint">{{ $message }}</span>
                    @enderror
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

                <div class="inline-fields">
                    <div class="field">
                        <label class="label" for="owner">Pemilik hak (opsional)</label>
                        <input class="input" id="owner" name="owner" type="text" maxlength="120" value="{{ old('owner') }}" placeholder="PT Contoh Nusantara" />
                    </div>
                    <div class="field">
                        <label class="label" for="recipient">Penerima (opsional)</label>
                        <input class="input" id="recipient" name="recipient" type="text" maxlength="120" value="{{ old('recipient') }}" placeholder="Budi Santoso" />
                    </div>
                </div>

                <div class="panel-foot" style="margin: 18px -22px -22px; border-radius: 0;">
                    <button class="btn btn-primary" type="submit" data-busy-button data-busy-label="Melindungi dokumen…">
                        <span data-busy-text>Lindungi dokumen</span>
                        <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
                        <svg class="i-spinner" viewBox="0 0 20 20" aria-hidden="true" fill="none"><circle cx="10" cy="10" r="7.5" stroke="currentColor" stroke-width="2" opacity="0.25" /><path d="M17.5 10A7.5 7.5 0 0 0 10 2.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
                    </button>
                    <span class="busy-note" data-busy-status role="status" aria-live="polite"></span>
                    <span class="hint" style="margin:0;">Proses berjalan lokal; hash dan record registry disimpan di server aplikasi.</span>
                </div>
            </form>
        </section>

        <div>
            <section class="panel" aria-labelledby="document-result-title">
                <div class="panel-head">
                    <h2 id="document-result-title">Hasil perlindungan</h2>
                    <p>Identitas dokumen tersimpan pada payload dan record registry, siap dipakai saat verifikasi.</p>
                </div>

                <div class="panel-body">
                    @if (isset($state['document']))
                        @php($document = $state['document'])

                        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                            <span class="status-badge status-badge--verified">
                                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m5 12.5 4.2 4.2L19 7" />
                                </svg>
                                Terlindungi
                            </span>
                            <span class="hint" style="margin:0;">{{ $document['type_label'] }} · {{ \Illuminate\Support\Carbon::parse($document['at'])->format('H:i') }}</span>
                        </div>

                        <div class="stat-row">
                            <div class="stat">
                                <span class="stat-label">Doc ID</span>
                                <span class="stat-value" style="font-size:15px;">{{ $document['doc_id'] }}</span>
                                <span class="stat-note">{{ $document['name'] }}</span>
                            </div>
                            <div class="stat">
                                <span class="stat-label">Ukuran berkas</span>
                                <span class="stat-value">{{ number_format($document['protected_bytes'] / 1024, 1, ',', '.') }} KB</span>
                                <span class="stat-note">asal {{ number_format($document['source_bytes'] / 1024, 1, ',', '.') }} KB</span>
                            </div>
                            <div class="stat">
                                <span class="stat-label">Penanda teks</span>
                                <span class="stat-value {{ $document['zero_width'] ? 'stat-value--good' : '' }}" style="font-size:15px;">
                                    {{ $document['zero_width'] ? 'Zero-width' : 'Tidak ada' }}
                                </span>
                                <span class="stat-note">{{ $document['zero_width'] ? 'zero-width per kata' : 'khusus DOCX' }}</span>
                            </div>
                        </div>

                        <ul class="meta-list" style="margin-top:14px;">
                            <li><span>Pemilik</span><span>{{ $document['owner'] ?: '—' }}</span></li>
                            <li><span>Penerima</span><span>{{ $document['recipient'] ?: '—' }}</span></li>
                            <li><span>Pola watermark</span><span>{{ $document['pattern_width'] }} × {{ $document['pattern_height'] }} bit</span></li>
                            <li><span>Waktu proses</span><span>{{ $document['duration_ms'] }} ms</span></li>
                        </ul>

                        <div class="panel-foot" style="margin: 18px -22px -22px;">
                            <a class="btn btn-primary btn-sm" href="{{ route('dokumen.file.download', ['artifact' => 'protected']) }}">Unduh dokumen terlindungi</a>
                            <a class="btn btn-ghost btn-sm" href="{{ route('dokumen.verifikasi') }}">Lanjut verifikasi</a>
                        </div>
                    @else
                        <div class="empty-preview">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M7 3.5h7l4 4v13H7z" />
                                <path d="M14 3.5v4h4" />
                                <path d="M9.5 12h5" />
                                <path d="M9.5 15.5h5" />
                            </svg>
                            <p>Belum ada dokumen yang dilindungi. Unggah PDF atau DOCX pada panel kiri untuk melihat identitas dan mengunduh hasilnya.</p>
                        </div>
                    @endif
                </div>
            </section>

            @if ($workspace->has('pattern'))
                <section class="panel" aria-labelledby="document-pattern-title">
                    <div class="panel-head">
                        <h2 id="document-pattern-title">Pola watermark yang disisipkan</h2>
                        <p>Pola biner logo dirender transparan (alpha 0) pada dokumen. Tampilan di bawah adalah visualisasi bit yang tersimpan di balik lapisan transparan.</p>
                    </div>
                    <div class="panel-body">
                        <div class="compare" style="grid-template-columns: 1fr;">
                            <figure>
                                <div class="preview-frame preview-frame--tall">
                                    <img src="{{ route('dokumen.file', ['artifact' => 'pattern']) }}" alt="Pola biner watermark yang disisipkan pada dokumen." />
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
