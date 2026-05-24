@extends('layouts.app')

@section('title', 'แก้ไขโรงกำจัดมูลฝอย - TES Group')

@section('content')
<div class="p-6">
    @include('factories.partials.save-success-alert')
    <!-- Page Header -->
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไขโรงกำจัดมูลฝอย</h2>
                <p class="text-gray-600">แก้ไขข้อมูลโรงกำจัดมูลฝอย: {{ $factory->shot_name }}</p>
            </div>
            <div class="flex space-x-2">
                <a href="{{ route('factories.show', $factory->id) }}" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                    <i class="fas fa-eye mr-2"></i>
                    ดูข้อมูล
                </a>
                <a href="{{ route('factories.index') }}" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
            </div>
        </div>
    </div>

    <!-- Form -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200">
        <form method="POST" action="{{ route('factories.update', $factory->id) }}">
            @csrf
            @method('PUT')
            @include('partials.form-return-to')
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- ชื่อย่อ -->
                    <div>
                        <label for="shot_name" class="block text-sm font-medium text-gray-700 mb-2">
                            ชื่อย่อ <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="shot_name" 
                               name="shot_name" 
                               value="{{ old('shot_name', $factory->shot_name) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('shot_name') border-red-500 @enderror"
                               placeholder="เช่น โรงกำจัดกรุงเทพ"
                               required>
                        @error('shot_name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- ชื่อเต็ม -->
                    <div>
                        <label for="full_name" class="block text-sm font-medium text-gray-700 mb-2">
                            ชื่อเต็ม <span class="text-red-500">*</span>
                        </label>
                        <input type="text" 
                               id="full_name" 
                               name="full_name" 
                               value="{{ old('full_name', $factory->full_name) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('full_name') border-red-500 @enderror"
                               placeholder="เช่น โรงกำจัดมูลฝอยกรุงเทพมหานคร"
                               required>
                        @error('full_name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- รหัสโรงงาน -->
                    <div>
                        <label for="factory_code" class="block text-sm font-medium text-gray-700 mb-2">
                            รหัสโรงงาน
                        </label>
                        <input type="text" 
                               id="factory_code" 
                               name="factory_code" 
                               value="{{ old('factory_code', $factory->factory_code) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('factory_code') border-red-500 @enderror"
                               placeholder="เช่น FAC001"
                               maxlength="10">
                        @error('factory_code')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- เขตพื้นที่ -->
                    <div>
                        <label for="parent_zone_id" class="block text-sm font-medium text-gray-700 mb-2">
                            เขตพื้นที่
                        </label>
                        <select id="parent_zone_id" 
                                name="parent_zone_id"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('parent_zone_id') border-red-500 @enderror">
                            <option value="">เลือกเขตพื้นที่</option>
                            @foreach($parentZones as $zone)
                                <option value="{{ $zone->id }}" {{ old('parent_zone_id', $factory->parent_zone_id) == $zone->id ? 'selected' : '' }}>
                                    {{ $zone->parent_zone_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('parent_zone_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- สถานะ -->
                    <div>
                        <label for="inactive" class="block text-sm font-medium text-gray-700 mb-2">
                            สถานะ <span class="text-red-500">*</span>
                        </label>
                        <select id="inactive" 
                                name="inactive"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('inactive') border-red-500 @enderror"
                                required>
                            <option value="0" {{ old('inactive', $factory->inactive) == 0 ? 'selected' : '' }}>ใช้งาน</option>
                            <option value="1" {{ old('inactive', $factory->inactive) == 1 ? 'selected' : '' }}>หยุดใช้งาน</option>
                        </select>
                        @error('inactive')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- ที่อยู่ -->
                    <div class="md:col-span-2">
                        <label for="address" class="block text-sm font-medium text-gray-700 mb-2">
                            ที่อยู่
                        </label>
                        <textarea id="address" 
                                  name="address" 
                                  rows="3"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('address') border-red-500 @enderror"
                                  placeholder="ที่อยู่ของโรงกำจัดมูลฝอย">{{ old('address', $factory->address) }}</textarea>
                        @error('address')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- เบอร์โทรศัพท์ -->
                    <div>
                        <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">
                            เบอร์โทรศัพท์
                        </label>
                        <input type="text" 
                               id="phone" 
                               name="phone" 
                               value="{{ old('phone', $factory->phone) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('phone') border-red-500 @enderror"
                               placeholder="เช่น 02-123-4567"
                               maxlength="100">
                        @error('phone')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- เบอร์แฟกซ์ -->
                    <div>
                        <label for="fax" class="block text-sm font-medium text-gray-700 mb-2">
                            เบอร์แฟกซ์
                        </label>
                        <input type="text" 
                               id="fax" 
                               name="fax" 
                               value="{{ old('fax', $factory->fax) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('fax') border-red-500 @enderror"
                               placeholder="เช่น 02-123-4568"
                               maxlength="100">
                        @error('fax')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- ละติจูด -->
                    <div>
                        <label for="latitude" class="block text-sm font-medium text-gray-700 mb-2">
                            ละติจูด
                        </label>
                        <input type="text" 
                               id="latitude" 
                               name="latitude" 
                               value="{{ old('latitude', $factory->latitude) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('latitude') border-red-500 @enderror"
                               placeholder="เช่น 13.7563"
                               maxlength="50">
                        @error('latitude')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- ลองจิจูด -->
                    <div>
                        <label for="longitude" class="block text-sm font-medium text-gray-700 mb-2">
                            ลองจิจูด
                        </label>
                        <input type="text" 
                               id="longitude" 
                               name="longitude" 
                               value="{{ old('longitude', $factory->longitude) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('longitude') border-red-500 @enderror"
                               placeholder="เช่น 100.5018"
                               maxlength="50">
                        @error('longitude')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- หมายเหตุ -->
                    <div class="md:col-span-2">
                        <label for="note" class="block text-sm font-medium text-gray-700 mb-2">
                            หมายเหตุ
                        </label>
                        <textarea id="note" 
                                  name="note" 
                                  rows="3"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('note') border-red-500 @enderror"
                                  placeholder="หมายเหตุเพิ่มเติม">{{ old('note', $factory->note) }}</textarea>
                        @error('note')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="flex items-center justify-end space-x-4 mt-8 pt-6 border-t border-gray-200">
                    <a href="{{ route('factories.show', $factory->id) }}" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition-colors">
                        ยกเลิก
                    </a>
                    <button type="submit" class="px-6 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors">
                        <i class="fas fa-save mr-2"></i>
                        บันทึกการเปลี่ยนแปลง
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection