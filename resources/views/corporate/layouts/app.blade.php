@php
    $brand = $brand ?? config('corporate.brand');
    $searchUrl = \App\Support\CorporateSite::route('search');
@endphp
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', ($brand['short_name'] ?? 'TES').' — Thai Environment System')</title>
    <meta name="description" content="@yield('meta_description', 'Thai Environment System Co., Ltd. (TES) — ผู้เชี่ยวชาญเก็บขนและกำจัดมูลฝอยติดเชื้อ')">
    <meta property="og:title" content="@yield('og_title', ($brand['short_name'] ?? 'TES').' — Energy for Environment')">
    <meta property="og:description" content="@yield('og_description', 'Thai Environment System Co., Ltd.')">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="th_TH">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Prompt:wght@400;500;600;700&family=Noto+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&display=swap" rel="stylesheet">
    @vite(['resources/css/corporate.css', 'resources/js/corporate.js'])
    @stack('head')
</head>
<body class="tes-corp antialiased" x-data="corpShell({ searchUrl: @js($searchUrl) })">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:bg-white focus:px-3 focus:py-2">ข้ามไปเนื้อหาหลัก</a>
    @include('corporate.partials.nav')
    <main id="main">
        @yield('content')
    </main>
    @include('corporate.partials.footer')
    @stack('scripts')
</body>
</html>
