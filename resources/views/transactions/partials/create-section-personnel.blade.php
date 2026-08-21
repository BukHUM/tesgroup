<p id="personnel_route_hint" class="{{ $fh }} mb-4 hidden rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-amber-950">
    <i class="fas fa-info-circle mr-1"></i>กรุณาเลือกสายงานก่อน — แสดงเฉพาะคนขับ พนักงานเก็บขน และรถที่ผูกสายงานแล้วเท่านั้น
</p>
<p id="personnel_daily_crew_hint" class="{{ $fh }} mb-4 hidden rounded-lg border border-violet-200 bg-violet-50 px-3 py-2 text-violet-950">
    <i class="fas fa-users mr-1"></i><span id="personnel_daily_crew_hint_text">เลือกรถเก็บขนและพนักงานเก็บขนให้อัตโนมัติ เนื่องจากมีรายการเก็บขนในเที่ยวนี้แล้ว</span>
</p>
<p id="personnel_other_trips_hint" class="{{ $fh }} mb-4 hidden rounded-lg border border-sky-200 bg-sky-50 px-3 py-2 text-sky-950">
    <i class="fas fa-route mr-1"></i><span id="personnel_other_trips_hint_text"></span>
</p>

<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <x-transaction-form-field label="เที่ยวที่" icon="fa-route" :required="true" for="trip_no">
        @php
            $selectedTripNo = (int) ($txv('trip_no', \App\Models\Transaction::TRIP_NO_MIN) ?: \App\Models\Transaction::TRIP_NO_MIN);
            if ($selectedTripNo < \App\Models\Transaction::TRIP_NO_MIN || $selectedTripNo > \App\Models\Transaction::TRIP_NO_MAX) {
                $selectedTripNo = \App\Models\Transaction::TRIP_NO_MIN;
            }
        @endphp
        <select id="trip_no" name="trip_no"
                class="{{ $fc }} @error('trip_no') border-red-500 @enderror" required>
            @for($trip = \App\Models\Transaction::TRIP_NO_MIN; $trip <= \App\Models\Transaction::TRIP_NO_MAX; $trip++)
                <option value="{{ $trip }}" {{ $selectedTripNo === $trip ? 'selected' : '' }}>เที่ยวที่ {{ $trip }}</option>
            @endfor
        </select>
        <p class="mt-1 text-xs text-gray-500">คนขับคนเดิมออกหลายรอบในวันเดียวกัน ให้เลือกเลขเที่ยวใหม่แล้วเลือกรถ/ทีมใหม่ได้</p>
        @error('trip_no')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </x-transaction-form-field>

    <div>
        <p class="mb-3 flex items-center gap-1.5 text-sm font-medium text-violet-700">
            <i class="fas fa-id-card text-xs"></i>คนขับรถ
        </p>
        <p class="mb-2 text-xs text-gray-500">แสดงเฉพาะตำแหน่ง <span class="font-medium text-gray-700">พนักงานขับรถ (501)</span> ที่ผูกสายงานที่เลือก — ไม่รวมพนักงานเก็บขน</p>
        <x-transaction-form-field label="เลือกคนขับ" :required="true" for="driver_search">
            <div class="relative">
                <input type="text" id="driver_search" name="driver_search"
                       class="{{ $fc }} pr-9 @error('driver_id') border-red-500 @enderror"
                       placeholder="ค้นหาหรือเลือกจากรายการ..." autocomplete="off" disabled>
                <input type="hidden" id="driver_id" name="driver_id" value="{{ $txv('driver_id') }}" required>
                <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                    <i class="fas fa-search text-sm"></i>
                </span>
                <div id="driver_dropdown" class="absolute z-50 mt-1 hidden max-h-80 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                    <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-xs text-gray-600">
                        <button type="button" id="driver_clear_choice" class="w-full rounded p-1 text-left transition-colors hover:bg-primary-50">
                            <i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือก
                        </button>
                    </div>
                    <div id="driver_suggestions"></div>
                </div>
            </div>
            @error('driver_id')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </x-transaction-form-field>
    </div>

    <div>
        <p class="mb-3 flex items-center gap-1.5 text-sm font-medium text-violet-700">
            <i class="fas fa-hard-hat text-xs"></i>พนักงานเก็บขน
        </p>
        <p class="mb-2 text-xs text-gray-500">แสดงเฉพาะตำแหน่ง <span class="font-medium text-gray-700">พนักงานเก็บขน (101)</span> ในสายงานที่เลือก — ค้นหาด้วยชื่อหรือรหัส เช่น DRIVER002</p>
        <div class="space-y-4">
            @for($i = 1; $i <= (int) config('transaction.worker_form_slots', 3); $i++)
                <x-transaction-form-field label="พนักงาน {{ $i }}" for="worker_search{{ $i }}">
                    <div class="relative">
                        <input type="text" id="worker_search{{ $i }}" name="worker_search{{ $i }}"
                               class="{{ $fc }} pr-9"
                               placeholder="ค้นหาหรือเลือกจากรายการ..." autocomplete="off" disabled>
                        <input type="hidden" id="worker_id{{ $i }}" name="worker_id{{ $i }}" value="{{ $txv("worker_id$i") }}">
                        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                            <i class="fas fa-search text-sm"></i>
                        </span>
                        <div id="worker_dropdown{{ $i }}" class="absolute z-50 mt-1 hidden max-h-80 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                            <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-xs text-gray-600">
                                <button type="button" id="worker_clear_choice{{ $i }}" class="w-full rounded p-1 text-left transition-colors hover:bg-primary-50">
                                    <i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือก
                                </button>
                            </div>
                            <div id="worker_suggestions{{ $i }}"></div>
                        </div>
                    </div>
                </x-transaction-form-field>
            @endfor
        </div>
    </div>

    <x-transaction-form-field label="ทะเบียนรถ" icon="fa-truck" for="car_search">
        <div class="relative">
            <input type="text" id="car_search" name="car_search"
                   class="{{ $fc }} pr-9 @error('car_id') border-red-500 @enderror"
                   placeholder="ค้นหาหรือเลือกทะเบียนรถในสาย..." autocomplete="off" disabled>
            <input type="hidden" id="car_id" name="car_id" value="{{ $txv('car_id') }}">
            <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400">
                <i class="fas fa-search text-sm"></i>
            </span>
            <div id="car_dropdown" class="absolute z-50 mt-1 hidden max-h-80 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                <div class="sticky top-0 z-10 border-b border-gray-100 bg-gray-50 p-2 text-xs text-gray-600">
                    <button type="button" id="car_clear_choice" class="w-full rounded p-1 text-left transition-colors hover:bg-primary-50">
                        <i class="fas fa-times-circle mr-1 text-gray-500"></i>ล้างการเลือกทะเบียนรถ
                    </button>
                </div>
                <div id="car_suggestions"></div>
            </div>
        </div>
        @error('car_id')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </x-transaction-form-field>

    <x-transaction-form-field label="สถานะการขนย้ายถัง" icon="fa-dumpster" :required="true" for="tankcar">
        <select id="tankcar" name="tankcar"
                class="{{ $fc }} @error('tankcar') border-red-500 @enderror" required>
            <option value="">เลือกสถานะ</option>
            <option value="N" {{ $txv('tankcar', 'Y') == 'N' ? 'selected' : '' }}>1. ขยะโยน</option>
            <option value="Y" {{ $txv('tankcar', 'Y') == 'Y' ? 'selected' : '' }}>2. ต้องนำถังขึ้นรถ</option>
            <option value="X" {{ $txv('tankcar', 'Y') == 'X' ? 'selected' : '' }}>3. นำถังขึ้นรถ-บางถัง</option>
        </select>
        @error('tankcar')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </x-transaction-form-field>
</div>
