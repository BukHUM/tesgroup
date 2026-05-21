<p id="personnel_route_hint" class="{{ $fh }} mb-5 hidden rounded-md border border-amber-300 bg-amber-100 px-3 py-2 text-amber-950">
    <i class="fas fa-info-circle mr-1"></i>กรุณาเลือกสายงานก่อน — แสดงเฉพาะคนขับ/พนักงานในสายนี้ (ผู้ที่ไม่ได้ระบุสายงานจะแสดงทุกสาย)
</p>

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
    <div class="min-w-0">
        <div class="{{ $flSlot }}">
            <label for="driver_search" class="{{ $flInSlot }}">คนขับรถ <span class="text-red-500">*</span></label>
        </div>
        <div class="relative">
            <input type="text" id="driver_search" name="driver_search"
                   class="{{ $fc }} pr-9 @error('driver_id') border-red-500 @enderror"
                   placeholder="พิมพ์ค้นหาหรือคลิกเลือกคนขับในสาย..." autocomplete="off" disabled>
            <input type="hidden" id="driver_id" name="driver_id" value="{{ old('driver_id') }}" required>
            <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                <i class="fas fa-search text-sm"></i>
            </span>
            <div id="driver_dropdown" class="absolute z-50 mt-1 hidden max-h-80 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-xs text-gray-600">
                    <button type="button" id="driver_clear_choice" class="w-full rounded p-1 text-left transition-colors hover:bg-primary-50">
                        <i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือกคนขับรถ
                    </button>
                </div>
                <div id="driver_suggestions"></div>
            </div>
        </div>
        @error('driver_id')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div class="min-w-0">
        <div class="{{ $flSlot }}">
            <label for="car_search" class="{{ $flInSlot }}">รถ</label>
        </div>
        <div class="relative">
            <input type="text" id="car_search" name="car_search"
                   class="{{ $fc }} pr-9 @error('car_id') border-red-500 @enderror"
                   placeholder="ค้นหารถ..." autocomplete="off">
            <input type="hidden" id="car_id" name="car_id" value="{{ old('car_id') }}">
            <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                <i class="fas fa-search text-sm"></i>
            </span>
            <div id="car_dropdown" class="absolute z-50 mt-1 hidden max-h-60 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                <div class="border-b border-gray-100 bg-gray-50 p-2 text-xs text-gray-600">
                    <button type="button" class="w-full rounded p-1 text-left transition-colors hover:bg-primary-50" data-car-id="" data-car-name="เลือกรถ">
                        <i class="fas fa-truck mr-1 text-primary-600"></i>เลือกรถ
                    </button>
                </div>
                <div id="car_suggestions"></div>
            </div>
        </div>
        @error('car_id')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div class="min-w-0">
        <div class="{{ $flSlot }}">
            <label for="tankcar" class="{{ $flInSlot }}">สถานะการขนย้ายถัง <span class="text-red-500">*</span></label>
        </div>
        <select id="tankcar" name="tankcar"
                class="{{ $fc }} @error('tankcar') border-red-500 @enderror" required>
            <option value="">เลือกสถานะ</option>
            <option value="N" {{ old('tankcar') == 'N' ? 'selected' : '' }}>1. ห้ามขนย้ายถัง</option>
            <option value="Y" {{ old('tankcar') == 'Y' ? 'selected' : '' }}>2. ต้องนำถังขึ้นรถ</option>
            <option value="X" {{ old('tankcar') == 'X' ? 'selected' : '' }}>3. นำถังขึ้นรถ-บางถัง</option>
        </select>
        @error('tankcar')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="mt-5 border-t border-gray-200/80 pt-5">
    <p class="{{ $flSm }}">พนักงานเก็บขน</p>
    <div class="mt-3 grid grid-cols-1 gap-4 sm:grid-cols-2">
        @for($i = 1; $i <= 2; $i++)
            <div class="min-w-0">
                <div class="{{ $flSlot }} min-h-[1.75rem]">
                    <label for="worker_search{{ $i }}" class="{{ $flInSlot }} text-sm">พนักงาน {{ $i }}</label>
                </div>
                <div class="relative">
                    <input type="text" id="worker_search{{ $i }}" name="worker_search{{ $i }}"
                           class="{{ $fc }} pr-9"
                           placeholder="พิมพ์ค้นหาหรือคลิกเลือกพนักงานในสาย..." autocomplete="off" disabled>
                    <input type="hidden" id="worker_id{{ $i }}" name="worker_id{{ $i }}" value="{{ old("worker_id$i") }}">
                    <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                        <i class="fas fa-search text-sm"></i>
                    </span>
                    <div id="worker_dropdown{{ $i }}" class="absolute z-50 mt-1 hidden max-h-80 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                        <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-xs text-gray-600">
                            <button type="button" id="worker_clear_choice{{ $i }}" class="w-full rounded p-1 text-left transition-colors hover:bg-primary-50">
                                <i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือกพนักงาน {{ $i }}
                            </button>
                        </div>
                        <div id="worker_suggestions{{ $i }}"></div>
                    </div>
                </div>
            </div>
        @endfor
    </div>
</div>
