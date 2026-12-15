@extends('layouts.dokumen')

@section('title', 'Lacak Kebocoran Dokumen — VeriMark Studio')

@section('dokumen')
    <div class="studio-intro">
        <div>
            <span class="eyebrow eyebrow--tiny">Langkah 03 — Pelacakan Kebocoran</span>
            <h1>Lacak asal salinan dari penanda teks</h1>
            <p>
                Dokumen DOCX yang dilindungi membawa karakter zero-width di antara kata. Karakter itu
                ikut terbawa saat teks disalin-tempel, dan menyimpan docId dokumen. Tempel teks yang
                bocor atau unggah DOCX untuk mencocokkannya dengan registry.
            </p>
        </div>
        <a class="btn btn-ghost btn-sm" href="{{ route('dokumen.verifikasi') }}">Kembali ke verifikasi</a>
    </div>

    <div class="studio-grid">
        <section class="panel" aria-labelledby="trace-form-title">
            <div class="panel-head">
                <h2 id="trace-form-title">Pilih sumber yang dilacak</h2>
                <p>Penanda teks hanya tersedia pada dokumen DOCX. PDF belum membawa penanda zero-width.</p>
            </div>

            <form class="panel-body" method="POST" action="{{ route('dokumen.lacak.store') }}" enctype="multipart/form-data" data-busy-form>
                @csrf

                <div class="field">
                    <span class="label">Sumber</span>
                    <div class="choice-row">
                        <label class="choice">
                            <input type="radio" name="mode" value="docx" @checked(old('mode', 'docx') === 'docx') data-verify-source />
                            <span class="choice-title">Unggah DOCX</span>
                            <span class="choice-sub">Berkas asli atau salinannya</span>
                        </label>
                        <label class="choice">
                            <input type="radio" name="mode" value="text" @checked(old('mode') === 'text') data-verify-source />
                            <span class="choice-title">Tempel teks</span>
                            <span class="choice-sub">Teks hasil salin dari dokumen</span>
                        </label>
                    </div>
                </div>

                <div class="field" data-verify-panel="docx">
                    <label class="label" for="trace-document">Berkas DOCX</label>
                    <label class="dropzone" for="trace-document">
                        <input id="trace-document" name="document" type="file" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" data-file-input />
                        <span class="dropzone-inner">
                            <span class="dropzone-icon" aria-hidden="true">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 16V5" />
                                    <path d="m7.5 9.5 4.5-4.5 4.5 4.5" />
                                    <path d="M4.5 15v3a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-3" />
                                </svg>
                            </span>
                            <span>
                                <span class="dropzone-title">Pilih berkas DOCX</span>
                                <span class="dropzone-sub">Maksimal {{ rtrim(rtrim(number_format((int) config('document.max_bytes') / 1048576, 1, ',', '.'), '0'), ',') }} MB</span>
                            </span>
                        </span>
                    </label>
                    <span class="file-name" data-file-name hidden></span>
                    @error('document')
                        <span class="hint">{{ $message }}</span>
                    @enderror
                </div>

                <div class="field" data-verify-panel="text" @if (old('mode') !== 'text') style="display: none;" @endif>
                    <label class="label" for="trace-text">Teks yang dilacak</label>
                    <textarea class="input" id="trace-text" name="text" rows="8" maxlength="200000" placeholder="Tempel teks hasil salinan dari dokumen di sini…">{{ old('text') }}</textarea>
                    <span class="hint">Karakter zero-width tidak terlihat, tetapi tetap ikut tersalin bersama teks. Salin minimal beberapa paragraf; untuk potongan sangat pendek, unggah DOCX-nya.</span>
                    @error('text')
                        <span class="hint">{{ $message }}</span>
                    @enderror
                </div>

                <div class="panel-foot" style="margin: 18px -22px -22px;">
                    <button class="btn btn-primary" type="submit" data-busy-button data-busy-label="Melacak penanda teks…">
                        <span data-busy-text>Lacak penanda teks</span>
                        <svg class="i-arrow" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 10h11M11 5.5 15.5 10 11 14.5" /></svg>
                        <svg class="i-spinner" viewBox="0 0 20 20" aria-hidden="true" fill="none"><circle cx="10" cy="10" r="7.5" stroke="currentColor" stroke-width="2" opacity="0.25" /><path d="M17.5 10A7.5 7.5 0 0 0 10 2.5" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
                    </button>
                    <span class="busy-note" data-busy-status role="status" aria-live="polite"></span>
                </div>
            </form>
        </section>

        <div>
            @if (isset($state['trace']))
                @php($trace = $state['trace'])
                @php($registered = (bool) $trace['registered'])

                <section class="panel" aria-labelledby="trace-result-title">
                    <div class="panel-head">
                        <h2 id="trace-result-title">Hasil pelacakan</h2>
                        <p>
                            @if ($registered)
                                Penanda teks cocok dengan record registry. Gunakan data penerima dan waktu terbit untuk menelusuri sumber salinan.
                            @else
                                Penanda teks berhasil didekode, tetapi docId tidak ditemukan di registry server ini.
                            @endif
                        </p>
                    </div>

                    <div class="panel-body">
                        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                            <span class="status-badge {{ $registered ? 'status-badge--verified' : 'status-badge--unregistered' }}">
                                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    @if ($registered)
                                        <path d="m5 12.5 4.2 4.2L19 7" />
                                    @else
                                        <circle cx="12" cy="12" r="8" />
                                        <path d="M12 8v4.4M12 16h.01" />
                                    @endif
                                </svg>
                                {{ $registered ? 'Terdaftar' : 'Tidak terdaftar' }}
                            </span>
                            <span class="hint" style="margin:0;">{{ $trace['mode'] }} · {{ \Illuminate\Support\Carbon::parse($trace['at'])->format('H:i') }}</span>
                        </div>

                        <ul class="meta-list" style="margin-top:14px;">
                            <li><span>Doc ID</span><span>{{ $trace['doc_id'] }}</span></li>
                            <li><span>Status registry</span><span>{{ $registered ? 'Ditemukan' : 'Tidak ditemukan' }}</span></li>
                            @if ($registered)
                                <li><span>Pemilik hak</span><span>{{ $trace['record']['owner'] ?: '—' }}</span></li>
                                <li><span>Penerima</span><span>{{ $trace['record']['recipient'] ?: '—' }}</span></li>
                                <li><span>Diterbitkan</span><span>{{ $trace['record']['issued_at'] ?: '—' }}</span></li>
                                <li><span>Berkas asli</span><span>{{ $trace['record']['name'] ?: '—' }}</span></li>
                                <li><span>Jenis</span><span>{{ strtoupper((string) ($trace['record']['type'] ?? '—')) }}</span></li>
                            @endif
                            <li><span>Hash penerima</span><span>{{ $trace['recipient_hash'] }}</span></li>
                            <li><span>Waktu terbit (penanda)</span><span>{{ $trace['issued_at'] }}</span></li>
                            <li><span>Sidik jari logo</span><span>{{ $trace['logo_fingerprint'] }}</span></li>
                        </ul>

                        @if (! $registered)
                            <p class="hint" style="margin-top:14px;">
                                DocId tersebut mungkin diterbitkan oleh instalasi VeriMark lain, atau record registry-nya sudah dihapus.
                                Simpan registry secara permanen agar pelacakan tetap dapat dilakukan.
                            </p>
                        @endif
                    </div>
                </section>
            @else
                <section class="panel">
                    <div class="panel-head">
                        <h2>Belum ada hasil pelacakan</h2>
                        <p>Unggah DOCX ber-watermark atau tempel teks salinannya untuk membaca docId yang tersembunyi di antara kata.</p>
                    </div>
                    <div class="panel-body">
                        <div class="empty-preview">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="6.5" />
                                <path d="m16 16 4.5 4.5" />
                            </svg>
                            <p>Penanda zero-width menyimpan docId, hash penerima, waktu terbit, dan sidik jari logo. Nama lengkap penerima diambil dari registry.</p>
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
