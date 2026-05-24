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
                คัดลอกค่า <code class="text-xs bg-gray-100 px-1 rounded">LINE_*</code> และ <code class="text-xs bg-gray-100 px-1 rounded">MAIL_*</code>
                จากไฟล์ .env เข้าฐานข้อมูล (เข้ารหัสค่าลับ) — ใช้ครั้งแรกหลัง deploy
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
@endsection
