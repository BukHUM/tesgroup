@extends('layouts.app')

@section('title', 'ดูรายละเอียด - TES Group')

@section('content')
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        @if(!empty($isArchived))
            <div class="mb-4 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700">
                <i class="fas fa-archive mr-2"></i>
                รายการนี้อยู่ใน Archive (อ่านอย่างเดียว) — ข้อมูลยังปรากฏในรายงานเมื่อเลือกช่วงวันที่ที่ครอบคลุม
            </div>
        @endif
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">รายละเอียดการขนส่ง</h2>
                <p class="text-gray-600">รหัสรายการ: {{ $transaction->ref_no ?? 'TN-' . str_pad($transaction->id, 6, '0', STR_PAD_LEFT) }}</p>
            </div>
            <div class="flex flex-wrap gap-3">
                @unless(!empty($isArchived))
                @if($transaction->request_edit_by && !$transaction->approve_edit_by)
                    <span class="bg-yellow-100 text-yellow-800 px-4 py-2 rounded-lg border border-yellow-200">
                        <i class="fas fa-clock mr-2"></i>
                        รอการอนุมัติแก้ไข
                    </span>
                @elseif($transaction->approve_edit_by && !$transaction->edit_by)
                    <a href="{{ route('transactions.edit', $transaction->id) }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors shadow-sm border border-blue-700">
                        <i class="fas fa-edit mr-2"></i>
                        แก้ไขข้อมูล (อนุมัติแล้ว)
                    </a>
                @elseif(!$transaction->request_edit_by && !$transaction->approve_edit_by && !$transaction->edit_by)
                    <a href="{{ route('transactions.edit', $transaction->id) }}" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition-colors shadow-sm border border-blue-700">
                        <i class="fas fa-edit mr-2"></i>
                        แก้ไข
                    </a>
                @endif
                
                @if(!$transaction->request_edit_by && !$transaction->approve_edit_by && !$transaction->edit_by)
                    <button onclick="showRequestEditModal()" class="px-4 py-2 rounded-lg hover:opacity-90 transition-colors shadow-sm border-2 border-orange-600 font-semibold" style="background-color: #f97316 !important; color: white !important;">
                        <i class="fas fa-hand-paper mr-2"></i>
                        ขออนุมัติแก้ไข
                    </button>
                @endif
                
                @if($transaction->request_edit_by && !$transaction->approve_edit_by && auth()->user()->user_level >= 3)
                    <button onclick="showApproveEditModal()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors shadow-sm border border-green-700">
                        <i class="fas fa-check mr-2"></i>
                        อนุมัติการแก้ไข
                    </button>
                @endif
                
                <button onclick="showAddDetailModal()" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition-colors shadow-sm border border-purple-700">
                    <i class="fas fa-plus mr-2"></i>
                    เพิ่มรายละเอียด
                </button>
                
                <button onclick="showSignatureModal()" class="px-4 py-2 rounded-lg hover:opacity-90 transition-colors shadow-sm border-2 border-indigo-700 font-semibold" style="background-color: #4f46e5 !important; color: white !important;">
                    <i class="fas fa-signature mr-2"></i>
                    เพิ่มลายเซ็นต์
                </button>
                @endunless
                
                <a href="{{ route('transactions.index') }}" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-200 transition-colors shadow-sm">
                    <i class="fas fa-arrow-left mr-2"></i>
                    กลับ
                </a>
            </div>
        </div>
    </div>

    <!-- Basic Information -->
    <div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
            <i class="fas fa-info-circle mr-2 text-blue-600"></i>
            ข้อมูลพื้นฐาน
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-4">
                <div class="flex justify-between items-center">
                    <span class="text-gray-600 flex items-center">
                        <i class="fas fa-hashtag mr-2 text-blue-600"></i>
                        รหัสรายการ:
                    </span>
                    <span class="font-semibold text-gray-900">{{ $transaction->ref_no ?? 'TN-' . str_pad($transaction->id, 6, '0', STR_PAD_LEFT) }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-gray-600 flex items-center">
                        <i class="fas fa-calendar mr-2 text-blue-600"></i>
                        วันที่:
                    </span>
                    <span class="font-semibold text-gray-900">{{ $transaction->doc_date->format('d/m/Y') }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-gray-600 flex items-center">
                        <i class="fas fa-info-circle mr-2 text-blue-600"></i>
                        สถานะ:
                    </span>
                    <span class="px-3 py-1 text-sm font-semibold rounded-full 
                        @if($transaction->inactive == 1) bg-red-100 text-red-800
                        @elseif($transaction->time_out) bg-green-100 text-green-800
                        @elseif($transaction->time_in) bg-blue-100 text-blue-800
                        @else bg-yellow-100 text-yellow-800 @endif">
                        @if($transaction->inactive == 1) ถูกยกเลิก
                        @elseif($transaction->time_out) เสร็จสิ้น
                        @elseif($transaction->time_in) กำลังดำเนินการ
                        @else รอการดำเนินการ @endif
                    </span>
                </div>
            </div>
            <div class="space-y-4">
                @if($transaction->note)
                <div>
                    <span class="text-gray-600 flex items-center mb-2">
                        <i class="fas fa-file-alt mr-2 text-gray-600"></i>
                        หมายเหตุ:
                    </span>
                    <p class="text-gray-900 bg-gray-50 p-3 rounded-lg border">{{ $transaction->note }}</p>
                </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Location Information -->
    <div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
            <i class="fas fa-map-marker-alt mr-2 text-green-600"></i>
            ข้อมูลสถานที่
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="space-y-4">
                <div class="flex justify-between items-center">
                    <span class="text-gray-600 flex items-center">
                        <i class="fas fa-hospital mr-2 text-blue-600"></i>
                        โรงพยาบาล:
                    </span>
                    <span class="font-semibold text-gray-900">{{ $transaction->hospital->hospital_name ?? 'ไม่ระบุ' }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-gray-600 flex items-center">
                        <i class="fas fa-industry mr-2 text-orange-600"></i>
                        โรงงาน:
                    </span>
                    <span class="font-semibold text-gray-900">{{ $transaction->factory->full_name ?? 'ไม่ระบุ' }}</span>
                </div>
                <div class="flex justify-between items-center">
                    <span class="text-gray-600 flex items-center">
                        <i class="fas fa-truck mr-2 text-purple-600"></i>
                        รถ:
                    </span>
                    <span class="font-semibold text-gray-900">{{ $transaction->car->car_no ?? 'ไม่ระบุ' }}</span>
                </div>
            </div>
            <div class="space-y-4">
                <div>
                    <span class="text-gray-600 flex items-center mb-2">
                        <i class="fas fa-clock mr-2 text-gray-600"></i>
                        เวลาทำงาน:
                    </span>
                    <div class="space-y-2">
                        @if($transaction->time_in)
                        <div class="flex items-center">
                            <i class="fas fa-sign-in-alt text-green-600 mr-2"></i>
                            <span class="text-sm text-gray-700">เข้า: {{ $transaction->time_in }}</span>
                        </div>
                        @endif
                        @if($transaction->time_out)
                        <div class="flex items-center">
                            <i class="fas fa-sign-out-alt text-red-600 mr-2"></i>
                            <span class="text-sm text-gray-700">ออก: {{ $transaction->time_out }}</span>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Personnel Information -->
    <div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
            <i class="fas fa-users mr-2 text-purple-600"></i>
            ข้อมูลบุคลากร
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <h4 class="font-semibold text-gray-700 mb-3 flex items-center">
                    <i class="fas fa-user mr-2 text-blue-600"></i>
                    คนขับรถ
                </h4>
                <div class="flex items-center bg-blue-50 p-4 rounded-lg border border-blue-200">
                    <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                        <i class="fas fa-user text-blue-600"></i>
                    </div>
                    <div>
                        <p class="font-semibold text-gray-900">{{ $transaction->driver->full_name ?? 'ไม่ระบุ' }}</p>
                        <p class="text-sm text-gray-500">ID: {{ $transaction->driver_id }}</p>
                    </div>
                </div>
            </div>
            <div>
                <h4 class="font-semibold text-gray-700 mb-3 flex items-center">
                    <i class="fas fa-users mr-2 text-green-600"></i>
                    พนักงานเก็บขน
                </h4>
                <div class="space-y-2">
                    @if($transaction->worker_id1)
                    <div class="flex items-center bg-green-50 p-3 rounded-lg border border-green-200">
                        <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-user text-green-600 text-sm"></i>
                        </div>
                        <span class="text-sm font-medium text-gray-900">{{ $transaction->worker1->full_name ?? 'ไม่ระบุ' }}</span>
                    </div>
                    @endif
                    @if($transaction->worker_id2)
                    <div class="flex items-center bg-green-50 p-3 rounded-lg border border-green-200">
                        <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-user text-green-600 text-sm"></i>
                        </div>
                        <span class="text-sm font-medium text-gray-900">{{ $transaction->worker2->full_name ?? 'ไม่ระบุ' }}</span>
                    </div>
                    @endif
                    @if($transaction->worker_id3)
                    <div class="flex items-center bg-green-50 p-3 rounded-lg border border-green-200">
                        <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-user text-green-600 text-sm"></i>
                        </div>
                        <span class="text-sm font-medium text-gray-900">{{ $transaction->worker3->full_name ?? 'ไม่ระบุ' }}</span>
                    </div>
                    @endif
                    @if($transaction->worker_id4)
                    <div class="flex items-center bg-green-50 p-3 rounded-lg border border-green-200">
                        <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-user text-green-600 text-sm"></i>
                        </div>
                        <span class="text-sm font-medium text-gray-900">{{ $transaction->worker4->full_name ?? 'ไม่ระบุ' }}</span>
                    </div>
                    @endif
                    @if($transaction->worker_id5)
                    <div class="flex items-center bg-green-50 p-3 rounded-lg border border-green-200">
                        <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                            <i class="fas fa-user text-green-600 text-sm"></i>
                        </div>
                        <span class="text-sm font-medium text-gray-900">{{ $transaction->worker5->full_name ?? 'ไม่ระบุ' }}</span>
                    </div>
                    @endif
                    @if(!$transaction->worker_id1 && !$transaction->worker_id2 && !$transaction->worker_id3 && !$transaction->worker_id4 && !$transaction->worker_id5)
                    <div class="text-center text-gray-500 py-4">
                        <i class="fas fa-user-slash text-2xl mb-2"></i>
                        <p>ไม่มีพนักงานเก็บขน</p>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Waste and Tank Information -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        <!-- Waste Information -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-trash mr-2 text-red-600"></i>
                ข้อมูลขยะ
            </h3>
            <div class="space-y-4">
                <div>
                    <h4 class="font-semibold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-biohazard mr-2 text-red-600"></i>
                        ประเภทขยะ
                    </h4>
                    <div class="flex items-center bg-red-50 p-4 rounded-lg border border-red-200">
                        <div class="w-12 h-12 bg-red-100 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-biohazard text-red-600"></i>
                        </div>
                        <div>
                            <p class="font-semibold text-gray-900">{{ $transaction->wasteType->waste_name ?? 'ไม่ระบุ' }}</p>
                            <p class="text-sm text-gray-500">ID: {{ $transaction->waste_type_id }}</p>
                        </div>
                    </div>
                </div>
                <div>
                    <h4 class="font-semibold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-list mr-2 text-blue-600"></i>
                        จำนวนรายการ
                    </h4>
                    <div class="flex items-center bg-blue-50 p-4 rounded-lg border border-blue-200">
                        <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-list text-blue-600"></i>
                        </div>
                        <div>
                            <p class="font-semibold text-gray-900">{{ $transaction->qty }} รายการ</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tank Management Information -->
        <div class="bg-white rounded-lg border border-gray-200 p-6">
            <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                <i class="fas fa-truck mr-2 text-orange-600"></i>
                ข้อมูลการขนย้ายถังมูลฝอย
            </h3>
            <div class="space-y-4">
                <div>
                    <h4 class="font-semibold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-truck mr-2 text-orange-600"></i>
                        สถานะการขนย้ายถัง
                    </h4>
                    <div class="flex items-center bg-orange-50 p-4 rounded-lg border border-orange-200">
                        <div class="w-12 h-12 bg-orange-100 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-truck text-orange-600"></i>
                        </div>
                        <div>
                            <p class="font-semibold text-gray-900">
                                @if($transaction->tankcar == 'N')
                                    1. ห้ามขนย้ายถัง
                                @elseif($transaction->tankcar == 'Y')
                                    2. ต้องนำถังขึ้นรถ
                                @elseif($transaction->tankcar == 'X')
                                    3. นำถังขึ้นรถ-บางถัง
                                @else
                                    ไม่ระบุ
                                @endif
                            </p>
                        </div>
                    </div>
                </div>
                @if($transaction->tankcar == 'N' && $transaction->qty > 0)
                <div>
                    <h4 class="font-semibold text-gray-700 mb-2 flex items-center">
                        <i class="fas fa-list mr-2 text-blue-600"></i>
                        จำนวนถัง ขึ้น-ลง
                    </h4>
                    <div class="flex items-center bg-blue-50 p-4 rounded-lg border border-blue-200">
                        <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center mr-4">
                            <i class="fas fa-list text-blue-600"></i>
                        </div>
                        <div>
                            <p class="font-semibold text-gray-900">{{ $transaction->qty }} ถัง</p>
                        </div>
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
        
    <!-- Plan and Contract Information -->
    @if($transaction->plan_id || $transaction->contract_id || $transaction->tn_contract_id || $transaction->plan_group || $transaction->tank_ids)
    <div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
            <i class="fas fa-cog mr-2 text-gray-600"></i>
            ข้อมูลเพิ่มเติม
        </h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            @if($transaction->plan_id || $transaction->plan_group)
            <div>
                <h4 class="font-semibold text-gray-700 mb-3 flex items-center">
                    <i class="fas fa-calendar-check mr-2 text-indigo-600"></i>
                    ข้อมูลแผนงาน
                </h4>
                <div class="space-y-3">
                    @if($transaction->plan_id)
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">รหัสแผนงาน:</span>
                        <span class="font-semibold text-gray-900">{{ $transaction->plan_id }}</span>
                    </div>
                    @endif
                    @if($transaction->plan_group)
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">กลุ่มแผนงาน:</span>
                        <span class="font-semibold text-gray-900">{{ $transaction->plan_group }}</span>
                    </div>
                    @endif
                </div>
            </div>
            @endif
            
            @if($transaction->contract_id || $transaction->tn_contract_id)
            <div>
                <h4 class="font-semibold text-gray-700 mb-3 flex items-center">
                    <i class="fas fa-file-contract mr-2 text-green-600"></i>
                    ข้อมูลสัญญา
                </h4>
                <div class="space-y-3">
                    @if($transaction->contract_id)
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">รหัสสัญญา:</span>
                        <span class="font-semibold text-gray-900">{{ $transaction->contract_id }}</span>
                    </div>
                    @endif
                    @if($transaction->tn_contract_id)
                    <div class="flex justify-between items-center">
                        <span class="text-gray-600">รหัสสัญญา TN:</span>
                        <span class="font-semibold text-gray-900">{{ $transaction->tn_contract_id }}</span>
                    </div>
                    @endif
                </div>
            </div>
            @endif
            
            @if($transaction->tank_ids)
            <div class="md:col-span-2">
                <h4 class="font-semibold text-gray-700 mb-3 flex items-center">
                    <i class="fas fa-qrcode mr-2 text-purple-600"></i>
                    รหัสถัง
                </h4>
                <div class="bg-purple-50 p-4 rounded-lg border border-purple-200">
                    <p class="font-semibold text-gray-900">{{ $transaction->tank_ids }}</p>
                </div>
            </div>
            @endif
        </div>
    </div>
    @endif

    <!-- Transaction Details -->
    @if($transaction->details->count() > 0)
    <div class="bg-white rounded-lg border border-gray-200 mb-6">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800 flex items-center">
                <i class="fas fa-list-alt mr-2 text-indigo-600"></i>
                รายละเอียดการขนส่ง
            </h3>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ลำดับ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">QR Code</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">น้ำหนักถัง</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">น้ำหนักขยะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">น้ำหนักรวม</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะสแกน</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($transaction->details as $detail)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $detail->seq }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $detail->qrcode }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($detail->tank_weight, 2) }} กก.</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($detail->waste_weight, 2) }} กก.</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($detail->tank_waste_weight, 2) }} กก.</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                {{ $detail->is_scan == 'Y' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                {{ $detail->is_scan == 'Y' ? 'สแกนแล้ว' : 'ยังไม่สแกน' }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    <!-- Signatures -->
    @if($transaction->signatures->count() > 0)
    <div class="bg-white rounded-lg border border-gray-200">
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-800 flex items-center">
                <i class="fas fa-signature mr-2 text-indigo-600"></i>
                ลายเซ็นต์
            </h3>
        </div>
        <div class="p-6">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($transaction->signatures as $signature)
                <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-semibold text-gray-900">{{ $signature->sign_name }}</h4>
                        <span class="text-sm text-gray-500 bg-white px-2 py-1 rounded-full">ลำดับ: {{ $signature->seq }}</span>
                    </div>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-600">ไฟล์:</span>
                            <span class="font-medium">{{ $signature->sign_image }}</span>
                        </div>
                        @if($signature->latitude && $signature->longitude)
                        <div class="flex justify-between">
                            <span class="text-gray-600">ตำแหน่ง:</span>
                            <span class="font-medium">{{ $signature->latitude }}, {{ $signature->longitude }}</span>
                        </div>
                        @endif
                        @if($signature->chk_address)
                        <div>
                            <span class="text-gray-600">ที่อยู่:</span>
                            <p class="text-sm mt-1 bg-white p-2 rounded border">{{ $signature->chk_address }}</p>
                        </div>
                        @endif
                        <div class="flex justify-between">
                            <span class="text-gray-600">วันที่:</span>
                            <span class="font-medium">@datetime($signature->created_at)</span>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif
</div>

<!-- Request Edit Modal -->
<div id="requestEditModal" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative min-h-screen flex items-center justify-center p-4">
        <div class="relative bg-white rounded-lg shadow-2xl border border-orange-200 max-w-md w-full mx-auto ring-1 ring-orange-100">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">ขออนุมัติแก้ไขข้อมูล</h3>
                    <button onclick="hideRequestEditModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                <form action="{{ route('transactions.request-edit', $transaction->id) }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label for="reason" class="block text-sm font-medium text-gray-700 mb-2">เหตุผลที่ขอแก้ไข</label>
                        <textarea id="reason" name="reason" rows="4" required
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                  placeholder="กรุณาระบุเหตุผลที่ต้องการแก้ไขข้อมูล..."></textarea>
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="hideRequestEditModal()" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                            ยกเลิก
                        </button>
                        <button type="submit" class="bg-orange-500 text-white px-4 py-2 rounded-lg hover:bg-orange-600 transition-colors">
                            ส่งคำขอ
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Approve Edit Modal -->
@if($transaction->request_edit_by && !$transaction->approve_edit_by)
<div id="approveEditModal" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative min-h-screen flex items-center justify-center p-4">
        <div class="relative bg-white rounded-lg shadow-2xl border border-green-200 max-w-md w-full mx-auto ring-1 ring-green-100">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">อนุมัติการแก้ไขข้อมูล</h3>
                    <button onclick="hideApproveEditModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                <form action="{{ route('transactions.approve-edit', $transaction->id) }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label for="approve_note" class="block text-sm font-medium text-gray-700 mb-2">หมายเหตุการอนุมัติ (ไม่บังคับ)</label>
                        <textarea id="approve_note" name="approve_note" rows="3"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                  placeholder="หมายเหตุเพิ่มเติม..."></textarea>
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="hideApproveEditModal()" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                            ยกเลิก
                        </button>
                        <button type="submit" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition-colors">
                            อนุมัติ
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

<!-- Add Detail Modal -->
<div id="addDetailModal" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative min-h-screen flex items-center justify-center p-4">
        <div class="relative bg-white rounded-lg shadow-2xl border border-purple-200 max-w-md w-full mx-auto ring-1 ring-purple-100">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">เพิ่มรายละเอียดการขนส่ง</h3>
                    <button onclick="hideAddDetailModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                <form id="addDetailForm">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="detail_waste_type_id" class="block text-sm font-medium text-gray-700 mb-2">ประเภทขยะ</label>
                            <select id="detail_waste_type_id" name="waste_type_id" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                                <option value="">เลือกประเภทขยะ</option>
                                @foreach(\App\Models\WasteType::active()->get() as $wasteType)
                                    <option value="{{ $wasteType->id }}">{{ $wasteType->waste_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="detail_qr_id" class="block text-sm font-medium text-gray-700 mb-2">รหัส QR</label>
                            <input type="number" id="detail_qr_id" name="qr_id" required min="1"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="detail_tank_weight" class="block text-sm font-medium text-gray-700 mb-2">น้ำหนักถัง (กก.)</label>
                            <input type="number" id="detail_tank_weight" name="tank_weight" required min="0" step="0.01"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                        </div>
                        <div>
                            <label for="detail_waste_weight" class="block text-sm font-medium text-gray-700 mb-2">น้ำหนักขยะ (กก.)</label>
                            <input type="number" id="detail_waste_weight" name="waste_weight" required min="0" step="0.01"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="detail_qrcode" class="block text-sm font-medium text-gray-700 mb-2">รหัส QR Code</label>
                        <input type="text" id="detail_qrcode" name="qrcode" maxlength="50"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="hideAddDetailModal()" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                            ยกเลิก
                        </button>
                        <button type="submit" class="bg-purple-600 text-white px-4 py-2 rounded-lg hover:bg-purple-700 transition-colors">
                            เพิ่มรายละเอียด
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Signature Modal -->
<div id="signatureModal" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative min-h-screen flex items-center justify-center p-4">
        <div class="relative bg-white rounded-lg shadow-2xl border border-indigo-200 max-w-md w-full mx-auto ring-1 ring-indigo-100">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">เพิ่มลายเซ็นต์</h3>
                    <button onclick="hideSignatureModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                <form id="signatureForm">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="sign_name" class="block text-sm font-medium text-gray-700 mb-2">ชื่อผู้ลงลายเซ็นต์</label>
                            <input type="text" id="sign_name" name="sign_name" required maxlength="50"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label for="sign_image" class="block text-sm font-medium text-gray-700 mb-2">ชื่อไฟล์ลายเซ็นต์</label>
                            <input type="text" id="sign_image" name="sign_image" required maxlength="25"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="latitude" class="block text-sm font-medium text-gray-700 mb-2">ละติจูด</label>
                            <input type="text" id="latitude" name="latitude" maxlength="25"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label for="longitude" class="block text-sm font-medium text-gray-700 mb-2">ลองจิจูด</label>
                            <input type="text" id="longitude" name="longitude" maxlength="25"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="chk_address" class="block text-sm font-medium text-gray-700 mb-2">ที่อยู่ที่ตรวจสอบ</label>
                        <textarea id="chk_address" name="chk_address" rows="3"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"></textarea>
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="hideSignatureModal()" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                            ยกเลิก
                        </button>
                        <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition-colors">
                            เพิ่มลายเซ็นต์
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function showRequestEditModal() {
    document.getElementById('requestEditModal').classList.remove('hidden');
}

function hideRequestEditModal() {
    document.getElementById('requestEditModal').classList.add('hidden');
}

function showApproveEditModal() {
    document.getElementById('approveEditModal').classList.remove('hidden');
}

function hideApproveEditModal() {
    document.getElementById('approveEditModal').classList.add('hidden');
}

function showAddDetailModal() {
    document.getElementById('addDetailModal').classList.remove('hidden');
}

function hideAddDetailModal() {
    document.getElementById('addDetailModal').classList.add('hidden');
    document.getElementById('addDetailForm').reset();
}

function showSignatureModal() {
    document.getElementById('signatureModal').classList.remove('hidden');
}

function hideSignatureModal() {
    document.getElementById('signatureModal').classList.add('hidden');
    document.getElementById('signatureForm').reset();
}

// Handle add detail form submission
document.getElementById('addDetailForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    fetch('{{ route("transactions.add-detail", $transaction->id) }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            hideAddDetailModal();
            location.reload(); // Reload to show new detail
        } else {
            alert('เกิดข้อผิดพลาด: ' + result.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('เกิดข้อผิดพลาดในการเพิ่มรายละเอียด');
    });
});

// Handle signature form submission
document.getElementById('signatureForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    fetch('{{ route("transactions.add-signature", $transaction->id) }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            hideSignatureModal();
            location.reload(); // Reload to show new signature
        } else {
            alert('เกิดข้อผิดพลาด: ' + result.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('เกิดข้อผิดพลาดในการเพิ่มลายเซ็นต์');
    });
});

// Close modal when clicking outside
document.addEventListener('click', function(event) {
    const requestModal = document.getElementById('requestEditModal');
    const approveModal = document.getElementById('approveEditModal');
    const addDetailModal = document.getElementById('addDetailModal');
    const signatureModal = document.getElementById('signatureModal');
    
    if (event.target === requestModal) {
        hideRequestEditModal();
    }
    if (event.target === approveModal) {
        hideApproveEditModal();
    }
    if (event.target === addDetailModal) {
        hideAddDetailModal();
    }
    if (event.target === signatureModal) {
        hideSignatureModal();
    }
});
</script>
@endpush
@endsection
