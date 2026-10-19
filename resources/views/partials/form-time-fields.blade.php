@php
    $fc = $fc ?? 'w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-base leading-snug text-gray-900 shadow-sm transition focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = $fl ?? 'mb-1.5 block text-base font-medium leading-snug text-gray-700';
    $fh = $fh ?? 'mt-1.5 text-sm leading-snug text-gray-500';
    $fe = $fe ?? 'mt-1 text-base text-red-600';
    $fg = $fg ?? 'gap-5';
    $timeInLabel = $timeInLabel ?? 'เวลาเปิด';
    $timeOutLabel = $timeOutLabel ?? 'เวลาปิด';
    $timeInRequired = $timeInRequired ?? false;
    $timeInValue = $timeInValue ?? old('time_in', '');
    $timeOutValue = $timeOutValue ?? old('time_out', '');

    $formatTimeDisplay = function (?string $value): string {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        if (preg_match('/^(\d{1,2}):(\d{2})/', $value, $m)) {
            return sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
        }
        if (preg_match('/^\d{6}$/', $value)) {
            return substr($value, 0, 2).':'.substr($value, 2, 2);
        }
        if (preg_match('/^\d{4}$/', $value)) {
            return substr($value, 0, 2).':'.substr($value, 2, 2);
        }

        return $value;
    };

    $timeInDisplay = $formatTimeDisplay($timeInValue);
    $timeOutDisplay = $formatTimeDisplay($timeOutValue);
@endphp

<div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
    <div>
        <label for="time_in" class="{{ $fl }}">
            {{ $timeInLabel }}
            <span id="time_in_required_mark" class="text-red-500{{ $timeInRequired ? '' : ' hidden' }}" aria-hidden="true">*</span>
        </label>
        <input type="text"
               id="time_in"
               name="time_in"
               value="{{ $timeInDisplay }}"
               maxlength="5"
               inputmode="numeric"
               autocomplete="off"
               placeholder="09:00"
               data-time-hhmm
               @if($timeInRequired) required @endif
               class="{{ $fc }} max-w-[9rem] font-mono text-base @error('time_in') border-red-500 @enderror">
        <p class="{{ $fh }}">พิมพ์ตัวเลขอย่างเดียว เช่น <span class="font-mono">0900</span> → <span class="font-mono">09:00</span> (ค้างเครื่องหมาย : ให้อัตโนมัติ)</p>
        @error('time_in')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label for="time_out" class="{{ $fl }}">{{ $timeOutLabel }}</label>
        <input type="text"
               id="time_out"
               name="time_out"
               value="{{ $timeOutDisplay }}"
               maxlength="5"
               inputmode="numeric"
               autocomplete="off"
               placeholder="17:00"
               data-time-hhmm
               class="{{ $fc }} max-w-[9rem] font-mono text-base @error('time_out') border-red-500 @enderror">
        <p class="{{ $fh }}">พิมพ์ตัวเลขอย่างเดียว เช่น <span class="font-mono">1730</span> → <span class="font-mono">17:30</span></p>
        @error('time_out')
            <p class="{{ $fe }}">{{ $message }}</p>
        @enderror
    </div>
</div>

