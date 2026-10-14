{{--
    Authenticated app shell: top bar with hamburger + sidebar + content.
    <x-layouts.app title="ใบสั่งซื้อ"> … </x-layouts.app>
    $navigation is provided by the view composer in ProjectServiceProvider.
--}}
@props(['title' => null])

<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div x-data="sidebar"
     class="app-shell"
     data-sidebar-state="{{ json_encode($navigation->clientState()) }}"
     data-sidebar-collapsed="{{ $navigation->isCollapsed() ? 'true' : 'false' }}"
     data-mobile-open="false"
     x-bind:data-sidebar-collapsed="collapsed"
     x-bind:data-mobile-open="mobileOpen"
     x-on:keydown.escape.window="closeMobile">

    <x-sidebar :navigation="$navigation" />
    <div class="app-sidebar-overlay" x-on:click="closeMobile" aria-hidden="true"></div>

    <div class="min-w-0 flex-1">
        <header class="page-gutter sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-line bg-surface">
            <button type="button" class="btn btn-secondary size-9 px-0"
                    x-on:click="toggleSidebar"
                    aria-controls="app-sidebar"
                    aria-expanded="{{ $navigation->isCollapsed() ? 'false' : 'true' }}"
                    x-bind:aria-expanded="menuVisible"
                    aria-label="ย่อ/ขยายเมนู">
                <svg class="size-4" viewBox="0 0 16 16" aria-hidden="true"><path d="M2.5 4h11M2.5 8h11M2.5 12h11" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
            </button>
            <div class="min-w-0 flex-1">{{ $header ?? '' }}</div>
            <x-user-menu :user="auth()->user()" />
        </header>

        {{-- Full width beside the sidebar; same gutter as the header (no mx-auto max-w-*). --}}
        <main class="page-gutter py-6">
            {{ $slot }}
        </main>
    </div>
</div>
</body>
</html>
