@extends('layouts.app')

@section('title', 'บทบาท (Role) - TES Group')

@section('content')
<div class="p-6">
    <!-- Page header — สอดคล้อง roles/members, users -->
    <div class="mb-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">บทบาท (Role)</h2>
                <p class="text-gray-600">กำหนดสิทธิ์เมนูเว็บ การเข้าเว็บ/แอป และระดับลำดับชั้น (ใช้ควบคุมว่าใครแก้ไขผู้ใช้หรือมอบบทบาทใครได้)</p>
            </div>
            <a href="{{ route('roles.create') }}" class="inline-flex items-center justify-center px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors text-sm font-medium shrink-0">
                <i class="fas fa-plus mr-2"></i>
                เพิ่มบทบาท
            </a>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <x-list-index-toolbar
            title="รายการบทบาททั้งหมด"
            :index-route="route('roles.index')"
            :export-route="route('roles.export')"
            :filter-keys="[]"
            :default-per-page="20"
        />
        <x-list-bulk-bar :bulk-url="route('roles.bulk-action')" prefix="role" />
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-center w-12">
                            <input type="checkbox" id="selectAllRoles" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" title="เลือกทั้งหมดในหน้านี้">
                        </th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ระดับ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่อบทบาท</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">คำอธิบาย</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">เว็บ</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">แอป</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">ผู้ใช้</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($roles as $role)
                        <x-list-row :href="route('roles.members', $role)">
                            <td class="px-4 py-4 text-center align-middle">
                                <input type="checkbox" class="role-bulk-checkbox rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                       value="{{ $role->id }}" data-inactive="{{ $role->inactive }}"
                                       @if($role->name === 'Admin') disabled title="ไม่สามารถเลือกบทบาท Admin" @endif>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap align-top">
                                <div class="flex flex-col gap-1">
                                    <span class="inline-flex w-fit items-center rounded-md bg-gray-100 px-2 py-0.5 text-xs font-mono font-semibold text-gray-800">
                                        {{ (int) $role->hierarchy_level }}
                                    </span>
                                    @if($role->hierarchyPresetLabel())
                                        <span class="max-w-[12rem] text-xs leading-snug text-gray-500" title="{{ $role->hierarchyPresetLabel() }}">{{ \Illuminate\Support\Str::limit($role->hierarchyPresetLabel(), 40) }}</span>
                                    @else
                                        <span class="text-xs text-amber-700">กำหนดเอง</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 shrink-0 bg-primary-100 rounded-lg flex items-center justify-center mr-3">
                                        <i class="fas fa-user-shield text-primary-600"></i>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-900">{{ $role->name }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-sm text-gray-600 max-w-xs">{{ $role->description ?: '—' }}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                @if($role->allow_web_login ?? true)
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-success-100 text-success-600" title="เข้าเว็บได้">
                                        <i class="fas fa-check text-sm"></i>
                                    </span>
                                @else
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-error-100 text-error-600" title="เข้าเว็บไม่ได้">
                                        <i class="fas fa-times text-sm"></i>
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                @if($role->allow_mobile_login ?? true)
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-success-100 text-success-600" title="เข้าแอปได้">
                                        <i class="fas fa-check text-sm"></i>
                                    </span>
                                @else
                                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-error-100 text-error-600" title="เข้าแอปไม่ได้">
                                        <i class="fas fa-times text-sm"></i>
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm">
                                @if((int) $role->inactive === 1)
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-error-100 text-error-800">ระงับ</span>
                                @else
                                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-success-100 text-success-800">ใช้งาน</span>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                <a href="{{ route('roles.members', $role) }}"
                                   class="inline-flex min-w-[2rem] justify-center rounded-md px-2 py-1 font-medium text-primary-600 hover:bg-primary-50 hover:text-primary-800 focus:outline-none focus:ring-2 focus:ring-primary-500"
                                   title="ดูรายชื่อผู้ใช้ในบทบาทนี้">
                                    {{ $role->users_count }}
                                </a>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                <div class="tes-list-row-actions flex items-center gap-2">
                                <a href="{{ route('roles.members', $role) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                    <a href="{{ route('roles.edit', $role) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                    @if($role->name !== 'Admin' && $role->users_count === 0)
                                        <form action="{{ route('roles.destroy', $role) }}" method="POST" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-error-600 hover:text-error-900" onclick="return confirm('ลบบทบาทนี้?');">ลบ</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </x-list-row>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center text-gray-500">
                                    <div class="w-14 h-14 bg-gray-100 rounded-full flex items-center justify-center mb-3">
                                        <i class="fas fa-user-shield text-gray-400 text-xl"></i>
                                    </div>
                                    <p class="font-medium text-gray-700">ยังไม่มีบทบาท</p>
                                    <p class="text-sm mt-1">สร้างบทบาทแรกเพื่อกำหนดสิทธิ์ในระบบ</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-list-pagination :paginator="$roles" :query="request()->query()" />
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('partials.list-bulk-scripts', [
    'bulkUrl' => route('roles.bulk-action'),
    'prefix' => 'role',
    'checkboxClass' => 'role-bulk-checkbox',
    'selectAllId' => 'selectAllRoles',
])
<script>
    @if(session('success'))
        Swal.fire({
            title: 'สำเร็จ!',
            text: @json(session('success')),
            icon: 'success',
            confirmButtonText: 'ตกลง'
        });
    @endif
    @if(session('error'))
        Swal.fire({
            title: 'เกิดข้อผิดพลาด!',
            text: @json(session('error')),
            icon: 'error',
            confirmButtonText: 'ตกลง'
        });
    @endif
</script>
@endpush
