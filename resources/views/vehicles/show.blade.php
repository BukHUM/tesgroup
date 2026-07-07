@extends('layouts.app')

@section('title', 'รายละเอียดรถเก็บขน - TES Group')

@section('content')
@php
    use App\Support\ThaiDateFormatter;
    use App\Support\VehicleMobileScanDisplay;

    $car->makeVisible(['buy_id', 'seq', 'car_approve_id']);

    [$statusLabel, $statusBadgeClass] = match ((int) $car->inactive) {
        1 => ['หยุดใช้งาน', 'bg-gray-100 text-gray-800'],
        default => ['ใช้งาน', 'bg-green-100 text-green-800'],
    };

    $mobileScan = VehicleMobileScanDisplay::resolve($car);
    $checkout = $car->lastCheckoutTransaction;
    $factory = $checkout?->factory;
    $checkoutAtThai = $checkout?->time_out
        ? ThaiDateFormatter::dateTime(\Carbon\Carbon::parse($checkout->time_out))
        : null;

    $createdAtThai = ThaiDateFormatter::dateTime($car->created_at);
    $updatedAtThai = ThaiDateFormatter::dateTime($car->updated_at);
    $fg = 'gap-3';
@endphp

<div class="p-6">
    <x-page-header title="รายละเอียดรถเก็บขน" :subtitle="$car->car_no">
        <x-slot:actions>
            <a href="{{ route('vehicles.edit', $car) }}"
               class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-primary-700">
                <i class="fas fa-edit mr-2"></i>แก้ไขข้อมูล
            </a>
            <a href="{{ route('vehicles.index') }}"
               class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-2"></i>กลับ
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="grid grid-cols-1 items-start xl:grid-cols-12">
            @if($car->qrcode)
            <aside class="order-1 bg-slate-50/40 xl:order-2 xl:col-span-4 xl:border-l xl:border-gray-200/80">
                <div class="flex flex-col gap-4 pt-4 pb-4 sm:pt-5 sm:pb-5 xl:sticky xl:top-5 xl:self-start">
                    @component('partials.show-section', [
                        'title' => 'QR Code',
                        'icon' => 'fas fa-qrcode',
                        'accent' => 'indigo',
                        'bodyClass' => 'flex flex-col items-center',
                    ])
                        <div id="vehicleQrDisplay" class="flex items-center justify-center rounded-xl border border-gray-100 bg-slate-50/80 p-4"></div>
                        <p class="mt-3 w-full break-all text-center font-mono text-sm font-medium text-gray-900">{{ $car->qrcode }}</p>
                        <p class="mt-1 text-xs text-gray-500">สแกนด้วยแอปมือถือเพื่อบันทึกรถ</p>
                    @endcomponent
                </div>
            </aside>
            @endif

            <div class="order-2 xl:order-1 {{ $car->qrcode ? 'xl:col-span-8' : 'xl:col-span-12' }}">
                <div class="flex flex-col gap-4 pt-4 pb-4 sm:pt-5 sm:pb-5">
                    @component('partials.show-section', [
                        'id' => 'vehicle-show-general',
                        'title' => 'ข้อมูลพื้นฐาน',
                        'icon' => 'fas fa-truck',
                        'accent' => 'primary',
                    ])
                        <dl class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
                            @component('partials.show-detail-field', ['label' => 'ป้ายทะเบียน', 'value' => $car->car_no, 'mono' => true])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'ยี่ห้อ', 'value' => $car->brand])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'รุ่น', 'value' => $car->model])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'รุ่น/ล็อต', 'value' => $car->gen_lot])
                            @endcomponent
                        </dl>
                        <div class="mt-4 rounded-lg border border-dashed border-gray-200 bg-slate-50/70 p-3.5 sm:p-4">
                            <p class="mb-3 text-[11px] font-semibold uppercase tracking-wider text-gray-500">ข้อมูลระบบ</p>
                            <dl class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                @component('partials.show-detail-field', ['label' => 'วันที่สร้าง', 'value' => $createdAtThai])
                                @endcomponent
                                @component('partials.show-detail-field', ['label' => 'อัปเดตล่าสุด', 'value' => $updatedAtThai])
                                @endcomponent
                            </dl>
                        </div>
                    @endcomponent

                    @component('partials.show-section', [
                        'id' => 'vehicle-show-technical',
                        'title' => 'ข้อมูลเทคนิค',
                        'icon' => 'fas fa-cogs',
                        'accent' => 'sky',
                    ])
                        <dl class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
                            @component('partials.show-detail-field', [
                                'label' => 'ไมล์',
                                'value' => $car->mile_number !== null && $car->mile_number !== '' ? number_format((int) $car->mile_number).' ไมล์' : null,
                            ])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'รหัสซื้อ', 'value' => $car->buy_id])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'สถานะ'])
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusBadgeClass }}">
                                    {{ $statusLabel }}
                                </span>
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'ลำดับ', 'value' => $car->seq])
                            @endcomponent
                            @if($car->car_approve_id)
                                @component('partials.show-detail-field', ['label' => 'รหัสอนุมัติ', 'value' => $car->car_approve_id])
                                @endcomponent
                            @endif
                        </dl>
                    @endcomponent

                    @component('partials.show-section', [
                        'id' => 'vehicle-show-routes',
                        'title' => 'สายงานที่รับผิดชอบ',
                        'icon' => 'fas fa-route',
                        'accent' => 'emerald',
                    ])
                        @if($car->parentZones->isEmpty())
                            <p class="text-sm text-gray-500">ยังไม่ได้ผูกสายงาน — แก้ไขรถแล้วเลือกสายได้</p>
                        @else
                            <ul class="divide-y divide-gray-100 rounded-lg border border-gray-100">
                                @foreach($car->parentZones as $zone)
                                    <li class="flex flex-wrap items-center justify-between gap-2 px-3 py-3 text-sm">
                                        <x-parent-zone-route-label :route="$zone" />
                                        <a href="{{ route('parent-zones.show', $zone) }}"
                                           class="shrink-0 font-medium text-primary-600 hover:text-primary-800">ดูสาย</a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    @endcomponent

                    @component('partials.show-section', [
                        'id' => 'vehicle-show-parking',
                        'title' => 'ตำแหน่งสแกนล่าสุด',
                        'icon' => 'fas fa-location-dot',
                        'accent' => 'sky',
                    ])
                        @if($mobileScan)
                            <dl class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
                                @component('partials.show-detail-field', ['label' => 'สถานะ', 'value' => $mobileScan['status_label']])
                                @endcomponent
                                @component('partials.show-detail-field', ['label' => 'เวลาสแกน', 'value' => ThaiDateFormatter::dateTime($mobileScan['scanned_at'])])
                                @endcomponent
                                @component('partials.show-detail-field', ['label' => 'ตำแหน่ง', 'value' => $mobileScan['location_label'] !== '' ? $mobileScan['location_label'] : '—', 'colSpan' => 'sm:col-span-2'])
                                @endcomponent
                                @if($mobileScan['latitude'] !== null && $mobileScan['longitude'] !== null)
                                @component('partials.show-detail-field', ['label' => 'พิกัด GPS', 'value' => sprintf('%.5f, %.5f', $mobileScan['latitude'], $mobileScan['longitude']), 'mono' => true, 'colSpan' => 'sm:col-span-2'])
                                @endcomponent
                                @endif
                            </dl>
                            @if($mobileScan['maps_url'])
                                <a href="{{ $mobileScan['maps_url'] }}" target="_blank" rel="noopener noreferrer"
                                   class="mt-3 inline-flex items-center text-sm font-medium text-primary-600 hover:text-primary-800">
                                    <i class="fas fa-map-marker-alt mr-2"></i>เปิดใน Google Maps
                                </a>
                            @endif
                        @else
                            <div class="rounded-lg border border-dashed border-gray-200 bg-slate-50/80 px-4 py-8 text-center">
                                <i class="fas fa-qrcode mb-2 text-2xl text-gray-300"></i>
                                <p class="text-sm text-gray-500">ยังไม่มีการสแกนจากแอปมือถือ</p>
                                <p class="mt-1 text-xs text-gray-400">สแกน QR ที่หน้าเริ่มงานเพื่อบันทึกพิกัดและสถานะ</p>
                            </div>
                        @endif
                        @if($factory)
                            <div class="mt-4 rounded-lg border border-gray-100 bg-slate-50/60 px-3.5 py-3">
                                <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-500">โรงกำจัดล่าสุด (checkout รายการขนส่ง)</p>
                                <p class="mt-1 text-sm font-medium text-gray-900">{{ $factory->shot_name }}</p>
                                @if($checkoutAtThai)
                                    <p class="text-sm text-gray-500">{{ $checkoutAtThai }}</p>
                                @endif
                            </div>
                        @endif
                    @endcomponent

                    @if($car->note)
                    @component('partials.show-section', [
                        'id' => 'vehicle-show-note',
                        'title' => 'หมายเหตุ',
                        'icon' => 'fas fa-sticky-note',
                        'accent' => 'amber',
                    ])
                        <p class="whitespace-pre-wrap rounded-lg border border-gray-100 bg-slate-50/60 px-3.5 py-3 text-sm leading-relaxed text-gray-900">{{ $car->note }}</p>
                    @endcomponent
                    @endif

                    @component('partials.show-section', [
                        'id' => 'vehicle-show-maintenance',
                        'title' => 'ประวัติการซ่อมบำรุง',
                        'icon' => 'fas fa-tools',
                        'accent' => 'violet',
                    ])
                        <div class="rounded-lg border border-dashed border-gray-200 bg-slate-50/80 px-4 py-8 text-center">
                            <i class="fas fa-inbox mb-2 text-2xl text-gray-300"></i>
                            <p class="text-sm text-gray-500">ยังไม่มีข้อมูลการซ่อมบำรุง</p>
                        </div>
                    @endcomponent
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@if($car->qrcode)
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var display = document.getElementById('vehicleQrDisplay');
        if (!display) return;

        var qrcode = @json($car->qrcode);
        var size = Math.min(200, Math.floor(window.innerWidth * 0.45));
        var url = 'https://api.qrserver.com/v1/create-qr-code/?size=' + size + 'x' + size + '&data=' + encodeURIComponent(qrcode);
        var img = document.createElement('img');
        img.src = url;
        img.alt = 'QR Code';
        img.width = size;
        img.height = size;
        img.className = 'rounded-lg';
        img.onerror = function () {
            img.src = 'https://chart.googleapis.com/chart?chs=' + size + 'x' + size + '&cht=qr&chl=' + encodeURIComponent(qrcode);
        };
        display.appendChild(img);
    });
</script>
@endpush
@endif
