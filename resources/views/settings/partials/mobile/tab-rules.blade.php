@php
    $anchorSections = [
        ['id' => 'rules-checkin-gate', 'label' => 'เช็คอิน & ล็อกเมนู', 'icon' => 'fa-id-card'],
        ['id' => 'rules-collection', 'label' => 'งานเก็บขน', 'icon' => 'fa-hospital'],
        ['id' => 'rules-start-work', 'label' => 'เริ่มงาน & โรงกำจัด', 'icon' => 'fa-industry'],
        ['id' => 'rules-end-day', 'label' => 'จบวัน', 'icon' => 'fa-moon'],
        ['id' => 'rules-logging', 'label' => 'Log แอป', 'icon' => 'fa-file-lines'],
        ['id' => 'rules-maintenance', 'label' => 'ปิดปรับปรุงแอป', 'icon' => 'fa-screwdriver-wrench'],
    ];
@endphp

<x-settings.mobile-settings-tab-layout
    :anchor-sections="$anchorSections"
    nav-id="mobile-settings-rules-nav"
    storage-key="tes.mobile-settings.rules.sections"
    aside-label="เมนูย่อยกฎการใช้งาน"
    banner="กฎเหล่านี้ใช้กับพนักงานทั่วไปเมื่อไม่ได้ bypass — ฝั่ง server enforce แล้วสำหรับเช็คอินหน้างาน"
>
    @include('settings.partials.mobile.field-groups', compact('values', 'checked'))

    <x-settings.field-subsection
        id="rules-logging"
        title="Log แอปมือถือ"
        description="ส่งทุกเหตุการณ์จากแอปขึ้น Laravel — แยกไฟล์รายวัน"
        icon="fa-file-lines"
        icon-bg="bg-slate-100"
        icon-color="text-slate-600"
    >
        @include('settings.partials.mobile.logging-fields', array_merge(
            compact('values', 'checked'),
            [
                'appLogRetentionDays' => $appLogRetentionDays ?? 30,
                'appLogRetentionOptions' => $appLogRetentionOptions ?? [7, 14, 30],
            ],
        ))
    </x-settings.field-subsection>

    <x-settings.field-subsection
        id="rules-maintenance"
        title="ปิดปรับปรุงแอป"
        description="บล็อกการ login มือถือทั้งหมด"
        icon="fa-screwdriver-wrench"
        icon-bg="bg-red-100"
        icon-color="text-red-600"
    >
        @include('settings.partials.mobile.maintenance-fields', compact('values', 'checked'))
    </x-settings.field-subsection>
</x-settings.mobile-settings-tab-layout>
