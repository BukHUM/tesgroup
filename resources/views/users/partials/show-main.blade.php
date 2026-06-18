@php
    $fg = 'gap-5';
    $requiresRoutes = $user->requiresWorkRoutes();
    $sortedRoutes = $user->workRoutes->sortBy(fn ($r) => ($r->parentZone->parent_zone_name ?? '').$r->parent_zone_name);
    $otherPositions = \App\Models\User::where('uname', $user->uname)
        ->where('id', '!=', $user->id)
        ->with('department')
        ->get();
@endphp

@component('hospitals.partials.form-section', [
    'id' => 'show-account',
    'title' => 'บัญชีและติดต่อ',
    'icon' => 'fas fa-id-card',
    'tone' => 'default',
])
    <dl class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
        <div>
            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">ชื่อผู้ใช้</dt>
            <dd class="mt-1 text-sm font-medium text-gray-900">{{ $user->uname }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">รหัสพนักงาน</dt>
            <dd class="mt-1 text-sm text-gray-900">{{ $user->user_code ?: '—' }}</dd>
        </div>
        <div class="sm:col-span-2">
            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">ชื่อ-นามสกุล</dt>
            <dd class="mt-1 text-sm text-gray-900">{{ $user->full_name ?: '—' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">อีเมล</dt>
            <dd class="mt-1 text-sm text-gray-900">{{ $user->email ?: '—' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">เบอร์โทรศัพท์</dt>
            <dd class="mt-1 text-sm text-gray-900">{{ $user->phone ?: '—' }}</dd>
        </div>
        @if($user->note)
            <div class="sm:col-span-2">
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">หมายเหตุ</dt>
                <dd class="mt-1 whitespace-pre-wrap text-sm text-gray-900">{{ $user->note }}</dd>
            </div>
        @endif
    </dl>
@endcomponent

@php
    use App\Support\MobileLoginMode;
@endphp
@component('hospitals.partials.form-section', [
    'id' => 'show-mobile-login',
    'title' => 'มือถือ / ล็อกอินแอป',
    'icon' => 'fas fa-mobile-screen-button',
    'iconClass' => 'text-primary-600',
    'tone' => 'line',
])
    <dl class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
        <div>
            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">IMEI / รหัสเครื่อง</dt>
            <dd class="mt-1 font-mono text-sm text-gray-900">{{ $user->maskedMobileDeviceId() ?: '— ยังไม่ผูกเครื่อง —' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">ช่องทางล็อกอิน</dt>
            <dd class="mt-1 text-sm text-gray-900">{{ MobileLoginMode::labels()[$user->resolvedMobileLoginMode()] ?? $user->resolvedMobileLoginMode() }}</dd>
        </div>
        @if($user->mobile_device_note)
            <div class="sm:col-span-2">
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">หมายเหตุเครื่อง</dt>
                <dd class="mt-1 text-sm text-gray-900">{{ $user->mobile_device_note }}</dd>
            </div>
        @endif
    </dl>
    @if($canManage && filled($user->mobile_device_id))
        <form method="POST" action="{{ route('users.clear-mobile-device', $user) }}" class="mt-4"
              onsubmit="return confirm('ล้างการผูกเครื่องและ revoke token ทั้งหมดของผู้ใช้นี้?');">
            @csrf
            <button type="submit"
                    class="inline-flex items-center rounded-md border border-red-200 bg-white px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
                <i class="fas fa-unlink mr-1.5"></i>ล้างการผูก IMEI
            </button>
        </form>
    @endif
@endcomponent

@component('hospitals.partials.form-section', [
    'id' => 'show-role',
    'title' => 'บทบาทและตำแหน่ง',
    'icon' => 'fas fa-user-tag',
    'iconClass' => 'text-violet-600',
    'tone' => 'contract',
])
    <div class="space-y-5">
        <div>
            <p class="mb-2 text-xs font-medium uppercase tracking-wide text-gray-500">บทบาท/สิทธิ์</p>
            @forelse($user->roles as $role)
                <div class="rounded-md border border-violet-100 bg-white px-3 py-2.5">
                    <p class="text-sm font-medium text-gray-900">{{ $role->name }}</p>
                    <p class="text-xs text-gray-500">{{ $role->description ?: 'ไม่มีคำอธิบาย' }}</p>
                    @if($role->web_permissions)
                        @php $permissionCount = count(array_filter($role->web_permissions)); @endphp
                        <p class="mt-1 text-xs text-gray-500">สิทธิ์เว็บ {{ $permissionCount }} รายการ</p>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500">ไม่มีบทบาท</p>
            @endforelse
        </div>

        <div>
            <p class="mb-2 text-xs font-medium uppercase tracking-wide text-gray-500">แผนก/ตำแหน่ง</p>
            @if($user->departments->isNotEmpty())
                <div class="flex flex-wrap gap-2">
                    @foreach($user->departments as $dept)
                        @php
                            $isRouteRequiredDept = in_array(
                                (string) $dept->dep_id,
                                array_map('strval', config('user_work_routes.required_department_ids', ['101', '501'])),
                                true
                            );
                        @endphp
                        <span class="inline-flex items-center rounded-md border px-2.5 py-1 text-sm
                            {{ $isRouteRequiredDept ? 'border-amber-200 bg-amber-50 text-amber-900' : 'border-gray-200 bg-gray-50 text-gray-800' }}">
                            <span class="font-medium">{{ $dept->dep_id }}</span>
                            <span class="mx-1 text-gray-400">·</span>
                            {{ $dept->dep_name }}
                        </span>
                    @endforeach
                </div>
            @elseif($user->department)
                <span class="inline-flex rounded-md border border-gray-200 bg-gray-50 px-2.5 py-1 text-sm text-gray-800">
                    {{ $user->department->dep_id }} · {{ $user->department->dep_name }}
                </span>
            @else
                <p class="text-sm text-gray-500">ไม่ระบุแผนก</p>
            @endif
        </div>
    </div>
@endcomponent

@component('hospitals.partials.form-section', [
    'id' => 'show-work-routes',
    'title' => 'สายงานปฏิบัติ',
    'icon' => 'fas fa-route',
    'iconClass' => 'text-indigo-600',
    'tone' => 'zone',
])
    @if($sortedRoutes->isNotEmpty())
        <p class="mb-3 text-sm text-gray-600">
            ใช้กรองรายการในแอปมือถือ (รถเก็บขน, โรงพยาบาล ฯลฯ)
            @if($requiresRoutes)
                <span class="text-amber-800">· บังคับสำหรับตำแหน่งเก็บขน/ขับรถ</span>
            @endif
        </p>
        <ul class="divide-y divide-amber-100/80 rounded-md border border-amber-100 bg-white">
            @foreach($sortedRoutes as $route)
                <li class="flex items-start gap-2 px-3 py-2.5 text-sm">
                    <i class="fas fa-route mt-0.5 text-indigo-500 text-xs"></i>
                    <x-parent-zone-route-label :route="$route" code-class="text-gray-500 text-xs" />
                </li>
            @endforeach
        </ul>
    @else
        <div @class([
            'rounded-md border px-4 py-3 text-sm',
            $requiresRoutes ? 'border-amber-300 bg-amber-50 text-amber-900' : 'border-gray-200 bg-gray-50 text-gray-600',
        ])>
            @if($requiresRoutes)
                <p class="font-medium"><i class="fas fa-exclamation-circle mr-1"></i>ยังไม่ได้กำหนดสายงาน</p>
                <p class="mt-1 text-amber-800/90">พนักงานเก็บขน/ขับรถ ควรเลือกอย่างน้อยหนึ่งสายงานก่อนใช้งานแอปมือถือ</p>
                @if($canManage)
                    <a href="{{ route('users.edit', $user) }}#section-work-routes"
                       class="mt-2 inline-flex items-center font-medium text-primary-700 hover:text-primary-900">
                        กำหนดสายงานตอนนี้ <i class="fas fa-arrow-right ml-1 text-xs"></i>
                    </a>
                @endif
            @else
                <p><i class="fas fa-minus-circle mr-1 text-gray-400"></i>ไม่ได้กำหนดสายงาน (ไม่บังคับสำหรับตำแหน่งนี้)</p>
            @endif
        </div>
    @endif
@endcomponent

@include('users.partials.show-start-work-factory', compact('user', 'canManage', 'requiresRoutes', 'startWorkFactory'))

@if($otherPositions->count() > 0)
    <div class="rounded-lg border border-sky-200/90 bg-sky-50/40 p-5 sm:p-6">
        <h4 class="mb-3 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-gray-700">
            <i class="fas fa-users text-sky-600 text-sm"></i>
            ตำแหน่งอื่นของพนักงานคนเดียวกัน
        </h4>
        <ul class="divide-y divide-sky-100/80 rounded-md border border-sky-100 bg-white">
            @foreach($otherPositions as $position)
                <li class="flex flex-col gap-2 px-3 py-2.5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="text-sm text-gray-800">
                        @if($position->department)
                            <span class="font-medium">{{ $position->department->dep_id }}</span>
                            — {{ $position->department->dep_name }}
                        @else
                            ตำแหน่งที่ {{ $position->user_level }}
                        @endif
                        <span class="text-gray-500">· รหัส {{ $position->user_code ?: '—' }}</span>
                        <span class="ml-2 inline-flex rounded-full px-2 py-0.5 text-xs font-medium {{ $position->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            {{ $position->inactive == 0 ? 'ใช้งาน' : 'ระงับ' }}
                        </span>
                    </div>
                    <a href="{{ route('users.show', $position) }}"
                       class="inline-flex shrink-0 items-center text-sm font-medium text-primary-600 hover:text-primary-800">
                        ดูรายละเอียด <i class="fas fa-arrow-right ml-1 text-xs"></i>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endif
