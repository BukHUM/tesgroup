<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'พอร์ทัลลูกค้า') — TES Group</title>
    <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/css/portal.css', 'resources/js/portal.js'])
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    @stack('head')
</head>
<body class="font-prompt tes-portal-app @yield('body_class')" x-data="portalShell" @click.capture="onNavClick">
    <a href="#portal-main" class="portal-skip-link">ข้ามไปเนื้อหาหลัก</a>
    <div class="portal-nav-progress" :class="{ 'portal-nav-progress--active': navigating }" aria-hidden="true"></div>
    @hasSection('header')
        @yield('header')
    @endif

    @php
        $portalShell = match (true) {
            $__env->hasSection('header') => 'tes-portal-shell',
            $__env->hasSection('portal_shell') => trim($__env->yieldContent('portal_shell')) ?: 'tes-portal-shell',
            default => 'tes-portal-auth-wrap',
        };
    @endphp
    <main class="{{ $portalShell }}" id="portal-main">
        @include('portal.partials.flash')
        @yield('content')
        @if($portalShell === 'tes-portal-shell')
            <p class="portal-footer-note">TES Group · พอร์ทัลลูกค้า</p>
        @endif
    </main>

    @stack('scripts')
</body>
</html>
