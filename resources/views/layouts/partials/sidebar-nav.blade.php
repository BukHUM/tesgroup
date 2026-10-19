@php
    $navUser = Auth::user();
    $canStaffAdminMenu = $navUser->hasWebPermission('users') || $navUser->canManageRoles();
    $isUserAdminSection = request()->routeIs('users.*') || request()->routeIs('roles.*');
    $isTransactionsSection = request()->routeIs('transactions.*', 'collection-satisfaction.*', 'factory-visits.*', 'collection-cancel-requests.*');
    $isHospitalsSection = request()->routeIs('hospitals.*', 'hospital-types.*', 'hospitals.billing-rules*');
    $isParentZonesSection = request()->routeIs('parent-zones.regions.*')
        || request()->routeIs('parent-zones.routes.*')
        || request()->routeIs('parent-zones.provinces.*')
        || request()->routeIs('parent-zones.show')
        || request()->routeIs('parent-zones.edit');
    $isQrSection = request()->routeIs('vehicles.*', 'tanks.*', 'tank-change-requests.*', 'printers.*', 'scales.*', 'inverters.*');
    // ตั้งค่าระบบ = นโยบายและช่องทาง | เครื่องมือระบบ = ติดตาม บันทึก และดูแลรายวัน
    $isSettingsSection = request()->routeIs(
        'settings.notifications*',
        'settings.backup',
        'settings.backup.*',
        'settings.index',
        'settings.mobile*',
        'settings.display',
        'settings.security*',
        'settings.clear-cache',
        'settings.clear-data',
        'settings.export-data'
    );
    $isSystemToolsSection = request()->routeIs(
        'settings.audit-log',
        'settings.audit-log.*',
        'settings.maintenance',
        'settings.maintenance.*',
        'settings.mobile*',
        'settings.scripts*',
        'system-health.*'
    );
    $isFeedbackSection = request()->routeIs('feedback.*');
    $showSystemToolsMenu = $navUser->hasAnyWebPermission([
        'system_health', 'audit_log', 'maintenance', 'scripts', 'settings', 'mobile_settings',
    ]);

    $showWorkSection = $navUser->hasWebPermission('dashboard') || $navUser->hasWebPermission('transactions');
    $showOrgSection = $canStaffAdminMenu
        || $navUser->hasWebPermission('suppliers')
        || $navUser->hasWebPermission('hospitals')
        || $navUser->hasWebPermission('factories')
        || $navUser->hasWebPermission('waste_types')
        || $navUser->hasWebPermission('parent_zones');
    $canQrMenu = $navUser->hasWebPermission('cars') || $navUser->hasWebPermission('tanks')
        || $navUser->hasWebPermission('printers') || $navUser->hasWebPermission('scales')
        || $navUser->hasWebPermission('inverters');
    $showReportsSection = $navUser->hasWebPermission('reports');
    $showSystemSection = $navUser->hasWebPermission('settings')
        || $navUser->hasWebPermission('mobile_settings')
        || $navUser->hasWebPermission('system_health')
        || $navUser->hasWebPermission('maintenance')
        || $navUser->hasWebPermission('feedback')
        || $navUser->canManageFeedbackTickets();
    $showSettingsMenu = $navUser->hasAnyWebPermission(['settings', 'mobile_settings']);

    $pendingDeviceRegistrationCount = 0;
    if ($navUser->hasWebPermission('users')) {
        $pendingDeviceRegistrationCount = app(\App\Services\Mobile\MobileDeviceRegistrationRequestService::class)->pendingCount();
    }
@endphp

<nav class="tes-sidebar__nav" aria-label="เมนูหลัก">
    <div class="tes-sidebar__nav-inner">
        @if($showWorkSection)
        <p class="tes-nav-section-label">งานหลัก</p>
        @endif

        @if($navUser->hasWebPermission('dashboard'))
        <a href="{{ route('dashboard') }}"
           class="tes-nav-link {{ request()->routeIs('dashboard') ? 'tes-nav-link--active' : '' }}"
           data-tooltip="แดชบอร์ด">
            <i class="fas fa-tachometer-alt {{ request()->routeIs('dashboard') ? '' : 'text-blue-500' }}"></i>
            <span class="sidebar-text">แดชบอร์ด</span>
        </a>
        @endif

        @if($navUser->hasWebPermission('transactions'))
        <div class="space-y-1">
            <button type="button"
                    onclick="toggleTransactionsMenu()"
                    class="tes-nav-link sidebar-nav-parent {{ $isTransactionsSection ? 'tes-nav-link--section' : '' }}"
                    data-tooltip="รายการเก็บขน">
                <i class="fas fa-clipboard-list flex-shrink-0 {{ $isTransactionsSection ? 'text-purple-700' : 'text-purple-500' }}"></i>
                <span class="sidebar-text min-w-0 flex-1 text-left">รายการเก็บขน</span>
                <i id="transactionsMenuIcon"
                   class="fas {{ $isTransactionsSection ? 'fa-chevron-up' : 'fa-chevron-down' }} tes-nav-chevron"></i>
            </button>
            <div id="transactionsSubmenu" class="tes-nav-submenu {{ $isTransactionsSection ? '' : 'hidden' }}">
                <a href="{{ route('transactions.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('transactions.index', 'transactions.show', 'transactions.edit') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="รายการทั้งหมด">
                    <i class="fas fa-list {{ request()->routeIs('transactions.index', 'transactions.show', 'transactions.edit') ? '' : 'text-gray-500' }}"></i>
                    <span class="sidebar-text">รายการทั้งหมด</span>
                </a>
                <a href="{{ route('collection-satisfaction.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('collection-satisfaction.*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="ความพึงพอใจการเก็บขน">
                    <i class="fas fa-star {{ request()->routeIs('collection-satisfaction.*') ? '' : 'text-amber-500' }}"></i>
                    <span class="sidebar-text">ความพึงพอใจ</span>
                </a>
                <a href="{{ route('factory-visits.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('factory-visits.*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="รายการที่โรงกำจัด">
                    <i class="fas fa-weight {{ request()->routeIs('factory-visits.*') ? '' : 'text-indigo-500' }}"></i>
                    <span class="sidebar-text">รายการที่โรงกำจัด</span>
                </a>
                <a href="{{ route('collection-cancel-requests.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('collection-cancel-requests.*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="ขอยกเลิกเก็บขน">
                    <i class="fas fa-ban {{ request()->routeIs('collection-cancel-requests.*') ? '' : 'text-rose-500' }}"></i>
                    <span class="sidebar-text">ขอยกเลิกเก็บขน</span>
                </a>
            </div>
        </div>
        @endif

        @if($showOrgSection)
        <p class="tes-nav-section-label">ข้อมูลองค์กร</p>
        @endif

        @if($canStaffAdminMenu)
        <div class="space-y-1">
            <button type="button"
                    onclick="toggleStaffAdminMenu()"
                    class="tes-nav-link sidebar-nav-parent {{ $isUserAdminSection ? 'tes-nav-link--section' : '' }}"
                    data-tooltip="ผู้ใช้และสิทธิ์">
                <i class="fas fa-users-cog flex-shrink-0 {{ $isUserAdminSection ? 'text-teal-600' : 'text-teal-500' }}"></i>
                <span class="sidebar-text min-w-0 flex-1 text-left">ผู้ใช้และสิทธิ์</span>
                <i id="staffAdminMenuIcon"
                   class="fas {{ $isUserAdminSection ? 'fa-chevron-up' : 'fa-chevron-down' }} tes-nav-chevron"></i>
            </button>
            <div id="staffAdminSubmenu" class="tes-nav-submenu {{ $isUserAdminSection ? '' : 'hidden' }}">
                @if($navUser->hasWebPermission('users'))
                <a href="{{ route('users.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('users.index') || request()->routeIs('users.create') || request()->routeIs('users.edit') || request()->routeIs('users.show') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="พนักงาน">
                    <i class="fas fa-users {{ request()->routeIs('users.index') || request()->routeIs('users.create') || request()->routeIs('users.edit') || request()->routeIs('users.show') ? '' : 'text-emerald-500' }}"></i>
                    <span class="sidebar-text">พนักงาน</span>
                </a>
                <a href="{{ route('users.device-registration-requests') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('users.device-registration-requests') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="คำขอลงทะเบียนเครื่อง">
                    <i class="fas fa-mobile-screen-button {{ request()->routeIs('users.device-registration-requests') ? '' : 'text-cyan-600' }}"></i>
                    <span class="sidebar-text flex items-center gap-2">
                        <span>คำขอลงทะเบียนเครื่อง</span>
                        @if($pendingDeviceRegistrationCount > 0)
                            <span class="inline-flex min-w-[1.1rem] items-center justify-center rounded-full bg-red-500 px-1.5 text-[10px] font-bold leading-4 text-white">
                                {{ $pendingDeviceRegistrationCount }}
                            </span>
                        @endif
                    </span>
                </a>
                <a href="{{ route('users.mobile-devices') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('users.mobile-devices') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="สรุปโทรศัพท์มือถือ">
                    <i class="fas fa-mobile-alt {{ request()->routeIs('users.mobile-devices') ? '' : 'text-sky-600' }}"></i>
                    <span class="sidebar-text">สรุปโทรศัพท์มือถือ</span>
                </a>
                @endif
                @if($navUser->canManageRoles())
                <a href="{{ route('roles.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('roles.*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="บทบาท">
                    <i class="fas fa-user-shield {{ request()->routeIs('roles.*') ? '' : 'text-slate-500' }}"></i>
                    <span class="sidebar-text">บทบาท (Role)</span>
                </a>
                @endif
            </div>
        </div>
        @endif

        @if($navUser->hasWebPermission('suppliers'))
        <a href="{{ route('suppliers.index') }}"
           class="tes-nav-link {{ request()->routeIs('suppliers.*') ? 'tes-nav-link--active' : '' }}"
           data-tooltip="ตัวแทนจำหน่าย">
            <i class="fas fa-handshake {{ request()->routeIs('suppliers.*') ? '' : 'text-green-500' }}"></i>
            <span class="sidebar-text">ตัวแทนจำหน่าย</span>
        </a>
        @endif

        @if($navUser->hasWebPermission('hospitals'))
        <div class="space-y-1">
            <button type="button"
                    onclick="toggleHospitalMenu()"
                    class="tes-nav-link sidebar-nav-parent {{ $isHospitalsSection ? 'tes-nav-link--section' : '' }}"
                    data-tooltip="โรงพยาบาล">
                <i class="fas fa-hospital flex-shrink-0 {{ $isHospitalsSection ? 'text-pink-600' : 'text-pink-500' }}"></i>
                <span class="sidebar-text min-w-0 flex-1 text-left">โรงพยาบาล</span>
                <i id="hospitalMenuIcon"
                   class="fas {{ $isHospitalsSection ? 'fa-chevron-up' : 'fa-chevron-down' }} tes-nav-chevron"></i>
            </button>
            <div id="hospitalSubmenu" class="tes-nav-submenu {{ $isHospitalsSection ? '' : 'hidden' }}">
                <a href="{{ route('hospitals.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('hospitals.*') && !request()->routeIs('hospital-types.*', 'hospitals.billing-rules*', 'hospitals.line-ids') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="รายการโรงพยาบาล">
                    <i class="fas fa-list {{ request()->routeIs('hospitals.*') && !request()->routeIs('hospital-types.*', 'hospitals.billing-rules*', 'hospitals.line-ids') ? '' : 'text-pink-500' }}"></i>
                    <span class="sidebar-text">รายการโรงพยาบาล</span>
                </a>
                <a href="{{ route('hospitals.line-ids') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('hospitals.line-ids') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="สรุปไลน์ไอดีลูกค้า">
                    <i class="fab fa-line {{ request()->routeIs('hospitals.line-ids') ? '' : 'text-green-500' }}"></i>
                    <span class="sidebar-text">สรุปไลน์ไอดีลูกค้า</span>
                </a>
                <a href="{{ route('hospital-types.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('hospital-types.*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="ประเภทโรงพยาบาล">
                    <i class="fas fa-tags {{ request()->routeIs('hospital-types.*') ? '' : 'text-pink-400' }}"></i>
                    <span class="sidebar-text">ประเภทโรงพยาบาล</span>
                </a>
                <a href="{{ route('hospitals.billing-rules.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('hospitals.billing-rules*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="อัตราและเงื่อนไขหักเงิน">
                    <i class="fas fa-coins {{ request()->routeIs('hospitals.billing-rules*') ? '' : 'text-teal-500' }}"></i>
                    <span class="sidebar-text">กฎคิดเงิน</span>
                </a>
                <a href="{{ route('portal.login') }}"
                   target="_blank"
                   rel="noopener noreferrer"
                   class="tes-nav-link tes-nav-link--child"
                   data-tooltip="พอร์ทัลลูกค้า (เปิดแท็บใหม่)">
                    <i class="fas fa-door-open text-indigo-500"></i>
                    <span class="sidebar-text">พอร์ทัลลูกค้า</span>
                    <i class="fas fa-external-link-alt text-[10px] text-gray-400 ml-auto flex-shrink-0" aria-hidden="true"></i>
                </a>
            </div>
        </div>
        @endif

        @if($navUser->hasWebPermission('factories'))
        <a href="{{ route('factories.index') }}"
           class="tes-nav-link {{ request()->routeIs('factories.*') ? 'tes-nav-link--active' : '' }}"
           data-tooltip="โรงกำจัดมูลฝอย">
            <i class="fas fa-industry {{ request()->routeIs('factories.*') ? '' : 'text-orange-500' }}"></i>
            <span class="sidebar-text">โรงกำจัดมูลฝอย</span>
        </a>
        @endif

        @if($navUser->hasWebPermission('waste_types'))
        <a href="{{ route('waste-types.index') }}"
           class="tes-nav-link {{ request()->routeIs('waste-types.*') ? 'tes-nav-link--active' : '' }}"
           data-tooltip="ประเภทมูลฝอย">
            <i class="fas fa-trash {{ request()->routeIs('waste-types.*') ? '' : 'text-red-500' }}"></i>
            <span class="sidebar-text">ประเภทมูลฝอย</span>
        </a>
        @endif

        @if($navUser->hasWebPermission('parent_zones'))
        <div class="space-y-1">
            <button type="button"
                    onclick="toggleZoneMenu()"
                    class="tes-nav-link sidebar-nav-parent {{ $isParentZonesSection ? 'tes-nav-link--section' : '' }}"
                    data-tooltip="ภูมิภาคและสายงาน">
                <i class="fas fa-map-marked-alt flex-shrink-0 {{ $isParentZonesSection ? 'text-indigo-600' : 'text-indigo-500' }}"></i>
                <span class="sidebar-text min-w-0 flex-1 text-left">ภูมิภาคและสายงาน</span>
                <i id="zoneMenuIcon"
                   class="fas {{ $isParentZonesSection ? 'fa-chevron-up' : 'fa-chevron-down' }} tes-nav-chevron"></i>
            </button>
            <div id="zoneSubmenu" class="tes-nav-submenu {{ $isParentZonesSection ? '' : 'hidden' }}">
                <a href="{{ route('parent-zones.provinces.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('parent-zones.provinces.*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="จังหวัดและภูมิภาค">
                    <i class="fas fa-map {{ request()->routeIs('parent-zones.provinces.*') ? '' : 'text-teal-500' }}"></i>
                    <span class="sidebar-text">จังหวัด</span>
                </a>
                <a href="{{ route('parent-zones.regions.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('parent-zones.regions.*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="ภูมิภาค">
                    <i class="fas fa-globe {{ request()->routeIs('parent-zones.regions.*') ? '' : 'text-indigo-500' }}"></i>
                    <span class="sidebar-text">ภูมิภาค</span>
                </a>
                <a href="{{ route('parent-zones.routes.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('parent-zones.routes.*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="สาย">
                    <i class="fas fa-route {{ request()->routeIs('parent-zones.routes.*') ? '' : 'text-blue-500' }}"></i>
                    <span class="sidebar-text">สาย</span>
                </a>
            </div>
        </div>
        @endif

        @if($canQrMenu)
        <p class="tes-nav-section-label">อุปกรณ์ &amp; QR</p>
        <div class="space-y-1">
            <button type="button"
                    onclick="toggleQRCodeMenu()"
                    class="tes-nav-link sidebar-nav-parent {{ $isQrSection ? 'tes-nav-link--section' : '' }}"
                    data-tooltip="QR Code">
                <i class="fas fa-qrcode flex-shrink-0 text-indigo-600"></i>
                <span class="sidebar-text min-w-0 flex-1 text-left">QR Code</span>
                <i id="qrCodeMenuIcon"
                   class="fas {{ $isQrSection ? 'fa-chevron-up' : 'fa-chevron-down' }} tes-nav-chevron"></i>
            </button>
            <div id="qrCodeSubmenu" class="tes-nav-submenu {{ $isQrSection ? '' : 'hidden' }}">
                @if($navUser->hasWebPermission('cars'))
                <a href="{{ route('vehicles.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('vehicles.*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="ข้อมูลรถเก็บขน">
                    <i class="fas fa-truck {{ request()->routeIs('vehicles.*') ? '' : 'text-blue-500' }}"></i>
                    <span class="sidebar-text">ข้อมูลรถเก็บขน</span>
                </a>
                @endif
                @if($navUser->hasWebPermission('tanks'))
                <a href="{{ route('tanks.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('tanks.*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="ข้อมูลถังขยะ">
                    <i class="fas fa-drum {{ request()->routeIs('tanks.*') ? '' : 'text-orange-500' }}"></i>
                    <span class="sidebar-text">ข้อมูลถังขยะ</span>
                </a>
                <a href="{{ route('tank-change-requests.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('tank-change-requests.*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="คำขอเปลี่ยนข้อมูลถัง">
                    <i class="fas fa-pen-to-square {{ request()->routeIs('tank-change-requests.*') ? '' : 'text-teal-600' }}"></i>
                    <span class="sidebar-text flex items-center gap-2">
                        <span>คำขอเปลี่ยนถัง</span>
                        @php $pendingTankChangeCount = app(\App\Services\TankChangeRequestService::class)->pendingCount(); @endphp
                        @if($pendingTankChangeCount > 0)
                            <span class="inline-flex min-w-[1.1rem] items-center justify-center rounded-full bg-red-500 px-1.5 text-[10px] font-bold leading-4 text-white">
                                {{ $pendingTankChangeCount }}
                            </span>
                        @endif
                    </span>
                </a>
                @endif
                @if($navUser->hasWebPermission('printers'))
                <a href="{{ route('printers.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('printers.*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="ข้อมูลปริ๊นเตอร์">
                    <i class="fas fa-print {{ request()->routeIs('printers.*') ? '' : 'text-purple-500' }}"></i>
                    <span class="sidebar-text">ข้อมูลปริ๊นเตอร์</span>
                </a>
                @endif
                @if($navUser->hasWebPermission('scales'))
                <a href="{{ route('scales.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('scales.*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="ข้อมูลเครื่องชั่งน้ำหนัก">
                    <i class="fas fa-weight {{ request()->routeIs('scales.*') ? '' : 'text-red-500' }}"></i>
                    <span class="sidebar-text">ข้อมูลเครื่องชั่งน้ำหนัก</span>
                </a>
                @endif
                @if($navUser->hasWebPermission('inverters'))
                <a href="{{ route('inverters.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('inverters.*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="ข้อมูลเครื่องแปลงไฟ">
                    <i class="fas fa-bolt {{ request()->routeIs('inverters.*') ? '' : 'text-yellow-500' }}"></i>
                    <span class="sidebar-text">ข้อมูลเครื่องแปลงไฟ</span>
                </a>
                @endif
            </div>
        </div>
        @endif

        @if($showReportsSection)
        <p class="tes-nav-section-label">รายงาน</p>
        @endif

        @if($navUser->hasWebPermission('reports'))
        <a href="{{ route('reports.index') }}"
           class="tes-nav-link {{ request()->routeIs('reports.*') ? 'tes-nav-link--active' : '' }}"
           data-tooltip="รายงาน">
            <i class="fas fa-chart-bar {{ request()->routeIs('reports.*') ? '' : 'text-emerald-500' }}"></i>
            <span class="sidebar-text">รายงาน</span>
        </a>
        @endif

        @if($showSystemSection)
        <div class="tes-nav-divider" role="presentation"></div>
        <p class="tes-nav-section-label">ระบบ</p>
        @endif

        @if($showSettingsMenu)
        <div class="space-y-1">
            <button type="button"
                    onclick="toggleSettingsMenu()"
                    class="tes-nav-link sidebar-nav-parent {{ $isSettingsSection ? 'tes-nav-link--section' : '' }}"
                    data-tooltip="ความปลอดภัย การแจ้งเตือน สำรองข้อมูล และแอปมือถือ">
                <i class="fas fa-cog flex-shrink-0 {{ $isSettingsSection ? 'text-purple-600' : 'text-purple-500' }}"></i>
                <span class="sidebar-text min-w-0 flex-1 text-left">ตั้งค่าระบบ</span>
                <i id="settingsMenuIcon"
                   class="fas {{ $isSettingsSection ? 'fa-chevron-up' : 'fa-chevron-down' }} tes-nav-chevron"></i>
            </button>
            <div id="settingsSubmenu" class="tes-nav-submenu {{ $isSettingsSection ? '' : 'hidden' }}">
                @if($navUser->hasWebPermission('settings'))
                <a href="{{ route('settings.security') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('settings.security*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="สถานะระบบ พักบัญชีเมื่อรหัสผิด และ MFA">
                    <i class="fas fa-shield-halved {{ request()->routeIs('settings.security*') ? '' : 'text-rose-500' }}"></i>
                    <span class="sidebar-text">ความปลอดภัยระบบ</span>
                </a>
                <a href="{{ route('settings.notifications.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('settings.notifications*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="LINE, อีเมล และกฎเหตุการณ์">
                    <i class="fas fa-bell {{ request()->routeIs('settings.notifications*') ? '' : 'text-amber-500' }}"></i>
                    <span class="sidebar-text">การแจ้งเตือน</span>
                </a>
                <a href="{{ route('settings.backup') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('settings.backup*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="สร้างและจัดการไฟล์สำรอง">
                    <i class="fas fa-database {{ request()->routeIs('settings.backup*') ? '' : 'text-green-500' }}"></i>
                    <span class="sidebar-text">สำรองข้อมูล</span>
                </a>
                @endif
                @if($navUser->hasAnyWebPermission(['mobile_settings', 'maintenance', 'settings']))
                <a href="{{ route('settings.mobile.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('settings.mobile*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="โหมดทดสอบ, GPS, ปิดปรับปรุงแอป, เมนูหน้าแรก">
                    <i class="fas fa-mobile-screen-button {{ request()->routeIs('settings.mobile*') ? '' : 'text-sky-500' }}"></i>
                    <span class="sidebar-text">ตั้งค่าแอปมือถือ</span>
                </a>
                @endif
            </div>
        </div>
        @endif

        @if($showSystemToolsMenu)
        <div class="space-y-1">
            <button type="button"
                    onclick="toggleSystemToolsMenu()"
                    class="tes-nav-link sidebar-nav-parent {{ $isSystemToolsSection ? 'tes-nav-link--section' : '' }}"
                    data-tooltip="ตรวจสอบ บันทึก และดูแลระบบ">
                <i class="fas fa-toolbox flex-shrink-0 {{ $isSystemToolsSection ? 'text-slate-600' : 'text-slate-500' }}"></i>
                <span class="sidebar-text min-w-0 flex-1 text-left">เครื่องมือระบบ</span>
                <i id="systemToolsMenuIcon"
                   class="fas {{ $isSystemToolsSection ? 'fa-chevron-up' : 'fa-chevron-down' }} tes-nav-chevron"></i>
            </button>
            <div id="systemToolsSubmenu" class="tes-nav-submenu {{ $isSystemToolsSection ? '' : 'hidden' }}">
                @if($navUser->hasAnyWebPermission(['system_health', 'settings']))
                <a href="{{ route('system-health.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('system-health.*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="สถานะ ประสิทธิภาพ และข้อมูลสภาพแวดล้อม">
                    <i class="fas fa-heartbeat {{ request()->routeIs('system-health.*') ? '' : 'text-red-500' }}"></i>
                    <span class="sidebar-text">ตรวจสอบระบบ</span>
                </a>
                @endif
                @if($navUser->hasAnyWebPermission(['audit_log', 'settings']))
                <a href="{{ route('settings.audit-log') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('settings.audit-log*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="ประวัติใช้งานและ log แอป">
                    <i class="fas fa-clipboard-list {{ request()->routeIs('settings.audit-log*') ? '' : 'text-blue-500' }}"></i>
                    <span class="sidebar-text">Audit Log</span>
                </a>
                @endif
                @if($navUser->hasAnyWebPermission(['maintenance', 'settings']))
                <a href="{{ route('settings.maintenance') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('settings.maintenance*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="ล้าง cache, queue และ archive">
                    <i class="fas fa-tools {{ request()->routeIs('settings.maintenance*') ? '' : 'text-orange-500' }}"></i>
                    <span class="sidebar-text">บำรุงรักษา</span>
                </a>
                @endif
                @if($navUser->hasAnyWebPermission(['scripts', 'settings']))
                <a href="{{ route('settings.scripts.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('settings.scripts*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="รันสคริปต์ CLI (dry-run ก่อนเสมอ)">
                    <i class="fas fa-terminal {{ request()->routeIs('settings.scripts*') ? '' : 'text-indigo-500' }}"></i>
                    <span class="sidebar-text">เครื่องมือสคริปต์</span>
                </a>
                @endif
            </div>
        </div>
        @endif

        @if($navUser->hasWebPermission('feedback') || $navUser->canManageFeedbackTickets())
        <div class="space-y-1">
            <button type="button"
                    onclick="toggleFeedbackMenu()"
                    class="tes-nav-link sidebar-nav-parent {{ $isFeedbackSection ? 'tes-nav-link--section' : '' }}"
                    data-tooltip="แจ้งปัญหา / ขอฟีเจอร์">
                <i class="fas fa-bug flex-shrink-0 {{ $isFeedbackSection ? 'text-rose-600' : 'text-rose-500' }}"></i>
                <span class="sidebar-text min-w-0 flex-1 text-left">แจ้งปัญหา / ขอฟีเจอร์</span>
                <i id="feedbackMenuIcon"
                   class="fas {{ $isFeedbackSection ? 'fa-chevron-up' : 'fa-chevron-down' }} tes-nav-chevron"></i>
            </button>
            <div id="feedbackSubmenu" class="tes-nav-submenu {{ $isFeedbackSection ? '' : 'hidden' }}">
                @if($navUser->hasWebPermission('feedback'))
                <a href="{{ route('feedback.mine') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('feedback.mine', 'feedback.show') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="คำขอของฉัน">
                    <i class="fas fa-clipboard-list {{ request()->routeIs('feedback.mine', 'feedback.show') ? '' : 'text-teal-500' }}"></i>
                    <span class="sidebar-text">คำขอของฉัน</span>
                </a>
                @endif
                @if($navUser->canManageFeedbackTickets())
                <a href="{{ route('feedback.admin.index') }}"
                   class="tes-nav-link tes-nav-link--child {{ request()->routeIs('feedback.admin.*') ? 'tes-nav-link--active' : '' }}"
                   data-tooltip="จัดการคำขอ">
                    <i class="fas fa-user-shield {{ request()->routeIs('feedback.admin.*') ? '' : 'text-purple-500' }}"></i>
                    <span class="sidebar-text">จัดการคำขอ</span>
                </a>
                @endif
            </div>
        </div>
        @endif
    </div>
</nav>
