@extends('layouts.app')

@section('title', 'เพิ่มภูมิภาคใหม่ - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">เพิ่มภูมิภาคใหม่</h2>
                <p class="text-gray-600">เพิ่มข้อมูลภูมิภาคและสายงานใหม่</p>
            </div>
            <a href="{{ route('parent-zones.index') }}" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>
                กลับ
            </a>
        </div>
    </div>

    <!-- Form -->
    <div class="max-w-2xl">
        <div class="bg-white rounded-lg shadow-sm border border-gray-200">
            <div class="p-6 border-b border-gray-200">
                <h3 class="text-lg font-semibold text-gray-900">ข้อมูลภูมิภาค</h3>
            </div>
            <form action="{{ route('parent-zones.store') }}" method="POST" class="p-6">
                @csrf
                
                <!-- Zone Code -->
                <div class="mb-6">
                    <label for="parent_zone_code" class="block text-sm font-medium text-gray-700 mb-2">
                        รหัสเขต <span class="text-gray-400">(ไม่บังคับ)</span>
                    </label>
                    <input type="text" 
                           id="parent_zone_code" 
                           name="parent_zone_code" 
                           value="{{ old('parent_zone_code') }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('parent_zone_code') border-red-500 @enderror"
                           placeholder="เช่น NORTH, CENTRAL, SOUTH"
                           maxlength="50">
                    @error('parent_zone_code')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Zone Name -->
                <div class="mb-6">
                    <label for="parent_zone_name" class="block text-sm font-medium text-gray-700 mb-2">
                        ชื่อเขต <span class="text-red-500">*</span>
                    </label>
                    <input type="text" 
                           id="parent_zone_name" 
                           name="parent_zone_name" 
                           value="{{ old('parent_zone_name') }}"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('parent_zone_name') border-red-500 @enderror"
                           placeholder="เช่น ภาคเหนือ, ภาคกลาง, กรุงเทพมหานคร"
                           required>
                    @error('parent_zone_name')
                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Status -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">สถานะ</label>
                    <div class="flex items-center space-x-4">
                        <label class="flex items-center">
                            <input type="radio" 
                                   name="inactive" 
                                   value="0" 
                                   {{ old('inactive', '0') == '0' ? 'checked' : '' }}
                                   class="h-4 w-4 text-primary-600 focus:ring-blue-500 border-gray-300">
                            <span class="ml-2 text-sm text-gray-700">ใช้งาน</span>
                        </label>
                        <label class="flex items-center">
                            <input type="radio" 
                                   name="inactive" 
                                   value="1" 
                                   {{ old('inactive') == '1' ? 'checked' : '' }}
                                   class="h-4 w-4 text-primary-600 focus:ring-blue-500 border-gray-300">
                            <span class="ml-2 text-sm text-gray-700">หยุดใช้งาน</span>
                        </label>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="flex justify-end space-x-3">
                    <a href="{{ route('parent-zones.index') }}" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 transition-colors">
                        ยกเลิก
                    </a>
                    <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                        <i class="fas fa-save mr-2"></i>
                        บันทึก
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
