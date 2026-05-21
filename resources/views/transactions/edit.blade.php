@extends('layouts.app')

@section('title', 'แก้ไขรายการ - TES Group')

@section('content')
@php
    $txTimeHtml = function ($v) {
        if ($v === null || $v === '') {
            return '';
        }
        $s = preg_replace('/\D/', '', (string) $v);
        if (strlen($s) >= 6) {
            return substr($s, 0, 2).':'.substr($s, 2, 2);
        }
        if (strlen($s) >= 4) {
            return substr($s, 0, 2).':'.substr($s, 2, 2);
        }
        $x = (string) $v;

        return strlen($x) >= 5 ? substr($x, 0, 5) : $x;
    };
    $timeInVal = $txTimeHtml(old('time_in', $transaction->time_in));
    $timeOutVal = $txTimeHtml(old('time_out', $transaction->time_out));
@endphp
<div class="p-6">
    <!-- Page Header -->
    <div class="mb-8">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">แก้ไขรายการ</h2>
                <p class="text-gray-600">รหัสรายการ: {{ $transaction->ref_no ?? 'TN-' . str_pad($transaction->id, 6, '0', STR_PAD_LEFT) }}</p>
            </div>
            <a href="{{ route('transactions.show', $transaction->id) }}" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700 transition-colors">
                <i class="fas fa-arrow-left mr-2"></i>
                กลับ
            </a>
        </div>
    </div>

    <!-- Form -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <form action="{{ route('transactions.update', $transaction->id) }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            <!-- Basic Information -->
            <div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                    <i class="fas fa-info-circle mr-2 text-blue-600"></i>
                    ข้อมูลพื้นฐาน
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="doc_date" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-calendar mr-1 text-blue-600"></i>
                            วันที่ *
                        </label>
                        <div class="relative">
                            <input type="text" id="doc_date_display" name="doc_date_display" 
                                   value="{{ $transaction->doc_date->format('d/m/Y') }}"
                                   placeholder="dd/mm/yyyy"
                                   class="w-full px-3 py-2 pr-8 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('doc_date') border-red-500 @enderror"
                                   readonly>
                            <input type="hidden" id="doc_date" name="doc_date" value="{{ $transaction->doc_date->format('Y-m-d') }}" required>
                            <div class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
                                <i class="fas fa-calendar-alt text-gray-400 text-sm"></i>
                            </div>
                        </div>
                        @error('doc_date')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="ref_no" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-hashtag mr-1 text-blue-600"></i>
                            รหัสอ้างอิง
                        </label>
                        <input type="text" id="ref_no" name="ref_no" value="{{ $transaction->ref_no }}" 
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('ref_no') border-red-500 @enderror"
                               placeholder="รหัสอ้างอิง">
                        @error('ref_no')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- สายงาน & เทมเพลตแผนเก็บขน -->
            <div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                    <i class="fas fa-route mr-2 text-indigo-600"></i>
                    สายงานและเทมเพลตแผนเก็บขน
                </h3>
                <p class="text-sm text-gray-600 mb-4">เลือกสายงานก่อน แล้วเลือกโรงพยาบาลในสายนั้น — ใช้เทมเพลตช่วยกำหนดรอบเก็บและรหัสแผนให้สอดคล้องกัน</p>
                @php
                    $editRouteId = old('route_parent_zone_id', $formRouteId ?? $transaction->route_parent_zone_id);
                    $initialRouteRow = $editRouteId !== null && $editRouteId !== ''
                        ? $parentZoneRoutes->first(fn ($r) => (string) ($r['id'] ?? '') === (string) $editRouteId)
                        : null;
                @endphp
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label for="route_search" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-road mr-1 text-indigo-600"></i>
                            สายงาน <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="text" id="route_search" name="route_search" autocomplete="off"
                                   value="{{ $initialRouteRow['label'] ?? '' }}"
                                   placeholder="พิมพ์ค้นหาสายงาน หรือคลิกเพื่อเลื่อนรายการทั้งหมด..."
                                   class="w-full px-3 py-2 pr-8 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('route_parent_zone_id') border-red-500 @enderror">
                            <input type="hidden" id="route_parent_zone_id" name="route_parent_zone_id"
                                   value="{{ $editRouteId }}"
                                   @if($initialRouteRow)
                                       data-region="{{ $initialRouteRow['region_name'] }}"
                                       data-parent="{{ $initialRouteRow['parent_id'] }}"
                                   @endif
                                   required>
                            <div class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
                                <i class="fas fa-search text-gray-400 text-sm"></i>
                            </div>
                            <div id="route_dropdown" class="absolute z-[60] w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg hidden max-h-80 overflow-y-auto">
                                <div class="p-2 text-xs text-gray-600 border-b border-gray-100 bg-gray-50 sticky top-0 z-10">
                                    <button type="button" id="route_clear_choice" class="w-full text-left hover:bg-blue-50 p-1 rounded transition-colors">
                                        <i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือกสายงาน
                                    </button>
                                </div>
                                <div id="route_suggestions"></div>
                            </div>
                        </div>
                        @error('route_parent_zone_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <span class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-globe-asia mr-1 text-teal-600"></i>
                            ภูมิภาค (แสดงอัตโนมัติจากสายงาน)
                        </span>
                        <div id="route_region_display" class="w-full px-3 py-2 border border-gray-200 rounded-lg bg-gray-50 text-gray-800 font-medium min-h-[42px] flex items-center">—</div>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label for="schedule_template_select" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-calendar-week mr-1 text-amber-600"></i>
                            เทมเพลตรอบเก็บ
                        </label>
                        <select id="schedule_template_select"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            @foreach($scheduleTemplates as $st)
                                <option value="{{ $st['code'] }}"
                                    data-plan-group="{{ $st['plan_group'] ?? '' }}"
                                    data-plan-id="{{ $st['plan_id'] ?? '' }}"
                                    data-hint="{{ $st['hint'] ?? '' }}">{{ $st['label'] }}</option>
                            @endforeach
                        </select>
                        <p id="schedule_template_hint" class="mt-1 text-xs text-gray-500"></p>
                    </div>
                    <div>
                        <label for="plan_template_select" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-clipboard-list mr-1 text-violet-600"></i>
                            เทมเพลตแผนงาน
                        </label>
                        <select id="plan_template_select"
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500">
                            @foreach($planTemplates as $pt)
                                <option value="{{ $pt['code'] }}"
                                    data-plan-group="{{ $pt['plan_group'] ?? '' }}"
                                    data-plan-id="{{ $pt['plan_id'] ?? '' }}"
                                    data-days="{{ $pt['days_label'] ?? '' }}">{{ $pt['label'] }}</option>
                            @endforeach
                        </select>
                        <p id="plan_template_hint" class="mt-1 text-xs text-gray-500"></p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="plan_id" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-hashtag mr-1 text-indigo-600"></i>
                            รหัสแผนงาน
                        </label>
                        <input type="number" id="plan_id" name="plan_id" value="{{ old('plan_id', $transaction->plan_id) }}" min="0"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('plan_id') border-red-500 @enderror">
                        @error('plan_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="plan_group" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-layer-group mr-1 text-indigo-600"></i>
                            กลุ่มแผนงาน
                        </label>
                        <input type="text" id="plan_group" name="plan_group" value="{{ old('plan_group', $transaction->plan_group) }}" maxlength="20"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('plan_group') border-red-500 @enderror">
                        @error('plan_group')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Location Information -->
            <div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                    <i class="fas fa-map-marker-alt mr-2 text-green-600"></i>
                    ข้อมูลสถานที่
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="hospital_id" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-hospital mr-1 text-blue-600"></i>
                            โรงพยาบาล *
                        </label>
                        <p id="hospital_route_hint" class="text-xs text-amber-700 mb-2 hidden"><i class="fas fa-info-circle mr-1"></i>กรุณาเลือกสายงานด้านบนก่อน จึงจะค้นหาโรงพยาบาลในสายนั้นได้</p>
                        <div class="relative">
                            <input type="text" id="hospital_search" name="hospital_search" 
                                   class="w-full px-3 py-2 pr-8 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('hospital_id') border-red-500 @enderror" 
                                   placeholder="ค้นหาโรงพยาบาล..." autocomplete="off" {{ $editRouteId ? '' : 'disabled' }}>
                            <input type="hidden" id="hospital_id" name="hospital_id" value="{{ old('hospital_id', $transaction->hospital_id) }}" required>
                            <div class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
                                <i class="fas fa-search text-gray-400 text-sm"></i>
                            </div>
                            <div id="hospital_dropdown" class="absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg hidden max-h-60 overflow-y-auto">
                                <div class="p-2 text-xs text-gray-600 border-b border-gray-100 bg-gray-50">
                                    <button type="button" class="w-full text-left hover:bg-blue-50 p-1 rounded transition-colors" data-hospital-id="" data-hospital-name="เลือกโรงพยาบาล">
                                        <i class="fas fa-hospital mr-1 text-blue-500"></i>เลือกโรงพยาบาล
                                    </button>
                                </div>
                                <div id="hospital_suggestions">
                                    <!-- Suggestions will be populated here when user types -->
                                </div>
                            </div>
                        </div>
                        @error('hospital_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror

                        <div id="hospital_contract_panel" class="mt-3 hidden rounded-lg border border-teal-200 bg-teal-50 p-3 text-sm text-teal-900">
                            <div class="font-semibold mb-1"><i class="fas fa-file-contract mr-1"></i>เวลาตามข้อมูลโรงพยาบาล / สัญญา</div>
                            <div id="hospital_contract_times_line" class="text-teal-800"></div>
                            <div id="hospital_contract_strict_line" class="mt-2 hidden text-xs font-semibold text-violet-800"></div>
                            <div id="hospital_contract_schedule_line" class="mt-2 text-teal-800 whitespace-pre-wrap text-xs"></div>
                            <button type="button" id="btn_apply_hospital_times" class="mt-2 inline-flex items-center rounded-md bg-teal-700 px-3 py-1.5 text-xs font-medium text-white hover:bg-teal-800">
                                <i class="fas fa-arrow-down mr-1"></i>นำเวลาเข้า–ออกไปใส่ในฟอร์มด้านล่าง
                            </button>
                        </div>

                        <!-- Time Information - อยู่ใต้โรงพยาบาล -->
                        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label for="time_in" class="block text-sm font-semibold text-gray-700 mb-2">
                                    <i class="fas fa-sign-in-alt mr-1 text-green-600"></i>
                                    เวลาเข้าเก็บขน <span class="text-red-500">*</span>
                                </label>
                                <input type="time" id="time_in" name="time_in" value="{{ $timeInVal }}" step="60" required
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('time_in') border-red-500 @enderror">
                                @error('time_in')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <div>
                                <label for="time_out" class="block text-sm font-semibold text-gray-700 mb-2">
                                    <i class="fas fa-sign-out-alt mr-1 text-red-600"></i>
                                    เวลาออก
                                </label>
                                <input type="time" id="time_out" name="time_out" value="{{ $timeOutVal }}" step="60"
                                       class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('time_out') border-red-500 @enderror">
                                @error('time_out')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="factory_id" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-industry mr-1 text-orange-600"></i>
                            โรงงาน *
                        </label>
                        <div class="relative">
                            <input type="text" id="factory_search" name="factory_search" 
                                   class="w-full px-3 py-2 pr-8 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('factory_id') border-red-500 @enderror" 
                                   placeholder="ค้นหาโรงงาน..." autocomplete="off">
                            <input type="hidden" id="factory_id" name="factory_id" value="{{ $transaction->factory_id }}" required>
                            <div class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
                                <i class="fas fa-search text-gray-400 text-sm"></i>
                            </div>
                            <div id="factory_dropdown" class="absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg hidden max-h-60 overflow-y-auto">
                                <div class="p-2 text-xs text-gray-600 border-b border-gray-100 bg-gray-50">
                                    <button type="button" class="w-full text-left hover:bg-blue-50 p-1 rounded transition-colors" data-factory-id="" data-factory-name="เลือกโรงงาน">
                                        <i class="fas fa-industry mr-1 text-blue-500"></i>เลือกโรงงาน
                                    </button>
                                </div>
                                <div id="factory_suggestions">
                                    <!-- Suggestions will be populated here when user types -->
                                </div>
                            </div>
                        </div>
                        @error('factory_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror

                        <!-- Waste Type - อยู่ใต้โรงงาน -->
                        <div class="mt-4">
                            <label for="waste_type_id" class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-trash mr-1 text-red-600"></i>
                                ประเภทขยะ *
                            </label>
                            <select id="waste_type_id" name="waste_type_id" 
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('waste_type_id') border-red-500 @enderror" required>
                                <option value="">เลือกประเภทขยะ</option>
                                @foreach($wasteTypes as $wasteType)
                                    <option value="{{ $wasteType->id }}" {{ $transaction->waste_type_id == $wasteType->id ? 'selected' : '' }}>
                                        {{ $wasteType->waste_name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('waste_type_id')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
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
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-4">
                    <div>
                        <label for="driver_id" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-user mr-1 text-blue-600"></i>
                            คนขับรถ *
                        </label>
                        <div class="relative">
                            <input type="text" id="driver_search" name="driver_search" 
                                   class="w-full px-3 py-2 pr-8 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('driver_id') border-red-500 @enderror" 
                                   placeholder="ค้นหาคนขับรถ..." autocomplete="off">
                            <input type="hidden" id="driver_id" name="driver_id" value="{{ $transaction->driver_id }}" required>
                            <div class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
                                <i class="fas fa-search text-gray-400 text-sm"></i>
                            </div>
                            <div id="driver_dropdown" class="absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg hidden max-h-60 overflow-y-auto">
                                <div class="p-2 text-xs text-gray-600 border-b border-gray-100 bg-gray-50">
                                    <button type="button" class="w-full text-left hover:bg-blue-50 p-1 rounded transition-colors" data-driver-id="" data-driver-name="เลือกคนขับรถ">
                                        <i class="fas fa-user mr-1 text-blue-500"></i>เลือกคนขับรถ
                                    </button>
                                </div>
                                <div id="driver_suggestions">
                                    <!-- Suggestions will be populated here when user types -->
                                </div>
                            </div>
                        </div>
                        @error('driver_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="car_id" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-truck mr-1 text-purple-600"></i>
                            รถ
                        </label>
                        <div class="relative">
                            <input type="text" id="car_search" name="car_search" 
                                   class="w-full px-3 py-2 pr-8 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('car_id') border-red-500 @enderror" 
                                   placeholder="ค้นหารถ..." autocomplete="off">
                            <input type="hidden" id="car_id" name="car_id" value="{{ $transaction->car_id }}">
                            <div class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
                                <i class="fas fa-search text-gray-400 text-sm"></i>
                            </div>
                            <div id="car_dropdown" class="absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg hidden max-h-60 overflow-y-auto">
                                <div class="p-2 text-xs text-gray-600 border-b border-gray-100 bg-gray-50">
                                    <button type="button" class="w-full text-left hover:bg-blue-50 p-1 rounded transition-colors" data-car-id="" data-car-name="เลือกรถ">
                                        <i class="fas fa-truck mr-1 text-blue-500"></i>เลือกรถ
                                    </button>
                                </div>
                                <div id="car_suggestions">
                                    <!-- Suggestions will be populated here when user types -->
                                </div>
                            </div>
                        </div>
                        @error('car_id')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tankcar" class="block text-sm font-semibold text-gray-700 mb-2">
                            <i class="fas fa-truck mr-1 text-orange-600"></i>
                            สถานะการขนย้ายถังมูลฝอย *
                        </label>
                        <select id="tankcar" name="tankcar" 
                                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('tankcar') border-red-500 @enderror" required>
                            <option value="">เลือกสถานะการขนย้ายถัง</option>
                            <option value="N" {{ $transaction->tankcar == 'N' ? 'selected' : '' }}>1. ห้ามขนย้ายถัง</option>
                            <option value="Y" {{ $transaction->tankcar == 'Y' ? 'selected' : '' }}>2. ต้องนำถังขึ้นรถ</option>
                            <option value="X" {{ $transaction->tankcar == 'X' ? 'selected' : '' }}>3. นำถังขึ้นรถ-บางถัง</option>
                        </select>
                        @error('tankcar')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <!-- Workers -->
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-3">
                        <i class="fas fa-users mr-1 text-green-600"></i>
                        พนักงานเก็บขน
                    </label>
                    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3">
                        @for($i = 1; $i <= 5; $i++)
                        <div>
                            <label for="worker_id{{ $i }}" class="block text-sm font-semibold text-gray-700 mb-2">พนักงาน {{ $i }}</label>
                            <div class="relative">
                                <input type="text" id="worker_search{{ $i }}" name="worker_search{{ $i }}" 
                                       class="w-full px-3 py-2 pr-8 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500" 
                                       placeholder="ค้นหาพนักงาน..." autocomplete="off">
                                <input type="hidden" id="worker_id{{ $i }}" name="worker_id{{ $i }}" value="{{ $transaction->{"worker_id$i"} }}">
                                <div class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
                                    <i class="fas fa-search text-gray-400 text-sm"></i>
                                </div>
                                <div id="worker_dropdown{{ $i }}" class="absolute z-50 w-full mt-1 bg-white border border-gray-300 rounded-lg shadow-lg hidden max-h-60 overflow-y-auto">
                                    <div class="p-2 text-xs text-gray-600 border-b border-gray-100 bg-gray-50">
                                        <button type="button" class="w-full text-left hover:bg-blue-50 p-1 rounded transition-colors" data-worker-id="" data-worker-name="เลือกพนักงาน">
                                            <i class="fas fa-user mr-1 text-blue-500"></i>เลือกพนักงาน
                                        </button>
                                    </div>
                                    <div id="worker_suggestions{{ $i }}">
                                        <!-- Suggestions will be populated here when user types -->
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endfor
                    </div>
                </div>
            </div>

            <!-- Tank Quantity Field (Hidden by default) -->
            <div id="qty-field" style="display: none;" class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4 flex items-center">
                    <i class="fas fa-list mr-2 text-blue-600"></i>
                    จำนวนถัง ขึ้น-ลง
                </h3>
                <div>
                    <label for="qty" class="block text-sm font-semibold text-gray-700 mb-2">
                        <i class="fas fa-list mr-1 text-blue-600"></i>
                        จำนวนถัง ขึ้น-ลง
                    </label>
                    <input type="number" id="qty" name="qty" value="{{ $transaction->qty }}" min="0"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('qty') border-red-500 @enderror">
                    @error('qty')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Optional Information (Collapsible) -->
            <div class="bg-white rounded-lg border border-gray-200 p-6 mb-6">
                <button type="button" onclick="toggleOptionalInfo()" class="w-full flex items-center justify-between text-left mb-4">
                    <h3 class="text-lg font-semibold text-gray-800 flex items-center">
                        <i class="fas fa-cog mr-2 text-gray-600"></i>
                        ข้อมูลเพิ่มเติม (ไม่บังคับ)
                    </h3>
                    <i id="optional-info-icon" class="fas fa-chevron-down text-gray-400 transition-transform duration-200"></i>
                </button>
                
                <div id="optional-info-content" class="hidden space-y-6">
                    <!-- Contract Information -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="contract_id" class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-file-contract mr-1 text-green-600"></i>
                                รหัสสัญญา
                            </label>
                            <input type="number" id="contract_id" name="contract_id" value="{{ $transaction->contract_id }}" min="0"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('contract_id') border-red-500 @enderror">
                            @error('contract_id')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="tn_contract_id" class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-file-signature mr-1 text-green-600"></i>
                                รหัสสัญญา TN
                            </label>
                            <input type="number" id="tn_contract_id" name="tn_contract_id" value="{{ $transaction->tn_contract_id }}" min="0"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('tn_contract_id') border-red-500 @enderror">
                            @error('tn_contract_id')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <!-- Additional Information -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="tank_ids" class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-qrcode mr-1 text-purple-600"></i>
                                รหัสถัง
                            </label>
                            <input type="text" id="tank_ids" name="tank_ids" value="{{ $transaction->tank_ids }}" 
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('tank_ids') border-red-500 @enderror">
                            @error('tank_ids')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="note" class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-file-alt mr-1 text-gray-600"></i>
                                หมายเหตุ
                            </label>
                            <textarea id="note" name="note" rows="3" 
                                      class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('note') border-red-500 @enderror">{{ $transaction->note }}</textarea>
                            @error('note')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="flex justify-end space-x-4">
                <a href="{{ route('transactions.show', $transaction->id) }}" class="bg-white text-gray-700 px-4 py-2 rounded-lg border border-gray-300 hover:bg-gray-50 transition-colors">
                    <i class="fas fa-times mr-2"></i>
                    ยกเลิก
                </a>
                <button type="submit" class="bg-primary-600 text-white px-4 py-2 rounded-lg hover:bg-primary-700 transition-colors">
                    <i class="fas fa-save mr-2"></i>
                    บันทึกการแก้ไข
                </button>
            </div>
        </form>
    </div>
</div>

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // ตั้งค่า Flatpickr สำหรับ doc_date
    const docDateInput = document.getElementById('doc_date_display');
    const docDateHidden = document.getElementById('doc_date');
    
    if (docDateInput) {
        flatpickr(docDateInput, {
            dateFormat: "d/m/Y",
            altInput: false,
            allowInput: true,
            clickOpens: true,
            onChange: function(selectedDates, dateStr, instance) {
                if (selectedDates.length > 0) {
                    // แปลงเป็น Y-m-d สำหรับ hidden input
                    const isoDate = selectedDates[0].toISOString().split('T')[0];
                    docDateHidden.value = isoDate;
                } else {
                    docDateHidden.value = '';
                }
            }
        });
    }

    const tankcarSelect = document.getElementById('tankcar');
    const qtyField = document.getElementById('qty-field');
    const qtyInput = document.getElementById('qty');
    
    function toggleQtyField() {
        if (tankcarSelect.value === 'N') {
            qtyField.style.display = 'block';
            qtyInput.required = true;
        } else {
            qtyField.style.display = 'none';
            qtyInput.required = false;
            qtyInput.value = 0;
        }
    }
    
    tankcarSelect.addEventListener('change', toggleQtyField);
    
    // Initial check
    toggleQtyField();
    
    // Accordion functions
    window.toggleOptionalInfo = function() {
        const content = document.getElementById('optional-info-content');
        const icon = document.getElementById('optional-info-icon');
        
        if (content.classList.contains('hidden')) {
            content.classList.remove('hidden');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
        } else {
            content.classList.add('hidden');
            icon.classList.remove('fa-chevron-up');
            icon.classList.add('fa-chevron-down');
        }
    }
    
    // ข้อมูลทั้งหมด (จาก PHP)
    const allHospitals = {!! json_encode($hospitals) !!};
    const allFactories = {!! json_encode($factories) !!};
    const allUsers = {!! json_encode($users) !!};
    const allCars = {!! json_encode($cars ?? []) !!};
    const allRoutes = {!! json_encode($parentZoneRoutes) !!};

    const routeHidden = document.getElementById('route_parent_zone_id');
    const routeSearchInput = document.getElementById('route_search');
    const regionDisp = document.getElementById('route_region_display');
    const hospitalSearch = document.getElementById('hospital_search');
    const hospitalHint = document.getElementById('hospital_route_hint');
    const contractPanel = document.getElementById('hospital_contract_panel');
    const contractTimesLine = document.getElementById('hospital_contract_times_line');
    const contractScheduleLine = document.getElementById('hospital_contract_schedule_line');
    const contractStrictLine = document.getElementById('hospital_contract_strict_line');

    function getSelectedRouteContext() {
        if (!routeHidden || !routeHidden.value) {
            return { routeId: 0, regionId: 0, regionName: '' };
        }
        const routeId = parseInt(routeHidden.value, 10) || 0;
        const regionId = parseInt(routeHidden.getAttribute('data-parent') || '0', 10) || 0;
        const regionName = routeHidden.getAttribute('data-region') || '';
        return { routeId, regionId, regionName };
    }

    function normalizeTimeForInput(val) {
        if (val === null || val === undefined || val === '') return '';
        const s = String(val).trim();
        if (/^\d{6}$/.test(s)) {
            return s.slice(0, 2) + ':' + s.slice(2, 4) + ':' + s.slice(4, 6);
        }
        if (/^\d{4}$/.test(s)) {
            return s.slice(0, 2) + ':' + s.slice(2, 4);
        }
        return s;
    }

    function timeForHtmlInput(val) {
        const n = normalizeTimeForInput(val);
        if (!n) return '';
        return n.length >= 8 ? n.slice(0, 5) : (n.length === 5 ? n : n);
    }

    function updateHospitalContractPanel(item) {
        if (!contractPanel) return;
        if (!item || !item.id) {
            contractPanel.classList.add('hidden');
            return;
        }
        const tin = item.time_in;
        const tout = item.time_out;
        const note = item.collection_schedule_note;
        const strict = !!item.collection_schedule_strict;
        const hasAny = (tin && String(tin).trim()) || (tout && String(tout).trim()) || (note && String(note).trim()) || strict;
        if (!hasAny) {
            contractPanel.classList.add('hidden');
            return;
        }
        contractPanel.classList.remove('hidden');
        let line = '';
        if (tin || tout) {
            line = 'เวลาในข้อมูลลูกค้า: เข้า ' + (tin ? normalizeTimeForInput(tin).slice(0, 8) : '—') + ' / ออก ' + (tout ? normalizeTimeForInput(tout).slice(0, 8) : '—');
        } else {
            line = 'ไม่ได้ระบุช่วงเวลาในข้อมูลลูกค้า';
        }
        if (contractTimesLine) contractTimesLine.textContent = line;
        if (contractStrictLine) {
            if (strict) {
                contractStrictLine.textContent = 'โรงพยาบาลนี้กำหนด: ต้องเข้าเก็บตามเวลาที่กำหนดเท่านั้น';
                contractStrictLine.classList.remove('hidden');
            } else {
                contractStrictLine.textContent = '';
                contractStrictLine.classList.add('hidden');
            }
        }
        if (contractScheduleLine) contractScheduleLine.textContent = note ? ('รอบ/เงื่อนไขจากข้อมูลลูกค้า: ' + String(note)) : '';
    }

    window.__lastPickedHospital = null;

    const btnApplyHospTimes = document.getElementById('btn_apply_hospital_times');
    if (btnApplyHospTimes) {
        btnApplyHospTimes.addEventListener('click', function() {
            const item = window.__lastPickedHospital;
            if (!item) return;
            const ti = document.getElementById('time_in');
            const to = document.getElementById('time_out');
            const a = timeForHtmlInput(item.time_in);
            const b = timeForHtmlInput(item.time_out);
            if (a) ti.value = a;
            if (b) to.value = b;
        });
    }

    function syncRouteUi() {
        if (!routeHidden || !regionDisp || !hospitalSearch) return;
        const { routeId, regionName } = getSelectedRouteContext();
        const has = routeId > 0;
        regionDisp.textContent = has ? regionName : '—';
        hospitalSearch.disabled = !has;
        if (hospitalHint) hospitalHint.classList.toggle('hidden', has);
        if (!has) {
            hospitalSearch.value = '';
            const hid = document.getElementById('hospital_id');
            if (hid) hid.value = '';
            window.__lastPickedHospital = null;
            if (contractPanel) contractPanel.classList.add('hidden');
        }
    }

    function applyRouteChangeSideEffects() {
        syncRouteUi();
        const hid = document.getElementById('hospital_id');
        if (!hid || !hid.value) return;
        const { routeId, regionId } = getSelectedRouteContext();
        const h = allHospitals.find(x => String(x.id) === String(hid.value));
        if (!h) return;
        const pz = h.parent_zone_id != null ? parseInt(h.parent_zone_id, 10) : NaN;
        const ok = routeId && (pz === routeId || (regionId > 0 && pz === regionId));
        if (!ok) {
            hid.value = '';
            hospitalSearch.value = '';
            updateHospitalContractPanel(null);
        }
    }

    syncRouteUi();

    const stSel = document.getElementById('schedule_template_select');
    if (stSel) {
        stSel.addEventListener('change', function() {
            const opt = this.selectedOptions[0];
            const hint = document.getElementById('schedule_template_hint');
            if (hint) hint.textContent = opt.getAttribute('data-hint') || '';
            if (!this.value) return;
            const pg = opt.getAttribute('data-plan-group');
            const pid = opt.getAttribute('data-plan-id');
            if (pg) document.getElementById('plan_group').value = pg;
            if (pid) document.getElementById('plan_id').value = pid;
        });
    }
    const ptSel = document.getElementById('plan_template_select');
    if (ptSel) {
        ptSel.addEventListener('change', function() {
            const opt = this.selectedOptions[0];
            const hint = document.getElementById('plan_template_hint');
            if (hint) hint.textContent = opt.getAttribute('data-days') || '';
            if (!this.value) return;
            const pg = opt.getAttribute('data-plan-group');
            const pid = opt.getAttribute('data-plan-id');
            if (pg) document.getElementById('plan_group').value = pg;
            if (pid) document.getElementById('plan_id').value = pid;
        });
    }

    // กรองข้อมูลคนขับรถและพนักงาน
    const allDrivers = allUsers.filter(user => {
        const level = String(user.user_level);
        return level === '501' || level === '501.0';
    });
    const allWorkers = allUsers.filter(user => {
        const level = String(user.user_level);
        return level === '101' || level === '101.0';
    });

    function hospitalMatchesRoute(item) {
        const { routeId, regionId } = getSelectedRouteContext();
        if (!routeId) return false;
        const pz = item.parent_zone_id != null ? parseInt(item.parent_zone_id, 10) : NaN;
        return pz === routeId || (regionId > 0 && pz === regionId);
    }

    // Searchable dropdown functionality
    function initSearchableDropdown(searchInputId, dropdownId, hiddenInputId, suggestionsId, dataArray, type) {
        const searchInput = document.getElementById(searchInputId);
        const dropdown = document.getElementById(dropdownId);
        const hiddenInput = document.getElementById(hiddenInputId);
        const suggestions = document.getElementById(suggestionsId);

        // Show dropdown on focus (สายงาน: แสดงรายการทั้งหมดพร้อม scrollbar เมื่อยังไม่พิมพ์)
        searchInput.addEventListener('focus', function() {
            dropdown.classList.remove('hidden');
            if (type === 'route') {
                searchInput.dispatchEvent(new Event('input'));
            }
        });

        // Hide dropdown when clicking outside
        document.addEventListener('click', function(e) {
            if (!searchInput.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.add('hidden');
                suggestions.innerHTML = '';
            }
        });

        // Search functionality
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();

            suggestions.innerHTML = '';

            if (type !== 'route' && searchTerm.length === 0) {
                return;
            }

            const filteredData = dataArray.filter(item => {
                if (type === 'hospital') {
                    if (!hospitalMatchesRoute(item)) return false;
                    return item.hospital_name.toLowerCase().includes(searchTerm) ||
                           item.id.toString().includes(searchTerm);
                } else if (type === 'factory') {
                    return item.full_name.toLowerCase().includes(searchTerm) ||
                           item.id.toString().includes(searchTerm);
                } else if (type === 'driver' || type === 'worker') {
                    return item.full_name.toLowerCase().includes(searchTerm) ||
                           item.id.toString().includes(searchTerm) ||
                           (item.uname && item.uname.toLowerCase().includes(searchTerm)) ||
                           (item.user_code && item.user_code.toLowerCase().includes(searchTerm));
                } else if (type === 'car') {
                    return item.car_no.toLowerCase().includes(searchTerm) ||
                           item.id.toString().includes(searchTerm);
                } else if (type === 'route') {
                    if (searchTerm.length === 0) return true;
                    const lab = (item.label || '').toLowerCase();
                    const reg = (item.region_name || '').toLowerCase();
                    return lab.includes(searchTerm) || reg.includes(searchTerm) || String(item.id).includes(searchTerm);
                }
                return false;
            });
            
            // แสดง suggestions
            if (filteredData.length > 0) {
                filteredData.forEach(item => {
                    const suggestionDiv = document.createElement('div');
                    suggestionDiv.className = 'p-3 hover:bg-blue-50 cursor-pointer border-b border-gray-50 last:border-b-0 transition-all duration-200 hover:shadow-sm';
                    
                    let dataId, dataName, iconClass, iconText, searchField;
                    
                    if (type === 'hospital') {
                        dataId = item.id;
                        dataName = item.hospital_name;
                        searchField = item.hospital_name;
                        iconClass = 'fas fa-hospital';
                        iconText = 'โรงพยาบาล';
                    } else if (type === 'factory') {
                        dataId = item.id;
                        dataName = item.full_name;
                        searchField = item.full_name;
                        iconClass = 'fas fa-industry';
                        iconText = 'โรงงาน';
                    } else if (type === 'driver') {
                        dataId = item.id;
                        dataName = item.full_name;
                        searchField = item.full_name;
                        iconClass = 'fas fa-user';
                        iconText = 'คนขับรถ';
                    } else if (type === 'car') {
                        dataId = item.id;
                        dataName = item.car_no;
                        searchField = item.car_no;
                        iconClass = 'fas fa-truck';
                        iconText = 'รถ';
                    } else if (type === 'route') {
                        dataId = item.id;
                        dataName = item.label;
                        searchField = item.label;
                        iconClass = 'fas fa-road';
                        iconText = 'สายงาน';
                    } else if (type === 'worker') {
                        dataId = item.id;
                        dataName = item.full_name;
                        searchField = item.full_name;
                        iconClass = 'fas fa-user';
                        iconText = 'พนักงาน';
                    }
                    
                    suggestionDiv.setAttribute(`data-${type}-id`, dataId);
                    suggestionDiv.setAttribute(`data-${type}-name`, dataName);
                    
                    // ฟังก์ชันไฮไลท์ keyword
                    function highlightKeyword(text, keyword) {
                        if (!keyword) return text;
                        const regex = new RegExp(`(${keyword.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
                        return text.replace(regex, '<mark class="bg-yellow-200 text-yellow-800 px-1 rounded font-semibold">$1</mark>');
                    }
                    
                    const highlightedName = highlightKeyword(dataName, searchTerm);
                    const highlightedId = highlightKeyword(dataId.toString(), searchTerm);

                    let additionalInfo = '';
                    if (type === 'driver' || type === 'worker') {
                        const uname = item.uname ? `<span class="bg-gray-100 px-2 py-1 rounded-full text-xs mr-1">ชื่อผู้ใช้: ${highlightKeyword(item.uname, searchTerm)}</span>` : '';
                        const userCode = item.user_code ? `<span class="bg-blue-100 px-2 py-1 rounded-full text-xs">รหัส: ${highlightKeyword(item.user_code, searchTerm)}</span>` : '';
                        additionalInfo = `<div class="flex flex-wrap gap-1 mt-1">${uname}${userCode}</div>`;
                    }

                    let metaLines;
                    if (type === 'route') {
                        const highlightedRegion = highlightKeyword(String(item.region_name || '—'), searchTerm);
                        metaLines = `<div class="text-xs text-gray-500 group-hover:text-blue-600 transition-colors duration-200">ภูมิภาค: ${highlightedRegion}</div><div class="text-xs text-gray-500 group-hover:text-blue-600 transition-colors duration-200">${iconText} (ID: ${highlightedId})</div>`;
                    } else {
                        metaLines = `<div class="text-xs text-gray-500 group-hover:text-blue-600 transition-colors duration-200">${iconText} (ID: ${highlightedId})</div>${additionalInfo}`;
                    }

                    suggestionDiv.innerHTML = `
                        <div class="flex items-center group">
                            <div class="w-10 h-10 bg-gradient-to-br from-blue-100 to-blue-200 rounded-full flex items-center justify-center mr-3 shadow-sm group-hover:shadow-md transition-shadow duration-200">
                                <i class="${iconClass} text-blue-600 text-sm"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="font-medium text-gray-800 group-hover:text-blue-700 transition-colors duration-200">${highlightedName}</div>
                                ${metaLines}
                            </div>
                            <div class="ml-2 opacity-0 group-hover:opacity-100 transition-opacity duration-200">
                                <i class="fas fa-arrow-right text-blue-500 text-xs"></i>
                            </div>
                        </div>
                    `;
                    
                    // เพิ่ม event listener สำหรับการคลิก
                    suggestionDiv.addEventListener('click', function() {
                        const id = this.getAttribute(`data-${type}-id`);
                        const name = this.getAttribute(`data-${type}-name`);
                        
                        // อัปเดต hidden input
                        hiddenInput.value = id;
                        
                        // อัปเดต display input
                        searchInput.value = name;
                        
                        // ซ่อน dropdown
                        dropdown.classList.add('hidden');
                        suggestions.innerHTML = '';

                        if (type === 'hospital') {
                            const picked = dataArray.find(x => String(x.id) === String(id));
                            window.__lastPickedHospital = picked || null;
                            updateHospitalContractPanel(picked || null);
                        }
                        if (type === 'route') {
                            if (id) {
                                const picked = dataArray.find(x => String(x.id) === String(id));
                                if (picked) {
                                    hiddenInput.setAttribute('data-region', picked.region_name || '');
                                    hiddenInput.setAttribute('data-parent', picked.parent_id != null ? String(picked.parent_id) : '');
                                }
                            } else {
                                hiddenInput.removeAttribute('data-region');
                                hiddenInput.removeAttribute('data-parent');
                            }
                            applyRouteChangeSideEffects();
                        }
                    });
                    
                    suggestions.appendChild(suggestionDiv);
                });
            } else {
                // แสดงข้อความไม่พบผลลัพธ์
                const noResultsDiv = document.createElement('div');
                noResultsDiv.className = 'p-8 text-center text-gray-500';
                
                let tipText = 'เคล็ดลับ: ลองค้นหาด้วย ID หรือชื่อบางส่วน';
                if (type === 'driver' || type === 'worker') {
                    tipText = 'เคล็ดลับ: ลองค้นหาด้วย ID, ชื่อ, ชื่อผู้ใช้ หรือรหัสผู้ใช้';
                } else if (type === 'route') {
                    tipText = 'เคล็ดลับ: ลองค้นหาด้วยชื่อสายงาน ภูมิภาค หรือ ID';
                }
                
                noResultsDiv.innerHTML = `
                    <div class="w-16 h-16 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center mx-auto mb-4 shadow-sm">
                        <i class="fas fa-search text-gray-400 text-lg"></i>
                    </div>
                    <div class="text-sm font-semibold mb-2 text-gray-600">ไม่พบข้อมูลที่ค้นหา</div>
                    <div class="text-xs text-gray-400 mb-3">ลองใช้คำค้นหาอื่น หรือตรวจสอบการสะกด</div>
                    <div class="text-xs text-gray-300 bg-gray-50 px-3 py-2 rounded-lg inline-block">
                        <i class="fas fa-lightbulb mr-1"></i>
                        ${tipText}
                    </div>
                `;
                suggestions.appendChild(noResultsDiv);
            }
        });
    }

    // Initialize all searchable dropdowns
    initSearchableDropdown('route_search', 'route_dropdown', 'route_parent_zone_id', 'route_suggestions', allRoutes, 'route');
    initSearchableDropdown('hospital_search', 'hospital_dropdown', 'hospital_id', 'hospital_suggestions', allHospitals, 'hospital');
    initSearchableDropdown('factory_search', 'factory_dropdown', 'factory_id', 'factory_suggestions', allFactories, 'factory');
    initSearchableDropdown('driver_search', 'driver_dropdown', 'driver_id', 'driver_suggestions', allDrivers, 'driver');
    initSearchableDropdown('car_search', 'car_dropdown', 'car_id', 'car_suggestions', allCars, 'car');
    
    // Initialize worker dropdowns
    for (let i = 1; i <= 5; i++) {
        initSearchableDropdown(`worker_search${i}`, `worker_dropdown${i}`, `worker_id${i}`, `worker_suggestions${i}`, allWorkers, 'worker');
    }

    const routeClearBtn = document.getElementById('route_clear_choice');
    if (routeClearBtn && routeHidden && routeSearchInput) {
        routeClearBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            routeHidden.value = '';
            routeHidden.removeAttribute('data-region');
            routeHidden.removeAttribute('data-parent');
            routeSearchInput.value = '';
            const rd = document.getElementById('route_dropdown');
            const rs = document.getElementById('route_suggestions');
            if (rd) rd.classList.add('hidden');
            if (rs) rs.innerHTML = '';
            applyRouteChangeSideEffects();
        });
    }

    // Set initial values from existing transaction data
    function setInitialValues() {
        if (routeHidden && routeSearchInput && routeHidden.value && (!routeSearchInput.value || !String(routeSearchInput.value).trim())) {
            const rr = allRoutes.find(x => String(x.id) === String(routeHidden.value));
            if (rr) routeSearchInput.value = rr.label;
        }

        const hospitalId = document.getElementById('hospital_id').value;
        if (hospitalId) {
            const h = allHospitals.find(x => String(x.id) === String(hospitalId));
            if (h) {
                document.getElementById('hospital_search').value = h.hospital_name;
                window.__lastPickedHospital = h;
                updateHospitalContractPanel(h);
            }
        }

        const factoryId = document.getElementById('factory_id').value;
        if (factoryId) {
            const f = allFactories.find(x => String(x.id) === String(factoryId));
            if (f) document.getElementById('factory_search').value = f.full_name;
        }

        const driverId = document.getElementById('driver_id').value;
        if (driverId) {
            const d = allDrivers.find(x => String(x.id) === String(driverId));
            if (d) document.getElementById('driver_search').value = d.full_name;
        }

        const carId = document.getElementById('car_id').value;
        if (carId) {
            const c = allCars.find(x => String(x.id) === String(carId));
            if (c) document.getElementById('car_search').value = c.car_no;
        }

        for (let i = 1; i <= 5; i++) {
            const workerId = document.getElementById(`worker_id${i}`).value;
            if (workerId) {
                const w = allWorkers.find(x => String(x.id) === String(workerId));
                if (w) document.getElementById(`worker_search${i}`).value = w.full_name;
            }
        }
    }

    setInitialValues();
    syncRouteUi();
});
</script>

<style>
/* ปรับแต่ง Searchable Dropdown */
[id$="_dropdown"] {
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    margin-top: 4px;
}

[id$="_dropdown"] .hover\:bg-blue-50:hover {
    background-color: #f0f9ff;
    transform: translateX(2px);
}

[id$="_dropdown"] div[data-*-id] {
    transition: all 0.2s ease-in-out;
}

[id$="_dropdown"] div[data-*-id]:hover {
    background-color: #f0f9ff;
    transform: translateX(2px);
}

[id$="_dropdown"] .border-gray-50 {
    border-color: #f9fafb;
}

[id$="_dropdown"] .border-gray-100 {
    border-color: #f3f4f6;
}

/* ปรับแต่ง Worker Dropdown (ขนาดเล็ก) */
[id*="worker_dropdown"] {
    box-shadow: 0 8px 20px -5px rgba(0, 0, 0, 0.1), 0 8px 8px -5px rgba(0, 0, 0, 0.04);
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    margin-top: 2px;
}

[id*="worker_dropdown"] .hover\:bg-blue-50:hover {
    background-color: #f0f9ff;
    transform: translateX(1px);
}

[id*="worker_dropdown"] div[data-*-id] {
    transition: all 0.15s ease-in-out;
}

[id*="worker_dropdown"] div[data-*-id]:hover {
    background-color: #f0f9ff;
    transform: translateX(1px);
}

/* Highlight styles for search suggestions */
[id$="_suggestions"] mark {
    background-color: #fef3c7 !important;
    color: #92400e !important;
    padding: 2px 4px !important;
    border-radius: 4px !important;
    font-weight: 600 !important;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1) !important;
}

/* Enhanced suggestion hover effects */
[id$="_suggestions"] > div {
    position: relative;
    overflow: hidden;
}

[id$="_suggestions"] > div::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(59, 130, 246, 0.1), transparent);
    transition: left 0.5s;
}

[id$="_suggestions"] > div:hover::before {
    left: 100%;
}

/* Improved no results styling */
[id$="_suggestions"] .bg-gradient-to-br {
    background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
}

/* Smooth animations */
[id$="_suggestions"] > div {
    animation: slideIn 0.2s ease-out;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(-5px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* ปรับแต่ง Flatpickr */
.flatpickr-input {
    cursor: pointer;
}

.flatpickr-calendar {
    font-family: inherit;
    border-radius: 0.5rem;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
}

.flatpickr-day.selected {
    background: #3b82f6;
    border-color: #3b82f6;
}

.flatpickr-day.today {
    border-color: #3b82f6;
}

.flatpickr-day.today:hover {
    background: #3b82f6;
    color: white;
}
</style>
@endpush
@endsection
