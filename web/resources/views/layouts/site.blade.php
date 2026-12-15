<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>@yield('title', 'VeriMark — Integritas Bukti Digital')</title>
    <meta name="description" content="@yield('description', 'VeriMark menyisipkan watermark tak kasat mata berbasis LSB dan mendeteksi manipulasi citra hingga tingkat piksel.')" />
    <meta name="theme-color" content="#15324B" />
    <meta property="og:title" content="@yield('title', 'VeriMark — Integritas Bukti Digital')" />
    <meta property="og:description" content="@yield('description', 'Perlindungan tak kasat mata untuk karya dan bukti digital. Deteksi manipulasi hingga ke tingkat bit.')" />
    <meta property="og:type" content="website" />
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%2315324B'/%3E%3Cpath d='M16 5.5l8 3v6.4c0 5-3.3 9.2-8 10.6-4.7-1.4-8-5.6-8-10.6V8.5z' fill='none' stroke='%23A8D8F8' stroke-width='1.7'/%3E%3Crect x='12.4' y='12.4' width='3.2' height='3.2' fill='%232575FC'/%3E%3Crect x='16.4' y='12.4' width='3.2' height='3.2' fill='%23FFFFFF'/%3E%3Crect x='12.4' y='16.4' width='3.2' height='3.2' fill='%23FFFFFF'/%3E%3Crect x='16.4' y='16.4' width='3.2' height='3.2' fill='%232575FC'/%3E%3C/svg%3E" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&family=JetBrains+Mono:wght@500;700&display=swap" rel="stylesheet" />
    @stack('head')
    <script>document.documentElement.classList.add('js');</script>
</head>
<body class="@yield('body_class')">
    @yield('content')
    @stack('scripts')
</body>
</html>
