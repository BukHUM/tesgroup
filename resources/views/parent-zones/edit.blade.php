@extends('layouts.app')

@section('title', ($parentZone->isRoute() ? 'แก้ไขสายงาน' : 'แก้ไขภูมิภาค') . ' - TES Group')

@section('content')
<div class="p-6">
    @if(session('success'))
        <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
        </div>
    @endif

    @if($parentZone->isRegion())
        {{-- แก้ไขภูมิภาค — โครงเดียวกับหน้าเพิ่มภูมิภาค --}}
        <div class="tes-page-header mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไขภูมิภาค</h2>
                    <p class="text-gray-600">บันทึกชื่อและรหัสภูมิภาค (ระดับบนสุด ไม่ผูกภาคหลัก)</p>
                </div>
                <a href="{{ route('parent-zones.regions.index') }}" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>กลับ
                </a>
            </div>
        </div>

        <div class="max-w-2xl">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">ข้อมูลภูมิภาค</h3>
                </div>
                <form action="{{ route('parent-zones.update', $parentZone) }}" method="POST" class="p-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="zone_kind" value="region">

                    <div class="mb-6">
                        <label for="parent_zone_code" class="block text-sm font-medium text-gray-700 mb-2">รหัส <span class="text-gray-400">(ไม่บังคับ)</span></label>
                        <input type="text" id="parent_zone_code" name="parent_zone_code" value="{{ old('parent_zone_code', $parentZone->parent_zone_code) }}"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 @error('parent_zone_code') border-red-500 @enderror"
                               maxlength="50" placeholder="เช่น CENTRAL, P01">
                        @error('parent_zone_code')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-6">
                        <label for="parent_zone_name" class="block text-sm font-medium text-gray-700 mb-2">ชื่อภูมิภาค <span class="text-red-500">*</span></label>
                        <input type="text" id="parent_zone_name" name="parent_zone_name" value="{{ old('parent_zone_name', $parentZone->parent_zone_name) }}" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 @error('parent_zone_name') border-red-500 @enderror"
                               placeholder="เช่น ภาคกลาง">
                        @error('parent_zone_name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-6">
                        <span class="block text-sm font-medium text-gray-700 mb-2">สถานะ</span>
                        <div class="flex items-center space-x-4">
                            <label class="flex items-center">
                                <input type="radio" name="inactive" value="0" {{ old('inactive', $parentZone->inactive) == '0' ? 'checked' : '' }} class="h-4 w-4 text-primary-600 border-gray-300">
                                <span class="ml-2 text-sm text-gray-700">ใช้งาน</span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="inactive" value="1" {{ old('inactive', $parentZone->inactive) == '1' ? 'checked' : '' }} class="h-4 w-4 text-primary-600 border-gray-300">
                                <span class="ml-2 text-sm text-gray-700">หยุดใช้งาน</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3">
                        <a href="{{ route('parent-zones.regions.index') }}" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">ยกเลิก</a>
                        <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                            <i class="fas fa-save mr-2"></i>บันทึก
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @else
        {{-- แก้ไขสายงาน — โครงเดียวกับหน้าเพิ่มสายงาน --}}
        <div class="tes-page-header mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไขสายงาน</h2>
                    <p class="text-gray-600">เลือกภูมิภาค แล้วระบุ <strong>รหัสสาย</strong> และ <strong>รายละเอียดสายงาน</strong></p>
                </div>
                <a href="{{ route('parent-zones.routes.index') }}" class="bg-gray-500 text-white px-4 py-2 rounded-lg hover:bg-gray-600 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>กลับ
                </a>
            </div>
        </div>

        @if($regions->isEmpty())
            <div class="max-w-2xl rounded-lg border border-amber-200 bg-amber-50 p-6 text-amber-900">
                <p class="font-medium mb-2">ยังไม่มีภูมิภาคในระบบ</p>
                <p class="text-sm mb-4">กรุณาเพิ่มภูมิภาคก่อน</p>
                <a href="{{ route('parent-zones.regions.create') }}" class="inline-flex items-center bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 text-sm">
                    <i class="fas fa-plus mr-2"></i>เพิ่มภูมิภาค
                </a>
            </div>
        @else
        <div class="max-w-2xl">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">ข้อมูลสายงาน</h3>
                </div>
                <form action="{{ route('parent-zones.update', $parentZone) }}" method="POST" class="p-6">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="zone_kind" value="route">

                    <div class="mb-6">
                        <label for="parent_id" class="block text-sm font-medium text-gray-700 mb-2">ภูมิภาค <span class="text-red-500">*</span></label>
                        <select name="parent_id" id="parent_id" required
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 @error('parent_id') border-red-500 @enderror">
                            <option value="">— เลือกภูมิภาค —</option>
                            @foreach($regions as $r)
                                <option value="{{ $r->id }}" {{ (string) old('parent_id', $parentZone->parent_id) === (string) $r->id ? 'selected' : '' }}>{{ $r->parent_zone_name }}@if($r->parent_zone_code) ({{ $r->parent_zone_code }})@endif</option>
                            @endforeach
                        </select>
                        @error('parent_id')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-6">
                        <label for="parent_zone_code" class="block text-sm font-medium text-gray-700 mb-2">รหัสสาย <span class="text-red-500">*</span></label>
                        <input type="text" id="parent_zone_code" name="parent_zone_code" value="{{ old('parent_zone_code', $parentZone->parent_zone_code) }}" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 @error('parent_zone_code') border-red-500 @enderror"
                               maxlength="50" placeholder="เช่น 001, LINE-A">
                        @error('parent_zone_code')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-6">
                        <label for="parent_zone_name" class="block text-sm font-medium text-gray-700 mb-2">รายละเอียดสายงาน <span class="text-red-500">*</span></label>
                        <input type="text" id="parent_zone_name" name="parent_zone_name" value="{{ old('parent_zone_name', $parentZone->parent_zone_name) }}" required
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 @error('parent_zone_name') border-red-500 @enderror"
                               placeholder="เช่น สายเก็บกลางเมือง">
                        @error('parent_zone_name')
                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="mb-6">
                        <span class="block text-sm font-medium text-gray-700 mb-2">สถานะ</span>
                        <div class="flex items-center space-x-4">
                            <label class="flex items-center">
                                <input type="radio" name="inactive" value="0" {{ old('inactive', $parentZone->inactive) == '0' ? 'checked' : '' }} class="h-4 w-4 text-primary-600 border-gray-300">
                                <span class="ml-2 text-sm text-gray-700">ใช้งาน</span>
                            </label>
                            <label class="flex items-center">
                                <input type="radio" name="inactive" value="1" {{ old('inactive', $parentZone->inactive) == '1' ? 'checked' : '' }} class="h-4 w-4 text-primary-600 border-gray-300">
                                <span class="ml-2 text-sm text-gray-700">หยุดใช้งาน</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end space-x-3">
                        <a href="{{ route('parent-zones.routes.index') }}" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">ยกเลิก</a>
                        <button type="submit" class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700">
                            <i class="fas fa-save mr-2"></i>บันทึก
                        </button>
                    </div>
                </form>
            </div>
        </div>
        @endif
    @endif
</div>
@endsection
