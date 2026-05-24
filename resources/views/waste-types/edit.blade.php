@extends('layouts.app')

@section('title', 'แก้ไขประเภทมูลฝอย - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไขประเภทมูลฝอย</h2>
                <p class="text-gray-600">แก้ไขข้อมูลประเภทมูลฝอย: {{ $wasteType->waste_name }}</p>
            </div>
            <a href="{{ route('waste-types.index') }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>
                กลับ
            </a>
        </div>
    </div>

    <!-- Form -->
    <div class="max-w-2xl">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">ข้อมูลประเภทมูลฝอย</h3>
            </div>
            
            <form method="POST" action="{{ route('waste-types.update', $wasteType->id) }}" class="p-6">
                @csrf
            @include('partials.form-return-to')
                @method('PUT')
                
                <!-- Waste Name -->
                <div class="mb-6">
                    <label for="waste_name" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="{{ $wasteType->getIcon() }} mr-2"></i>
                        ชื่อประเภทมูลฝอย <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           id="waste_name" 
                           name="waste_name" 
                           value="{{ old('waste_name', $wasteType->waste_name) }}"
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('waste_name') border-red-500 @enderror"
                           placeholder="กรอกชื่อประเภทมูลฝอย"
                           required>
                    @error('waste_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Note -->
                <div class="mb-6">
                    <label for="note" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-sticky-note text-yellow-600 mr-2"></i>
                        หมายเหตุ
                    </label>
                    <textarea id="note" 
                              name="note" 
                              rows="4"
                              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('note') border-red-500 @enderror"
                              placeholder="กรอกหมายเหตุเพิ่มเติม (ถ้ามี)">{{ old('note', $wasteType->note) }}</textarea>
                    @error('note')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Status -->
                <div class="mb-6">
                    <label for="inactive" class="block text-sm font-medium text-gray-700 mb-2">
                        <i class="fas fa-toggle-on text-green-600 mr-2"></i>
                        สถานะ <span class="text-red-500">*</span>
                    </label>
                    <select id="inactive" 
                            name="inactive" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('inactive') border-red-500 @enderror"
                            required>
                        <option value="0" {{ old('inactive', $wasteType->inactive) == 0 ? 'selected' : '' }}>ใช้งาน</option>
                        <option value="1" {{ old('inactive', $wasteType->inactive) == 1 ? 'selected' : '' }}>หยุดใช้งาน</option>
                    </select>
                    @error('inactive')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Form Actions -->
                <div class="flex items-center justify-end space-x-4 pt-6 border-t border-gray-200">
                    <a href="{{ route('waste-types.index') }}" 
                       class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        <i class="fas fa-times mr-2"></i>
                        ยกเลิก
                    </a>
                    <button type="submit" 
                            class="px-6 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                        <i class="fas fa-save mr-2"></i>
                        บันทึกการเปลี่ยนแปลง
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // Show validation errors
    @if($errors->any())
        Swal.fire({
            title: 'กรุณาตรวจสอบข้อมูล',
            text: 'มีข้อผิดพลาดในการกรอกข้อมูล กรุณาตรวจสอบและแก้ไข',
            icon: 'error',
            confirmButtonText: 'ตกลง'
        });
    @endif

    // Form validation
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form');
        const wasteNameInput = document.getElementById('waste_name');
        
        form.addEventListener('submit', function(e) {
            if (!wasteNameInput.value.trim()) {
                e.preventDefault();
                Swal.fire({
                    title: 'กรุณากรอกข้อมูล',
                    text: 'กรุณากรอกชื่อประเภทมูลฝอย',
                    icon: 'warning',
                    confirmButtonText: 'ตกลง'
                });
                wasteNameInput.focus();
                return false;
            }
        });
    });
</script>
@endpush
