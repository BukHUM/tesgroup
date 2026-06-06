@php
    use App\Support\HospitalCoordinates;

    $fg = 'gap-5';
    $globalNearKm = config('line.near_distance_km', 3);
    $mapDisplay = HospitalCoordinates::toDisplayString($hospital->latitude, $hospital->longitude);
    $hasCoords = filled($hospital->latitude) && filled($hospital->longitude);
    $mapsUrl = $hasCoords
        ? 'https://www.google.com/maps?q='.urlencode($hospital->latitude.','.$hospital->longitude)
        : null;

    $formatTime = function (?string $value): string {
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
    $timeIn = $formatTime($hospital->time_in);
    $timeOut = $formatTime($hospital->time_out);

    $lineRecipients = $hospital->lineRecipients ?? collect();
@endphp

<div class="space-y-6 xl:sticky xl:top-4">
    @component('partials.show-section', [
        'id' => 'show-location',
        'title' => 'พิกัดและเวลาเปิด–ปิด',
        'icon' => 'fas fa-map-marker-alt',
        'accent' => 'emerald',
    ])
        <dl class="{{ $fg }} space-y-5">
            @if(filled($hospital->address))
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">ที่อยู่</dt>
                    <dd class="mt-1 whitespace-pre-wrap rounded-lg border border-gray-100 bg-gray-50/60 px-3 py-2.5 text-sm leading-relaxed text-gray-900">{{ $hospital->address }}</dd>
                </div>
            @endif
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">พิกัดสถานที่</dt>
                <dd class="mt-1 text-sm text-gray-900">
                    @if($hasCoords)
                        <p class="font-mono text-[13px]">{{ $mapDisplay }}</p>
                        <a href="{{ $mapsUrl }}" target="_blank" rel="noopener"
                           class="mt-2 inline-flex items-center text-primary-600 hover:underline">
                            <i class="fas fa-external-link-alt mr-1.5 text-xs"></i>เปิดใน Google Maps
                        </a>
                    @else
                        <span class="text-gray-500">ไม่ระบุ</span>
                    @endif
                </dd>
            </div>
            <div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
                @component('hospitals.partials.show-detail-field', ['label' => 'เวลาเปิด', 'value' => $timeIn !== '' ? $timeIn : null, 'mono' => true])
                @endcomponent
                @component('hospitals.partials.show-detail-field', ['label' => 'เวลาปิด', 'value' => $timeOut !== '' ? $timeOut : null, 'mono' => true])
                @endcomponent
            </div>
        </dl>
    @endcomponent

    @component('partials.show-section', [
        'id' => 'show-line',
        'title' => 'แจ้งเตือน LINE',
        'icon' => 'fab fa-line',
        'accent' => 'sky',
    ])
        <dl class="space-y-4">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">สถานะแจ้งเตือน</dt>
                <dd class="mt-1">
                    <span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200">เปิดใช้งาน</span>
                    <span class="mt-1 block text-xs text-gray-500">แจ้งเตือนอัตโนมัติเมื่อมีผู้รับ LINE</span>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">ระยะแจ้ง &quot;ใกล้ถึง&quot;</dt>
                <dd class="mt-1 text-sm text-gray-900">
                    @if($hospital->line_near_distance_km !== null && $hospital->line_near_distance_km !== '')
                        {{ rtrim(rtrim(number_format((float) $hospital->line_near_distance_km, 1, '.', ''), '0'), '.') }} กม.
                    @else
                        ใช้ค่าเริ่มต้นระบบ ({{ $globalNearKm }} กม.)
                    @endif
                </dd>
            </div>
        </dl>

        @if(! $hasCoords)
            <div class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs leading-relaxed text-amber-900">
                <i class="fas fa-exclamation-triangle mr-1"></i>
                เปิดแจ้ง LINE แต่ยังไม่มีพิกัด — ระบบจะข้ามแจ้ง &quot;ใกล้จะถึง&quot;
            </div>
        @endif

        <div class="mt-5 rounded-xl border border-gray-200 bg-gray-50/50 p-4">
            <p class="mb-3 text-xs font-semibold uppercase tracking-wide text-gray-500">ผู้รับแจ้งเตือน LINE</p>
            @if($lineRecipients->isNotEmpty())
                <ul class="space-y-2">
                    @foreach($lineRecipients as $recipient)
                        <li class="flex items-center gap-3 rounded-lg border border-gray-200 bg-white px-3 py-2.5">
                            @include('hospitals.partials.line-profile-avatar', [
                                'src' => $recipient->line_picture_url,
                                'title' => $recipient->display_name ?: $recipient->line_user_id,
                                'size' => 'h-8 w-8',
                            ])
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-medium text-gray-900">{{ $recipient->display_name ?: '—' }}</p>
                                <code class="block truncate text-[11px] text-gray-500">{{ $recipient->line_user_id }}</code>
                            </div>
                            @if($recipient->role)
                                <span class="shrink-0 rounded bg-gray-100 px-1.5 py-0.5 text-xs text-gray-700">{{ $recipient->role }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="text-sm text-gray-500">ยังไม่มีผู้รับแจ้งเตือน</p>
            @endif
        </div>
    @endcomponent

    @component('partials.show-section', [
        'id' => 'show-note',
        'title' => 'หมายเหตุ',
        'icon' => 'fas fa-sticky-note',
        'accent' => 'primary',
    ])
        @if(filled($hospital->note))
            <p class="whitespace-pre-wrap rounded-lg border border-gray-100 bg-gray-50/60 px-3 py-2.5 text-sm leading-relaxed text-gray-900">{{ $hospital->note }}</p>
        @else
            <p class="text-sm text-gray-500">ไม่มีหมายเหตุ</p>
        @endif
    @endcomponent
</div>
