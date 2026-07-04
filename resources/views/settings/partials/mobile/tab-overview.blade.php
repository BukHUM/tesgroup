<div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
    <x-settings.maintenance-section
        title="การซิงก์กับแอป"
        icon="fa-arrows-rotate"
        icon-bg="bg-violet-100"
        icon-color="text-violet-600"
    >
        <dl class="space-y-3 text-sm">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">หลัง login</dt>
                <dd class="mt-1 font-mono text-xs text-gray-800 break-all rounded-md bg-gray-50 px-2 py-1.5">GET /api/mobile/config</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">ก่อน login</dt>
                <dd class="mt-1 font-mono text-xs text-gray-800 break-all rounded-md bg-gray-50 px-2 py-1.5">GET /api/mobile/config/public</dd>
            </div>
            <div>
                <dt class="text-xs font-medium text-gray-500">เมื่อมีผล</dt>
                <dd class="text-gray-700">หลังบันทึกแต่ละแท็บ + แอป refresh config (logout/login หรือ pull-to-refresh หน้าแรก)</dd>
            </div>
        </dl>
    </x-settings.maintenance-section>

    <x-settings.maintenance-section
        title="ลำดับ bypass"
        description="Admin → โหมดฝึกอบรมรายคน → โหมดทดสอบ global"
        icon="fa-layer-group"
        icon-bg="bg-slate-100"
        icon-color="text-slate-600"
    >
        <ul class="space-y-2.5 text-sm text-gray-600 leading-relaxed">
            <li class="flex gap-2"><span class="font-semibold text-primary-600">1.</span> Admin bypass ทุกอย่าง</li>
            <li class="flex gap-2"><span class="font-semibold text-primary-600">2.</span> โหมดฝึกอบรมรายคน — ตั้งที่หน้าแก้ไขพนักงาน</li>
            <li class="flex gap-2"><span class="font-semibold text-primary-600">3.</span> โหมดทดสอบ global + ตัวเลือกในแท็บ «ทดสอบ & ขั้นสูง»</li>
        </ul>
        @if(Auth::user()->hasWebPermission('users'))
            <a href="{{ route('users.index') }}"
               class="mt-4 inline-flex items-center text-sm font-medium text-primary-600 hover:text-primary-700">
                <i class="fas fa-user-graduate mr-1.5"></i>ไปตั้งโหมดฝึกอบรมรายคน
            </a>
        @endif
    </x-settings.maintenance-section>
</div>

@if(!empty($settingsDeviations))
    <x-settings.maintenance-section
        class="mt-5"
        title="ค่าที่ต่างจากค่าเริ่มต้น"
        description="ตั้งค่าเหล่านี้ไม่ใช่ default — คลิกไปแก้ได้"
        icon="fa-sliders"
        icon-bg="bg-amber-100"
        icon-color="text-amber-700"
        :compact="true"
    >
        <ul class="divide-y divide-gray-100 rounded-lg border border-gray-200 bg-white">
            @foreach($settingsDeviations as $item)
                <li class="flex flex-col gap-1 px-3 py-2.5 text-sm sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <span class="font-medium text-gray-900">{{ $item['label'] }}</span>
                        <span class="mt-0.5 block text-xs text-gray-500">
                            ปัจจุบัน: <strong class="text-gray-800">{{ $item['current'] }}</strong>
                            · default: {{ $item['default'] }}
                        </span>
                    </div>
                    <a href="{{ route('settings.mobile.index', ['tab' => $item['tab']]) }}"
                       class="shrink-0 text-xs font-medium text-primary-600 hover:underline">
                        ไปแก้ไข
                    </a>
                </li>
            @endforeach
        </ul>
    </x-settings.maintenance-section>
@else
    <div class="mt-5 rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700">
        <i class="fas fa-check-circle mr-1.5 text-green-600"></i>
        ค่าหลักทั้งหมดยังเป็นค่าเริ่มต้น (เมนูเปิด {{ $menuEnabledCount ?? 0 }}/{{ $menuTotalCount ?? 7 }})
    </div>
@endif

<div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
    <a href="{{ route('settings.mobile.index', ['tab' => 'rules']) }}"
       class="rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm shadow-sm transition hover:border-primary-200 hover:shadow">
        <span class="font-medium text-gray-900">กฎการใช้งาน</span>
        <span class="mt-1 block text-xs text-gray-500">GPS, เช็คอิน, งานเก็บขน, ปิดปรับปรุง</span>
    </a>
    <a href="{{ route('settings.mobile.index', ['tab' => 'home']) }}"
       class="rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm shadow-sm transition hover:border-primary-200 hover:shadow">
        <span class="font-medium text-gray-900">หน้าแรก & เมนู</span>
        <span class="mt-1 block text-xs text-gray-500">เปิด/ปิดเมนูทั้งระบบ + ต่อบทบาท</span>
    </a>
    <a href="{{ route('settings.mobile.index', ['tab' => 'demo']) }}"
       class="rounded-lg border border-gray-200 bg-white px-4 py-3 text-sm shadow-sm transition hover:border-primary-200 hover:shadow">
        <span class="font-medium text-gray-900">ทดสอบ & ขั้นสูง</span>
        <span class="mt-1 block text-xs text-gray-500">โหมดทดสอบ global และ bypass</span>
    </a>
</div>

<div class="mt-5 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-900">
    <i class="fas fa-shield-check mr-1.5 text-green-700"></i>
    การ bypass โหมดทดสอบ enforce ฝั่ง server แล้วสำหรับเช็คอินหน้างาน
</div>

@if($demoActive ?? false)
    <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <i class="fas fa-triangle-exclamation mr-1.5"></i>
        โหมดทดสอบ global เปิดอยู่ — แนะนำใช้บน staging เท่านั้น
        <a href="{{ route('settings.mobile.index', ['tab' => 'demo']) }}" class="ml-1 font-medium underline">ไปแท็บทดสอบ</a>
    </div>
@endif

@if($maintenanceActive ?? false)
    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
        <i class="fas fa-mobile-screen mr-1.5"></i>
        แอปมือถืออยู่ในโหมดปิดปรับปรุง — ผู้ใช้ login ไม่ได้
        <a href="{{ route('settings.mobile.index', ['tab' => 'rules']) }}#rules-maintenance" class="ml-1 font-medium underline">ไปตั้งค่าปิดปรับปรุง</a>
    </div>
@endif

<p class="mt-5 text-xs text-gray-500">
    Config version <strong>{{ $configVersion ?? 1 }}</strong> — เปลี่ยนเมื่อบันทึกการตั้งค่าใดแท็บหนึ่ง
</p>
