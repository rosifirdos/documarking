@extends('layouts.site')

@php($dokumenState = $state ?? [])

@push('head')
    <link rel="stylesheet" href="{{ asset('css/landing.css') }}" />
    <link rel="stylesheet" href="{{ asset('css/studio.css') }}" />
@endpush

@section('content')
    <a class="skip-link" href="#dokumen-main">Lewati ke konten utama</a>

    <header class="studio-header">
        <div class="studio-bar">
            <a class="brand" href="{{ route('landing') }}" aria-label="VeriMark, kembali ke beranda">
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

            <nav class="studio-nav" aria-label="Langkah studio dokumen">
                <a href="{{ route('dokumen.lindungi') }}" @class(['is-active' => request()->routeIs('dokumen.lindungi*')])>
                    <span class="step-no">01</span> Lindungi
                </a>
                <a href="{{ route('dokumen.verifikasi') }}" @class(['is-active' => request()->routeIs('dokumen.verifikasi*')])>
                    <span class="step-no">02</span> Verifikasi
                </a>
                <a href="{{ route('dokumen.lacak') }}" @class(['is-active' => request()->routeIs('dokumen.lacak*')])>
                    <span class="step-no">03</span> Lacak
                </a>
            </nav>

            <a class="btn btn-ghost btn-sm" href="{{ route('studio.embed') }}">Studio Citra</a>

            @isset($workspace)
                @if ($workspace->has('source') || $workspace->has('protected') || isset($dokumenState['verification']) || isset($dokumenState['trace']))
                    <form class="reset-form" method="POST" action="{{ route('dokumen.reset') }}">
                        @csrf
                        <button class="btn btn-ghost btn-sm" type="submit">Mulai ulang</button>
                    </form>
                @endif
            @endisset
        </div>
    </header>

    <main class="studio-main" id="dokumen-main">
        <div class="studio-container">
            @if (session('status'))
                <div class="alert alert--success" role="status">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="m8.4 12.2 2.4 2.4 4.8-4.8" />
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if (session('warning'))
                <div class="alert alert--warning" role="status">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 4.5 3.2 19h17.6z" />
                        <path d="M12 10v4" />
                        <path d="M12 16.6h.01" />
                    </svg>
                    <span>{{ session('warning') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert--error" role="alert">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="12" cy="12" r="9" />
                        <path d="M12 8v4.4" />
                        <path d="M12 16h.01" />
                    </svg>
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <ol class="stepper">
                <li @class(['is-active' => request()->routeIs('dokumen.lindungi*'), 'is-done' => isset($dokumenState['document'])])>
                    <span class="dot">{{ isset($dokumenState['document']) ? '✓' : '01' }}</span>
                    Lindungi dokumen
                </li>
                <li @class(['is-active' => request()->routeIs('dokumen.verifikasi*'), 'is-done' => isset($dokumenState['verification'])])>
                    <span class="dot">{{ isset($dokumenState['verification']) ? '✓' : '02' }}</span>
                    Verifikasi keaslian
                </li>
                <li @class(['is-active' => request()->routeIs('dokumen.lacak*'), 'is-done' => isset($dokumenState['trace'])])>
                    <span class="dot">{{ isset($dokumenState['trace']) ? '✓' : '03' }}</span>
                    Lacak kebocoran
                </li>
            </ol>

            @yield('dokumen')
        </div>
    </main>

    <footer class="studio-foot">
        <div class="studio-foot-inner">
            <span>VeriMark Dokumen — watermark transparan PDF &amp; DOCX dengan registry SHA-256. Artefak disimpan sementara pada sesi ini.</span>
            <a href="{{ route('landing') }}">Kembali ke beranda</a>
        </div>
    </footer>
@endsection
