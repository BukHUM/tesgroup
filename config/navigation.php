<?php

declare(strict_types=1);

/*
| Sidebar menu for the new app shell (App\Support\Navigation).
| Icons: Heroicons outline names (blade-ui-kit/blade-heroicons) — rendered as heroicon-o-{name}.
*/

return [
    ['key' => 'dashboard', 'label' => 'แดชบอร์ด', 'icon' => 'home', 'route' => 'dashboard'],

    ['key' => 'transactions', 'icon' => 'clipboard-document-list', 'label' => 'รายการเก็บขน', 'items' => [
        ['label' => 'รายการทั้งหมด', 'icon' => 'list-bullet', 'route' => 'transactions.index', 'active' => 'transactions.*'],
        ['label' => 'ความพึงพอใจ', 'icon' => 'star', 'route' => 'collection-satisfaction.index', 'active' => 'collection-satisfaction.*'],
        ['label' => 'รายการที่โรงกำจัด', 'icon' => 'scale', 'route' => 'factory-visits.index', 'active' => 'factory-visits.*'],
        ['label' => 'ขอยกเลิกเก็บขน', 'icon' => 'no-symbol', 'route' => 'collection-cancel-requests.index', 'active' => 'collection-cancel-requests.*'],
    ]],

    ['key' => 'organization', 'icon' => 'building-office-2', 'label' => 'องค์กร', 'items' => [
        ['label' => 'โรงพยาบาล', 'icon' => 'building-office', 'route' => 'hospitals.index', 'active' => 'hospitals.*'],
        ['label' => 'โรงกำจัด', 'icon' => 'building-library', 'route' => 'factories.index', 'active' => 'factories.*'],
        ['label' => 'ผู้ใช้', 'icon' => 'users', 'route' => 'users.index', 'active' => 'users.*'],
        ['label' => 'บทบาท', 'icon' => 'shield-check', 'route' => 'roles.index', 'active' => 'roles.*'],
    ]],

    ['key' => 'reports', 'icon' => 'chart-bar', 'label' => 'รายงาน', 'items' => [
        ['label' => 'ศูนย์รายงาน', 'icon' => 'chart-pie', 'route' => 'reports.index', 'active' => 'reports.*'],
    ]],

    ['key' => 'settings', 'icon' => 'cog-6-tooth', 'label' => 'ตั้งค่า', 'items' => [
        ['label' => 'ความปลอดภัยระบบ', 'icon' => 'shield-check', 'route' => 'settings.security', 'active' => 'settings.security*'],
        ['label' => 'การแจ้งเตือน', 'icon' => 'bell', 'route' => 'settings.notifications.index', 'active' => 'settings.notifications*'],
        ['label' => 'มือถือ', 'icon' => 'device-phone-mobile', 'route' => 'settings.mobile.index', 'active' => 'settings.mobile*'],
    ]],
];
