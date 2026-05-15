@extends('layouts.app')

@section('title', 'ข้อมูลผู้ใช้งาน - TES Group')

@section('content')
@php
    $canManage = auth()->user()->canWebManageWebUser($user);
@endphp
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">ข้อมูลผู้ใช้งาน</h2>
                <p class="text-gray-600">ดูข้อมูลรายละเอียดของผู้ใช้งาน</p>
            </div>
            <div class="flex space-x-3">
                @if($canManage)
                <a href="{{ route('users.edit', $user) }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-edit mr-2"></i>
                    แก้ไขข้อมูล
                </a>
                @endif
                <a href="{{ route('users.index') }}" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
            </div>
        </div>
    </div>

    <!-- User Information -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- User Profile Card -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <div class="text-center">
                    <div class="w-24 h-24 bg-blue-100 rounded-full flex items-center justify-center mx-auto mb-4">
                        <i class="fas fa-user text-blue-600 text-3xl"></i>
                    </div>
                    <h3 class="text-xl font-semibold text-gray-900 mb-2">{{ $user->display_name }}</h3>
                    <p class="text-gray-600 mb-2">{{ $user->uname }}</p>
                    <p class="text-gray-600 mb-4">{{ $user->email ?: 'ไม่ระบุอีเมล' }}</p>
                    
                    <!-- Status Badge -->
                    <div class="mb-4">
                        <span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full {{ $user->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                            <i class="fas {{ $user->inactive == 0 ? 'fa-check-circle' : 'fa-times-circle' }} mr-1"></i>
                            {{ $user->status_text }}
                        </span>
                    </div>

                    <!-- Role Badge -->
                    <div class="mb-4">
                        @if($user->roles && $user->roles->count() > 0)
                            @foreach($user->roles as $role)
                                <span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full 
                                    @if($role->name == 'Admin') bg-red-100 text-red-800
                                    @elseif($role->name == 'Manager') bg-purple-100 text-purple-800
                                    @elseif($role->name == 'Staff') bg-green-100 text-green-800
                                    @else bg-gray-100 text-gray-800 @endif">
                                    {{ $role->name }}
                                </span>
                            @endforeach
                        @else
                            <span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full bg-gray-100 text-gray-800">
                                ไม่มีบทบาท
                            </span>
                        @endif
                    </div>

                    <!-- Action Buttons -->
                    @if($canManage)
                    <div class="space-y-2">
                        <button onclick="toggleUserStatus({{ $user->id }}, {{ $user->inactive == 0 ? 'true' : 'false' }})" 
                                class="w-full px-4 py-2 {{ $user->inactive == 0 ? 'bg-yellow-600 hover:bg-yellow-700' : 'bg-green-600 hover:bg-green-700' }} text-white rounded-lg transition-colors">
                            <i class="fas {{ $user->inactive == 0 ? 'fa-ban' : 'fa-check' }} mr-2"></i>
                            {{ $user->inactive == 0 ? 'ระงับบัญชี' : 'เปิดใช้งาน' }}
                        </button>
                        <button onclick="deleteUser({{ $user->id }})" 
                                class="w-full px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg transition-colors">
                            <i class="fas fa-trash mr-2"></i>
                            ลบบัญชี
                        </button>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- User Details -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h4 class="text-lg font-semibold text-gray-900 mb-6">
                    <i class="fas fa-info-circle mr-2 text-blue-600"></i>
                    รายละเอียดข้อมูล
                </h4>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Basic Information -->
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">ชื่อผู้ใช้</label>
                            <p class="text-sm text-gray-900">{{ $user->uname }}</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">ชื่อ-นามสกุล</label>
                            <p class="text-sm text-gray-900">{{ $user->full_name ?? 'ไม่ระบุ' }}</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">อีเมล</label>
                            <p class="text-sm text-gray-900">{{ $user->email ?? 'ไม่ระบุ' }}</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">เบอร์โทรศัพท์</label>
                            <p class="text-sm text-gray-900">{{ $user->phone ?? 'ไม่ระบุ' }}</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">รหัสผู้ใช้</label>
                            <p class="text-sm text-gray-900">{{ $user->user_code ?? 'ไม่ระบุ' }}</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">แผนก/ตำแหน่ง</label>
                            @if($user->departments->isNotEmpty())
                                <div class="flex flex-col gap-2">
                                    @foreach($user->departments as $dept)
                                        <div class="flex items-center">
                                            <i class="fas fa-building text-blue-500 mr-2 text-sm"></i>
                                            <div>
                                                <p class="text-sm text-gray-900">{{ $dept->dep_id }} - {{ $dept->dep_name }}</p>
                                                @if($dept->note)
                                                    <p class="text-xs text-gray-500">{{ $dept->note }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @elseif($user->department)
                                <div class="flex items-center">
                                    <i class="fas fa-building text-blue-500 mr-2 text-sm"></i>
                                    <div>
                                        <p class="text-sm text-gray-900">{{ $user->department->dep_id }} - {{ $user->department->dep_name }}</p>
                                        @if($user->department->note)
                                            <p class="text-xs text-gray-500">{{ $user->department->note }}</p>
                                        @endif
                                    </div>
                                </div>
                            @else
                                <div class="flex items-center">
                                    <i class="fas fa-building text-gray-400 mr-2 text-sm"></i>
                                    <p class="text-sm text-gray-500">ไม่ระบุแผนก</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <!-- System Information -->
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">สถานะบัญชี</label>
                            <p class="text-sm {{ $user->inactive == 0 ? 'text-green-600' : 'text-red-600' }}">
                                <i class="fas {{ $user->inactive == 0 ? 'fa-check-circle' : 'fa-times-circle' }} mr-1"></i>
                                {{ $user->status_text }}
                            </p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">วันที่สร้างบัญชี</label>
                            <p class="text-sm text-gray-900">@datetime($user->created_at)</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">อัปเดตล่าสุด</label>
                            <p class="text-sm text-gray-900">@datetime($user->updated_at)</p>
                        </div>
                        
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">บทบาท/สิทธิ์</label>
                            <div class="space-y-2">
                                @if($user->roles && $user->roles->count() > 0)
                                    @foreach($user->roles as $role)
                                        <div class="flex items-start">
                                            <i class="fas fa-user-tag text-purple-500 mr-2 text-sm mt-0.5"></i>
                                            <div>
                                                <p class="text-sm text-gray-900 font-medium">{{ $role->name }}</p>
                                                <p class="text-xs text-gray-500">{{ $role->description ?: 'ไม่มีคำอธิบาย' }}</p>
                                                @if($role->web_permissions)
                                                    @php
                                                        $permissionCount = count(array_filter($role->web_permissions));
                                                    @endphp
                                                    <div class="mt-1">
                                                        <span class="text-xs text-gray-400">สิทธิ์: </span>
                                                        <span class="text-xs text-blue-600">{{ $permissionCount }} รายการ</span>
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                @else
                                    <div class="flex items-start">
                                        <i class="fas fa-user-tag text-gray-400 mr-2 text-sm mt-0.5"></i>
                                        <div>
                                            <p class="text-sm text-gray-500">ไม่มีบทบาท</p>
                                            <p class="text-xs text-gray-400">ผู้ใช้ยังไม่ได้ถูกกำหนดบทบาท</p>
                                        </div>
                                    </div>
                                @endif
                                
                                <!-- User Level (Legacy) -->
                                <div class="mt-2 pt-2 border-t border-gray-200">
                                    <div class="flex items-center">
                                        <i class="fas fa-info-circle text-gray-400 mr-2 text-sm"></i>
                                        <div>
                                            <span class="text-xs text-gray-400">ระดับเดิม: </span>
                                            <span class="text-xs text-blue-600">{{ $user->user_level }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Note Section -->
            @if($user->note)
            <div class="mt-6 bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h4 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-sticky-note mr-2 text-yellow-600"></i>
                    หมายเหตุ
                </h4>
                <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                    <p class="text-gray-800">{{ $user->note }}</p>
                </div>
            </div>
            @endif

            <!-- Other Positions -->
            @php
                $otherPositions = \App\Models\User::where('uname', $user->uname)
                    ->where('id', '!=', $user->id)
                    ->with('department')
                    ->get();
            @endphp
            @if($otherPositions->count() > 0)
            <div class="mt-6 bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h4 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-users mr-2 text-purple-600"></i>
                    ตำแหน่งอื่นของพนักงานคนเดียวกัน
                </h4>
                <div class="space-y-3">
                    @foreach($otherPositions as $position)
                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg border border-gray-200">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                                    <i class="fas fa-user-tag text-purple-600"></i>
                                </div>
                                <div>
                                    <div class="font-medium text-gray-900">
                                        @if($position->department)
                                            {{ $position->department->dep_id }} - {{ $position->department->dep_name }}
                                        @else
                                            ตำแหน่งที่ {{ $position->user_level }}
                                        @endif
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        รหัสผู้ใช้: {{ $position->user_code ?: 'ไม่ระบุ' }}
                                    </div>
                                </div>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="px-2 py-1 text-xs font-semibold rounded-full {{ $position->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $position->inactive == 0 ? 'ใช้งาน' : 'ระงับ' }}
                                </span>
                                <a href="{{ route('users.show', $position) }}" 
                                   class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                    ดูรายละเอียด
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Activity Log (Placeholder) -->
            <div class="mt-6 bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                <h4 class="text-lg font-semibold text-gray-900 mb-4">
                    <i class="fas fa-history mr-2 text-green-600"></i>
                    ประวัติการใช้งาน
                </h4>
                <div class="text-center text-gray-500 py-8">
                    <i class="fas fa-chart-line text-4xl mb-4"></i>
                    <p>ยังไม่มีข้อมูลประวัติการใช้งาน</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    function toggleUserStatus(id, currentStatus) {
        const action = currentStatus === 'true' ? 'ระงับ' : 'เปิดใช้งาน';
        
        Swal.fire({
            title: 'ยืนยันการดำเนินการ',
            text: `คุณต้องการ${action}ผู้ใช้นี้หรือไม่?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: currentStatus === 'true' ? '#d33' : '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: `ใช่, ${action}`,
            cancelButtonText: 'ยกเลิก'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch(`/users/${id}/toggle-status`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                    }
                })
                .then(response => response.json().then(data => ({ ok: response.ok, data })))
                .then(({ ok, data }) => {
                    if (ok && data.success) {
                        Swal.fire({
                            title: 'สำเร็จ!',
                            text: data.message,
                            icon: 'success',
                            timer: 2000
                        }).then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire({
                            title: 'ไม่สามารถดำเนินการ',
                            text: data.message || 'คุณอาจไม่มีสิทธิ์ดำเนินการกับผู้ใช้นี้',
                            icon: 'error'
                        });
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    Swal.fire({
                        title: 'เกิดข้อผิดพลาด!',
                        text: 'ไม่สามารถดำเนินการได้',
                        icon: 'error'
                    });
                });
            }
        });
    }

    function deleteUser(id) {
        Swal.fire({
            title: 'ยืนยันการลบ',
            text: 'คุณแน่ใจหรือไม่ที่จะลบผู้ใช้นี้? การดำเนินการนี้ไม่สามารถย้อนกลับได้',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'ใช่, ลบเลย!',
            cancelButtonText: 'ยกเลิก'
        }).then((result) => {
            if (result.isConfirmed) {
                // Create form and submit
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `/users/${id}`;
                
                const methodField = document.createElement('input');
                methodField.type = 'hidden';
                methodField.name = '_method';
                methodField.value = 'DELETE';
                
                const tokenField = document.createElement('input');
                tokenField.type = 'hidden';
                tokenField.name = '_token';
                tokenField.value = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                
                form.appendChild(methodField);
                form.appendChild(tokenField);
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Show success message if redirected from update
    @if(session('success'))
        Swal.fire({
            title: 'สำเร็จ!',
            text: '{{ session('success') }}',
            icon: 'success',
            timer: 3000
        });
    @endif

    @if(session('error'))
        Swal.fire({
            title: 'เกิดข้อผิดพลาด!',
            text: '{{ session('error') }}',
            icon: 'error'
        });
    @endif
</script>
@endpush
