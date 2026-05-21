@php
    $requiresRoutes = $user->requiresWorkRoutes();
    $missingRoutes = $requiresRoutes && $user->workRoutes->isEmpty();
@endphp

<div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm xl:sticky xl:top-4">
    <div class="border-b border-gray-200 bg-slate-50 px-4 py-5 text-center">
        <div class="mx-auto mb-3 flex justify-center">
            <x-user-avatar :user="$user" :size="112" shape="rounded-xl" class="shadow-md ring-4 ring-white" />
        </div>
        <h3 class="text-lg font-semibold text-gray-900">{{ $user->display_name }}</h3>
        <p class="mt-0.5 text-sm text-gray-600">{{ $user->uname }}</p>
        @if($user->user_code)
            <p class="mt-1 text-xs text-gray-500">รหัส {{ $user->user_code }}</p>
        @endif
    </div>

    <div class="space-y-4 p-4">
        <div class="flex flex-wrap justify-center gap-2">
            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $user->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                <i class="fas {{ $user->inactive == 0 ? 'fa-check-circle' : 'fa-ban' }} mr-1"></i>
                {{ $user->status_text }}
            </span>
            @forelse($user->roles as $role)
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium
                    @if($role->name === 'Admin') bg-red-100 text-red-800
                    @elseif($role->name === 'Manager') bg-purple-100 text-purple-800
                    @else bg-gray-100 text-gray-800 @endif">
                    {{ $role->name }}
                </span>
            @empty
                <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">ไม่มีบทบาท</span>
            @endforelse
        </div>

        @if($user->phone || $user->email)
            <dl class="space-y-2 border-t border-gray-100 pt-3 text-sm">
                @if($user->phone)
                    <div class="flex items-center gap-2 text-gray-700">
                        <i class="fas fa-phone w-4 text-center text-gray-400 text-xs"></i>
                        <a href="tel:{{ $user->phone }}" class="hover:text-primary-600">{{ $user->phone }}</a>
                    </div>
                @endif
                @if($user->email)
                    <div class="flex items-center gap-2 text-gray-700">
                        <i class="fas fa-envelope w-4 text-center text-gray-400 text-xs"></i>
                        <a href="mailto:{{ $user->email }}" class="truncate hover:text-primary-600">{{ $user->email }}</a>
                    </div>
                @endif
            </dl>
        @endif

        @if($missingRoutes && $canManage)
            <div class="rounded-md border border-amber-200 bg-amber-50 px-3 py-2.5 text-left text-xs text-amber-900">
                <p class="font-medium"><i class="fas fa-exclamation-triangle mr-1"></i>ยังไม่ได้กำหนดสายงาน</p>
                <p class="mt-1 text-amber-800/90">ตำแหน่งเก็บขน/ขับรถ ต้องมีสายงานอย่างน้อยหนึ่งรายการ</p>
                <a href="{{ route('users.edit', $user) }}"
                   class="mt-2 inline-flex items-center text-xs font-medium text-primary-700 hover:text-primary-900">
                    ไปกำหนดสายงาน <i class="fas fa-arrow-right ml-1"></i>
                </a>
            </div>
        @endif

        @if($canManage)
            <div class="space-y-2 border-t border-gray-100 pt-3">
                <a href="{{ route('users.edit', $user) }}"
                   class="inline-flex w-full items-center justify-center rounded-md bg-primary-600 px-3 py-2 text-sm font-medium text-white hover:bg-primary-700">
                    <i class="fas fa-edit mr-1.5"></i>แก้ไขข้อมูล
                </a>
                <button type="button"
                        onclick="toggleUserStatus({{ $user->id }}, {{ $user->inactive == 0 ? 'true' : 'false' }})"
                        class="inline-flex w-full items-center justify-center rounded-md border px-3 py-2 text-sm font-medium transition
                            {{ $user->inactive == 0 ? 'border-amber-200 bg-amber-50 text-amber-900 hover:bg-amber-100' : 'border-green-200 bg-green-50 text-green-800 hover:bg-green-100' }}">
                    <i class="fas {{ $user->inactive == 0 ? 'fa-ban' : 'fa-check' }} mr-1.5"></i>
                    {{ $user->inactive == 0 ? 'ระงับบัญชี' : 'เปิดใช้งาน' }}
                </button>
                <button type="button" onclick="deleteUser({{ $user->id }})"
                        class="inline-flex w-full items-center justify-center rounded-md border border-red-200 bg-white px-3 py-2 text-sm font-medium text-red-700 hover:bg-red-50">
                    <i class="fas fa-trash mr-1.5"></i>ลบบัญชี
                </button>
            </div>
        @endif

        <dl class="space-y-2 border-t border-gray-100 pt-3 text-xs">
            <div>
                <dt class="font-medium uppercase tracking-wide text-gray-500">สร้างเมื่อ</dt>
                <dd class="mt-0.5 text-gray-800">@datetime($user->created_at)</dd>
            </div>
            <div>
                <dt class="font-medium uppercase tracking-wide text-gray-500">อัปเดตล่าสุด</dt>
                <dd class="mt-0.5 text-gray-800">@datetime($user->updated_at)</dd>
            </div>
        </dl>
    </div>
</div>
