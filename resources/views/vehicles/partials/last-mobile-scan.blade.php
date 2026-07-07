@php
    use App\Support\ThaiDateFormatter;
    use App\Support\VehicleMobileScanDisplay;

    $scan = VehicleMobileScanDisplay::resolve($car);
@endphp

@if($scan)
    <div class="flex items-start">
        <div class="mr-2 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $scan['status'] === 'checkout' ? 'bg-emerald-100' : 'bg-sky-100' }}">
            <i class="fas {{ $scan['status'] === 'checkout' ? 'fa-door-open text-emerald-600' : 'fa-qrcode text-sky-600' }} text-sm"></i>
        </div>
        <div class="min-w-0">
            <div class="text-sm font-medium text-gray-900">{{ $scan['status_label'] }}</div>
            @if($scan['location_label'] !== '')
                <div class="text-sm text-gray-700 break-words">{{ $scan['location_label'] }}</div>
            @endif
            <div class="text-sm text-gray-500">
                {{ ThaiDateFormatter::dateTime($scan['scanned_at']) }}
            </div>
            @if($scan['maps_url'])
                <a href="{{ $scan['maps_url'] }}" target="_blank" rel="noopener noreferrer"
                   class="mt-1 inline-flex items-center text-xs font-medium text-primary-600 hover:text-primary-800"
                   data-no-row-nav>
                    <i class="fas fa-map-marker-alt mr-1"></i>ดูแผนที่
                </a>
            @endif
        </div>
    </div>
@else
    <div class="flex items-center">
        <div class="mr-2 flex h-8 w-8 items-center justify-center rounded-lg bg-gray-100">
            <i class="fas fa-question-circle text-sm text-gray-400"></i>
        </div>
        <div>
            <div class="text-sm text-gray-500">ยังไม่มีการสแกนจากแอป</div>
            <div class="text-sm text-gray-400">สแกน QR ที่หน้าเริ่มงานเพื่อบันทึกพิกัด</div>
        </div>
    </div>
@endif
