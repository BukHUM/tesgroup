@php
    $fl = 'block text-sm font-medium text-gray-700 mb-1';
    $retentionDays = $appLogRetentionDays ?? 30;
    $retentionOptions = $appLogRetentionOptions ?? [7, 14, 30, 60, 90];
@endphp

<x-settings.toggle-row
    name="mobile_client_logging_enabled"
    label="ส่ง log จากแอปมือถือขึ้นเซิร์ฟเวอร์"
    description="แอปส่งทุกเหตุการณ์ผ่าน POST api/mobile/logs — ปิดเมื่อต้องการลดปริมาณชั่วคราว"
    :checked="$checked('mobile_client_logging_enabled')"
/>

<div class="mt-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
    <p class="font-medium text-slate-900 mb-1">
        <i class="fas fa-file-lines mr-1 text-slate-500"></i>
        ไฟล์ log แอปมือถือบนเซิร์ฟเวอร์
    </p>
    <ul class="list-disc pl-5 space-y-1 text-slate-600">
        <li>แยกไฟล์รายวัน: <code class="text-xs bg-white px-1 rounded">storage/logs/mobile-app-YYYY-MM-DD.log</code></li>
        <li>เก็บกี่วัน: ตั้งที่
            <a href="{{ route('settings.audit-log') }}#app-log-management"
               class="text-primary-600 hover:underline font-medium">
                ตั้งค่าระบบ → Audit log → การเก็บและล้างไฟล์ Log
            </a>
            (ปัจจุบัน <strong>{{ $retentionDays }}</strong> วัน — ตัวเลือก {{ implode(' / ', $retentionOptions) }} วัน)
        </li>
        <li>ลบไฟล์เก่าอัตโนมัติ: ทุกวัน 02:15 (<code class="text-xs">logs:prune</code>)</li>
    </ul>
</div>
