@php
    $anchorSections = [
        ['id' => 'rules-checkin-gate', 'label' => 'เช็คอิน & ล็อกเมนู', 'icon' => 'fa-id-card'],
        ['id' => 'rules-collection', 'label' => 'งานเก็บขน', 'icon' => 'fa-hospital'],
        ['id' => 'rules-start-work', 'label' => 'เริ่มงาน & โรงกำจัด', 'icon' => 'fa-industry'],
        ['id' => 'rules-end-day', 'label' => 'จบวัน', 'icon' => 'fa-moon'],
        ['id' => 'rules-maintenance', 'label' => 'ปิดปรับปรุงแอป', 'icon' => 'fa-screwdriver-wrench'],
    ];
@endphp

<div class="lg:flex lg:gap-6">
    <aside class="mb-5 shrink-0 lg:mb-0 lg:w-52" aria-label="เมนูย่อยกฎการใช้งาน">
        <x-settings.settings-anchor-nav :sections="$anchorSections" />
    </aside>

    <div class="min-w-0 flex-1 space-y-4">
        <p class="rounded-lg border border-emerald-100 bg-emerald-50 px-3 py-2 text-sm text-emerald-900">
            กฎเหล่านี้ใช้กับพนักงานทั่วไปเมื่อไม่ได้ bypass — ฝั่ง server enforce แล้วสำหรับเช็คอินหน้างาน
        </p>

        @include('settings.partials.mobile.field-groups', compact('values', 'checked'))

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
    </div>
</div>
