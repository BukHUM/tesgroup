@extends('layouts.app')

@section('title', 'แก้ไขข้อมูลผู้ใช้งาน - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไขข้อมูลผู้ใช้งาน</h2>
                <p class="text-gray-600">แก้ไขข้อมูลผู้ใช้งาน: {{ $user->name }}</p>
            </div>
            <div class="flex space-x-3">
                <a href="{{ route('users.show', $user) }}" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                    <i class="fas fa-eye mr-2"></i>
                    ดูข้อมูล
                </a>
                <a href="{{ route('users.index') }}" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
            </div>
        </div>
    </div>

    <!-- Form -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <form action="{{ route('users.update', $user) }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @method('PUT')
            
            <!-- Basic Information -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Username -->
                <div>
                    <label for="uname" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-user mr-2 text-blue-600"></i>
                        ชื่อผู้ใช้ *
                    </label>
                    <input type="text" id="uname" name="uname" value="{{ old('uname', $user->uname) }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('uname') border-red-500 @enderror"
                           placeholder="กรอกชื่อผู้ใช้" required>
                    <p class="mt-1 text-sm text-gray-500">
                        <i class="fas fa-info-circle mr-1"></i>
                        ชื่อผู้ใช้เดียวกันหลายแถวถือเป็นพนักงานคนเดียวกัน (หลายตำแหน่ง) — ระบบไม่ถือว่าชนกันระหว่างแถวเหล่านี้; ชนได้เฉพาะกับคนที่ใช้ชื่อผู้ใช้คนละชื่อแต่แผนกทับซ้อน
                    </p>
                    @error('uname')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Full Name -->
                <div>
                    <label for="full_name" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-id-card mr-2 text-green-600"></i>
                        ชื่อ-นามสกุล
                    </label>
                    <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $user->full_name) }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('full_name') border-red-500 @enderror"
                           placeholder="กรอกชื่อ-นามสกุล">
                    @error('full_name')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Email -->
                <div>
                    <label for="email" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-envelope mr-2 text-purple-600"></i>
                        อีเมล
                    </label>
                    <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('email') border-red-500 @enderror"
                           placeholder="กรอกอีเมล">
                    @error('email')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Phone -->
                <div>
                    <label for="phone" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-phone mr-2 text-orange-600"></i>
                        เบอร์โทรศัพท์
                    </label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('phone') border-red-500 @enderror"
                           placeholder="กรอกเบอร์โทรศัพท์">
                    @error('phone')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- User Code -->
                <div>
                    <label for="user_code" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-code mr-2 text-indigo-600"></i>
                        รหัสผู้ใช้
                    </label>
                    <input type="text" id="user_code" name="user_code" value="{{ old('user_code', $user->user_code) }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('user_code') border-red-500 @enderror"
                           placeholder="กรอกรหัสผู้ใช้">
                    <p class="mt-1 text-sm text-gray-500">
                        <i class="fas fa-info-circle mr-1"></i>
                        รหัสผู้ใช้สามารถซ้ำกันได้ในตำแหน่งที่ต่างกัน
                    </p>
                    @error('user_code')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            <!-- Note -->
            <div>
                <label for="note" class="block text-sm font-medium text-gray-700 mb-3">
                    <i class="fas fa-sticky-note mr-2 text-gray-600"></i>
                    หมายเหตุ
                </label>
                <textarea id="note" name="note" rows="3" 
                          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('note') border-red-500 @enderror"
                          placeholder="กรอกหมายเหตุ">{{ old('note', $user->note) }}</textarea>
                @error('note')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- รูปพนักงาน -->
            <div class="rounded-xl border border-gray-200 bg-gradient-to-b from-slate-50 to-white p-6 shadow-sm">
                <h3 class="mb-5 flex items-center gap-2 text-base font-semibold text-gray-900">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-blue-100 text-blue-600">
                        <i class="fas fa-image"></i>
                    </span>
                    รูปพนักงาน
                </h3>
                <div class="grid grid-cols-1 items-stretch gap-8 lg:grid-cols-2">
                    <div class="flex min-h-0 flex-col">
                        <span class="mb-3 block text-sm font-medium text-gray-700">
                            <i class="fas fa-camera mr-2 text-blue-600"></i>
                            รูปปัจจุบัน
                        </span>
                        <div class="flex min-h-[220px] flex-1 flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 bg-gray-50/90 px-4 py-8 text-center transition-colors hover:border-blue-400 hover:bg-blue-50/50 md:min-h-[240px]">
                            <x-user-avatar :user="$user" :size="160" shape="rounded-xl" class="shadow-md ring-4 ring-white" />
                            <p class="mt-5 max-w-xs text-xs leading-relaxed text-gray-500">
                                รูปที่บันทึกในระบบ — หากยังไม่มีรูปจะแสดงไอคอนสีน้ำเงินแบบเดิม
                            </p>
                        </div>
                    </div>
                    <div class="flex min-h-0 flex-col">
                        <label for="user-avatar-input" class="mb-3 block text-sm font-medium text-gray-700">
                            <i class="fas fa-cloud-upload-alt mr-2 text-blue-600"></i>
                            อัปโหลดรูปใหม่
                        </label>
                        @include('users.partials.avatar-drop-upload', ['tallZone' => true])
                        @if($user->webAvatarUrl())
                            <label class="mt-4 flex cursor-pointer items-start gap-2 rounded-lg border border-red-100 bg-red-50/60 px-3 py-2.5 text-left transition hover:bg-red-50">
                                <input type="checkbox" name="remove_avatar" value="1" class="mt-0.5 rounded border-gray-300 text-red-600 shadow-sm focus:border-red-300 focus:ring focus:ring-red-200 focus:ring-opacity-50">
                                <span class="text-sm text-gray-800"><span class="font-medium text-red-800">ลบรูปพนักงาน</span><br><span class="text-xs text-gray-600">กลับเป็น avatar เริ่มต้น (บันทึกแล้วจึงมีผล)</span></span>
                            </label>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Password -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-lock mr-2 text-red-600"></i>
                        รหัสผ่านใหม่
                    </label>
                    <input type="password" id="password" name="password" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('password') border-red-500 @enderror"
                           placeholder="กรอกรหัสผ่านใหม่ (เว้นว่างไว้หากไม่ต้องการเปลี่ยน)">
                    <p class="mt-2 text-sm text-gray-500">เว้นว่างไว้หากไม่ต้องการเปลี่ยนรหัสผ่าน</p>
                    @error('password')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-lock mr-2 text-red-600"></i>
                        ยืนยันรหัสผ่านใหม่
                    </label>
                    <input type="password" id="password_confirmation" name="password_confirmation" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('password_confirmation') border-red-500 @enderror"
                           placeholder="ยืนยันรหัสผ่านใหม่">
                    @error('password_confirmation')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Role (เดียว) + แผนกหลายรายการ -->
            @php
                $selectedDeptIds = old('department_ids', $user->departments->pluck('dep_id')->all() ?: ($user->user_level ? [$user->user_level] : []));
                $currentRoleId = old('role_id', optional($user->roles->first())->id);
            @endphp
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="role_id" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-user-tag mr-2 text-purple-600"></i>
                        บทบาท/สิทธิ์ *
                    </label>
                    <select id="role_id" name="role_id"
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('role_id') border-red-500 @enderror" required>
                        <option value="">เลือกบทบาท</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" {{ (string) $currentRoleId === (string) $role->id ? 'selected' : '' }}>
                                {{ $role->name }}@if($role->description) — {{ $role->description }}@endif
                            </option>
                        @endforeach
                    </select>
                    @error('role_id')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <span class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-building mr-2 text-blue-600"></i>
                        แผนก/ตำแหน่ง * <span class="font-normal text-gray-500">(เลือกได้หลายรายการ)</span>
                    </span>
                    <div class="border border-gray-300 rounded-lg p-3 max-h-64 overflow-y-auto space-y-2 @error('department_ids') border-red-500 @enderror">
                        @php $selectedDeptIdSet = collect($selectedDeptIds)->map(fn ($id) => (string) $id)->all(); @endphp
                        @foreach($departments as $department)
                            <label class="flex items-start gap-2 text-sm text-gray-800 cursor-pointer hover:bg-gray-50 rounded px-1 py-0.5">
                                <input type="checkbox" name="department_ids[]" value="{{ $department->dep_id }}"
                                       class="mt-0.5 rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50"
                                       {{ in_array((string) $department->dep_id, $selectedDeptIdSet, true) ? 'checked' : '' }}>
                                <span>
                                    <span class="font-medium">{{ $department->dep_id }}</span>
                                    — {{ $department->dep_name }}
                                    @if($department->note)
                                        <span class="text-gray-500">({{ $department->note }})</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-1 text-xs text-gray-500">คอลัมน์แผนกหลักในระบบจะใช้รหัสแผนกแรกตามลำดับรายการในกล่องนี้ที่ถูกเลือก (ลำดับตามชื่อแผนก)</p>
                    @error('department_ids')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                    @error('department_ids.*')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Status -->
            <div>
                <label class="flex items-center">
                    <input type="checkbox" name="inactive" value="1" {{ old('inactive', $user->inactive) ? 'checked' : '' }} 
                           class="rounded border-gray-300 text-red-600 shadow-sm focus:border-red-300 focus:ring focus:ring-red-200 focus:ring-opacity-50">
                    <span class="ml-2 text-sm text-gray-700">
                        <i class="fas fa-ban mr-1 text-red-600"></i>
                        ระงับการใช้งานบัญชีนี้
                    </span>
                </label>
            </div>

            <!-- Other Positions of Same Person -->
            @php
                $otherPositions = \App\Models\User::where('uname', $user->uname)
                    ->where('id', '!=', $user->id)
                    ->with('department')
                    ->get();
            @endphp
            @if($otherPositions->count() > 0)
            <div class="bg-blue-50 rounded-lg p-4 border border-blue-200">
                <h4 class="text-sm font-medium text-blue-800 mb-3">
                    <i class="fas fa-users mr-2"></i>
                    ตำแหน่งอื่นของพนักงานคนเดียวกัน
                </h4>
                <div class="space-y-2">
                    @foreach($otherPositions as $position)
                        <div class="flex items-center justify-between p-2 bg-white rounded border border-blue-100">
                            <div class="flex items-center space-x-2">
                                <i class="fas fa-user-tag text-blue-500 text-sm"></i>
                                <span class="text-sm text-gray-700">
                                    @if($position->department)
                                        {{ $position->department->dep_id }} - {{ $position->department->dep_name }}
                                    @else
                                        ตำแหน่งที่ {{ $position->user_level }}
                                    @endif
                                </span>
                                <span class="text-xs text-gray-500">
                                    (รหัส: {{ $position->user_code ?: 'ไม่ระบุ' }})
                                </span>
                            </div>
                            <a href="{{ route('users.show', $position) }}" 
                               class="text-blue-600 hover:text-blue-800 text-xs font-medium">
                                ดูรายละเอียด
                            </a>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Current Information Display -->
            <div class="bg-gray-50 rounded-lg p-4">
                <h4 class="text-sm font-medium text-gray-700 mb-3">
                    <i class="fas fa-info-circle mr-2"></i>
                    ข้อมูลปัจจุบัน
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-gray-500">สร้างเมื่อ:</span>
                        <span class="text-gray-900 ml-2">@datetime($user->created_at)</span>
                    </div>
                    <div>
                        <span class="text-gray-500">อัปเดตล่าสุด:</span>
                        <span class="text-gray-900 ml-2">@datetime($user->updated_at)</span>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
                <a href="{{ route('users.show', $user) }}" 
                   class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                    <i class="fas fa-times mr-2"></i>
                    ยกเลิก
                </a>
                <button type="submit" 
                        class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-save mr-2"></i>
                    บันทึกการเปลี่ยนแปลง
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Password strength indicator
    document.getElementById('password').addEventListener('input', function() {
        const password = this.value;
        if (password.length > 0) {
            const strength = getPasswordStrength(password);
            updatePasswordStrengthIndicator(strength);
        }
    });

    function getPasswordStrength(password) {
        let strength = 0;
        if (password.length >= 8) strength++;
        if (/[a-z]/.test(password)) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^A-Za-z0-9]/.test(password)) strength++;
        
        return strength;
    }

    function updatePasswordStrengthIndicator(strength) {
        // You can add visual password strength indicator here
        console.log('Password strength:', strength);
    }

    // Form validation
    document.querySelector('form').addEventListener('submit', function(e) {
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('password_confirmation').value;
        
        if (password && password !== confirmPassword) {
            e.preventDefault();
            Swal.fire({
                title: 'รหัสผ่านไม่ตรงกัน',
                text: 'กรุณาตรวจสอบรหัสผ่านและยืนยันรหัสผ่านให้ตรงกัน',
                icon: 'warning'
            });
            return;
        }
        
        if (password && password.length < 8) {
            e.preventDefault();
            Swal.fire({
                title: 'รหัสผ่านไม่ถูกต้อง',
                text: 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร',
                icon: 'warning'
            });
            return;
        }

        const deptChecked = document.querySelectorAll('input[name="department_ids[]"]:checked').length;
        if (deptChecked < 1) {
            e.preventDefault();
            Swal.fire({
                title: 'เลือกแผนก/ตำแหน่ง',
                text: 'กรุณาเลือกอย่างน้อยหนึ่งแผนกหรือตำแหน่ง',
                icon: 'warning'
            });
        }
    });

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
