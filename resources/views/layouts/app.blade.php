<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TES Group')</title>
    <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml" sizes="any">
    <link rel="apple-touch-icon" href="/favicon.svg?v=2">
    
    <!-- Vite Assets -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- QRCode via QR Server API -->
    
    @stack('styles')
</head>
<body class="font-prompt tes-app">
    <!-- Header -->
    <header class="tes-header">
        <div class="tes-header__inner">
            <div class="tes-header__brand">
                <button id="sidebarToggle" type="button" class="tes-header-btn md:hidden" aria-label="เปิด/ปิดเมนู">
                    <i class="fas fa-bars"></i>
                </button>
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 hover:opacity-90 transition-opacity min-w-0">
                    <img src="{{ asset('logo-removebg-preview.png') }}" alt="TES Group" class="tes-brand-logo flex-shrink-0">
                    <span class="tes-brand-divider hidden md:block flex-shrink-0" aria-hidden="true"></span>
                    <div class="hidden md:block min-w-0 leading-tight">
                        <p class="tes-brand-tagline">Energy for Environment</p>
                        <p class="text-xs text-gray-500 truncate">Waste Transportation Management</p>
                    </div>
                </a>
            </div>

            <div class="tes-header__actions">
                <div class="tes-header-search-wrap">
                    <i class="fas fa-search"></i>
                    <input type="text" id="globalSearchInput" placeholder="ค้นหา..."
                           class="tes-header-search" autocomplete="off">
                    
                    <!-- Search Results Dropdown -->
                    <div id="searchResults" class="hidden absolute top-full left-0 right-0 mt-1 bg-white rounded-lg shadow-lg border border-gray-200 z-50 max-h-96 overflow-y-auto">
                        <div id="searchLoading" class="hidden p-4 text-center text-gray-500">
                            <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center mx-auto mb-2">
                                <i class="fas fa-spinner fa-spin text-blue-600"></i>
                            </div>
                            <p class="text-gray-600">กำลังค้นหา...</p>
                        </div>
                        <div id="searchContent" class="py-2">
                            <!-- Search results will be loaded here -->
                        </div>
                        <div id="searchFooter" class="hidden p-3 bg-gray-50 border-t border-gray-200 text-center">
                            <a href="#" id="viewAllResults" class="text-sm text-blue-600 hover:text-blue-800 flex items-center justify-center space-x-2 px-3 py-2 rounded-md hover:bg-blue-100 transition-colors">
                                <i class="fas fa-search"></i>
                                <span>ดูผลการค้นหาทั้งหมด</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Theme toggle -->
                <button type="button" data-theme-toggle class="tes-header-btn tes-theme-toggle" aria-label="สลับโหมดสี">
                    <i class="fas fa-moon text-lg" data-theme-icon></i>
                </button>

                <!-- Notifications -->
                <div class="relative">
                    <button id="notificationToggle" type="button" class="tes-header-btn relative group">
                        <span class="tes-notification-wrap" aria-hidden="true">
                            <i class="fas fa-bell text-lg text-yellow-600 group-hover:text-yellow-700 transition-colors"></i>
                            <span id="notificationBadge" class="tes-notification-badge bg-red-500 text-white flex items-center justify-center hidden">0</span>
                        </span>
                    </button>
                    
                    <!-- Notification Dropdown -->
                    <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-80 bg-white rounded-lg shadow-lg border border-gray-200 z-50">
                        <div class="p-4 bg-primary-50 border-b border-gray-200">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-2">
                                    <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center">
                                        <i class="fas fa-bell text-blue-600"></i>
                                    </div>
                                    <h3 class="text-lg font-semibold text-gray-900">การแจ้งเตือน</h3>
                                </div>
                                <button id="markAllReadBtn" class="text-sm text-blue-600 hover:text-blue-800 hidden flex items-center space-x-1 px-2 py-1 rounded-md hover:bg-blue-100 transition-colors">
                                    <i class="fas fa-check-double"></i>
                                    <span>อ่านทั้งหมด</span>
                                </button>
                            </div>
                        </div>
                        
                        <div id="notificationList" class="max-h-96 overflow-y-auto">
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
                <div class="relative">
                    <button id="userMenuToggle" type="button" class="tes-header-btn flex items-center gap-2 sm:gap-3 !px-2 sm:!px-3">
                        <x-user-avatar :user="Auth::user()" :size="32" shape="rounded-full" class="flex-shrink-0 ring-2 ring-white shadow-sm" />
                        <div class="hidden md:block text-left">
                            <p class="text-sm font-medium text-gray-900" id="currentUser">{{ Auth::user()->name ?? 'ผู้ดูแลระบบ' }}</p>
                            <p class="text-xs text-gray-500">{{ Auth::user()->email ?? 'admin@tesgroup.com' }}</p>
                        </div>
                        <i class="fas fa-chevron-down text-gray-400"></i>
                    </button>
                    
                    <!-- User Dropdown Menu -->
                    <div id="userMenu" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 py-1">
                        <a href="{{ route('users.show', Auth::user()) }}" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                            <i class="fas fa-user mr-3 text-blue-600"></i>
                            โปรไฟล์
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

    <!-- Sidebar -->
    <aside id="sidebar" class="tes-sidebar sidebar-transition fixed left-0 shadow-lg border-r border-gray-200 z-30">
        <div class="h-full flex flex-col">
            <!-- Navigation Menu -->
            <nav class="flex-1 px-4 py-6 space-y-2">
                @if(Auth::user()->hasWebPermission('dashboard'))
                <a href="{{ route('dashboard') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('dashboard') ? 'text-white bg-primary-600' : 'text-gray-700 hover:bg-gray-100' }} rounded-lg" data-tooltip="แดชบอร์ด">
                    <i class="fas fa-tachometer-alt mr-3 {{ request()->routeIs('dashboard') ? 'text-white' : 'text-blue-500' }}"></i>
                    <span class="sidebar-text">แดชบอร์ด</span>
                </a>
                @endif

                @if(Auth::user()->hasWebPermission('transactions'))
                @php
                    $isTransactionsSection = request()->routeIs('transactions.*') || request()->routeIs('transaction-entry-templates.*');
                @endphp
                <div class="space-y-1">
                    <button type="button" onclick="toggleTransactionsMenu()" class="sidebar-nav-parent w-full flex items-center px-3 py-2 text-sm font-medium {{ $isTransactionsSection ? 'text-purple-800 bg-purple-50' : 'text-gray-700 hover:bg-gray-100' }} rounded-lg" data-tooltip="บันทึกรายการ">
                        <i class="fas fa-clipboard-list mr-3 flex-shrink-0 {{ $isTransactionsSection ? 'text-purple-700' : 'text-purple-500' }}"></i>
                        <span class="sidebar-text min-w-0 flex-1 text-left">บันทึกรายการ</span>
                        <i id="transactionsMenuIcon" class="fas {{ $isTransactionsSection ? 'fa-chevron-up' : 'fa-chevron-down' }} text-xs transition-transform duration-200 flex-shrink-0 ml-2 {{ $isTransactionsSection ? 'text-purple-500' : 'text-gray-500' }}"></i>
                    </button>
                    <div id="transactionsSubmenu" class="ml-4 space-y-1 {{ $isTransactionsSection ? '' : 'hidden' }}">
                        <a href="{{ route('transactions.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('transactions.index') || request()->routeIs('transactions.show') || request()->routeIs('transactions.edit') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="รายการทั้งหมด">
                            <i class="fas fa-list mr-3 {{ request()->routeIs('transactions.index') || request()->routeIs('transactions.show') || request()->routeIs('transactions.edit') ? 'text-white' : 'text-gray-500' }}"></i>
                            <span class="sidebar-text">รายการทั้งหมด</span>
                        </a>
                        <a href="{{ route('transactions.create') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('transactions.create') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="เพิ่มรายการ">
                            <i class="fas fa-plus-circle mr-3 {{ request()->routeIs('transactions.create') ? 'text-white' : 'text-emerald-500' }}"></i>
                            <span class="sidebar-text">เพิ่มรายการ</span>
                        </a>
                        <a href="{{ route('transaction-entry-templates.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('transaction-entry-templates.*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="จัดการเทมเพลต">
                            <i class="fas fa-layer-group mr-3 {{ request()->routeIs('transaction-entry-templates.*') ? 'text-white' : 'text-violet-500' }}"></i>
                            <span class="sidebar-text">จัดการเทมเพลต</span>
                        </a>
                    </div>
                </div>
                @endif

                @php
                    $uStaff = Auth::user();
                    $canStaffAdminMenu = $uStaff->hasWebPermission('users') || $uStaff->canManageRoles();
                    $isUserAdminSection = request()->routeIs('users.*') || request()->routeIs('roles.*');
                @endphp
                @if($canStaffAdminMenu)
                <div class="space-y-1">
                    <button type="button" onclick="toggleStaffAdminMenu()" class="sidebar-nav-parent w-full flex items-center px-3 py-2 text-sm font-medium {{ $isUserAdminSection ? 'text-teal-700 bg-teal-50' : 'text-gray-700 hover:bg-gray-100' }} rounded-lg" data-tooltip="ผู้ใช้และสิทธิ์">
                        <i class="fas fa-users-cog mr-3 flex-shrink-0 {{ $isUserAdminSection ? 'text-teal-600' : 'text-teal-500' }}"></i>
                        <span class="sidebar-text min-w-0 flex-1 text-left">ผู้ใช้และสิทธิ์</span>
                        <i id="staffAdminMenuIcon" class="fas {{ $isUserAdminSection ? 'fa-chevron-up' : 'fa-chevron-down' }} text-xs transition-transform duration-200 flex-shrink-0 ml-2 {{ $isUserAdminSection ? 'text-teal-500' : 'text-gray-500' }}"></i>
                    </button>
                    <div id="staffAdminSubmenu" class="ml-4 space-y-1 {{ $isUserAdminSection ? '' : 'hidden' }}">
                        @if($uStaff->hasWebPermission('users'))
                        <a href="{{ route('users.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('users.*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="พนักงาน">
                            <i class="fas fa-users mr-3 {{ request()->routeIs('users.*') ? 'text-white' : 'text-emerald-500' }}"></i>
                            <span class="sidebar-text">พนักงาน</span>
                        </a>
                        @endif
                        @if($uStaff->canManageRoles())
                        <a href="{{ route('roles.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('roles.*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="บทบาท">
                            <i class="fas fa-user-shield mr-3 {{ request()->routeIs('roles.*') ? 'text-white' : 'text-slate-500' }}"></i>
                            <span class="sidebar-text">บทบาท (Role)</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                @if(Auth::user()->hasWebPermission('suppliers'))
                <!-- Supplier Management -->
                <a href="{{ route('suppliers.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('suppliers.*') ? 'text-white bg-primary-600' : 'text-gray-700 hover:bg-gray-100' }} rounded-lg" data-tooltip="ตัวแทนจำหน่าย">
                    <i class="fas fa-handshake mr-3 {{ request()->routeIs('suppliers.*') ? 'text-white' : 'text-green-500' }}"></i>
                    <span class="sidebar-text">ตัวแทนจำหน่าย</span>
                </a>
                @endif

                @if(Auth::user()->hasWebPermission('hospitals'))
                @php
                    $isHospitalsSection = request()->routeIs('hospitals.*', 'hospital-types.*');
                @endphp
                <!-- โรงพยาบาล (เมนูหลัก + ย่อย) -->
                <div class="space-y-1">
                    <button type="button" onclick="toggleHospitalMenu()" class="sidebar-nav-parent w-full flex items-center px-3 py-2 text-sm font-medium {{ $isHospitalsSection ? 'text-pink-700 bg-pink-50' : 'text-gray-700 hover:bg-gray-100' }} rounded-lg" data-tooltip="โรงพยาบาล">
                        <i class="fas fa-hospital mr-3 flex-shrink-0 {{ $isHospitalsSection ? 'text-pink-600' : 'text-pink-500' }}"></i>
                        <span class="sidebar-text min-w-0 flex-1 text-left">โรงพยาบาล</span>
                        <i id="hospitalMenuIcon" class="fas {{ $isHospitalsSection ? 'fa-chevron-up' : 'fa-chevron-down' }} text-xs transition-transform duration-200 flex-shrink-0 ml-2 {{ $isHospitalsSection ? 'text-pink-500' : 'text-gray-500' }}"></i>
                    </button>
                    <div id="hospitalSubmenu" class="ml-4 space-y-1 {{ $isHospitalsSection ? '' : 'hidden' }}">
                        <a href="{{ route('hospitals.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('hospitals.*') && !request()->routeIs('hospital-types.*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="รายการโรงพยาบาล">
                            <i class="fas fa-list mr-3 {{ request()->routeIs('hospitals.*') && !request()->routeIs('hospital-types.*') ? 'text-white' : 'text-pink-500' }}"></i>
                            <span class="sidebar-text">รายการโรงพยาบาล</span>
                        </a>
                        <a href="{{ route('hospital-types.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('hospital-types.*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="ประเภทโรงพยาบาล">
                            <i class="fas fa-tags mr-3 {{ request()->routeIs('hospital-types.*') ? 'text-white' : 'text-pink-400' }}"></i>
                            <span class="sidebar-text">ประเภทโรงพยาบาล</span>
                        </a>
                    </div>
                </div>
                @endif

                @if(Auth::user()->hasWebPermission('factories'))
                <!-- Factory Management -->
                <a href="{{ route('factories.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('factories.*') ? 'text-white bg-primary-600' : 'text-gray-700 hover:bg-gray-100' }} rounded-lg" data-tooltip="โรงกำจัดมูลฝอย">
                    <i class="fas fa-industry mr-3 {{ request()->routeIs('factories.*') ? 'text-white' : 'text-orange-500' }}"></i>
                    <span class="sidebar-text">โรงกำจัดมูลฝอย</span>
                </a>
                @endif

                @if(Auth::user()->hasWebPermission('waste_types'))
                <!-- Waste Type Management -->
                <a href="{{ route('waste-types.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('waste-types.*') ? 'text-white bg-primary-600' : 'text-gray-700 hover:bg-gray-100' }} rounded-lg" data-tooltip="ประเภทมูลฝอย">
                    <i class="fas fa-trash mr-3 {{ request()->routeIs('waste-types.*') ? 'text-white' : 'text-red-500' }}"></i>
                    <span class="sidebar-text">ประเภทมูลฝอย</span>
                </a>
                @endif

                @if(Auth::user()->hasWebPermission('parent_zones'))
                @php
                    $isParentZonesSection = request()->routeIs('parent-zones.regions.*')
                        || request()->routeIs('parent-zones.routes.*')
                        || request()->routeIs('parent-zones.show')
                        || request()->routeIs('parent-zones.edit');
                @endphp
                <!-- ภูมิภาคและสายงาน (เมนูหลัก + ย่อย) -->
                <div class="space-y-1">
                    <button type="button" onclick="toggleZoneMenu()" class="sidebar-nav-parent w-full flex items-center px-3 py-2 text-sm font-medium {{ $isParentZonesSection ? 'text-indigo-600 bg-indigo-50' : 'text-gray-700 hover:bg-gray-100' }} rounded-lg" data-tooltip="ภูมิภาคและสายงาน">
                        <i class="fas fa-map-marked-alt mr-3 flex-shrink-0 {{ $isParentZonesSection ? 'text-indigo-600' : 'text-indigo-500' }}"></i>
                        <span class="sidebar-text min-w-0 flex-1 text-left">ภูมิภาคและสายงาน</span>
                        <i id="zoneMenuIcon" class="fas {{ $isParentZonesSection ? 'fa-chevron-up' : 'fa-chevron-down' }} text-xs transition-transform duration-200 flex-shrink-0 ml-2 {{ $isParentZonesSection ? 'text-indigo-500' : 'text-gray-500' }}"></i>
                    </button>
                    <div id="zoneSubmenu" class="ml-4 space-y-1 {{ $isParentZonesSection ? '' : 'hidden' }}">
                        <a href="{{ route('parent-zones.regions.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('parent-zones.regions.*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="ภูมิภาค">
                            <i class="fas fa-globe mr-3 {{ request()->routeIs('parent-zones.regions.*') ? 'text-white' : 'text-indigo-500' }}"></i>
                            <span class="sidebar-text">ภูมิภาค</span>
                        </a>
                        <a href="{{ route('parent-zones.routes.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('parent-zones.routes.*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="สาย">
                            <i class="fas fa-route mr-3 {{ request()->routeIs('parent-zones.routes.*') ? 'text-white' : 'text-blue-500' }}"></i>
                            <span class="sidebar-text">สาย</span>
                        </a>
                    </div>
                </div>
                @endif

                @php
                    $u = Auth::user();
                    $canQrMenu = $u->hasWebPermission('qr_codes') || $u->hasWebPermission('cars') || $u->hasWebPermission('tanks')
                        || $u->hasWebPermission('printers') || $u->hasWebPermission('scales') || $u->hasWebPermission('inverters');
                @endphp
                @if($canQrMenu)
                <!-- QR Code Management with Submenu -->
                <div class="space-y-1">
                    <!-- QR Code Main Menu -->
                    <button onclick="toggleQRCodeMenu()" class="sidebar-nav-parent w-full flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('qr-codes.*') || request()->routeIs('vehicles.*') || request()->routeIs('tanks.*') || request()->routeIs('printers.*') || request()->routeIs('scales.*') || request()->routeIs('inverters.*') ? 'text-indigo-600 bg-indigo-50' : 'text-gray-700 hover:bg-gray-100' }} rounded-lg" data-tooltip="QR Code">
                        <i class="fas fa-qrcode mr-3 flex-shrink-0 {{ request()->routeIs('qr-codes.*') || request()->routeIs('vehicles.*') || request()->routeIs('tanks.*') || request()->routeIs('printers.*') || request()->routeIs('scales.*') || request()->routeIs('inverters.*') ? 'text-indigo-600' : 'text-indigo-600' }}"></i>
                        <span class="sidebar-text min-w-0 flex-1 text-left">QR Code</span>
                        <i id="qrCodeMenuIcon" class="fas fa-chevron-down text-xs transition-transform duration-200 flex-shrink-0 ml-2 {{ request()->routeIs('qr-codes.*') || request()->routeIs('vehicles.*') || request()->routeIs('tanks.*') || request()->routeIs('printers.*') || request()->routeIs('scales.*') || request()->routeIs('inverters.*') ? 'text-indigo-500' : 'text-gray-500' }}"></i>
                    </button>
                    
                    <!-- QR Code Submenu -->
                    <div id="qrCodeSubmenu" class="ml-4 space-y-1 {{ request()->routeIs('qr-codes.*') || request()->routeIs('vehicles.*') || request()->routeIs('tanks.*') || request()->routeIs('printers.*') || request()->routeIs('scales.*') || request()->routeIs('inverters.*') ? '' : 'hidden' }}">
                        @if($u->hasWebPermission('qr_codes'))
                        <a href="{{ route('qr-codes.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('qr-codes.*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="รายการ QR Code">
                            <i class="fas fa-list mr-3 {{ request()->routeIs('qr-codes.*') ? 'text-white' : 'text-indigo-500' }}"></i>
                            <span class="sidebar-text">รายการ QR Code</span>
                        </a>
                        @endif
                        @if($u->hasWebPermission('cars'))
                        <a href="{{ route('vehicles.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('vehicles.*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="ข้อมูลรถเก็บขน">
                            <i class="fas fa-truck mr-3 {{ request()->routeIs('vehicles.*') ? 'text-white' : 'text-blue-500' }}"></i>
                            <span class="sidebar-text">ข้อมูลรถเก็บขน</span>
                        </a>
                        @endif
                        @if($u->hasWebPermission('tanks'))
                        <a href="{{ route('tanks.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('tanks.*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="ข้อมูลถังขยะ">
                            <i class="fas fa-drum mr-3 {{ request()->routeIs('tanks.*') ? 'text-white' : 'text-orange-500' }}"></i>
                            <span class="sidebar-text">ข้อมูลถังขยะ</span>
                        </a>
                        @endif
                        @if($u->hasWebPermission('printers'))
                        <a href="{{ route('printers.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('printers.*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="ข้อมูลปริ๊นเตอร์">
                            <i class="fas fa-print mr-3 {{ request()->routeIs('printers.*') ? 'text-white' : 'text-purple-500' }}"></i>
                            <span class="sidebar-text">ข้อมูลปริ๊นเตอร์</span>
                        </a>
                        @endif
                        @if($u->hasWebPermission('scales'))
                        <a href="{{ route('scales.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('scales.*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="ข้อมูลเครื่องชั่งน้ำหนัก">
                            <i class="fas fa-weight mr-3 {{ request()->routeIs('scales.*') ? 'text-white' : 'text-red-500' }}"></i>
                            <span class="sidebar-text">ข้อมูลเครื่องชั่งน้ำหนัก</span>
                        </a>
                        @endif
                        @if($u->hasWebPermission('inverters'))
                        <a href="{{ route('inverters.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('inverters.*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="ข้อมูลเครื่องแปลงไฟ">
                            <i class="fas fa-bolt mr-3 {{ request()->routeIs('inverters.*') ? 'text-white' : 'text-yellow-500' }}"></i>
                            <span class="sidebar-text">ข้อมูลเครื่องแปลงไฟ</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif

                @if(Auth::user()->hasWebPermission('reports'))
                <!-- Reports -->
                <a href="{{ route('reports.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('reports.*') ? 'text-white bg-primary-600' : 'text-gray-700 hover:bg-gray-100' }} rounded-lg" data-tooltip="รายงาน">
                    <i class="fas fa-chart-bar mr-3 {{ request()->routeIs('reports.*') ? 'text-white' : 'text-emerald-500' }}"></i>
                    <span class="sidebar-text">รายงาน</span>
                </a>
                @endif

                @if(Auth::user()->hasWebPermission('help'))
                <!-- Help -->
                <a href="{{ route('help.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('help.*') ? 'text-white bg-primary-600' : 'text-gray-700 hover:bg-gray-100' }} rounded-lg" data-tooltip="ช่วยเหลือ">
                    <i class="fas fa-question-circle mr-3 {{ request()->routeIs('help.*') ? 'text-white' : 'text-blue-500' }}"></i>
                    <span class="sidebar-text">ช่วยเหลือ</span>
                </a>
                @endif

                @if(Auth::user()->hasWebPermission('settings') || Auth::user()->hasWebPermission('system_health'))
                <!-- System Settings -->
                <div class="pt-4">
                    <div class="border-t border-gray-200"></div>
                </div>
                @endif
                
                @if(Auth::user()->hasWebPermission('settings'))
                @php $isSettingsSection = request()->routeIs('settings.*'); @endphp
                <div class="space-y-1">
                    <button type="button" onclick="toggleSettingsMenu()" class="sidebar-nav-parent w-full flex items-center px-3 py-2 text-sm font-medium {{ $isSettingsSection ? 'text-purple-800 bg-purple-50' : 'text-gray-700 hover:bg-gray-100' }} rounded-lg" data-tooltip="ตั้งค่าระบบ">
                        <i class="fas fa-cog mr-3 flex-shrink-0 {{ $isSettingsSection ? 'text-purple-600' : 'text-purple-500' }}"></i>
                        <span class="sidebar-text min-w-0 flex-1 text-left">ตั้งค่าระบบ</span>
                        <i id="settingsMenuIcon" class="fas {{ $isSettingsSection ? 'fa-chevron-up' : 'fa-chevron-down' }} text-xs transition-transform duration-200 flex-shrink-0 ml-2 {{ $isSettingsSection ? 'text-purple-500' : 'text-gray-500' }}"></i>
                    </button>
                    <div id="settingsSubmenu" class="ml-4 space-y-1 {{ $isSettingsSection ? '' : 'hidden' }}">
                        <a href="{{ route('settings.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('settings.index') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="ภาพรวม">
                            <i class="fas fa-th-large mr-3 {{ request()->routeIs('settings.index') ? 'text-white' : 'text-gray-400' }}"></i>
                            <span class="sidebar-text">ภาพรวม</span>
                        </a>
                        <a href="{{ route('settings.backup') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('settings.backup*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="สำรองข้อมูล">
                            <i class="fas fa-database mr-3 {{ request()->routeIs('settings.backup*') ? 'text-white' : 'text-green-500' }}"></i>
                            <span class="sidebar-text">สำรองข้อมูล</span>
                        </a>
                        <a href="{{ route('settings.audit-log') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('settings.audit-log') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="Audit Log">
                            <i class="fas fa-clipboard-list mr-3 {{ request()->routeIs('settings.audit-log') ? 'text-white' : 'text-blue-500' }}"></i>
                            <span class="sidebar-text">Audit Log</span>
                        </a>
                        <a href="{{ route('settings.system-info') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('settings.system-info') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="ข้อมูลระบบ">
                            <i class="fas fa-info-circle mr-3 {{ request()->routeIs('settings.system-info') ? 'text-white' : 'text-gray-500' }}"></i>
                            <span class="sidebar-text">ข้อมูลระบบ</span>
                        </a>
                        <a href="{{ route('settings.maintenance') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('settings.maintenance*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="บำรุงรักษา">
                            <i class="fas fa-tools mr-3 {{ request()->routeIs('settings.maintenance*') ? 'text-white' : 'text-red-500' }}"></i>
                            <span class="sidebar-text">บำรุงรักษา</span>
                        </a>
                        <a href="{{ route('settings.scripts.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('settings.scripts*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="เครื่องมือสคริปต์">
                            <i class="fas fa-terminal mr-3 {{ request()->routeIs('settings.scripts*') ? 'text-white' : 'text-indigo-500' }}"></i>
                            <span class="sidebar-text">เครื่องมือสคริปต์</span>
                        </a>
                    </div>
                </div>
                @endif

                @if(Auth::user()->hasWebPermission('system_health'))
                <!-- System Health Monitoring -->
                <a href="{{ route('system-health.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('system-health.*') ? 'text-white bg-primary-600' : 'text-gray-700 hover:bg-gray-100' }} rounded-lg" data-tooltip="ตรวจสอบระบบ">
                    <i class="fas fa-heartbeat mr-3 {{ request()->routeIs('system-health.*') ? 'text-white' : 'text-red-500' }}"></i>
                    <span class="sidebar-text">ตรวจสอบระบบ</span>
                </a>
                @endif

                @if(Auth::user()->hasWebPermission('feedback') || Auth::user()->canManageFeedbackTickets())
                <!-- แจ้งปัญหา / ขอฟีเจอร์ (submenu) -->
                <div class="space-y-1">
                    <button type="button" onclick="toggleFeedbackMenu()" class="sidebar-nav-parent w-full flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('feedback.*') ? 'text-rose-700 bg-rose-50' : 'text-gray-700 hover:bg-gray-100' }} rounded-lg" data-tooltip="แจ้งปัญหา / ขอฟีเจอร์">
                        <i class="fas fa-bug mr-3 flex-shrink-0 {{ request()->routeIs('feedback.*') ? 'text-rose-600' : 'text-rose-500' }}"></i>
                        <span class="sidebar-text min-w-0 flex-1 text-left">แจ้งปัญหา / ขอฟีเจอร์</span>
                        <i id="feedbackMenuIcon" class="fas {{ request()->routeIs('feedback.*') ? 'fa-chevron-up' : 'fa-chevron-down' }} text-xs transition-transform duration-200 flex-shrink-0 ml-2 {{ request()->routeIs('feedback.*') ? 'text-rose-500' : 'text-gray-500' }}"></i>
                    </button>
                    <div id="feedbackSubmenu" class="ml-4 space-y-1 {{ request()->routeIs('feedback.*') ? '' : 'hidden' }}">
                        @if(Auth::user()->hasWebPermission('feedback'))
                        <a href="{{ route('feedback.mine') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('feedback.mine') || request()->routeIs('feedback.show') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="คำขอของฉัน">
                            <i class="fas fa-clipboard-list mr-3 {{ request()->routeIs('feedback.mine') || request()->routeIs('feedback.show') ? 'text-white' : 'text-teal-500' }}"></i>
                            <span class="sidebar-text">คำขอของฉัน</span>
                        </a>
                        @endif
                        @if(Auth::user()->canManageFeedbackTickets())
                        <a href="{{ route('feedback.admin.index') }}" class="flex items-center px-3 py-2 text-sm font-medium {{ request()->routeIs('feedback.admin.*') ? 'text-white bg-primary-600' : 'text-gray-600 hover:bg-gray-100' }} rounded-lg" data-tooltip="จัดการคำขอ">
                            <i class="fas fa-user-shield mr-3 {{ request()->routeIs('feedback.admin.*') ? 'text-white' : 'text-purple-500' }}"></i>
                            <span class="sidebar-text">จัดการคำขอ</span>
                        </a>
                        @endif
                    </div>
                </div>
                @endif
            </nav>

            <!-- Sidebar Footer -->
            <div class="p-4 border-t border-gray-200">
                <div class="flex items-center space-x-3">
                    <div class="w-8 h-8 bg-primary-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-info-circle text-primary-600"></i>
                    </div>
                    <div class="sidebar-text">
                        <p class="text-xs text-gray-500">เวอร์ชัน 1.0.0</p>
                        <p class="text-xs text-gray-400">© 2024 TES Group</p>
                    </div>
                </div>
            </div>
        </div>
    </aside>

    <div id="sidebarBackdrop" class="hidden fixed inset-0 bg-black/40 z-40 md:hidden" aria-hidden="true"></div>

    <!-- Main Content -->
    <main id="mainContent" class="tes-main-content main-content-transition min-h-screen">
        @yield('content')
    </main>

    <!-- JavaScript -->
    <script>
        /* ===== SIDEBAR MANAGEMENT ===== */
        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebar = document.getElementById('sidebar');
        const sidebarBackdrop = document.getElementById('sidebarBackdrop');
        const mainContent = document.getElementById('mainContent');
        const sidebarTexts = document.querySelectorAll('.sidebar-text');

        const MOBILE_BP = 768;

        function isMobileView() {
            return window.innerWidth < MOBILE_BP;
        }

        function setNavCollapsed(collapsed) {
            document.querySelectorAll('nav a').forEach(item => {
                item.classList.toggle('nav-item-collapsed', collapsed);
            });
        }

        function applyDesktopSidebar() {
            sidebar.classList.remove('mobile-open', 'sidebar-collapsed');
            sidebar.classList.add('sidebar-expanded');
            mainContent.classList.remove('ml-16');
            mainContent.classList.add('ml-64');
            sidebarTexts.forEach(text => { text.style.display = 'block'; });
            setNavCollapsed(false);
            if (sidebarBackdrop) {
                sidebarBackdrop.classList.add('hidden');
            }
        }

        function applyMobileSidebar(open) {
            sidebar.classList.remove('sidebar-collapsed', 'sidebar-expanded');
            mainContent.classList.remove('ml-64', 'ml-16');
            sidebar.classList.toggle('mobile-open', open);
            sidebarTexts.forEach(text => { text.style.display = open ? 'block' : 'none'; });
            setNavCollapsed(!open);
            if (sidebarBackdrop) {
                sidebarBackdrop.classList.toggle('hidden', !open);
                sidebarBackdrop.setAttribute('aria-hidden', open ? 'false' : 'true');
            }
        }

        function applySidebarLayout() {
            if (isMobileView()) {
                applyMobileSidebar(sidebar.classList.contains('mobile-open'));
            } else {
                applyDesktopSidebar();
            }
        }

        applySidebarLayout();

        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', () => {
                if (!isMobileView()) return;
                applyMobileSidebar(!sidebar.classList.contains('mobile-open'));
            });
        }

        if (sidebarBackdrop) {
            sidebarBackdrop.addEventListener('click', () => {
                applyMobileSidebar(false);
            });
        }

        /* ===== USER MENU ===== */
        const userMenuToggle = document.getElementById('userMenuToggle');
        const userMenu = document.getElementById('userMenu');

        userMenuToggle.addEventListener('click', () => {
            userMenu.classList.toggle('hidden');
        });

        document.addEventListener('click', (e) => {
            if (!userMenuToggle.contains(e.target) && !userMenu.contains(e.target)) {
                userMenu.classList.add('hidden');
            }
        });


        /* ===== NOTIFICATION SYSTEM ===== */
        const notificationToggle = document.getElementById('notificationToggle');
        const notificationDropdown = document.getElementById('notificationDropdown');
        const notificationBadge = document.getElementById('notificationBadge');
        const notificationList = document.getElementById('notificationList');
        const markAllReadBtn = document.getElementById('markAllReadBtn');
        
        let notifications = [];
        let unreadCount = 0;

        // Load notifications
        async function loadNotifications() {
            try {
                const response = await fetch('/api/notifications', {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                });
                
                if (response.ok) {
                    const data = await response.json();
                    notifications = data.notifications || [];
                    unreadCount = data.unread_count || 0;
                    updateNotificationUI();
                } else {
                    console.warn('Failed to load notifications:', response.status);
                    // Set default values to prevent errors
                    notifications = [];
                    unreadCount = 0;
                    updateNotificationUI();
                }
            } catch (error) {
                console.warn('Error loading notifications:', error);
                // Set default values to prevent errors
                notifications = [];
                unreadCount = 0;
                updateNotificationUI();
            }
        }

        // Update notification UI
        function updateNotificationUI() {
            // Update badge
            if (unreadCount > 0) {
                notificationBadge.textContent = unreadCount;
                notificationBadge.classList.remove('hidden');
            } else {
                notificationBadge.classList.add('hidden');
            }

            // Update mark all read button
            if (unreadCount > 0) {
                markAllReadBtn.classList.remove('hidden');
            } else {
                markAllReadBtn.classList.add('hidden');
            }

            // Update notification list
            if (notifications.length === 0) {
                notificationList.innerHTML = `
                    <div class="p-4 text-center text-gray-500">
                        <div class="w-16 h-16 rounded-full bg-gray-100 flex items-center justify-center mx-auto mb-3">
                            <i class="fas fa-bell-slash text-2xl text-gray-400"></i>
                        </div>
                        <p class="text-gray-600 font-medium">ไม่มีการแจ้งเตือน</p>
                        <p class="text-sm text-gray-400 mt-1">เมื่อมีการอัพเดตใหม่จะแสดงที่นี่</p>
                    </div>
                `;
            } else {
                notificationList.innerHTML = notifications.map(notification => {
                    // Get appropriate icon based on notification type
                    let iconClass = 'fas fa-bell';
                    let iconColor = 'text-blue-500';
                    
                    switch(notification.type) {
                        case 'transaction_created':
                            iconClass = 'fas fa-plus-circle';
                            iconColor = 'text-green-500';
                            break;
                        case 'transaction_checkin':
                            iconClass = 'fas fa-sign-in-alt';
                            iconColor = 'text-blue-500';
                            break;
                        case 'transaction_completed':
                            iconClass = 'fas fa-check-circle';
                            iconColor = 'text-green-600';
                            break;
                        case 'transaction_updated':
                            iconClass = 'fas fa-edit';
                            iconColor = 'text-yellow-500';
                            break;
                        case 'system_update':
                            iconClass = 'fas fa-sync-alt';
                            iconColor = 'text-purple-500';
                            break;
                        case 'maintenance':
                            iconClass = 'fas fa-tools';
                            iconColor = 'text-orange-500';
                            break;
                        case 'user_created':
                            iconClass = 'fas fa-user-plus';
                            iconColor = 'text-indigo-500';
                            break;
                        case 'error':
                            iconClass = 'fas fa-exclamation-triangle';
                            iconColor = 'text-red-500';
                            break;
                        case 'feedback_ticket_created':
                            iconClass = 'fas fa-inbox';
                            iconColor = 'text-violet-500';
                            break;
                        case 'feedback_ticket_status':
                            iconClass = 'fas fa-flag';
                            iconColor = 'text-amber-500';
                            break;
                        case 'feedback_ticket_reply_staff':
                            iconClass = 'fas fa-headset';
                            iconColor = 'text-blue-500';
                            break;
                        case 'feedback_ticket_reply_reporter':
                            iconClass = 'fas fa-comment-dots';
                            iconColor = 'text-teal-500';
                            break;
                        case 'feedback_ticket_assigned':
                            iconClass = 'fas fa-user-check';
                            iconColor = 'text-indigo-500';
                            break;
                        default:
                            iconClass = 'fas fa-bell';
                            iconColor = 'text-blue-500';
                    }
                    
                    return `
                        <div class="p-4 border-b border-blue-200 hover:bg-blue-50 cursor-pointer ${!notification.is_read ? 'bg-blue-50' : ''}" 
                             onclick="markAsRead(${notification.id})">
                            <div class="flex items-start space-x-3">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 rounded-full bg-white flex items-center justify-center shadow-sm">
                                        <i class="${iconClass} ${iconColor} text-sm"></i>
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-medium text-gray-900">${notification.title}</p>
                                    <p class="text-sm text-gray-600 mt-1">${notification.message}</p>
                                    <p class="text-xs text-gray-400 mt-1">${formatTime(notification.created_at)}</p>
                                </div>
                                <div class="flex items-center space-x-2">
                                    ${!notification.is_read ? '<div class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></div>' : ''}
                                    <button onclick="deleteNotification(${notification.id}, event)" class="text-gray-400 hover:text-red-500 p-1 rounded-full hover:bg-red-50 transition-colors" title="ลบการแจ้งเตือน">
                                        <i class="fas fa-trash-alt text-xs"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    `;
                }).join('');
            }
        }

        // Mark notification as read
        async function markAsRead(notificationId) {
            try {
                const response = await fetch(`/api/notifications/${notificationId}/mark-read`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                });
                
                if (response.ok) {
                    const notification = notifications.find(n => n.id === notificationId);
                    if (notification && !notification.is_read) {
                        notification.is_read = true;
                        notification.read_at = new Date().toISOString();
                        unreadCount--;
                        updateNotificationUI();
                    }
                    const targetUrl = notification?.data?.url;
                    if (targetUrl) {
                        window.location.href = targetUrl;
                    }
                }
            } catch (error) {
                console.error('Error marking notification as read:', error);
            }
        }

        // Delete notification
        async function deleteNotification(notificationId, event) {
            event.stopPropagation();
            
            if (confirm('คุณต้องการลบการแจ้งเตือนนี้หรือไม่?')) {
                try {
                    const response = await fetch(`/api/notifications/${notificationId}`, {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                            'Accept': 'application/json'
                        },
                        credentials: 'same-origin'
                    });
                    
                    if (response.ok) {
                        // Remove from local data
                        const notification = notifications.find(n => n.id === notificationId);
                        if (notification && !notification.is_read) {
                            unreadCount--;
                        }
                        notifications = notifications.filter(n => n.id !== notificationId);
                        updateNotificationUI();
                    }
                } catch (error) {
                    console.error('Error deleting notification:', error);
                }
            }
        }

        // Mark all as read
        async function markAllAsRead() {
            try {
                const response = await fetch('/api/notifications/mark-all-read', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                });
                
                if (response.ok) {
                    // Update local data
                    notifications.forEach(notification => {
                        notification.is_read = true;
                        notification.read_at = new Date().toISOString();
                    });
                    unreadCount = 0;
                    updateNotificationUI();
                }
            } catch (error) {
                console.error('Error marking all as read:', error);
            }
        }

        // Format time
        function formatTime(dateString) {
            const date = new Date(dateString);
            const now = new Date();
            const diff = now - date;
            
            if (diff < 60000) { // Less than 1 minute
                return 'เมื่อสักครู่';
            } else if (diff < 3600000) { // Less than 1 hour
                const minutes = Math.floor(diff / 60000);
                return `${minutes} นาทีที่แล้ว`;
            } else if (diff < 86400000) { // Less than 1 day
                const hours = Math.floor(diff / 3600000);
                return `${hours} ชั่วโมงที่แล้ว`;
            } else {
                const days = Math.floor(diff / 86400000);
                return `${days} วันที่แล้ว`;
            }
        }

        // Remove getAuthToken function as we're using session-based auth

        // Toggle notification dropdown
        notificationToggle.addEventListener('click', () => {
            notificationDropdown.classList.toggle('hidden');
            if (!notificationDropdown.classList.contains('hidden')) {
                loadNotifications();
            }
        });

        // Mark all as read button
        markAllReadBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            markAllAsRead();
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!notificationToggle.contains(e.target) && !notificationDropdown.contains(e.target)) {
                notificationDropdown.classList.add('hidden');
            }
        });

        // Load notifications on page load
        loadNotifications();
        window.loadNotifications = loadNotifications;

        // Auto-refresh notifications every 30 seconds
        setInterval(loadNotifications, 30000);

        /* ===== MOBILE RESPONSIVE ===== */
        function handleResize() {
            if (isMobileView()) {
                if (!sidebar.classList.contains('mobile-open')) {
                    applyMobileSidebar(false);
                }
            } else {
                applyDesktopSidebar();
            }
        }

        window.addEventListener('resize', handleResize);

        /* ===== QR CODE SUBMENU MANAGEMENT ===== */
        let qrCodeMenuExpanded = localStorage.getItem('qrCodeMenuExpanded') === 'true';

        // Check if any QR Code related page is active on page load
        document.addEventListener('DOMContentLoaded', function() {
            const isQRCodePage = window.location.pathname.includes('/qr-codes') || 
                                window.location.pathname.includes('/vehicles') || 
                                window.location.pathname.includes('/tanks') ||
                                window.location.pathname.includes('/printers') ||
                                window.location.pathname.includes('/scales') ||
                                window.location.pathname.includes('/inverters');
            
            if (isQRCodePage || qrCodeMenuExpanded) {
                expandQRCodeMenu();
            }
        });

        function toggleQRCodeMenu() {
            const submenu = document.getElementById('qrCodeSubmenu');
            const icon = document.getElementById('qrCodeMenuIcon');
            
            if (qrCodeMenuExpanded) {
                // Collapse menu
                submenu.classList.add('hidden');
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
                qrCodeMenuExpanded = false;
            } else {
                // Expand menu
                submenu.classList.remove('hidden');
                icon.classList.remove('fa-chevron-down');
                icon.classList.add('fa-chevron-up');
                qrCodeMenuExpanded = true;
            }
            
            // Save state to localStorage
            localStorage.setItem('qrCodeMenuExpanded', qrCodeMenuExpanded.toString());
        }

        function expandQRCodeMenu() {
            const submenu = document.getElementById('qrCodeSubmenu');
            const icon = document.getElementById('qrCodeMenuIcon');
            
            submenu.classList.remove('hidden');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
            qrCodeMenuExpanded = true;
            localStorage.setItem('qrCodeMenuExpanded', 'true');
        }

        /* ===== SETTINGS SUBMENU ===== */
        let settingsMenuExpanded = localStorage.getItem('settingsMenuExpanded') === 'true';

        document.addEventListener('DOMContentLoaded', function() {
            const isSettingsPage = window.location.pathname.startsWith('/settings');
            if (isSettingsPage || settingsMenuExpanded) {
                expandSettingsMenu();
            }
        });

        function toggleSettingsMenu() {
            const submenu = document.getElementById('settingsSubmenu');
            const icon = document.getElementById('settingsMenuIcon');
            if (!submenu || !icon) return;

            if (settingsMenuExpanded) {
                submenu.classList.add('hidden');
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
                settingsMenuExpanded = false;
            } else {
                submenu.classList.remove('hidden');
                icon.classList.remove('fa-chevron-down');
                icon.classList.add('fa-chevron-up');
                settingsMenuExpanded = true;
            }
            localStorage.setItem('settingsMenuExpanded', settingsMenuExpanded.toString());
        }

        function expandSettingsMenu() {
            const submenu = document.getElementById('settingsSubmenu');
            const icon = document.getElementById('settingsMenuIcon');
            if (!submenu || !icon) return;

            submenu.classList.remove('hidden');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
            settingsMenuExpanded = true;
            localStorage.setItem('settingsMenuExpanded', 'true');
        }

        /* ===== FEEDBACK SUBMENU ===== */
        let feedbackMenuExpanded = localStorage.getItem('feedbackMenuExpanded') === 'true';

        document.addEventListener('DOMContentLoaded', function() {
            const isFeedbackPage = window.location.pathname.startsWith('/feedback');
            if (isFeedbackPage || feedbackMenuExpanded) {
                expandFeedbackMenu();
            }
        });

        function toggleFeedbackMenu() {
            const submenu = document.getElementById('feedbackSubmenu');
            const icon = document.getElementById('feedbackMenuIcon');
            if (!submenu || !icon) return;

            if (feedbackMenuExpanded) {
                submenu.classList.add('hidden');
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
                feedbackMenuExpanded = false;
            } else {
                submenu.classList.remove('hidden');
                icon.classList.remove('fa-chevron-down');
                icon.classList.add('fa-chevron-up');
                feedbackMenuExpanded = true;
            }
            localStorage.setItem('feedbackMenuExpanded', feedbackMenuExpanded.toString());
        }

        function expandFeedbackMenu() {
            const submenu = document.getElementById('feedbackSubmenu');
            const icon = document.getElementById('feedbackMenuIcon');
            if (!submenu || !icon) return;

            submenu.classList.remove('hidden');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
            feedbackMenuExpanded = true;
            localStorage.setItem('feedbackMenuExpanded', 'true');
        }

        /* ===== ภูมิภาค / สายงาน SUBMENU ===== */
        let zoneMenuExpanded = localStorage.getItem('zoneMenuExpanded') === 'true';

        /* ===== โรงพยาบาล SUBMENU ===== */
        let hospitalMenuExpanded = localStorage.getItem('hospitalMenuExpanded') === 'true';

        document.addEventListener('DOMContentLoaded', function() {
            const path = window.location.pathname;
            const isHospitalPage = path.startsWith('/hospitals') || path.startsWith('/hospital-types');
            if (isHospitalPage || hospitalMenuExpanded) {
                expandHospitalMenu();
            }
            const isZonePage = path.includes('/parent-zones');
            if (isZonePage || zoneMenuExpanded) {
                expandZoneMenu();
            }
        });

        function toggleHospitalMenu() {
            const submenu = document.getElementById('hospitalSubmenu');
            const icon = document.getElementById('hospitalMenuIcon');
            if (!submenu || !icon) return;

            if (hospitalMenuExpanded) {
                submenu.classList.add('hidden');
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
                hospitalMenuExpanded = false;
            } else {
                submenu.classList.remove('hidden');
                icon.classList.remove('fa-chevron-down');
                icon.classList.add('fa-chevron-up');
                hospitalMenuExpanded = true;
            }
            localStorage.setItem('hospitalMenuExpanded', hospitalMenuExpanded.toString());
        }

        function expandHospitalMenu() {
            const submenu = document.getElementById('hospitalSubmenu');
            const icon = document.getElementById('hospitalMenuIcon');
            if (!submenu || !icon) return;

            submenu.classList.remove('hidden');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
            hospitalMenuExpanded = true;
            localStorage.setItem('hospitalMenuExpanded', 'true');
        }

        function toggleZoneMenu() {
            const submenu = document.getElementById('zoneSubmenu');
            const icon = document.getElementById('zoneMenuIcon');
            if (!submenu || !icon) return;

            if (zoneMenuExpanded) {
                submenu.classList.add('hidden');
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
                zoneMenuExpanded = false;
            } else {
                submenu.classList.remove('hidden');
                icon.classList.remove('fa-chevron-down');
                icon.classList.add('fa-chevron-up');
                zoneMenuExpanded = true;
            }
            localStorage.setItem('zoneMenuExpanded', zoneMenuExpanded.toString());
        }

        function expandZoneMenu() {
            const submenu = document.getElementById('zoneSubmenu');
            const icon = document.getElementById('zoneMenuIcon');
            if (!submenu || !icon) return;

            submenu.classList.remove('hidden');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
            zoneMenuExpanded = true;
            localStorage.setItem('zoneMenuExpanded', 'true');
        }

        /* ===== ผู้ใช้และสิทธิ์ (พนักงาน / บทบาท) SUBMENU ===== */
        let staffAdminMenuExpanded = localStorage.getItem('staffAdminMenuExpanded') === 'true';
        let transactionsMenuExpanded = localStorage.getItem('transactionsMenuExpanded') === 'true';

        document.addEventListener('DOMContentLoaded', function() {
            const path = window.location.pathname;
            const isStaffAdminPage = path.startsWith('/users') || path.startsWith('/roles');
            if (isStaffAdminPage || staffAdminMenuExpanded) {
                expandStaffAdminMenu();
            }
            const isTransactionsPage = path.startsWith('/transactions') || path.startsWith('/transaction-entry-templates');
            if (isTransactionsPage || transactionsMenuExpanded) {
                expandTransactionsMenu();
            }
        });

        function toggleStaffAdminMenu() {
            const submenu = document.getElementById('staffAdminSubmenu');
            const icon = document.getElementById('staffAdminMenuIcon');
            if (!submenu || !icon) return;

            if (staffAdminMenuExpanded) {
                submenu.classList.add('hidden');
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
                staffAdminMenuExpanded = false;
            } else {
                submenu.classList.remove('hidden');
                icon.classList.remove('fa-chevron-down');
                icon.classList.add('fa-chevron-up');
                staffAdminMenuExpanded = true;
            }
            localStorage.setItem('staffAdminMenuExpanded', staffAdminMenuExpanded.toString());
        }

        function expandStaffAdminMenu() {
            const submenu = document.getElementById('staffAdminSubmenu');
            const icon = document.getElementById('staffAdminMenuIcon');
            if (!submenu || !icon) return;

            submenu.classList.remove('hidden');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
            staffAdminMenuExpanded = true;
            localStorage.setItem('staffAdminMenuExpanded', 'true');
        }

        /* ===== บันทึกรายการ SUBMENU ===== */
        function toggleTransactionsMenu() {
            const submenu = document.getElementById('transactionsSubmenu');
            const icon = document.getElementById('transactionsMenuIcon');
            if (!submenu || !icon) return;

            if (transactionsMenuExpanded) {
                submenu.classList.add('hidden');
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
                transactionsMenuExpanded = false;
            } else {
                submenu.classList.remove('hidden');
                icon.classList.remove('fa-chevron-down');
                icon.classList.add('fa-chevron-up');
                transactionsMenuExpanded = true;
            }
            localStorage.setItem('transactionsMenuExpanded', transactionsMenuExpanded.toString());
        }

        function expandTransactionsMenu() {
            const submenu = document.getElementById('transactionsSubmenu');
            const icon = document.getElementById('transactionsMenuIcon');
            if (!submenu || !icon) return;

            submenu.classList.remove('hidden');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
            transactionsMenuExpanded = true;
            localStorage.setItem('transactionsMenuExpanded', 'true');
        }

        /* ===== GLOBAL SEARCH SYSTEM ===== */
        const globalSearchInput = document.getElementById('globalSearchInput');
        const searchResults = document.getElementById('searchResults');
        const searchLoading = document.getElementById('searchLoading');
        const searchContent = document.getElementById('searchContent');
        const searchFooter = document.getElementById('searchFooter');
        const viewAllResults = document.getElementById('viewAllResults');
        
        let searchTimeout;
        let currentQuery = '';
        
        // Search functionality
        async function performGlobalSearch(query) {
            if (query.length < 2) {
                hideSearchResults();
                return;
            }
            
            currentQuery = query;
            showSearchLoading();
            
            try {
                const response = await fetch(`/api/global-search?q=${encodeURIComponent(query)}&limit=10`, {
                    method: 'GET',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                });
                
                if (response.ok) {
                    const data = await response.json();
                    displaySearchResults(data.data, query);
                } else {
                    showSearchError('เกิดข้อผิดพลาดในการค้นหา');
                }
            } catch (error) {
                console.error('Search error:', error);
                showSearchError('ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้');
            }
        }
        
        // Display search results
        function displaySearchResults(results, query) {
            searchLoading.classList.add('hidden');
            
            if (results.length === 0) {
                searchContent.innerHTML = `
                    <div class="p-4 text-center text-gray-500">
                        <div class="w-12 h-12 rounded-full bg-gray-100 flex items-center justify-center mx-auto mb-2">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                        <p class="text-gray-600 font-medium">ไม่พบผลการค้นหา</p>
                        <p class="text-sm text-gray-400 mt-1">ลองใช้คำค้นหาอื่น</p>
                    </div>
                `;
                searchFooter.classList.add('hidden');
            } else {
                searchContent.innerHTML = results.map(result => `
                    <div class="search-result-item px-4 py-3 cursor-pointer border-b border-gray-100 last:border-b-0" onclick="navigateToResult('${result.url}')">
                        <div class="flex items-start space-x-3">
                            <div class="flex-shrink-0 mt-1">
                                <div class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center">
                                    <i class="${result.icon} ${result.icon_color} text-sm"></i>
                                </div>
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-medium text-gray-900">${result.title}</p>
                                <p class="text-sm text-gray-600 mt-1">${result.subtitle}</p>
                                <div class="flex items-center mt-1">
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                        ${getTypeLabel(result.type)}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                `).join('');
                
                // Show footer with view all results
                searchFooter.classList.remove('hidden');
                viewAllResults.href = `/search?q=${encodeURIComponent(query)}`;
            }
            
            searchResults.classList.remove('hidden');
        }
        
        // Show search loading
        function showSearchLoading() {
            searchLoading.classList.remove('hidden');
            searchContent.innerHTML = '';
            searchFooter.classList.add('hidden');
            searchResults.classList.remove('hidden');
        }
        
        // Show search error
        function showSearchError(message) {
            searchLoading.classList.add('hidden');
            searchContent.innerHTML = `
                <div class="p-4 text-center text-red-500">
                    <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center mx-auto mb-2">
                        <i class="fas fa-exclamation-triangle text-red-600"></i>
                    </div>
                    <p class="text-red-600 font-medium">${message}</p>
                </div>
            `;
            searchFooter.classList.add('hidden');
            searchResults.classList.remove('hidden');
        }
        
        // Hide search results
        function hideSearchResults() {
            searchResults.classList.add('hidden');
            currentQuery = '';
        }
        
        // Navigate to search result
        function navigateToResult(url) {
            window.location.href = url;
        }
        
        // Get type label in Thai
        function getTypeLabel(type) {
            const labels = {
                'user': 'พนักงาน',
                'hospital': 'โรงพยาบาล',
                'factory': 'โรงกำจัดมูลฝอย',
                'supplier': 'ตัวแทนจำหน่าย',
                'vehicle': 'รถเก็บขน',
                'transaction': 'รายการ',
                'waste_type': 'ประเภทมูลฝอย'
            };
            return labels[type] || type;
        }
        
        // Event listeners
        globalSearchInput.addEventListener('input', function(e) {
            const query = e.target.value.trim();
            
            // Clear previous timeout
            if (searchTimeout) {
                clearTimeout(searchTimeout);
            }
            
            // Debounce search - wait 300ms after user stops typing
            searchTimeout = setTimeout(() => {
                performGlobalSearch(query);
            }, 300);
        });
        
        // Hide search results when clicking outside
        document.addEventListener('click', function(e) {
            if (!globalSearchInput.contains(e.target) && !searchResults.contains(e.target)) {
                hideSearchResults();
            }
        });
        
        // Handle keyboard navigation
        globalSearchInput.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                hideSearchResults();
                globalSearchInput.blur();
            }
        });
        
        // Focus search input with Ctrl+K
        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                globalSearchInput.focus();
            }
        });

        /* ===== PAGE INITIALIZATION ===== */
        document.addEventListener('DOMContentLoaded', function() {
            // Sidebar styles are handled by CSS, no need for JavaScript initialization
        });
    </script>

    <script>
    /**
     * ลบรายการจากตารางแล้วกลับหน้าเดิม (คง page / filter) — ใช้ร่วมกับ RedirectsToListIndex ฝั่ง server
     */
    window.submitListDelete = function (options) {
        const opts = Object.assign({
            url: '',
            method: 'POST',
            useMethodSpoof: true,
            confirmTitle: 'ยืนยันการลบ',
            confirmText: 'คุณแน่ใจหรือไม่ที่จะลบรายการนี้?',
            successTitle: 'สำเร็จ!',
        }, options || {});

        if (!opts.url) return;

        const run = () => {
            const body = new FormData();
            if (opts.useMethodSpoof) {
                body.append('_method', 'DELETE');
            }
            body.append('return_to', window.location.href);
            new URLSearchParams(window.location.search).forEach((value, key) => {
                if (key !== 'return_to') body.append(key, value);
            });

            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

            fetch(opts.url, {
                method: opts.method,
                headers: {
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body,
                credentials: 'same-origin',
            })
            .then(async (response) => {
                const data = await response.json().catch(() => ({}));
                if (!response.ok || data.success === false) {
                    throw new Error(data.message || 'ไม่สามารถลบได้');
                }
                return data;
            })
            .then((data) => {
                const go = () => window.location.assign(data.redirect || window.location.href);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: opts.successTitle,
                        text: data.message || 'ลบเรียบร้อยแล้ว',
                        icon: 'success',
                        confirmButtonText: 'ตกลง',
                    }).then(go);
                } else {
                    go();
                }
            })
            .catch((error) => {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ title: 'เกิดข้อผิดพลาด!', text: error.message || 'ไม่สามารถลบได้', icon: 'error' });
                } else {
                    alert(error.message || 'ไม่สามารถลบได้');
                }
            });
        };

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: opts.confirmTitle,
                text: opts.confirmText,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'ลบ',
                cancelButtonText: 'ยกเลิก',
            }).then((result) => { if (result.isConfirmed) run(); });
        } else if (confirm(opts.confirmText)) {
            run();
        }
    };
    </script>

    @include('partials.flash-swal')
    @stack('scripts')
</body>
</html>
