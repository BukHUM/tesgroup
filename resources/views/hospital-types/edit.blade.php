@extends('layouts.app')

@section('title', 'แก้ไขประเภทโรงพยาบาล - TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไขประเภทโรงพยาบาล</h2>
                <p class="text-gray-600">แก้ไข: <span class="font-medium text-gray-900">{{ $hospitalType->type_name }}</span></p>
            </div>
            <a href="{{ route('hospital-types.index') }}" class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-2"></i>กลับ
            </a>
        </div>
    </div>

    @if($hospitalType->hospitals_count > 0)
        <div class="mb-6 max-w-2xl rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            มีโรงพยาบาล <strong>{{ $hospitalType->hospitals_count }}</strong> แห่งใช้ประเภทนี้ — ถ้าเปลี่ยนชื่อ ระบบจะอัปเดตชื่อประเภทในโรงพยาบาลเหล่านั้นให้อัตโนมัติ
        </div>
    @endif

    <div class="max-w-2xl">
        <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-200 bg-slate-50 px-6 py-4">
                <h3 class="text-lg font-semibold text-gray-900">ข้อมูลประเภท</h3>
            </div>
            <form method="POST" action="{{ route('hospital-types.update', $hospitalType) }}" class="p-6">
                @csrf
            @include('partials.form-return-to')
                @method('PUT')

                <div class="mb-6">
                    <label for="type_name" class="mb-2 block text-sm font-medium text-gray-700">
                        ชื่อประเภท <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="type_name" name="type_name" value="{{ old('type_name', $hospitalType->type_name) }}" required maxlength="50"
                           class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 {{ $errors->has('type_name') ? 'border-red-500 ring-red-200' : '' }}">
                </div>

                <div class="mb-6">
                    <label for="inactive" class="mb-2 block text-sm font-medium text-gray-700">
                        สถานะ <span class="text-red-500">*</span>
                    </label>
                    <select id="inactive" name="inactive" required
                            class="w-full rounded-lg border border-gray-300 px-4 py-2.5 text-sm focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 {{ $errors->has('inactive') ? 'border-red-500 ring-red-200' : '' }}">
                        <option value="0" {{ (string) old('inactive', $hospitalType->inactive) === '0' ? 'selected' : '' }}>ใช้งาน</option>
                        <option value="1" {{ (string) old('inactive', $hospitalType->inactive) === '1' ? 'selected' : '' }}>หยุดใช้งาน</option>
                    </select>
                    <p class="mt-2 text-xs text-gray-500">หยุดใช้งาน = ไม่แสดงใน dropdown แต่โรงพยาบาลเดิมยังเก็บชื่อประเภทเดิม</p>
                </div>

                <div class="flex justify-end gap-3 border-t border-gray-200 pt-6">
                    <a href="{{ route('hospital-types.index') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50">ยกเลิก</a>
                    <button type="submit" class="rounded-lg bg-primary-600 px-5 py-2.5 text-sm font-medium text-white hover:bg-primary-700">
                        <i class="fas fa-save mr-2"></i>บันทึกการเปลี่ยนแปลง
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@include('partials.validation-swal', [
    'validationSwalTitle' => 'ไม่สามารถบันทึกประเภทโรงพยาบาลได้',
    'validationSwalHint' => 'ตรวจสอบชื่อประเภท — ชื่อซ้ำจะไม่สามารถบันทึกได้',
])
