@extends('layouts.dokumen')

@section('title', 'Verifikasi Dokumen — VeriMark Studio')

@section('dokumen')
    <div class="studio-intro">
        <div>
            <span class="eyebrow eyebrow--tiny">Langkah 02 — Verifikasi Dokumen</span>
            <h1>Periksa keaslian &amp; integritas dokumen</h1>
            <p>
                Payload dan pola watermark diekstrak kembali dari dokumen, lalu dibandingkan dengan pola
                yang dibentuk ulang dari logo. Dua indikator ditampilkan terpisah: kondisi pola watermark
                (BER) dan kecocokan hash berkas dengan registry.
            </p>
        </div>
        <a class="btn btn-ghost btn-sm" href="{{ route('dokumen.lindungi') }}">Kembali ke lindungi</a>
    </div>

    <div class="studio-grid">
        <section class="panel" aria-labelledby="document-verify-title">
            <div class="panel-head">
                <h2 id="document-verify-title">Pilih dokumen uji</h2>
                <p>Dokumen uji dan logo harus berasal dari penerbitan yang sama agar pola bisa dibandingkan.</p>
            </div>

            <form class="panel-body" method="POST" action="{{ route('dokumen.verifikasi.store') }}" enctype="multipart/form-data" data-busy-form>
                @csrf

                <div class="field">
                    <span class="label">Sumber dokumen</span>
                    <div class="choice-row">
                        <label class="choice">
                            <input type="radio" name="source" value="session" @checked(old('source', $hasProtected ? 'session' : 'upload') === 'session') @disabled(! $hasProtected) data-verify-source />
                            <span class="choice-title">Dari sesi</span>
                            <span class="choice-sub">{{ $hasProtected ? 'Dokumen hasil langkah 1' : 'Belum ada dokumen di sesi' }}</span>
                        </label>
                        <label class="choice">
                            <input type="radio" name="source" value="upload" @checked(old('source', $hasProtected ? 'session' : 'upload') === 'upload') data-verify-source />
                            <span class="choice-title">Unggah berkas</span>
                            <span class="choice-sub">PDF atau DOCX dari luar</span>
                        </label>
                    </div>
                </div>

                <div class="field" data-verify-panel="session" @if (! $hasProtected) style="display: none;" @endif>
                    <label class="label" for="from">Dokumen dalam sesi</label>
                    <select class="select" id="from" name="from">
                        <option value="protected" @selected(old('from', 'protected') === 'protected')>
                            Dokumen terlindungi{{ isset($document['name']) ? ' — '.$document['name'] : '' }}
                        </option>
                    </select>
                    <span class="hint">Pemeriksaan dokumen ini seharusnya menghasilkan status VERIFIED dengan BER 0%.</span>
                </div>

                <div class="field" data-verify-panel="upload" @if ($hasProtected) style="display: none;" @endif>
                    <label class="label" for="verify-document">Berkas dokumen uji</label>
                    <label class="dropzone" for="verify-document">
                        <input id="verify-document" name="document" type="file" accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" data-file-input />
                        <span class="dropzone-inner">
                            <span class="dropzone-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 16V5" />
                                    <path d="m7.5 9.5 4.5-4.5 4.5 4.5" />
                                    <path d="M4.5 15v3a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3" />
                                </svg>
                            </span>
                            <span>
                                <span class="dropzone-title">Pilih berkas PDF atau DOCX</span>
                                <span class="dropzone-sub">Berkas tidak diubah saat verifikasi</span>
                            </span>
                        </span>
                    </label>
                    <span class="file-name" data-file-name hidden></span>
                    @error('document')
                        <span class="hint">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field">
                    <span class="label">Logo watermark acuan</span>
                    <div class="choice-row">
                        <label class="choice">
                            <input type="radio" name="logo_source" value="session" @checked(old('logo_source', $hasLogo ? 'session' : 'upload') === 'session') @disabled(! $hasLogo) data-verify-reference />
                            <span class="choice-title">Dari sesi</span>
                            <span class="choice-sub">{{ $hasLogo ? 'Logo yang dipakai saat melindungi' : 'Belum ada logo di sesi' }}</span>
                        </label>
                        <label class="choice">
                            <input type="radio" name="logo_source" value="sample" @checked(old('logo_source') === 'sample') data-verify-reference />
                            <span class="choice-title">Logo sampel</span>
                            <span class="choice-sub">Perisai VeriMark</span>
                        </label>
                        <label class="choice">
                            <input type="radio" name="logo_source" value="upload" @checked(old('logo_source', $hasLogo ? 'session' : 'upload') === 'upload') data-verify-reference />
                            <span class="choice-title">Unggah logo</span>
                            <span class="choice-sub">Pola dibentuk ulang dari logo</span>
                        </label>
                    </div>
                </div>

                <div class="field" data-verify-reference-panel="upload" @if ($hasLogo) style="display: none;" @endif>
                    <label class="label" for="verify-logo">Berkas logo watermark</label>
                    <input class="input" id="verify-logo" name="logo" type="file" accept=".png,.jpg,.jpeg,.bmp,.webp" />
                    <span class="hint">Gunakan logo yang sama persis dengan saat dokumen dilindungi.</span>
                    @error('logo')
                        <span class="hint">{{ $message }}</span>
                    @enderror
                </div>

                <div class="panel-foot" style="margin: 18px -22px -22px;">
                    <button class="btn btn-primary" type="submit" data-busy-button data-busy-label="Memverifikasi dokumen…">
                        <span data-busy-text>Verifikasi dokumen</span>
                        <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
                        <svg class="i-spinner" viewBox="0 0 20 20" aria-hidden="true" fill="none"><circle cx="10" cy="10" r="7.5" stroke="currentColor" stroke-width="2" opacity="0.25" /><path d="M17.5 10A7.5 7.5 0 0 0 10 2.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
                    </button>
                    <span class="busy-note" data-busy-status role="status" aria-live="polite"></span>
                </div>
            </form>
        </section>

        <div>
            @if (isset($state['verification']))
                @php($verification = $state['verification'])
                @php($status = $verification['status'])
                @php($watermark = $verification['watermark'])
                @php($file = $verification['file'])
                @php($isVerified = $status === 'VERIFIED')
                @php($isUnregistered = $status === 'UNREGISTERED')

                <section class="panel" aria-labelledby="document-verify-result-title">
                    <div class="panel-head">
                        <h2 id="document-verify-result-title">Keputusan verifikasi</h2>
                        <p>
                            @if ($isVerified)
                                Pola watermark utuh dan hash berkas cocok dengan record registry.
                            @elseif ($isUnregistered)
                                Dokumen tidak membawa payload VeriMark yang terdaftar, sehingga keasliannya tidak dapat dibuktikan.
                            @else
                                Terdapat ketidaksesuaian pada pola watermark atau isi berkas. Dokumen dinyatakan termanipulasi.
                            @endif
                        </p>
                    </div>

                    <div class="panel-body">
                        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                            <span class="status-badge {{ $isVerified ? 'status-badge--verified' : ($isUnregistered ? 'status-badge--unregistered' : 'status-badge--tampered') }}">
                                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    @if ($isVerified)
                                        <path d="m5 12.5 4.2 4.2L19 7" />
                                    @elseif ($isUnregistered)
                                        <circle cx="12" cy="12" r="8" />
                                        <path d="M12 8v4.4M12 16h.01" />
                                    @else
                                        <path d="M6 6l12 12M18 6 6 18" />
                                    @endif
                                </svg>
                                {{ $isVerified ? 'Asli · verified' : ($isUnregistered ? 'Tidak terdaftar' : 'Termanipulasi') }}
                            </span>
                            <span class="hint" style="margin:0;">{{ $verification['source'] }} · {{ $verification['logo'] }} · {{ \Illuminate\Support\Carbon::parse($verification['at'])->format('H:i') }}</span>
                        </div>

                        <div class="compare" style="margin-top:16px;">
                            <div style="border:1px solid rgba(21,50,75,0.12); border-radius:12px; padding:14px; background:rgba(244,249,253,0.6);">
                                <span class="stat-label">Indikator 1 — Pola watermark</span>
                                <span class="stat-value {{ $watermark['status'] === 'INTACT' ? 'stat-value--good' : 'stat-value--bad' }}" style="display:block; font-size:17px; margin-top:6px;">
                                    {{ $watermark['status'] === 'INTACT' ? 'Utuh' : ($watermark['status'] === 'DAMAGED' ? 'Rusak' : 'Tidak ditemukan') }}
                                </span>
                                <span class="stat-note">
                                    @if (is_null($watermark['ber']))
                                        BER tidak dapat dihitung
                                    @else
                                        BER {{ number_format($watermark['ber'], 2, ',', '.') }}% · {{ number_format((int) $watermark['tampered_bits'], 0, ',', '.') }} dari {{ number_format((int) $watermark['total_bits'], 0, ',', '.') }} bit
                                    @endif
                                </span>
                            </div>
                            <div style="border:1px solid rgba(21,50,75,0.12); border-radius:12px; padding:14px; background:rgba(244,249,253,0.6);">
                                <span class="stat-label">Indikator 2 — Integritas berkas</span>
                                <span class="stat-value {{ $file['status'] === 'MATCH' ? 'stat-value--good' : 'stat-value--bad' }}" style="display:block; font-size:17px; margin-top:6px;">
                                    {{ $file['status'] === 'MATCH' ? 'Cocok' : ($file['status'] === 'MISMATCH' ? 'Tidak cocok' : 'Tidak diketahui') }}
                                </span>
                                <span class="stat-note">
                                    SHA-256 berkas {{ substr($file['sha256'], 0, 16) }}… · {{ number_format($file['bytes'], 0, ',', '.') }} byte
                                </span>
                            </div>
                        </div>

                        @if (! empty($verification['notes']))
                            <ul class="meta-list" style="margin-top:14px;">
                                @foreach ($verification['notes'] as $note)
                                    <li><span>Catatan</span><span>{{ $note }}</span></li>
                                @endforeach
                            </ul>
                        @endif

                        <ul class="meta-list" style="margin-top:14px;">
                            <li><span>Doc ID</span><span>{{ $verification['doc_id'] ?: '—' }}</span></li>
                            <li><span>Jenis dokumen</span><span>{{ strtoupper($verification['type']) }}</span></li>
                            <li><span>Pemilik</span><span>{{ $verification['registry']['owner'] ?? ($verification['payload']['own'] ?? '—') ?: '—' }}</span></li>
                            <li><span>Penerima</span><span>{{ $verification['registry']['recipient'] ?? ($verification['payload']['rcpt'] ?? '—') ?: '—' }}</span></li>
                            <li><span>Diterbitkan</span><span>{{ $verification['registry']['issuedAt'] ?? ($verification['payload']['iat'] ?? '—') }}</span></li>
                            @if (! empty($verification['registry']['protected']['sha256']))
                                <li><span>Hash registry</span><span>{{ $verification['registry']['protected']['sha256'] }}</span></li>
                            @endif
                        </ul>

                        @if (! empty($verification['zero_width']))
                            @php($zeroWidth = $verification['zero_width'])
                            <ul class="meta-list" style="margin-top:14px;">
                                <li><span>Penanda teks zero-width</span><span>{{ $zeroWidth['present'] ? 'Ditemukan' : 'Tidak ditemukan' }}</span></li>
                                @if (! empty($zeroWidth['doc_id']))
                                    <li><span>Doc ID penanda teks</span><span>{{ $zeroWidth['doc_id'] }}</span></li>
                                    <li><span>Hash penerima</span><span>{{ $zeroWidth['recipient_hash'] }}</span></li>
                                @endif
                            </ul>
                        @endif

                        <div class="panel-foot" style="margin: 18px -22px -22px;">
                            <a class="btn btn-ghost btn-sm" href="{{ route('dokumen.lacak') }}">Lacak kebocoran teks</a>
                        </div>
                    </div>
                </section>

                @if ($watermark['status'] === 'DAMAGED' && $workspace->has('tamper'))
                    <section class="panel" aria-labelledby="document-tamper-title">
                        <div class="panel-head">
                            <h2 id="document-tamper-title">Peta area rusak</h2>
                            <p>Setiap piksel pola yang berbeda dari referensi ditandai merah. Karena pola satu bit per piksel, letak manipulasi terlihat presisi.</p>
                        </div>
                        <div class="panel-body">
                            <div class="preview-frame preview-frame--tall">
                                <img src="{{ route('dokumen.file', ['artifact' => 'tamper']) }}" alt="Tamper map: piksel merah menandai bit pola yang berubah." />
                            </div>
                            <div class="legend">
                                <span><i class="swatch-red"></i>Bit watermark berubah</span>
                                <span><i class="swatch-dark"></i>Utuh</span>
                            </div>
                        </div>
                    </section>
                @endif
            @else
                <section class="panel">
                    <div class="panel-head">
                        <h2>Belum ada hasil verifikasi</h2>
                        <p>Pilih dokumen dan logo acuan, lalu jalankan pemeriksaan untuk melihat status, BER, dan integritas berkas.</p>
                    </div>
                    <div class="panel-body">
                        <div class="empty-preview">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M7 3.5h7l4 4v13H7z" />
                                <path d="M14 3.5v4h4" />
                                <path d="m9.2 14.2 1.8 1.8 3.6-3.8" />
                            </svg>
                            <p>Verifikasi akan membaca payload dari dokumen, membentuk ulang pola dari logo, lalu membandingkan hash berkas dengan registry.</p>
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
