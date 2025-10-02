@extends('layouts.app')

@section('title', 'แก้ไขรายการ - TES Group')

@section('content')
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
                        <div class="relative">
                            <input type="text" id="hospital_search" name="hospital_search" 
                                   class="w-full px-3 py-2 pr-8 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('hospital_id') border-red-500 @enderror" 
                                   placeholder="ค้นหาโรงพยาบาล..." autocomplete="off">
                            <input type="hidden" id="hospital_id" name="hospital_id" value="{{ $transaction->hospital_id }}" required>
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

                        <!-- Time Information - อยู่ใต้โรงพยาบาล -->
                        <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label for="time_in" class="block text-sm font-semibold text-gray-700 mb-2">
                                    <i class="fas fa-sign-in-alt mr-1 text-green-600"></i>
                                    เวลาเข้า
                                </label>
                                <input type="time" id="time_in" name="time_in" value="{{ $transaction->time_in }}" 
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
                                <input type="time" id="time_out" name="time_out" value="{{ $transaction->time_out }}" 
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
                    <!-- Plan Information -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label for="plan_id" class="block text-sm font-semibold text-gray-700 mb-2">
                                <i class="fas fa-calendar-check mr-1 text-indigo-600"></i>
                                รหัสแผนงาน
                            </label>
                            <input type="number" id="plan_id" name="plan_id" value="{{ $transaction->plan_id }}" min="0"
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
                            <input type="text" id="plan_group" name="plan_group" value="{{ $transaction->plan_group }}" maxlength="20"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500 @error('plan_group') border-red-500 @enderror">
                            @error('plan_group')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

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
    
    // Debug: ตรวจสอบข้อมูล users
    console.log('All Users:', allUsers);
    console.log('Sample user:', allUsers[0]);
    
    // กรองข้อมูลคนขับรถและพนักงาน
    const allDrivers = allUsers.filter(user => {
        const level = String(user.user_level);
        return level === '501' || level === '501.0';
    });
    const allWorkers = allUsers.filter(user => {
        const level = String(user.user_level);
        return level === '101' || level === '101.0';
    });
    
    // Debug: ตรวจสอบข้อมูล drivers
    console.log('All Drivers:', allDrivers);
    console.log('Sample driver:', allDrivers[0]);
    

    // Searchable dropdown functionality
    function initSearchableDropdown(searchInputId, dropdownId, hiddenInputId, suggestionsId, dataArray, type) {
        const searchInput = document.getElementById(searchInputId);
        const dropdown = document.getElementById(dropdownId);
        const hiddenInput = document.getElementById(hiddenInputId);
        const suggestions = document.getElementById(suggestionsId);

        // Show dropdown on focus
        searchInput.addEventListener('focus', function() {
            dropdown.classList.remove('hidden');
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
            
            // ล้าง suggestions เก่า
            suggestions.innerHTML = '';
            
            if (searchTerm.length === 0) {
                return;
            }
            
            
            // กรองข้อมูลตามคำค้นหา
            const filteredData = dataArray.filter(item => {
                if (type === 'hospital') {
                    return item.hospital_name.toLowerCase().includes(searchTerm) ||
                           item.id.toString().includes(searchTerm);
                } else if (type === 'factory') {
                    return item.full_name.toLowerCase().includes(searchTerm) ||
                           item.id.toString().includes(searchTerm);
                } else if (type === 'driver' || type === 'worker') {
                    // Debug: ตรวจสอบข้อมูลที่ค้นหา
                    console.log('Searching in item:', item);
                    console.log('Search term:', searchTerm);
                    console.log('uname:', item.uname);
                    console.log('user_code:', item.user_code);
                    
                    const matches = item.full_name.toLowerCase().includes(searchTerm) ||
                           item.id.toString().includes(searchTerm) ||
                           (item.uname && item.uname.toLowerCase().includes(searchTerm)) ||
                           (item.user_code && item.user_code.toLowerCase().includes(searchTerm));
                    
                    console.log('Matches:', matches);
                    return matches;
                } else if (type === 'car') {
                    return item.car_no.toLowerCase().includes(searchTerm) ||
                           item.id.toString().includes(searchTerm);
                }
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
                    
                    // สำหรับ driver และ worker ให้แสดงข้อมูลเพิ่มเติม
                    let additionalInfo = '';
                    if (type === 'driver' || type === 'worker') {
                        const uname = item.uname ? `<span class="bg-gray-100 px-2 py-1 rounded-full text-xs mr-1">ชื่อผู้ใช้: ${highlightKeyword(item.uname, searchTerm)}</span>` : '';
                        const userCode = item.user_code ? `<span class="bg-blue-100 px-2 py-1 rounded-full text-xs">รหัส: ${highlightKeyword(item.user_code, searchTerm)}</span>` : '';
                        additionalInfo = `<div class="flex flex-wrap gap-1 mt-1">${uname}${userCode}</div>`;
                    }
                    
                    suggestionDiv.innerHTML = `
                        <div class="flex items-center group">
                            <div class="w-10 h-10 bg-gradient-to-br from-blue-100 to-blue-200 rounded-full flex items-center justify-center mr-3 shadow-sm group-hover:shadow-md transition-shadow duration-200">
                                <i class="${iconClass} text-blue-600 text-sm"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="font-medium text-gray-800 group-hover:text-blue-700 transition-colors duration-200">${highlightedName}</div>
                                <div class="text-xs text-gray-500 group-hover:text-blue-600 transition-colors duration-200">${iconText} (ID: ${highlightedId})</div>
                                ${additionalInfo}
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
    initSearchableDropdown('hospital_search', 'hospital_dropdown', 'hospital_id', 'hospital_suggestions', allHospitals, 'hospital');
    initSearchableDropdown('factory_search', 'factory_dropdown', 'factory_id', 'factory_suggestions', allFactories, 'factory');
    initSearchableDropdown('driver_search', 'driver_dropdown', 'driver_id', 'driver_suggestions', allDrivers, 'driver');
    initSearchableDropdown('car_search', 'car_dropdown', 'car_id', 'car_suggestions', allCars, 'car');
    
    // Initialize worker dropdowns
    for (let i = 1; i <= 5; i++) {
        initSearchableDropdown(`worker_search${i}`, `worker_dropdown${i}`, `worker_id${i}`, `worker_suggestions${i}`, allWorkers, 'worker');
    }

    // Set initial values from existing transaction data
    function setInitialValues() {
        // Hospital
        const hospitalId = document.getElementById('hospital_id').value;
        if (hospitalId) {
            const hospital = allHospitals.find(h => h.id == hospitalId);
            if (hospital) {
                document.getElementById('hospital_search').value = hospital.hospital_name;
            }
        }

        // Factory
        const factoryId = document.getElementById('factory_id').value;
        if (factoryId) {
            const factory = allFactories.find(f => f.id == factoryId);
            if (factory) {
                document.getElementById('factory_search').value = factory.full_name;
            }
        }

        // Driver
        const driverId = document.getElementById('driver_id').value;
        if (driverId) {
            const driver = allDrivers.find(d => d.id == driverId);
            if (driver) {
                document.getElementById('driver_search').value = driver.full_name;
            }
        }

        // Car
        const carId = document.getElementById('car_id').value;
        if (carId) {
            const car = allCars.find(c => c.id == carId);
            if (car) {
                document.getElementById('car_search').value = car.car_no;
            }
        }

        // Workers
        for (let i = 1; i <= 5; i++) {
            const workerId = document.getElementById(`worker_id${i}`).value;
            if (workerId) {
                const worker = allWorkers.find(w => w.id == workerId);
                if (worker) {
                    document.getElementById(`worker_search${i}`).value = worker.full_name;
                }
            }
        }
    }

    setInitialValues();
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
