@extends('layouts.app')

@section('title', 'ตั้งค่าการแจ้งเตือน - TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-4">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">การแจ้งเตือน</h2>
        <p class="text-gray-600">จัดการช่องทางอีเมล, LINE OA และกฎการแจ้งเตือนระดับระบบ</p>
    </div>

    @if(session('success'))
        <div class="mb-4 p-4 rounded-lg bg-green-50 border border-green-200 text-green-800 text-sm">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
        </div>
    @endif

    @php
        $tabs = [
            'overview' => ['label' => 'ภาพรวม', 'icon' => 'fa-chart-pie', 'icon_color' => 'text-indigo-600'],
            'line' => ['label' => 'LINE OA', 'icon' => 'fa-line', 'icon_style' => 'fab', 'icon_color' => 'text-green-600'],
            'email' => ['label' => 'อีเมล', 'icon' => 'fa-envelope', 'icon_color' => 'text-blue-600'],
            'rules' => ['label' => 'กฎเหตุการณ์', 'icon' => 'fa-sliders', 'icon_color' => 'text-purple-600'],
            'logs' => ['label' => 'ประวัติการส่ง', 'icon' => 'fa-clock-rotate-left', 'icon_color' => 'text-slate-600'],
        ];
    @endphp

    <nav class="mb-6 bg-white rounded-lg shadow-sm border border-gray-200 p-2 overflow-x-auto" aria-label="แท็บตั้งค่าการแจ้งเตือน">
        <ul class="flex flex-wrap gap-1 min-w-max" role="tablist">
            @foreach($tabs as $key => $meta)
                @php $tabActive = $tab === $key; @endphp
                <li role="presentation">
                    <a href="{{ route('settings.notifications.index', ['tab' => $key]) }}"
                       role="tab"
                       aria-selected="{{ $tabActive ? 'true' : 'false' }}"
                       class="inline-flex items-center gap-2 px-3 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors {{ $tabActive ? 'bg-primary-600 text-white shadow-sm' : 'text-gray-700 bg-gray-50 border border-gray-200 hover:bg-gray-100' }}">
                        <i class="{{ ($meta['icon_style'] ?? 'fas') }} {{ $meta['icon'] }} {{ $tabActive ? 'text-white' : ($meta['icon_color'] ?? 'text-gray-500') }}"></i>
                        {{ $meta['label'] }}
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    @if($tab === 'overview')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-comment text-green-600"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900">LINE Official Account</h3>
                        <p class="text-xs text-gray-500">แจ้งลูกค้าโรงพยาบาล (เก็บขนส่ง)</p>
                    </div>
                </div>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-gray-600">สถานะ</dt>
                        <dd>
                            @if($lineSummary['configured'])
                                <span class="text-green-700 font-medium">พร้อมใช้งาน</span>
                            @else
                                <span class="text-amber-700 font-medium">ยังไม่ตั้งค่า</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-600">แหล่งค่า</dt>
                        <dd class="text-gray-900">{{ $lineSummary['source'] === 'database' ? 'ฐานข้อมูล' : '.env / config' }}</dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-600">เปิดใช้งาน</dt>
                        <dd>{{ $lineSummary['enabled'] ? 'ใช่' : 'ไม่' }}</dd>
                    </div>
                </dl>
                <a href="{{ route('settings.notifications.index', ['tab' => 'line']) }}" class="mt-4 inline-flex items-center text-green-600 hover:text-green-700 text-sm font-medium">
                    ตั้งค่า LINE <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>

            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-envelope text-blue-600"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900">อีเมล (SMTP)</h3>
                        <p class="text-xs text-gray-500">แจ้งทีมงาน / ระบบ</p>
                    </div>
                </div>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <dt class="text-gray-600">สถานะ</dt>
                        <dd>
                            @if($emailSummary['configured'])
                                <span class="text-green-700 font-medium">พร้อมใช้งาน</span>
                            @else
                                <span class="text-gray-500">ยังไม่เปิด / ไม่ครบ</span>
                            @endif
                        </dd>
                    </div>
                    <div class="flex justify-between">
                        <dt class="text-gray-600">แหล่งค่า</dt>
                        <dd class="text-gray-900">{{ $emailSummary['source'] === 'database' ? 'ฐานข้อมูล' : '.env / config' }}</dd>
                    </div>
                </dl>
                <a href="{{ route('settings.notifications.index', ['tab' => 'email']) }}" class="mt-4 inline-flex items-center text-blue-600 hover:text-blue-700 text-sm font-medium">
                    ตั้งค่าอีเมล <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>

            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 md:col-span-2">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 bg-slate-100 rounded-lg flex items-center justify-center">
                        <i class="fas fa-clock-rotate-left text-slate-600"></i>
                    </div>
                    <div>
                        <h3 class="font-semibold text-gray-900">ประวัติการส่ง</h3>
                        <p class="text-xs text-gray-500">อีเมล (delivery log) และ LINE (message log)</p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-4">
                    <a href="{{ route('settings.notifications.index', ['tab' => 'logs', 'log_source' => 'email']) }}"
                       class="inline-flex items-center text-sm text-primary-600 hover:text-primary-800 font-medium">
                        ประวัติอีเมล <i class="fas fa-arrow-right ml-1 text-xs"></i>
                    </a>
                    <a href="{{ route('settings.notifications.index', ['tab' => 'logs', 'log_source' => 'line']) }}"
                       class="inline-flex items-center text-sm text-primary-600 hover:text-primary-800 font-medium">
                        ประวัติ LINE <i class="fas fa-arrow-right ml-1 text-xs"></i>
                    </a>
                    <a href="{{ route('settings.notifications.index', ['tab' => 'rules']) }}"
                       class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900 font-medium">
                        กฎเหตุการณ์ <i class="fas fa-arrow-right ml-1 text-xs"></i>
                    </a>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 bg-amber-100 rounded-lg flex items-center justify-center">
                    <i class="fas fa-bell text-amber-600"></i>
                </div>
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">การแจ้งเตือนในกระดิ่ง (เว็บ)</h3>
                    <p class="text-sm text-gray-600 mt-1">
                        เก็บรายการใน <code class="text-xs bg-gray-100 px-1 rounded">tb_notifications</code>
                        — ลบอัตโนมัติทุกวัน 03:15 และเมื่อบันทึกการตั้งค่า (ค่าเริ่มต้น {{ (int) config('notification.in_app.retention_days_default', 30) }} วัน)
                    </p>
                </div>
            </div>
            <div class="flex flex-col sm:flex-row sm:flex-wrap sm:items-end gap-4">
                <div class="w-full sm:w-56">
                    <label for="inAppRetentionDays" class="block text-sm font-medium text-gray-700 mb-1">เก็บประวัติ</label>
                    <select id="inAppRetentionDays"
                            class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500">
                        @foreach($inAppRetentionOptions as $days)
                            <option value="{{ $days }}" {{ (int) $inAppRetentionDays === (int) $days ? 'selected' : '' }}>
                                {{ $days }} วัน
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="button"
                        id="inAppRetentionSaveBtn"
                        class="px-4 py-2 text-sm rounded-lg bg-primary-600 text-white hover:bg-primary-700 transition-colors">
                    <i class="fas fa-save mr-1"></i>บันทึกการตั้งค่า
                </button>
                <p class="text-sm text-gray-500 sm:ml-auto">
                    แสดงตั้งแต่ <strong>{{ $inAppRetentionCutoff->format('d/m/Y H:i') }}</strong> เป็นต้นไป
                    (ปัจจุบัน {{ $inAppRetentionDays }} วัน)
                </p>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">ตัวกลางแจ้งเตือน (Dispatcher)</h3>
            <p class="text-sm text-gray-600 mb-4">
                เมื่อเปิดใช้ ระบบจะส่งตามกฎในแท็บ
                <a href="{{ route('settings.notifications.index', ['tab' => 'rules']) }}" class="text-primary-600 hover:underline">กฎเหตุการณ์</a>
                ({{ $rulesCount }} กฎ) — ปิดเพื่อกลับพฤติกรรมเดิมชั่วคราว
            </p>
            <form method="POST" action="{{ route('settings.notifications.dispatcher-toggle') }}" class="inline-flex items-center gap-3">
                @csrf
                <input type="hidden" name="enabled" value="0">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="enabled" value="1" class="rounded border-gray-300 text-primary-600"
                           {{ $dispatcherEnabled ? 'checked' : '' }}
                           onchange="this.form.submit()">
                    <span class="text-sm font-medium {{ $dispatcherEnabled ? 'text-green-700' : 'text-gray-600' }}">
                        {{ $dispatcherEnabled ? 'เปิดใช้งานแล้ว' : 'ปิดอยู่' }}
                    </span>
                </label>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow-sm border border-amber-200 p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-2">นำเข้าจาก .env</h3>
            <p class="text-sm text-gray-600 mb-4">
                นำค่า <code class="text-xs bg-gray-100 px-1 rounded">LINE_*</code> (OA + Login/LIFF),
                <code class="text-xs bg-gray-100 px-1 rounded">MAIL_*</code> จาก .env เข้าฐานข้อมูล (เข้ารหัสค่าลับ) — ใช้ครั้งแรกหลัง deploy แล้วแก้ต่อในแท็บด้านบน
            </p>
            <form method="POST" action="{{ route('settings.notifications.import-env') }}" class="flex flex-wrap items-center gap-3"
                  onsubmit="return confirm('นำเข้าค่าจาก .env เข้าฐานข้อมูล?');">
                @csrf
                <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                    <input type="checkbox" name="overwrite" value="1" class="rounded border-gray-300">
                    เขียนทับค่าใน DB ที่มีอยู่แล้ว
                </label>
                <button type="submit" class="px-4 py-2 text-sm rounded-lg bg-amber-600 text-white hover:bg-amber-700">
                    <i class="fas fa-file-import mr-1"></i>นำเข้าจาก .env
                </button>
            </form>
        </div>

    @elseif($tab === 'line')
        @include('settings.partials.notifications-line-form')

    @elseif($tab === 'email')
        @include('settings.partials.notifications-email-form')

    @elseif($tab === 'rules')
        @include('settings.partials.notifications-rules-form')

    @elseif($tab === 'logs')
        @include('settings.partials.notifications-logs')
    @endif
</div>

@if($tab === 'overview')
@push('scripts')
<script>
(function () {
    const saveBtn = document.getElementById('inAppRetentionSaveBtn');
    const daysEl = document.getElementById('inAppRetentionDays');
    if (!saveBtn || !daysEl) return;

    const saveUrl = @json(route('settings.notifications.in-app-retention'));
    const csrf = @json(csrf_token());

    saveBtn.addEventListener('click', async function () {
        const days = parseInt(daysEl.value, 10);
        if (!days) {
            alert('กรุณาเลือกจำนวนวัน');
            return;
        }
        saveBtn.disabled = true;
        try {
            const body = new URLSearchParams();
            body.append('_token', csrf);
            body.append('retention_days', String(days));
            const res = await fetch(saveUrl, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body,
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                throw new Error(data.message || 'บันทึกไม่สำเร็จ');
            }
            alert(data.message || 'บันทึกแล้ว');
            window.location.reload();
        } catch (e) {
            alert(e.message || 'เกิดข้อผิดพลาด');
        } finally {
            saveBtn.disabled = false;
        }
    });
})();
</script>
@endpush
@endif
@endsection
