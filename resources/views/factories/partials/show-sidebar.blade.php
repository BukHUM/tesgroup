@php
    $hasCoords = $factory->hasCoordinates();
    $mapsUrl = $hasCoords
        ? 'https://www.google.com/maps?q='.urlencode(trim($factory->latitude).','.trim($factory->longitude))
        : null;
@endphp

<div class="space-y-4 lg:sticky lg:top-6">
    <x-transaction-show-section title="พิกัดสถานที่" icon="fa-map-marker-alt" tone="emerald">
        @if($hasCoords)
            <dl class="space-y-3 text-sm">
                <div class="flex items-start gap-2">
                    <i class="fas fa-crosshairs mt-0.5 text-xs text-emerald-500"></i>
                    <div>
                        <dt class="text-gray-500">พิกัด</dt>
                        <dd class="mt-0.5 font-mono font-medium text-gray-900">{{ $factory->latitude }}, {{ $factory->longitude }}</dd>
                    </div>
                </div>
            </dl>
            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener"
               class="mt-4 inline-flex w-full items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-800 transition-colors hover:bg-emerald-100">
                <i class="fas fa-external-link-alt mr-2"></i>เปิดใน Google Maps
            </a>
        @else
            <div class="rounded-lg border border-dashed border-gray-200 bg-gray-50/80 px-4 py-6 text-center">
                <i class="fas fa-map-marker-alt mb-2 text-2xl text-gray-300"></i>
                <p class="text-sm text-gray-500">ยังไม่ระบุพิกัดสถานที่</p>
                <p class="mt-1 text-xs text-gray-400">แก้ไขข้อมูลเพื่อเพิ่มละติจูด / ลองจิจูด</p>
            </div>
        @endif
    </x-transaction-show-section>

    @include('factories.partials.show-status-card', compact('factory'))
</div>
