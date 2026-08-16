<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TES Group')</title>
    <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml" sizes="any">
    <link rel="apple-touch-icon" href="/favicon.svg?v=2">
    
    <!-- Vite Assets (FA + Prompt + Alpine shell bundled) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @stack('styles')

    <script>
        (function () {
            var L = [0.875, 0.9375, 1, 1.0625, 1.125, 1.1875, 1.25];
            var i = parseInt(localStorage.getItem('tes-font-scale-index'), 10);
            if (!isNaN(i) && L[i] != null) {
                document.documentElement.style.setProperty('--tes-font-scale', L[i]);
            }
        })();
    </script>
</head>
<body class="font-prompt tes-app"
      x-data="adminShell"
      @click.capture="onNavClick">
    <div class="tes-nav-progress" :class="{ 'tes-nav-progress--active': navigating }" aria-hidden="true"></div>
    <!-- Sidebar (full height, logo at top — desktop shell) -->
    <aside id="sidebar" class="tes-sidebar sidebar-transition fixed left-0 top-0 z-30">
        <div class="h-full flex flex-col min-h-0">
            <div class="tes-sidebar__brand">
                @include('layouts.partials.sidebar-brand')
            </div>

            @include('layouts.partials.sidebar-nav')
        </div>
    </aside>

    <div id="sidebarBackdrop"
         class="fixed inset-0 bg-black/40 z-40 md:hidden"
         :class="{ 'hidden': !mobileSidebarOpen }"
         aria-hidden="true"
         @click="closeMobileSidebar()"></div>

    <!-- Header (content area only on desktop) -->
    <header class="tes-header">
        <div class="tes-header__inner">
            <div class="tes-header__brand">
                <button id="sidebarToggle" type="button" class="tes-header-btn md:hidden" aria-label="เปิด/ปิดเมนู" @click="toggleMobileSidebar()">
                    <i class="fas fa-bars"></i>
                </button>
                {{-- โลโก้ — mobile เท่านั้น --}}
                <a href="{{ route('dashboard') }}"
                   class="tes-header__brand-link tes-header__brand-link--mobile hover:opacity-90 transition-opacity min-w-0"
                   title="Waste Transportation Management System (WTMS)">
                    <img src="{{ asset('logo-removebg-preview.png') }}"
                         alt="TES Group"
                         class="tes-header__brand-logo"
                         width="80"
                         height="32"
                         decoding="async">
                </a>

                {{-- ช่องค้นหา — desktop เท่านั้น (แทนตำแหน่งโลโก้) --}}
                <div class="tes-header-search-wrap">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input type="text" id="globalSearchInput" placeholder="ค้นหา..."
                           class="tes-header-search" autocomplete="off">

                    <!-- Search Results Dropdown (desktop) -->
                    <div id="searchResults" class="hidden absolute top-full left-0 right-0 mt-1 bg-white rounded-lg shadow-lg border border-gray-200 z-50 max-h-96 overflow-y-auto">
                        <div id="searchLoading" class="hidden p-4 text-center text-gray-500">
                            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center mx-auto mb-2">
                                <i class="fas fa-spinner fa-spin text-blue-600"></i>
                            </div>
                            <p class="text-gray-600">กำลังค้นหา...</p>
                        </div>
                        <div id="searchContent" class="py-2"></div>
                        <div id="searchFooter" class="hidden p-3 bg-gray-50 border-t border-gray-200 text-center">
                            <a href="#" id="viewAllResults" class="text-sm text-blue-600 hover:text-blue-800 flex items-center justify-center space-x-2 px-3 py-2 rounded-md hover:bg-blue-100 transition-colors">
                                <i class="fas fa-search"></i>
                                <span>ดูผลการค้นหาทั้งหมด</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tes-header__actions">
                <button type="button"
                        id="mobileSearchToggle"
                        class="tes-header-btn md:hidden"
                        aria-label="ค้นหา"
                        :aria-expanded="mobileSearchOpen ? 'true' : 'false'"
                        aria-controls="mobileSearchModal"
                        @click="openMobileSearch()">
                    <i class="fas fa-search text-lg" aria-hidden="true"></i>
                </button>

                <div class="tes-header__tools">
                    <div class="tes-font-size-control" role="group" aria-label="ปรับขนาดตัวอักษร">
                        <button type="button"
                                data-font-decrease
                                class="tes-font-size-btn tes-font-size-btn--decrease"
                                aria-label="ลดขนาดตัวอักษร"
                                title="ลดขนาดตัวอักษร">
                            <span aria-hidden="true">A−</span>
                        </button>
                        <span data-font-size-label class="tes-font-size-label" aria-live="polite" title="ขนาดตัวอักษรปัจจุบัน">100%</span>
                        <button type="button"
                                data-font-increase
                                class="tes-font-size-btn tes-font-size-btn--increase"
                                aria-label="เพิ่มขนาดตัวอักษร"
                                title="เพิ่มขนาดตัวอักษร">
                            <span aria-hidden="true">A+</span>
                        </button>
                        <button type="button"
                                data-font-reset
                                class="tes-font-size-btn tes-font-size-btn--reset"
                                aria-label="คืนขนาดตัวอักษรเป็นค่าเริ่มต้น"
                                title="คืนค่าเริ่มต้น (100%)">
                            <i class="fas fa-rotate-left" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                @if(! empty($showDeployInfo))
                    @include('layouts.partials.deploy-badge', ['deployInfo' => $deployInfo ?? []])
                @endif

                <!-- Notifications -->
                <div class="relative" @click.outside="closeNotifications()">
                    <button id="notificationToggle" type="button" class="tes-header-btn relative group" @click="toggleNotifications()">
                        <span class="tes-notification-wrap" aria-hidden="true">
                            <i class="fas fa-bell text-lg text-yellow-600 group-hover:text-yellow-700 transition-colors"></i>
                            <span id="notificationBadge" class="tes-notification-badge bg-red-500 text-white flex items-center justify-center hidden">0</span>
                        </span>
                    </button>
                    
                    <!-- Notification Dropdown -->
                    <div id="notificationDropdown"
                         class="tes-notification-dropdown bg-white rounded-lg shadow-lg border border-gray-200 z-50 overflow-hidden"
                         x-show="notificationOpen"
                         x-cloak
                         x-transition.opacity.duration.150ms>
                        <div class="p-4 bg-primary-50 border-b border-gray-200">
                            <div class="flex items-center justify-between gap-2 min-w-0">
                                <div class="flex items-center space-x-2">
                                    <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center">
                                        <i class="fas fa-bell text-blue-600"></i>
                                    </div>
                                    <h3 class="text-lg font-semibold text-gray-900">การแจ้งเตือน</h3>
                                </div>
                                <button id="markAllReadBtn" type="button" class="text-sm text-blue-600 hover:text-blue-800 hidden flex items-center space-x-1 px-2 py-1 rounded-md hover:bg-blue-100 transition-colors" @click="markAllNotificationsRead($event)">
                                    <i class="fas fa-check-double"></i>
                                    <span>อ่านทั้งหมด</span>
                                </button>
                            </div>
                        </div>
                        
                        <div id="notificationList" class="max-h-96 overflow-y-auto overflow-x-hidden">
                            <!-- Notifications will be loaded here -->
                            <div class="p-4 text-center text-gray-500">
                                <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center mx-auto mb-2">
                                    <i class="fas fa-spinner fa-spin text-blue-600"></i>
                                </div>
                                <p class="text-gray-600">กำลังโหลด...</p>
                            </div>
                        </div>
                        
                        <div class="p-4 text-center bg-gray-50 border-t border-blue-200">
                            <a href="{{ route('notifications.index') }}" class="text-sm text-blue-600 hover:text-blue-800 flex items-center justify-center space-x-2 px-3 py-2 rounded-md hover:bg-blue-100 transition-colors">
                                <i class="fas fa-list"></i>
                                <span>ดูการแจ้งเตือนทั้งหมด</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- User Menu -->
                <div class="relative" @click.outside="closeUserMenu()">
                    <button id="userMenuToggle" type="button" class="tes-header-btn flex items-center gap-2 sm:gap-3 !px-2 sm:!px-3" @click="toggleUserMenu()">
                        <x-user-avatar :user="Auth::user()" :size="32" shape="rounded-full" class="flex-shrink-0 ring-2 ring-white shadow-sm" />
                        <div class="hidden md:block text-left">
                            <p class="text-sm font-medium text-gray-900" id="currentUser">{{ Auth::user()->name ?? 'ผู้ดูแลระบบ' }}</p>
                            <p class="text-xs text-gray-500">{{ Auth::user()->email ?? 'admin@tesgroup.com' }}</p>
                        </div>
                        <i class="fas fa-chevron-down text-gray-400"></i>
                    </button>
                    
                    <!-- User Dropdown Menu -->
                    <div id="userMenu"
                         class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 py-1"
                         x-show="userMenuOpen"
                         x-cloak
                         x-transition.opacity.duration.150ms>
                        <a href="{{ route('users.show', Auth::user()) }}" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-user mr-3 text-blue-600"></i>
                            โปรไฟล์
                        </a>
                        <a href="{{ route('my.notification-preferences') }}" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 {{ request()->routeIs('my.notification-preferences') ? 'bg-amber-50' : '' }}">
                            <i class="fas fa-bell-slash mr-3 text-amber-600"></i>
                            การแจ้งเตือนของฉัน
                        </a>
                        @if(Auth::user()->hasWebPermission('feedback'))
                        <a href="{{ route('feedback.create') }}" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 {{ request()->routeIs('feedback.create') ? 'bg-rose-50' : '' }}">
                            <i class="fas fa-bug mr-3 text-rose-600"></i>
                            แจ้งปัญหา
                        </a>
                        @endif
                        <hr class="my-1 border-gray-200">
                        <form method="POST" action="{{ route('logout') }}" class="inline">
                            @csrf
                            <button type="submit" class="flex items-center w-full px-4 py-2 text-sm text-red-600 hover:bg-red-50">
                                <i class="fas fa-sign-out-alt mr-3 text-red-600"></i>
                                ออกจากระบบ
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    {{-- Mobile search overlay — เปิดจากปุ่มค้นหาใน header --}}
    <div id="mobileSearchModal"
         class="fixed inset-0 z-[60] overflow-y-auto md:hidden"
         x-show="mobileSearchOpen"
         x-cloak
         aria-hidden="true"
         role="dialog"
         aria-modal="true"
         aria-labelledby="mobileSearchModalTitle">
        <div id="mobileSearchBackdrop" class="fixed inset-0 bg-gray-900/50 backdrop-blur-[2px]" @click="closeMobileSearch()"></div>
        <div class="relative mx-3 mt-3 rounded-xl border border-gray-200 bg-white shadow-2xl sm:mx-4 sm:mt-4">
            <div class="flex items-center gap-2 border-b border-gray-200 p-3">
                <h2 id="mobileSearchModalTitle" class="sr-only">ค้นหา</h2>
                <div class="relative min-w-0 flex-1">
                    <i class="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" aria-hidden="true"></i>
                    <input type="text"
                           id="globalSearchInputMobile"
                           placeholder="ค้นหา..."
                           class="tes-header-search w-full !max-w-none"
                           autocomplete="off">
                </div>
                <button type="button" id="mobileSearchClose" class="tes-header-btn flex-shrink-0" aria-label="ปิด" @click="closeMobileSearch()">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </div>
            <div id="searchResultsMobile" class="hidden max-h-[min(70vh,32rem)] overflow-y-auto">
                <div id="searchLoadingMobile" class="hidden p-4 text-center text-gray-500">
                    <div class="mx-auto mb-2 flex h-8 w-8 items-center justify-center rounded-full bg-blue-100">
                        <i class="fas fa-spinner fa-spin text-blue-600"></i>
                    </div>
                    <p class="text-gray-600">กำลังค้นหา...</p>
                </div>
                <div id="searchContentMobile" class="py-2"></div>
                <div id="searchFooterMobile" class="hidden border-t border-gray-200 bg-gray-50 p-3 text-center">
                    <a href="#" id="viewAllResultsMobile" class="flex items-center justify-center space-x-2 rounded-md px-3 py-2 text-sm text-blue-600 transition-colors hover:bg-blue-100 hover:text-blue-800">
                        <i class="fas fa-search"></i>
                        <span>ดูผลการค้นหาทั้งหมด</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <main id="mainContent" class="tes-main-content main-content-transition min-h-screen">
        @yield('content')
    </main>

    @include('layouts.partials.app-footer')

    @include('partials.flash-swal')
    @include('partials.tes-dropdown-keyboard-nav')
    @stack('scripts')
</body>
</html>
