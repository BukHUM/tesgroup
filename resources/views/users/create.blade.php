@extends('layouts.app')

@section('title', 'เพิ่มผู้ใช้งานใหม่ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">เพิ่มผู้ใช้งานใหม่</h2>
                <p class="text-gray-600">เพิ่มผู้ใช้งานใหม่เข้าสู่ระบบ</p>
            </div>
            <a href="{{ route('users.index') }}" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>
                กลับ
            </a>
        </div>
    </div>

    <!-- Form -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <form action="{{ route('users.store') }}" method="POST" enctype="multipart/form-data" class="space-y-6">
            @csrf
            @include('partials.form-return-to', ['fallback' => route('users.index', session('users.index.last_query', []))])
            
            <!-- Basic Information -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Username -->
                <div>
                    <label for="uname" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-user mr-2 text-blue-600"></i>
                        ชื่อผู้ใช้ *
                    </label>
                    <input type="text" id="uname" name="uname" value="{{ old('uname') }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg uppercase focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('uname') border-red-500 @enderror"
                           placeholder="กรอกชื่อผู้ใช้" required>
                    <p class="mt-1 text-sm text-gray-500">
                        <i class="fas fa-info-circle mr-1"></i>
                        ชื่อสำหรับเข้าใช้งานระบบ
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
                    <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}" 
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
                    <input type="email" id="email" name="email" value="{{ old('email') }}" 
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
                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}"
                           data-phone-format
                           inputmode="numeric" autocomplete="tel" maxlength="12"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('phone') border-red-500 @enderror"
                           placeholder="08x-xxx-xxxx">
                    @error('phone')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- User Code -->
                <div>
                    <label for="user_code" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-code mr-2 text-indigo-600"></i>
                        รหัสพนักงาน <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="user_code" name="user_code" value="{{ old('user_code') }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg uppercase focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('user_code') border-red-500 @enderror"
                           placeholder="เช่น EPM025" required>
                    <p class="mt-1 text-sm text-gray-500">ใช้สร้างบัตร QR อัตโนมัติเป็น EMP-รหัสพนักงาน เมื่อบันทึก</p>
                    @error('user_code')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            <div class="rounded-lg border border-gray-200 bg-slate-50/50 p-5">
                <h3 class="text-sm font-semibold text-gray-900 mb-4">
                    <i class="fas fa-qrcode text-indigo-600 mr-2"></i>บัตร QR พนักงาน (ตัวอย่าง)
                </h3>
                @include('users.partials.form-qr-fields', ['user' => null])
            </div>

            <!-- Note -->
            <div>
                <label for="note" class="block text-sm font-medium text-gray-700 mb-3">
                    <i class="fas fa-sticky-note mr-2 text-gray-600"></i>
                    หมายเหตุ
                </label>
                <textarea id="note" name="note" rows="3" 
                          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('note') border-red-500 @enderror"
                          placeholder="กรอกหมายเหตุ">{{ old('note') }}</textarea>
                @error('note')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- รูปพนักงาน -->
            <div>
                @include('users.partials.avatar-drop-upload', [
                    'heading' => 'รูปพนักงาน',
                    'showCameraIcon' => true,
                    'optionalLine' => 'ไม่บังคับ',
                ])
            </div>

            <!-- Password -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="password" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-lock mr-2 text-red-600"></i>
                        รหัสผ่าน *
                    </label>
                    <input type="password" id="password" name="password" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('password') border-red-500 @enderror"
                           placeholder="กรอกรหัสผ่าน (อย่างน้อย 8 ตัวอักษร)" required>
                    @error('password')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-lock mr-2 text-red-600"></i>
                        ยืนยันรหัสผ่าน *
                    </label>
                    <input type="password" id="password_confirmation" name="password_confirmation" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('password_confirmation') border-red-500 @enderror"
                           placeholder="ยืนยันรหัสผ่าน" required>
                    @error('password_confirmation')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Role (เดียว) + แผนกหลายรายการ -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label for="role_id" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-user-tag mr-2 text-purple-600"></i>
                        บทบาท/สิทธิ์ @if($canAssignRoles ?? true)<span class="text-red-500">*</span>@endif
                    </label>
                    @if($canAssignRoles ?? true)
                        <select id="role_id" name="role_id"
                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('role_id') border-red-500 @enderror" required>
                            <option value="">เลือกบทบาท</option>
                            @foreach($roles as $role)
                                <option value="{{ $role->id }}" {{ (string) old('role_id') === (string) $role->id ? 'selected' : '' }}>
                                    {{ $role->name }}@if($role->description) — {{ $role->description }}@endif
                                </option>
                            @endforeach
                        </select>
                    @else
                        <div class="w-full px-4 py-2 border border-gray-200 rounded-lg bg-gray-50 text-sm text-gray-600">
                            <i class="fas fa-lock mr-1 text-gray-400"></i>
                            บัญชีของคุณไม่มีสิทธิ์กำหนดบทบาท — ระบบจะใช้บทบาทเริ่มต้น (ผู้ใช้งาน) เมื่อสร้างบัญชี
                        </div>
                    @endif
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
                        @php $createDeptIdSet = collect(old('department_ids', []))->map(fn ($id) => (string) $id)->all(); @endphp
                        @foreach($departments as $department)
                            <label class="flex items-start gap-2 text-sm text-gray-800 cursor-pointer hover:bg-gray-50 rounded px-1 py-0.5">
                                <input type="checkbox" name="department_ids[]" value="{{ $department->dep_id }}"
                                       data-work-route-required="{{ in_array((string) $department->dep_id, array_map('strval', config('user_work_routes.required_department_ids', ['101', '501'])), true) ? '1' : '0' }}"
                                       class="mt-0.5 rounded border-gray-300 text-blue-600 shadow-sm focus:border-blue-300 focus:ring focus:ring-blue-200 focus:ring-opacity-50"
                                       {{ in_array((string) $department->dep_id, $createDeptIdSet, true) ? 'checked' : '' }}>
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

            @php
                $fc = 'w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
                $fe = 'mt-1.5 text-sm text-red-600';
                $createDeptIds = (array) old('department_ids', []);
            @endphp
            @include('users.partials.work-route-fields', [
                'routeZones' => $routeZones,
                'selectedRouteZoneIds' => old('route_zone_ids', []),
                'requiresWorkRoutes' => \App\Support\UserWorkRoutePolicy::departmentIdsRequireRoutes($createDeptIds),
                'fc' => $fc,
                'fe' => $fe,
            ])

            @include('users.partials.factory-assignment-fields', [
                'factories' => $factories,
                'selectedFactoryIds' => old('factory_ids', []),
                'requiresWorkRoutes' => \App\Support\UserWorkRoutePolicy::departmentIdsRequireRoutes($createDeptIds),
                'fc' => $fc,
                'fe' => $fe,
            ])

            @php
                $fl = 'mb-2 block text-sm font-medium text-gray-700';
                $fh = 'mt-2 text-xs text-gray-500';
                $fg = 'gap-5';
            @endphp
            @include('users.partials.form-mobile-login', compact('fc', 'fl', 'fe', 'fh', 'fg'))

            <!-- Status -->
            <div>
                <label class="flex items-center">
                    <input type="checkbox" name="inactive" value="1" {{ old('inactive') ? 'checked' : '' }} 
                           class="rounded border-gray-300 text-red-600 shadow-sm focus:border-red-300 focus:ring focus:ring-red-200 focus:ring-opacity-50">
                    <span class="ml-2 text-sm text-gray-700">
                        <i class="fas fa-ban mr-1 text-red-600"></i>
                        ระงับการใช้งานบัญชีนี้
                    </span>
                </label>
            </div>

            <!-- Action Buttons -->
            <div class="flex justify-end space-x-4 pt-6 border-t border-gray-200">
                <a href="{{ route('users.index') }}" 
                   class="px-6 py-3 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                    <i class="fas fa-times mr-2"></i>
                    ยกเลิก
                </a>
                <button type="submit" 
                        class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-save mr-2"></i>
                    บันทึกข้อมูล
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('partials.bind-phone-input-script')
<script>
    // Password strength indicator
    document.getElementById('password').addEventListener('input', function() {
        const password = this.value;
        const strength = getPasswordStrength(password);
        updatePasswordStrengthIndicator(strength);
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
        
        if (password !== confirmPassword) {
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
            return;
        }

        if (typeof window.userFormDepartmentIdsRequireWorkRoutes === 'function'
            && window.userFormDepartmentIdsRequireWorkRoutes()) {
            const routeChecked = document.querySelectorAll('input[name="route_zone_ids[]"]:checked').length;
            if (routeChecked < 1) {
                e.preventDefault();
                Swal.fire({
                    title: 'เลือกสายงาน',
                    text: 'พนักงานเก็บขน/ขับรถ ต้องเลือกอย่างน้อยหนึ่งสายงาน',
                    icon: 'warning'
                });
                return;
            }
            const factoryChecked = document.querySelectorAll('input[name="factory_ids[]"]:checked').length;
            if (factoryChecked < 1) {
                e.preventDefault();
                Swal.fire({
                    title: 'เลือกโรoงกำจัด',
                    text: 'พนักงานเก็บขน/ขับรถ ต้องเลือกอย่างน้อยหนึ่งโรoงกำจัด',
                    icon: 'warning'
                });
            }
        }
    });

    // Show success message if redirected from store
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
@include('users.partials.form-qr-script')
@include('users.partials.uppercase-identifiers-script')
@endpush
