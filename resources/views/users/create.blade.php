@extends('layouts.app')

@section('title', 'เพิ่มผู้ใช้งานใหม่ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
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
        <form action="{{ route('users.store') }}" method="POST" class="space-y-6">
            @csrf
            
            <!-- Basic Information -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Username -->
                <div>
                    <label for="uname" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-user mr-2 text-blue-600"></i>
                        ชื่อผู้ใช้ *
                    </label>
                    <input type="text" id="uname" name="uname" value="{{ old('uname') }}" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('uname') border-red-500 @enderror"
                           placeholder="กรอกชื่อผู้ใช้" required>
                    <p class="mt-1 text-sm text-gray-500">
                        <i class="fas fa-info-circle mr-1"></i>
                        ชื่อผู้ใช้สามารถซ้ำกันได้ในตำแหน่งที่ต่างกัน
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
                    <input type="text" id="phone" name="phone" value="{{ old('phone') }}" 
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
                    <input type="text" id="user_code" name="user_code" value="{{ old('user_code') }}" 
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
                          placeholder="กรอกหมายเหตุ">{{ old('note') }}</textarea>
                @error('note')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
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

            <!-- Role and Department Selection -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Role Selection (Authorization) -->
                <div>
                    <label for="user_level" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-user-tag mr-2 text-purple-600"></i>
                        ระดับผู้ใช้ *
                    </label>
                    <select id="user_level" name="user_level" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('user_level') border-red-500 @enderror" required>
                        <option value="">เลือกระดับผู้ใช้</option>
                        <option value="3" {{ old('user_level') == 3 ? 'selected' : '' }}>
                            ผู้ดูแลระบบ - สิทธิ์สูงสุดในการจัดการระบบ
                        </option>
                        <option value="2" {{ old('user_level') == 2 ? 'selected' : '' }}>
                            ผู้จัดการ - จัดการข้อมูลและผู้ใช้
                        </option>
                        <option value="1" {{ old('user_level') == 1 ? 'selected' : '' }}>
                            เจ้าหน้าที่ - บันทึกและดูข้อมูลตามหน้าที่
                        </option>
                        <option value="0" {{ old('user_level') == 0 ? 'selected' : '' }}>
                            ผู้ใช้ - ดูข้อมูลได้เท่านั้น
                        </option>
                    </select>
                    @error('user_level')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Department Selection (Organization) -->
                <div>
                    <label for="user_level" class="block text-sm font-medium text-gray-700 mb-3">
                        <i class="fas fa-building mr-2 text-blue-600"></i>
                        แผนก/ตำแหน่ง *
                    </label>
                    <select id="user_level" name="user_level" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('user_level') border-red-500 @enderror" required>
                        <option value="">เลือกแผนก/ตำแหน่ง</option>
                        @foreach($departments as $department)
                            <option value="{{ $department->dep_id }}" {{ old('user_level') == $department->dep_id ? 'selected' : '' }}>
                                {{ $department->dep_id }} - {{ $department->dep_name }}
                                @if($department->note)
                                    ({{ $department->note }})
                                @endif
                            </option>
                        @endforeach
                    </select>
                    @error('user_level')
                        <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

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
@endpush
