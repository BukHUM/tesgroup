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
    <link href="https://fonts.googleapis.com/css2?family=Google+Sans:wght@400;500;600;700&family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <!-- QRCode via QR Server API -->
    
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
<body class="font-prompt tes-app">
    <!-- Sidebar (full height, logo at top — desktop shell) -->
    <aside id="sidebar" class="tes-sidebar sidebar-transition fixed left-0 top-0 z-30">
        <div class="h-full flex flex-col min-h-0">
            <div class="tes-sidebar__brand">
                @include('layouts.partials.sidebar-brand')
            </div>

            @include('layouts.partials.sidebar-nav')

            @if(! empty($showDeployInfo))
                @include('layouts.partials.deploy-sidebar-footer', ['deployInfo' => $deployInfo ?? []])
            @endif
        </div>
    </aside>

    <div id="sidebarBackdrop" class="hidden fixed inset-0 bg-black/40 z-40 md:hidden" aria-hidden="true"></div>

    <!-- Header (content area only on desktop) -->
    <header class="tes-header">
        <div class="tes-header__inner">
            <div class="tes-header__brand">
                <button id="sidebarToggle" type="button" class="tes-header-btn md:hidden" aria-label="เปิด/ปิดเมนู">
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
                        aria-expanded="false"
                        aria-controls="mobileSearchModal">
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
                <div class="relative">
                    <button id="notificationToggle" type="button" class="tes-header-btn relative group">
                        <span class="tes-notification-wrap" aria-hidden="true">
                            <i class="fas fa-bell text-lg text-yellow-600 group-hover:text-yellow-700 transition-colors"></i>
                            <span id="notificationBadge" class="tes-notification-badge bg-red-500 text-white flex items-center justify-center hidden">0</span>
                        </span>
                    </button>
                    
                    <!-- Notification Dropdown -->
                    <div id="notificationDropdown" class="tes-notification-dropdown hidden bg-white rounded-lg shadow-lg border border-gray-200 z-50 overflow-hidden">
                        <div class="p-4 bg-primary-50 border-b border-gray-200">
                            <div class="flex items-center justify-between gap-2 min-w-0">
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
         class="fixed inset-0 z-[60] hidden overflow-y-auto md:hidden"
         aria-hidden="true"
         role="dialog"
         aria-modal="true"
         aria-labelledby="mobileSearchModalTitle">
        <div id="mobileSearchBackdrop" class="fixed inset-0 bg-gray-900/50 backdrop-blur-[2px]"></div>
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
                <button type="button" id="mobileSearchClose" class="tes-header-btn flex-shrink-0" aria-label="ปิด">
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

        if (userMenuToggle && userMenu) {
            userMenuToggle.addEventListener('click', () => {
                userMenu.classList.toggle('hidden');
            });

            document.addEventListener('click', (e) => {
                if (!userMenuToggle.contains(e.target) && !userMenu.contains(e.target)) {
                    userMenu.classList.add('hidden');
                }
            });
        }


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
                        case 'mobile_device_registration_request':
                            iconClass = 'fas fa-mobile-screen-button';
                            iconColor = 'text-cyan-600';
                            break;
                        default:
                            iconClass = 'fas fa-bell';
                            iconColor = 'text-blue-500';
                    }
                    
                    return `
                        <div class="p-4 border-b border-blue-200 hover:bg-blue-50 cursor-pointer overflow-hidden ${!notification.is_read ? 'bg-blue-50' : ''}" 
                             onclick="markAsRead(${notification.id})">
                            <div class="flex items-start gap-3 min-w-0">
                                <div class="flex-shrink-0">
                                    <div class="w-8 h-8 rounded-full bg-white flex items-center justify-center shadow-sm">
                                        <i class="${iconClass} ${iconColor} text-sm"></i>
                                    </div>
                                </div>
                                <div class="flex-1 min-w-0 overflow-hidden">
                                    <p class="text-sm font-medium text-gray-900 break-words">${notification.title}</p>
                                    <p class="text-sm text-gray-600 mt-1 break-words line-clamp-3">${notification.message}</p>
                                    <p class="text-xs text-gray-400 mt-1">${formatTime(notification.created_at)}</p>
                                </div>
                                <div class="flex flex-shrink-0 items-center gap-1.5">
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
            const isQRCodePage = window.location.pathname.includes('/vehicles') || 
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
            if (!submenu || !icon) return;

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
            if (!submenu || !icon) return;

            submenu.classList.remove('hidden');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
            qrCodeMenuExpanded = true;
            localStorage.setItem('qrCodeMenuExpanded', 'true');
        }

        /* ===== SETTINGS SUBMENU ===== */
        let settingsMenuExpanded = localStorage.getItem('settingsMenuExpanded') === 'true';

        function isSettingsNavPath(path) {
            if (path.startsWith('/settings/notifications')) {
                return true;
            }
            if (path === '/settings' || path === '/settings/backup' || path.startsWith('/settings/backup/')) {
                return true;
            }

            return false;
        }

        document.addEventListener('DOMContentLoaded', function() {
            const path = window.location.pathname;
            if (isSettingsNavPath(path) || settingsMenuExpanded) {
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

        /* ===== SYSTEM TOOLS SUBMENU ===== */
        let systemToolsMenuExpanded = localStorage.getItem('systemToolsMenuExpanded') === 'true';

        function isSystemToolsNavPath(path) {
            return path.startsWith('/system-health')
                || path.startsWith('/settings/scripts')
                || path.startsWith('/settings/audit-log')
                || path === '/settings/maintenance'
                || path.startsWith('/settings/maintenance/');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const path = window.location.pathname;
            if (isSystemToolsNavPath(path) || systemToolsMenuExpanded) {
                expandSystemToolsMenu();
            }
        });

        function toggleSystemToolsMenu() {
            const submenu = document.getElementById('systemToolsSubmenu');
            const icon = document.getElementById('systemToolsMenuIcon');
            if (!submenu || !icon) return;

            if (systemToolsMenuExpanded) {
                submenu.classList.add('hidden');
                icon.classList.remove('fa-chevron-up');
                icon.classList.add('fa-chevron-down');
                systemToolsMenuExpanded = false;
            } else {
                submenu.classList.remove('hidden');
                icon.classList.remove('fa-chevron-down');
                icon.classList.add('fa-chevron-up');
                systemToolsMenuExpanded = true;
            }
            localStorage.setItem('systemToolsMenuExpanded', systemToolsMenuExpanded.toString());
        }

        function expandSystemToolsMenu() {
            const submenu = document.getElementById('systemToolsSubmenu');
            const icon = document.getElementById('systemToolsMenuIcon');
            if (!submenu || !icon) return;

            submenu.classList.remove('hidden');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
            systemToolsMenuExpanded = true;
            localStorage.setItem('systemToolsMenuExpanded', 'true');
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
            const isTransactionsPage = path.startsWith('/transactions');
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

        /* ===== รายการเก็บขน SUBMENU ===== */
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
        const mobileSearchModal = document.getElementById('mobileSearchModal');
        const mobileSearchToggle = document.getElementById('mobileSearchToggle');
        const mobileSearchClose = document.getElementById('mobileSearchClose');
        const mobileSearchBackdrop = document.getElementById('mobileSearchBackdrop');
        const mobileSearchMq = window.matchMedia('(max-width: 767px)');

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

        function navigateToResult(url) {
            window.location.href = url;
        }

        function bindGlobalSearch({ input, results, loading, content, footer, viewAll }) {
            let searchTimeout;

            async function performGlobalSearch(query) {
                if (query.length < 2) {
                    hideSearchResults();
                    return;
                }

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

            function displaySearchResults(searchData, query) {
                loading.classList.add('hidden');

                if (searchData.length === 0) {
                    content.innerHTML = `
                        <div class="p-4 text-center text-gray-500">
                            <div class="w-12 h-12 rounded-full bg-gray-100 flex items-center justify-center mx-auto mb-2">
                                <i class="fas fa-search text-gray-400"></i>
                            </div>
                            <p class="text-gray-600 font-medium">ไม่พบผลการค้นหา</p>
                            <p class="text-sm text-gray-400 mt-1">ลองใช้คำค้นหาอื่น</p>
                        </div>
                    `;
                    footer.classList.add('hidden');
                } else {
                    content.innerHTML = searchData.map(result => `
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

                    footer.classList.remove('hidden');
                    viewAll.href = `/search?q=${encodeURIComponent(query)}`;
                }

                results.classList.remove('hidden');
            }

            function showSearchLoading() {
                loading.classList.remove('hidden');
                content.innerHTML = '';
                footer.classList.add('hidden');
                results.classList.remove('hidden');
            }

            function showSearchError(message) {
                loading.classList.add('hidden');
                content.innerHTML = `
                    <div class="p-4 text-center text-red-500">
                        <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center mx-auto mb-2">
                            <i class="fas fa-exclamation-triangle text-red-600"></i>
                        </div>
                        <p class="text-red-600 font-medium">${message}</p>
                    </div>
                `;
                footer.classList.add('hidden');
                results.classList.remove('hidden');
            }

            function hideSearchResults() {
                results.classList.add('hidden');
            }

            input.addEventListener('input', function(e) {
                const query = e.target.value.trim();

                if (searchTimeout) {
                    clearTimeout(searchTimeout);
                }

                searchTimeout = setTimeout(() => {
                    performGlobalSearch(query);
                }, 300);
            });

            input.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    hideSearchResults();
                    if (mobileSearchMq.matches) {
                        closeMobileSearchModal();
                    } else {
                        input.blur();
                    }
                }
            });

            return { hideSearchResults, performGlobalSearch };
        }

        const desktopSearch = bindGlobalSearch({
            input: document.getElementById('globalSearchInput'),
            results: document.getElementById('searchResults'),
            loading: document.getElementById('searchLoading'),
            content: document.getElementById('searchContent'),
            footer: document.getElementById('searchFooter'),
            viewAll: document.getElementById('viewAllResults'),
        });

        const mobileSearch = bindGlobalSearch({
            input: document.getElementById('globalSearchInputMobile'),
            results: document.getElementById('searchResultsMobile'),
            loading: document.getElementById('searchLoadingMobile'),
            content: document.getElementById('searchContentMobile'),
            footer: document.getElementById('searchFooterMobile'),
            viewAll: document.getElementById('viewAllResultsMobile'),
        });

        function openMobileSearchModal() {
            if (!mobileSearchModal) return;
            mobileSearchModal.classList.remove('hidden');
            mobileSearchModal.setAttribute('aria-hidden', 'false');
            mobileSearchToggle?.setAttribute('aria-expanded', 'true');
            document.body.classList.add('overflow-hidden');
            requestAnimationFrame(() => {
                document.getElementById('globalSearchInputMobile')?.focus();
            });
        }

        function closeMobileSearchModal() {
            if (!mobileSearchModal) return;
            mobileSearchModal.classList.add('hidden');
            mobileSearchModal.setAttribute('aria-hidden', 'true');
            mobileSearchToggle?.setAttribute('aria-expanded', 'false');
            document.body.classList.remove('overflow-hidden');
            mobileSearch.hideSearchResults();
        }

        mobileSearchToggle?.addEventListener('click', openMobileSearchModal);
        mobileSearchClose?.addEventListener('click', closeMobileSearchModal);
        mobileSearchBackdrop?.addEventListener('click', closeMobileSearchModal);

        document.addEventListener('click', function(e) {
            const globalSearchInput = document.getElementById('globalSearchInput');
            const searchResults = document.getElementById('searchResults');
            if (globalSearchInput && searchResults
                && !globalSearchInput.contains(e.target)
                && !searchResults.contains(e.target)) {
                desktopSearch.hideSearchResults();
            }
        });

        document.addEventListener('keydown', function(e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                if (mobileSearchMq.matches) {
                    openMobileSearchModal();
                } else {
                    document.getElementById('globalSearchInput')?.focus();
                }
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

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @include('partials.flash-swal')
    @stack('scripts')
</body>
</html>
