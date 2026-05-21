@php
    use App\Support\HospitalCoordinates;

    $hospital = $hospital ?? null;
    $fc = $fc ?? 'w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = $fl ?? 'mb-2 block text-sm font-medium text-gray-700';
    $flSm = $flSm ?? 'mb-2 block text-xs font-medium text-gray-600';
    $fh = $fh ?? 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fe = $fe ?? 'mt-1.5 text-sm text-red-600';
    $fStack = $fStack ?? 'space-y-5';
    $fg = $fg ?? 'gap-5';

    $lat = old('latitude', $hospital->latitude ?? '');
    $lng = old('longitude', $hospital->longitude ?? '');
    $mapCoordsDisplay = old('map_coords', HospitalCoordinates::toDisplayString($lat, $lng));

    $parseTime = function (?string $value): array {
        $value = trim((string) $value);
        if ($value === '') {
            return ['h' => '', 'm' => ''];
        }
        if (preg_match('/^(\d{1,2}):(\d{2})/', $value, $m)) {
            return ['h' => sprintf('%02d', (int) $m[1]), 'm' => sprintf('%02d', (int) $m[2])];
        }
        if (preg_match('/^\d{6}$/', $value)) {
            return ['h' => substr($value, 0, 2), 'm' => substr($value, 2, 2)];
        }
        if (preg_match('/^\d{4}$/', $value)) {
            return ['h' => substr($value, 0, 2), 'm' => substr($value, 2, 2)];
        }

        return ['h' => '', 'm' => ''];
    };

    $formatTimeDisplay = function (?string $value) use ($parseTime): string {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        $parts = $parseTime($value);
        if ($parts['h'] !== '' && $parts['m'] !== '') {
            return $parts['h'].':'.$parts['m'];
        }

        return $value;
    };

    $timeInDisplay = $formatTimeDisplay(old('time_in', $hospital->time_in ?? ''));
    $timeOutDisplay = $formatTimeDisplay(old('time_out', $hospital->time_out ?? ''));
@endphp

<div class="{{ $fStack }}" id="hospital-location-fields">
    <div>
        <label for="map_coords" class="{{ $fl }}">
            พิกัดสถานที่ <span class="text-red-500">*</span>
        </label>
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
            <input type="text"
                   id="map_coords"
                   name="map_coords"
                   value="{{ $mapCoordsDisplay }}"
                   autocomplete="off"
                   placeholder="เช่น 13.7563, 100.5018 หรือลิงก์ maps.app.goo.gl"
                   required
                   class="{{ $fc }} min-w-0 flex-1 font-mono text-[13px] @error('map_coords') border-red-500 @enderror @error('latitude') border-red-500 @enderror @error('longitude') border-red-500 @enderror">
            <button type="button"
                    id="btn_pick_map_coords"
                    class="inline-flex shrink-0 items-center justify-center rounded-md border border-emerald-300 bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-800 hover:bg-emerald-100">
                <i class="fas fa-map-marked-alt mr-1.5"></i>เลือกจากแผนที่
            </button>
        </div>
        <input type="hidden" name="latitude" id="latitude" value="{{ $lat }}">
        <input type="hidden" name="longitude" id="longitude" value="{{ $lng }}">
        <p id="map_coords_preview" class="mt-2 text-xs text-gray-500"></p>
        <p class="{{ $fh }}">
            วางพิกัดหรือลิงก์แชร์จาก Google Maps ได้เลย (เช่น <span class="font-mono text-[10px]">maps.app.goo.gl/...</span> หรือคัดลอกพิกัดจากจุดบนแผนที่)
            ·
            <a href="https://www.google.com/maps" target="_blank" rel="noopener" class="text-primary-600 hover:underline">เปิด Google Maps</a>
            ค้นหาสถานที่แล้วนำพิกัดมาวาง
        </p>
        @error('map_coords')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
        @error('latitude')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
        @error('longitude')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
        <div>
            <label for="time_in" class="{{ $fl }}">เวลาเปิด</label>
            <input type="text"
                   id="time_in"
                   name="time_in"
                   value="{{ $timeInDisplay }}"
                   maxlength="5"
                   inputmode="numeric"
                   autocomplete="off"
                   placeholder="09:00"
                   class="{{ $fc }} max-w-[8rem] font-mono @error('time_in') border-red-500 @enderror">
            <p class="{{ $fh }}">รูปแบบ 24 ชม. เช่น <span class="font-mono">09:00</span> หรือ <span class="font-mono">17:30</span> (ไม่ใช้ AM/PM)</p>
            @error('time_in')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="time_out" class="{{ $fl }}">เวลาปิด</label>
            <input type="text"
                   id="time_out"
                   name="time_out"
                   value="{{ $timeOutDisplay }}"
                   maxlength="5"
                   inputmode="numeric"
                   autocomplete="off"
                   placeholder="17:00"
                   class="{{ $fc }} max-w-[8rem] font-mono @error('time_out') border-red-500 @enderror">
            <p class="{{ $fh }}">รูปแบบ 24 ชม. เช่น <span class="font-mono">08:00</span> หรือ <span class="font-mono">18:30</span></p>
            @error('time_out')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>
    </div>
</div>

<div id="hospital-map-picker-modal" class="fixed inset-0 z-[60] hidden overflow-y-auto" aria-hidden="true" role="dialog">
    <div class="fixed inset-0 bg-gray-900/50" data-dismiss-map-modal></div>
    <div class="flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-2xl overflow-hidden rounded-xl border border-gray-200 bg-white shadow-2xl">
            <div class="flex items-center justify-between border-b border-gray-200 px-4 py-3">
                <h3 class="text-base font-semibold text-gray-900">
                    <i class="fas fa-map-pin mr-2 text-emerald-600"></i>เลือกพิกัดบนแผนที่
                </h3>
                <button type="button" class="rounded p-2 text-gray-400 hover:bg-gray-100" data-dismiss-map-modal aria-label="ปิด">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="p-4">
                <div class="relative mb-3">
                    <label for="hospital_map_search" class="mb-1 block text-xs font-medium text-gray-700">ค้นหาสถานที่</label>
                    <div class="flex gap-2">
                        <div class="relative min-w-0 flex-1">
                            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                                <i class="fas fa-search text-sm text-gray-400"></i>
                            </div>
                            <input type="text"
                                   id="hospital_map_search"
                                   autocomplete="off"
                                   role="combobox"
                                   aria-expanded="false"
                                   aria-controls="hospital_map_search_results"
                                   placeholder="พิมพ์ชื่อสถานที่ — แนะนำอัตโนมัติ"
                                   class="w-full rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-sm focus:border-emerald-500 focus:outline-none focus:ring-1 focus:ring-emerald-500">
                            <div id="hospital_map_search_results"
                                 class="absolute left-0 right-0 z-[1000] mt-1 hidden overflow-hidden rounded-lg border border-gray-200 bg-white shadow-lg">
                                <ul id="hospital_map_search_results_list" class="max-h-52 overflow-x-hidden overflow-y-auto text-sm"></ul>
                            </div>
                        </div>
                        <button type="button"
                                id="btn_hospital_map_search"
                                class="inline-flex shrink-0 items-center rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                            <i class="fas fa-search mr-1.5 text-emerald-600"></i>ค้นหา
                        </button>
                    </div>
                    <p class="mt-1.5 text-[11px] text-gray-500">พิมพ์อย่างน้อย 2 ตัวอักษร · ลูกศรขึ้น/ลงเลือก · Enter ยืนยัน</p>
                </div>
                <p class="mb-2 text-xs text-gray-600">คลิกบนแผนที่เพื่อวางหมุด · ลากหมุดเพื่อปรับตำแหน่ง</p>
                <div id="hospital-map-canvas" class="h-[320px] w-full rounded-lg border border-gray-200 bg-gray-100"></div>
                <p id="hospital-map-picker-status" class="mt-2 font-mono text-xs text-gray-600">—</p>
            </div>
            <div class="flex justify-end gap-2 border-t border-gray-200 bg-gray-50 px-4 py-3">
                <button type="button" data-dismiss-map-modal class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">ยกเลิก</button>
                <button type="button" id="btn_confirm_map_coords" class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">ใช้พิกัดนี้</button>
            </div>
        </div>
    </div>
</div>
