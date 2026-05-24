@extends('layouts.app')

@section('title', 'ผู้ใช้ในบทบาท: '.$role->name.' - TES Group')

@section('content')
<div class="p-6">
    <!-- Page header (สอดคล้องหน้าพนักงาน — ไม่มี stats / filter) -->
    <div class="tes-page-header mb-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <a href="{{ route('roles.index') }}" class="inline-flex items-center text-sm font-medium text-primary-600 hover:text-primary-800 mb-2">
                    <i class="fas fa-arrow-left mr-2"></i>กลับรายการบทบาท
                </a>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">ผู้ใช้ในบทบาท: {{ $role->name }}</h2>
                <p class="text-gray-600">
                    {{ $role->description ?: 'ไม่มีคำอธิบาย' }}
                    <span class="text-gray-400">·</span>
                    ทั้งหมด <span class="font-semibold text-gray-800">{{ $users->count() }}</span> คน
                </p>
            </div>
            @if(Auth::user()->hasWebPermission('users'))
                <a href="{{ route('users.index') }}" class="inline-flex items-center justify-center px-4 py-2 border border-gray-300 rounded-lg text-gray-700 bg-white hover:bg-gray-50 transition-colors text-sm font-medium shrink-0">
                    <i class="fas fa-users mr-2 text-primary-600"></i>
                    ไปหน้าพนักงานทั้งหมด
                </a>
            @endif
        </div>
    </div>

    <!-- ตาราง — โครงเดียวกับ users/index (หัวการ์ด + overflow + px-6) -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">รายการผู้ใช้ในบทบาทนี้</h3>
            <p class="text-sm text-gray-500 mt-1">แสดงเฉพาะผู้ใช้ที่ถูกกำหนดบทบาท "{{ $role->name }}" ไว้</p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ผู้ใช้</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">อีเมล</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ตำแหน่ง</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($users as $user)
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-primary-100 rounded-lg flex items-center justify-center mr-3 shrink-0">
                                        <i class="fas fa-user text-primary-600"></i>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-gray-900">{{ $user->display_name }}</div>
                                        <div class="text-sm text-gray-500">{{ $user->user_code ? 'รหัส: '.$user->user_code : $user->uname }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-gray-900">{{ $user->email ?: '—' }}</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if($user->departments->isNotEmpty())
                                    <div class="flex flex-col gap-1">
                                        @foreach($user->departments as $dept)
                                            <div class="flex items-center">
                                                <i class="fas fa-building text-blue-500 mr-1 text-xs"></i>
                                                <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                                    {{ $dept->dep_id }} — {{ $dept->dep_name }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </div>
                                @elseif($user->department)
                                    <div class="flex items-center">
                                        <i class="fas fa-building text-blue-500 mr-1 text-xs"></i>
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                            {{ $user->department->dep_id }} — {{ $user->department->dep_name }}
                                        </span>
                                    </div>
                                @else
                                    <div class="flex items-center">
                                        <i class="fas fa-building text-gray-400 mr-1 text-xs"></i>
                                        <span class="text-gray-500 text-xs">ไม่ระบุแผนก</span>
                                    </div>
                                @endif
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="w-2 h-2 bg-{{ $user->status_color }}-500 rounded-full mr-2"></div>
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full {{ (int) $user->inactive === 0 ? 'bg-success-100 text-success-800' : 'bg-error-100 text-error-800' }}">
                                        {{ $user->status_text }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                @if(Auth::user()->hasWebPermission('users') && Auth::user()->canWebManageWebUser($user))
                                    <div class="flex items-center gap-2">
                                <a href="{{ route('users.show', $user) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                        <a href="{{ route('users.edit', $user) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                    </div>
                                @elseif(Auth::user()->hasWebPermission('users'))
                                    <div class="flex items-center gap-2">
                                <a href="{{ route('users.show', $user) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                                        <span class="text-gray-400 text-xs" title="ไม่มีสิทธิ์แก้ไขบัญชีระดับนี้">—</span>
                                    </div>
                                @else
                                    <span class="text-gray-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <div class="flex flex-col items-center text-gray-500">
                                    <div class="w-14 h-14 bg-gray-100 rounded-full flex items-center justify-center mb-3">
                                        <i class="fas fa-user-slash text-gray-400 text-xl"></i>
                                    </div>
                                    <p class="font-medium text-gray-700">ยังไม่มีผู้ใช้ในบทบาทนี้</p>
                                    <p class="text-sm mt-1">เพิ่มบทบาทให้ผู้ใช้ได้จากเมนูพนักงาน</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
