@extends('layouts.app')

@section('title', 'รายละเอียดปริ๊นเตอร์ - TES Group')

@section('content')
@php
    use App\Support\ThaiDateFormatter;

    [$statusLabel, $statusBadgeClass] = match ($printer->status) {
        'maintenance' => ['ซ่อมบำรุง', 'bg-yellow-100 text-yellow-800'],
        'inactive' => ['หยุดใช้งาน', 'bg-red-100 text-red-800'],
        default => ['ใช้งาน', 'bg-green-100 text-green-800'],
    };

    $connectivityLabel = match ($printer->connectivity) {
        'usb' => 'USB',
        'wifi' => 'WiFi',
        'ethernet' => 'Ethernet',
        'bluetooth' => 'Bluetooth',
        'multiple' => 'หลายแบบ',
        default => $printer->connectivity ? ucfirst($printer->connectivity) : null,
    };

    $createdAtThai = ThaiDateFormatter::dateTime($printer->created_at);
    $updatedAtThai = ThaiDateFormatter::dateTime($printer->updated_at);
    $fg = 'gap-3';
    $subtitle = $printer->brand_text . ' · ' . $printer->model;
@endphp

<div class="p-6">
    <x-page-header title="รายละเอียดปริ๊นเตอร์" :subtitle="$subtitle">
        <x-slot:actions>
            <a href="{{ route('printers.edit', $printer) }}"
               class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-primary-700">
                <i class="fas fa-edit mr-2"></i>แก้ไขข้อมูล
            </a>
            <a href="{{ route('printers.index') }}"
               class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-2"></i>กลับ
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="grid grid-cols-1 items-start xl:grid-cols-12">
            <aside class="order-1 bg-slate-50/40 xl:order-2 xl:col-span-4 xl:border-l xl:border-gray-200/80">
                <div class="flex flex-col gap-4 pt-4 pb-4 sm:pt-5 sm:pb-5 xl:sticky xl:top-5 xl:self-start">
                    @include('partials.equipment-photo-show-card', [
                        'variant' => 'embedded',
                        'photoPath' => $printer->photo_path,
                        'title' => 'รูปปริ๊นเตอร์',
                        'alt' => 'รูปปริ๊นเตอร์ ' . $printer->model,
                        'showUploadButton' => false,
                        'headerIcon' => 'fa-camera',
                        'accent' => 'sky',
                        'placeholderIcon' => 'fa-print',
                        'emptyHint' => 'ยังไม่มีรูปปริ๊นเตอร์ — แก้ไขข้อมูลเพื่อเพิ่มรูป',
                    ])

                    @if($printer->qr_code)
                    @component('partials.show-section', [
                        'title' => 'QR Code',
                        'icon' => 'fas fa-qrcode',
                        'accent' => 'indigo',
                        'bodyClass' => 'flex flex-col items-center',
                    ])
                        <div id="printerQrDisplay" class="flex items-center justify-center rounded-xl border border-gray-100 bg-slate-50/80 p-4"></div>
                        <p class="mt-3 w-full break-all text-center font-mono text-sm font-medium text-gray-900">{{ $printer->qr_code }}</p>
                        <p class="mt-1 text-xs text-gray-500">สแกนด้วยแอปมือถือเพื่อระบุปริ๊นเตอร์</p>
                        <div class="mt-4 w-full">
                            @include('partials.equipment-operational-status', ['operationalStatus' => $operationalStatus ?? []])
                        </div>
                    @endcomponent
                    @endif
                </div>
            </aside>

            <div class="order-2 xl:order-1 xl:col-span-8">
                <div class="flex flex-col gap-4 pt-4 pb-4 sm:pt-5 sm:pb-5">
                    @component('partials.show-section', [
                        'id' => 'printer-show-general',
                        'title' => 'ข้อมูลพื้นฐาน',
                        'icon' => 'fas fa-print',
                        'accent' => 'primary',
                    ])
                        <dl class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
                            @component('partials.show-detail-field', ['label' => 'ยี่ห้อ', 'value' => $printer->brand_text])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'รุ่น', 'value' => $printer->model])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'หมายเลขซีเรียล', 'value' => $printer->serial_number, 'mono' => true])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'ประเภทปริ๊นเตอร์', 'value' => $printer->printer_type_text])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'สถานะ'])
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusBadgeClass }}">
                                    {{ $statusLabel }}
                                </span>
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
                        'id' => 'printer-show-spec',
                        'title' => 'ข้อมูลเทคนิค',
                        'icon' => 'fas fa-cogs',
                        'accent' => 'emerald',
                    ])
                        <dl class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
                            @component('partials.show-detail-field', ['label' => 'ความเร็วในการพิมพ์', 'value' => $printer->print_speed])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'ความละเอียด', 'value' => $printer->resolution])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'ขนาดกระดาษรองรับ', 'value' => $printer->paper_size])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'การเชื่อมต่อ', 'value' => $connectivityLabel])
                            @endcomponent
                        </dl>
                    @endcomponent

                    @component('partials.show-section', [
                        'id' => 'printer-show-routes',
                        'title' => 'สายงานที่รับผิดชอบ',
                        'icon' => 'fas fa-route',
                        'accent' => 'emerald',
                    ])
                        @include('partials.equipment-work-routes-show', [
                            'parentZones' => $printer->parentZones,
                            'hospital' => $printer->hospital,
                        ])
                    @endcomponent

                    @if($printer->notes)
                    @component('partials.show-section', [
                        'id' => 'printer-show-note',
                        'title' => 'หมายเหตุ',
                        'icon' => 'fas fa-sticky-note',
                        'accent' => 'amber',
                    ])
                        <p class="whitespace-pre-wrap rounded-lg border border-gray-100 bg-slate-50/60 px-3.5 py-3 text-sm leading-relaxed text-gray-900">{{ $printer->notes }}</p>
                    @endcomponent
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@if($printer->qr_code)
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var display = document.getElementById('printerQrDisplay');
        if (!display) return;

        var qrcode = @json($printer->qr_code);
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
