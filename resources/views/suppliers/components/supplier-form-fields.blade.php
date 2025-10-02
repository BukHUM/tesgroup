{{-- Supplier Form Fields Component --}}
@props(['supplier' => null, 'isEdit' => false])

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <!-- Supplier Code -->
    <div>
        <label for="sup_code" class="block text-sm font-semibold text-gray-700 mb-3">
            <i class="fas fa-code mr-2 text-blue-600"></i>
            รหัสตัวแทนจำหน่าย
        </label>
        <input type="text" 
               id="sup_code" 
               name="sup_code" 
               value="{{ old('sup_code', $supplier->sup_code ?? '') }}"
               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors @error('sup_code') border-red-500 @enderror"
               placeholder="ระบุรหัสตัวแทนจำหน่าย">
        @error('sup_code')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
        @if(!$isEdit)
            <p class="mt-1 text-xs text-gray-500">ไม่บังคับ กรอกหรือไม่กรอกก็ได้</p>
        @endif
    </div>

    <!-- Supplier Name -->
    <div>
        <label for="sup_name" class="block text-sm font-semibold text-gray-700 mb-3">
            <i class="fas fa-handshake mr-2 text-blue-600"></i>
            ชื่อตัวแทนจำหน่าย <span class="text-red-500">*</span>
        </label>
        <input type="text" 
               id="sup_name" 
               name="sup_name" 
               value="{{ old('sup_name', $supplier->sup_name ?? '') }}"
               class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors @error('sup_name') border-red-500 @enderror"
               placeholder="ระบุชื่อตัวแทนจำหน่าย"
               required>
        @error('sup_name')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
        @if(!$isEdit)
            <p class="mt-1 text-xs text-gray-500">กรอกชื่อตัวแทนจำหน่ายให้ชัดเจน</p>
        @endif
    </div>

    <!-- Status -->
    <div>
        <label for="inactive" class="block text-sm font-semibold text-gray-700 mb-3">
            <i class="fas fa-toggle-on mr-2 text-blue-600"></i>
            สถานะ <span class="text-red-500">*</span>
        </label>
        <select id="inactive" 
                name="inactive" 
                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-colors @error('inactive') border-red-500 @enderror"
                required>
            <option value="0" {{ old('inactive', $supplier->inactive ?? '0') == '0' ? 'selected' : '' }}>ใช้งาน</option>
            <option value="1" {{ old('inactive', $supplier->inactive ?? '0') == '1' ? 'selected' : '' }}>หยุดใช้งาน</option>
        </select>
        @error('inactive')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
        @if(!$isEdit)
            <p class="mt-1 text-xs text-gray-500">เลือกสถานะการใช้งาน</p>
        @endif
    </div>
</div>
