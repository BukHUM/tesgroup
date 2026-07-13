@extends('layouts.app')

@section('title', 'รายละเอียดเครื่องชั่งน้ำหนัก - TES Group')

@section('content')
@php
    use App\Support\ThaiDateFormatter;

    $hospital = $scale->hospital;

    [$statusLabel, $statusBadgeClass] = match ($scale->status) {
        'active' => ['ใช้งาน', 'bg-green-100 text-green-800'],
        'maintenance' => ['ซ่อมบำรุง', 'bg-yellow-100 text-yellow-800'],
        'inactive' => ['หยุดใช้งาน', 'bg-red-100 text-red-800'],
        default => ['ไม่ระบุ', 'bg-gray-100 text-gray-800'],
    };

    $displayTypeLabel = match ($scale->display_type) {
        'lcd' => 'LCD',
        'led' => 'LED',
        'oled' => 'OLED',
        'analog' => 'Analog',
        default => filled($scale->display_type) ? ucfirst($scale->display_type) : null,
    };

    $powerSourceLabel = match ($scale->power_source) {
        'battery' => 'แบตเตอรี่',
        'ac_adapter' => 'AC Adapter',
        'both' => 'ทั้งสองแบบ',
        default => filled($scale->power_source) ? ucfirst($scale->power_source) : null,
    };

    $createdAtThai = ThaiDateFormatter::dateTime($scale->created_at);
    $updatedAtThai = ThaiDateFormatter::dateTime($scale->updated_at);
    $fg = 'gap-3';
@endphp

<div class="p-6">
    <x-page-header title="รายละเอียดเครื่องชั่งน้ำหนัก" :subtitle="$scale->brand_text . ' · ' . $scale->model">
        <x-slot:actions>
            <a href="{{ route('scales.edit', $scale) }}"
               class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-primary-700">
                <i class="fas fa-edit mr-2"></i>แก้ไขข้อมูล
            </a>
            <a href="{{ route('scales.index') }}"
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
                        'photoPath' => $scale->photo_path,
                        'title' => 'รูปเครื่องชั่ง',
                        'alt' => 'รูปเครื่องชั่ง ' . $scale->model,
                        'showUploadButton' => false,
                        'headerIcon' => 'fa-camera',
                        'accent' => 'sky',
                        'placeholderIcon' => 'fa-weight',
                        'emptyHint' => 'ยังไม่มีรูปเครื่องชั่ง — แก้ไขข้อมูลเพื่อเพิ่มรูป',
                    ])

                    @if($scale->qr_code)
                    @component('partials.show-section', [
                        'title' => 'QR Code',
                        'icon' => 'fas fa-qrcode',
                        'accent' => 'indigo',
                        'bodyClass' => 'flex flex-col items-center',
                    ])
                        <div id="scaleQrDisplay" class="flex items-center justify-center rounded-xl border border-gray-100 bg-slate-50/80 p-4"></div>
                        <p class="mt-3 w-full break-all text-center font-mono text-sm font-medium text-gray-900">{{ $scale->qr_code }}</p>
                        <p class="mt-1 text-xs text-gray-500">สแกนด้วยแอปมือถือเพื่อระบุเครื่องชั่ง</p>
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
                        'id' => 'scale-show-general',
                        'title' => 'ข้อมูลพื้นฐาน',
                        'icon' => 'fas fa-weight',
                        'accent' => 'primary',
                    ])
                        <dl class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
                            @component('partials.show-detail-field', ['label' => 'ยี่ห้อ', 'value' => $scale->brand_text])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'รุ่น', 'value' => $scale->model])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'หมายเลขซีเรียล', 'value' => $scale->serial_number, 'mono' => true])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'ประเภทเครื่องชั่ง', 'value' => $scale->scale_type_text])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'สถานะ'])
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusBadgeClass }}">
                                    {{ $statusLabel }}
                                </span>
                            @endcomponent
                            @if($scale->qr_code)
                                @component('partials.show-detail-field', ['label' => 'QR Code', 'value' => $scale->qr_code, 'mono' => true, 'colSpan' => 'sm:col-span-2'])
                                @endcomponent
                            @endif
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
                        'id' => 'scale-show-technical',
                        'title' => 'ข้อมูลเทคนิค',
                        'icon' => 'fas fa-cogs',
                        'accent' => 'violet',
                    ])
                        <dl class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
                            @component('partials.show-detail-field', ['label' => 'ความจุสูงสุด', 'value' => $scale->max_capacity_formatted])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'ความแม่นยำ', 'value' => $scale->accuracy])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'ประเภทหน้าจอ', 'value' => $displayTypeLabel])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'แหล่งพลังงาน', 'value' => $powerSourceLabel])
                            @endcomponent
                        </dl>
                    @endcomponent

                    @component('partials.show-section', [
                        'id' => 'scale-show-routes',
                        'title' => 'สายงานที่รับผิดชอบ',
                        'icon' => 'fas fa-route',
                        'accent' => 'emerald',
                    ])
                        @include('partials.equipment-work-routes-show', [
                            'parentZones' => $scale->parentZones,
                            'hospital' => $scale->hospital,
                        ])
                    @endcomponent

                    @component('partials.show-section', [
                        'id' => 'scale-show-location',
                        'title' => 'ข้อมูลตำแหน่งที่ตั้ง',
                        'icon' => 'fas fa-map-marker-alt',
                        'accent' => 'emerald',
                    ])
                        <dl class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
                            @component('partials.show-detail-field', ['label' => 'โรงพยาบาล', 'colSpan' => 'sm:col-span-2'])
                                @if($hospital)
                                    <a href="{{ route('hospitals.show', $hospital) }}" class="font-medium text-primary-600 hover:underline">
                                        {{ $hospital->hospital_name }}
                                    </a>
                                    @if($hospital->hospital_code)
                                        <span class="mt-0.5 block font-mono text-xs text-gray-500">รหัส {{ $hospital->hospital_code }}</span>
                                    @endif
                                @else
                                    —
                                @endif
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'แผนก/หน่วยงาน', 'value' => $scale->department])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'รายละเอียดตำแหน่งที่ตั้ง', 'value' => $scale->location_detail, 'colSpan' => 'sm:col-span-2'])
                            @endcomponent
                        </dl>
                    @endcomponent

                    @if($scale->notes)
                    @component('partials.show-section', [
                        'id' => 'scale-show-note',
                        'title' => 'หมายเหตุ',
                        'icon' => 'fas fa-sticky-note',
                        'accent' => 'amber',
                    ])
                        <p class="whitespace-pre-wrap rounded-lg border border-gray-100 bg-slate-50/60 px-3.5 py-3 text-sm leading-relaxed text-gray-900">{{ $scale->notes }}</p>
                    @endcomponent
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@if($scale->qr_code)
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var display = document.getElementById('scaleQrDisplay');
        if (!display) return;

        var qrcode = @json($scale->qr_code);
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
