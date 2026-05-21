@extends('layouts.app')

@section('title', 'รายละเอียดโรงพยาบาล - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">รายละเอียดโรงพยาบาล</h2>
                <p class="text-gray-600">ข้อมูลโรงพยาบาล: {{ $hospital->hospital_name }}</p>
            </div>
            <div class="flex space-x-3">
                <a href="{{ route('hospitals.edit', $hospital->id) }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors">
                    <i class="fas fa-edit mr-2"></i>
                    แก้ไขข้อมูล
                </a>
                <a href="{{ route('hospitals.index') }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Information -->
        <div class="lg:col-span-2">
            <!-- Basic Information -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">ข้อมูลพื้นฐาน</h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">ชื่อโรงพยาบาล</label>
                            <p class="text-lg font-semibold text-gray-900">{{ $hospital->hospital_name }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">สถานะ</label>
                            <span class="inline-flex px-3 py-1 text-sm font-semibold rounded-full {{ $hospital->inactive == 0 ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">
                                {{ $hospital->inactive == 0 ? 'ใช้งาน' : 'ระงับ' }}
                            </span>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">เบอร์โทรศัพท์</label>
                            <p class="text-gray-900">{{ $hospital->tel ?? 'ไม่ระบุ' }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">อีเมลหลัก</label>
                            <p class="text-gray-900">{{ $hospital->email011 ?? 'ไม่ระบุ' }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">รหัสโรงพยาบาล</label>
                            <p class="text-gray-900">{{ $hospital->hospital_code ?? 'ไม่ระบุ' }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">ประเภทโรงพยาบาล</label>
                            <p class="text-gray-900">{{ $hospital->hospital_type ?? 'ไม่ระบุ' }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">ภูมิภาค</label>
                            @php $pz = $hospital->parentZone; @endphp
                            <p class="text-gray-900">
                                @if($pz && $pz->parent_id)
                                    {{ $pz->parentZone->parent_zone_name ?? '—' }}
                                @elseif($pz)
                                    {{ $pz->parent_zone_name }}
                                @else
                                    ไม่ระบุ
                                @endif
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">สายงาน</label>
                            <p class="text-gray-900">
                                @if($pz && $pz->parent_id)
                                    {{ $pz->parent_zone_name }}
                                @elseif($pz)
                                    <span class="text-gray-500">ผูกที่ภูมิภาคโดยตรง (ยังไม่แยกสาย)</span>
                                @else
                                    ไม่ระบุ
                                @endif
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">พิกัด GPS</label>
                            <p class="text-gray-900">{{ $hospital->latitude ?? 'ไม่ระบุ' }}, {{ $hospital->longitude ?? 'ไม่ระบุ' }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">เวลาทำการ</label>
                            <p class="text-gray-900">{{ $hospital->time_in ?? 'ไม่ระบุ' }} - {{ $hospital->time_out ?? 'ไม่ระบุ' }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">ระยะเวลาสัญญา</label>
                            <p class="text-gray-900">
                                @if($hospital->contract_start_date || $hospital->contract_end_date)
                                    @if($hospital->contract_start_date)
                                        @date($hospital->contract_start_date)
                                    @else
                                        <span class="text-gray-500">—</span>
                                    @endif
                                    <span class="text-gray-400 mx-1">ถึง</span>
                                    @if($hospital->contract_end_date)
                                        @date($hospital->contract_end_date)
                                    @else
                                        <span class="text-gray-500">—</span>
                                    @endif
                                @else
                                    <span class="text-gray-500">ไม่ระบุ</span>
                                @endif
                            </p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-500 mb-1">เอกสารสัญญา</label>
                            @if($hospital->contract_document_path)
                                <p>
                                    <a href="{{ route('hospitals.contract-document', $hospital) }}" class="text-primary-600 hover:underline font-medium">
                                        <i class="fas fa-file-download mr-1"></i>{{ $hospital->contract_document_original_name ?: 'ดาวน์โหลดเอกสาร' }}
                                    </a>
                                </p>
                            @else
                                <p class="text-gray-500">ยังไม่มีไฟล์แนบ</p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            @php
                $collectionScheduleText = \App\Support\HospitalCollectionSchedule::toDisplayText(
                    is_array($hospital->collection_schedule) ? $hospital->collection_schedule : null,
                    $hospital->collection_schedule_note
                );
            @endphp
            @if($collectionScheduleText !== '')
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">รายละเอียดเวลาเข้าเก็บขน</h3>
                </div>
                <div class="p-6">
                    <p class="text-gray-900 whitespace-pre-wrap">{{ $collectionScheduleText }}</p>
                </div>
            </div>
            @endif

            <!-- Additional Information -->
            @if($hospital->note)
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 mb-6">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">หมายเหตุ</h3>
                </div>
                <div class="p-6">
                    <p class="text-gray-900">{{ $hospital->note }}</p>
                </div>
            </div>
            @endif

            <!-- Recent Transactions -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">รายการขนส่งล่าสุด</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">วันที่</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ประเภทขยะ</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">น้ำหนัก</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">2024-01-15</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">ขยะติดเชื้อ</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">45 กก.</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                                        เสร็จสิ้น
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">2024-01-14</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">ขยะอันตราย</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">32 กก.</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                        กำลังขนส่ง
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">2024-01-13</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">ขยะติดเชื้อ</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">28 กก.</td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span class="px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                        รอการขนส่ง
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
            <!-- Hospital Stats -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">สถิติโรงพยาบาล</h3>
                </div>
                <div class="p-6 space-y-4">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">รายการทั้งหมด</span>
                        <span class="text-lg font-semibold text-gray-900">156</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">รายการเสร็จสิ้น</span>
                        <span class="text-lg font-semibold text-green-600">142</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">รายการรอดำเนินการ</span>
                        <span class="text-lg font-semibold text-yellow-600">8</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-600">น้ำหนักรวม</span>
                        <span class="text-lg font-semibold text-blue-600">2,456 กก.</span>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">การดำเนินการด่วน</h3>
                </div>
                <div class="p-6 space-y-3">
                    <a href="{{ route('transactions.create') }}" class="flex items-center p-3 bg-red-50 rounded-lg hover:bg-red-100 transition-colors">
                        <div class="w-8 h-8 bg-red-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-biohazard text-red-600"></i>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900">เพิ่มขยะติดเชื้อ</p>
                            <p class="text-sm text-gray-600">บันทึกรายการใหม่</p>
                        </div>
                    </a>
                    
                    <a href="{{ route('transactions.create') }}" class="flex items-center p-3 bg-orange-50 rounded-lg hover:bg-orange-100 transition-colors">
                        <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-exclamation-triangle text-orange-600"></i>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900">เพิ่มขยะอันตราย</p>
                            <p class="text-sm text-gray-600">บันทึกรายการใหม่</p>
                        </div>
                    </a>
                    
                    <a href="{{ route('qr-codes.create') }}" class="flex items-center p-3 bg-purple-50 rounded-lg hover:bg-purple-100 transition-colors">
                        <div class="w-8 h-8 bg-purple-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-qrcode text-purple-600"></i>
                        </div>
                        <div>
                            <p class="font-medium text-gray-900">สร้าง QR Code</p>
                            <p class="text-sm text-gray-600">สำหรับถังขยะ</p>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Notes -->
            @if(isset($hospital['notes']) && $hospital['notes'])
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <div class="p-6 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">หมายเหตุ</h3>
                </div>
                <div class="p-6">
                    <p class="text-sm text-gray-600">{{ $hospital['notes'] }}</p>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection
