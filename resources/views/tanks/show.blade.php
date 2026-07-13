@extends('layouts.app')

@section('title', 'รายละเอียดถังขยะ - TES Group')

@section('content')
@php
    use App\Support\ThaiDateFormatter;

    $hospital = $tank->hospital;
    $sizeLabel = $tank->capacity <= 60 ? 'ขนาดเล็ก' : ($tank->capacity <= 150 ? 'ขนาดกลาง' : 'ขนาดใหญ่');

    [$statusLabel, $statusBadgeClass] = match ((int) $tank->inactive) {
        1 => ['หยุดใช้งาน', 'bg-gray-100 text-gray-800'],
        2 => ['ซ่อมบำรุง', 'bg-yellow-100 text-yellow-800'],
        3 => ['เสียหาย', 'bg-red-100 text-red-800'],
        default => ['ใช้งาน', 'bg-green-100 text-green-800'],
    };

    $colorSwatch = match ($tank->resolvedColor()) {
        'แดง', 'สีแดง' => 'bg-red-500',
        'เหลือง', 'สีเหลือง' => 'bg-yellow-400',
        'เขียว', 'สีเขียว' => 'bg-green-500',
        'น้ำเงิน', 'สีน้ำเงิน' => 'bg-blue-500',
        'ส้ม', 'สีส้ม' => 'bg-orange-500',
        'ดำ', 'สีดำ' => 'bg-gray-800',
        'ขาว', 'สีขาว' => 'bg-white border-2 border-gray-300',
        default => 'bg-gray-300',
    };

    $updaterName = ThaiDateFormatter::userDisplayName($tank->updater);
    $createdAtThai = ThaiDateFormatter::dateTime($tank->created_at);
    $updatedAtThai = ThaiDateFormatter::dateTime($tank->updated_at);
    $fg = 'gap-3';
@endphp

<div class="p-6">
    <x-page-header title="รายละเอียดถังขยะ" :subtitle="$tank->tank_name">
        <x-slot:actions>
            <a href="{{ route('tanks.edit', $tank) }}"
               class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-primary-700">
                <i class="fas fa-edit mr-2"></i>แก้ไขข้อมูล
            </a>
            <a href="{{ route('tanks.index') }}"
               class="inline-flex items-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-2"></i>กลับ
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="grid grid-cols-1 items-start xl:grid-cols-12">
            {{-- Sidebar: รูป + QR --}}
            <aside class="order-1 bg-slate-50/40 xl:order-2 xl:col-span-4 xl:border-l xl:border-gray-200/80">
                <div class="flex flex-col gap-4 pt-4 pb-4 sm:pt-5 sm:pb-5 xl:sticky xl:top-5 xl:self-start">
                    @include('partials.equipment-photo-show-card', [
                        'variant' => 'embedded',
                        'photoPath' => $tank->photo_path,
                        'title' => 'รูปถัง',
                        'alt' => 'รูปถัง ' . $tank->tank_code,
                        'showUploadButton' => false,
                        'headerIcon' => 'fa-camera',
                        'accent' => 'sky',
                        'placeholderIcon' => 'fa-trash-alt',
                        'emptyHint' => 'ยังไม่มีรูปถัง — แก้ไขข้อมูลเพื่อเพิ่มรูป',
                    ])

                    @if($tank->qrcode)
                    @component('partials.show-section', [
                        'title' => 'QR Code',
                        'icon' => 'fas fa-qrcode',
                        'accent' => 'indigo',
                        'bodyClass' => 'flex flex-col items-center',
                    ])
                        <div id="tankQrDisplay" class="flex items-center justify-center rounded-xl border border-gray-100 bg-slate-50/80 p-4"></div>
                        <p class="mt-3 w-full break-all text-center font-mono text-sm font-medium text-gray-900">{{ $tank->qrcode }}</p>
                        <p class="mt-1 text-xs text-gray-500">สแกนด้วยแอปมือถือเพื่อบันทึกถัง</p>
                    @endcomponent
                    @endif
                </div>
            </aside>

            {{-- เนื้อหาหลัก --}}
            <div class="order-2 xl:order-1 xl:col-span-8">
                <div class="flex flex-col gap-4 pt-4 pb-4 sm:pt-5 sm:pb-5">
                    @component('partials.show-section', [
                        'id' => 'tank-show-general',
                        'title' => 'ข้อมูลพื้นฐาน',
                        'icon' => 'fas fa-trash-alt',
                        'accent' => 'primary',
                    ])
                        <dl class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
                            @component('partials.show-detail-field', ['label' => 'รหัสถัง', 'value' => $tank->tank_code, 'mono' => true])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'สถานะ'])
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusBadgeClass }}">
                                    {{ $statusLabel }}
                                </span>
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'ขนาด / ความจุ', 'value' => $sizeLabel.' · '.number_format($tank->capacity, 0).' ลิตร'])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'น้ำหนักถัง (เปล่า)', 'value' => $tank->tank_weight !== null && $tank->tank_weight !== '' ? number_format((float) $tank->tank_weight, 2).' กก.' : null])
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'สีถัง'])
                                <span class="inline-flex items-center gap-2">
                                    <span class="inline-block h-4 w-4 rounded-full {{ $colorSwatch }} ring-1 ring-black/10" title="{{ $tank->resolvedColor() }}"></span>
                                    {{ $tank->resolvedColor() ?: '—' }}
                                </span>
                            @endcomponent
                            @component('partials.show-detail-field', ['label' => 'วัสดุ', 'value' => $tank->resolvedMaterial()])
                            @endcomponent
                        </dl>
                        <div class="mt-4 rounded-lg border border-dashed border-gray-200 bg-slate-50/70 p-3.5 sm:p-4">
                            <p class="mb-3 text-[11px] font-semibold uppercase tracking-wider text-gray-500">ข้อมูลระบบ</p>
                            <dl class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                @component('partials.show-detail-field', ['label' => 'วันที่สร้าง', 'value' => $createdAtThai])
                                @endcomponent
                                @component('partials.show-detail-field', ['label' => 'อัปเดตล่าสุด', 'value' => $updatedAtThai])
                                @endcomponent
                                @component('partials.show-detail-field', ['label' => 'อัปเดตโดย', 'value' => $updaterName])
                                @endcomponent
                            </dl>
                        </div>
                    @endcomponent

                    @component('partials.show-section', [
                        'id' => 'tank-show-routes',
                        'title' => 'สายงานที่รับผิดชอบ',
                        'icon' => 'fas fa-route',
                        'accent' => 'emerald',
                    ])
                        @include('partials.equipment-work-routes-show', [
                            'parentZones' => $tank->parentZones,
                            'hospital' => $tank->hospital,
                        ])
                    @endcomponent

                    @component('partials.show-section', [
                        'id' => 'tank-show-location',
                        'title' => 'สถานที่ตั้งและโรงพยาบาล',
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
                            @component('partials.show-detail-field', ['label' => 'ตำแหน่งตั้งถัง', 'value' => $tank->location_note, 'colSpan' => 'sm:col-span-2'])
                            @endcomponent
                        </dl>
                    @endcomponent

                    @if($tank->note)
                    @component('partials.show-section', [
                        'id' => 'tank-show-note',
                        'title' => 'หมายเหตุ',
                        'icon' => 'fas fa-sticky-note',
                        'accent' => 'amber',
                    ])
                        <p class="whitespace-pre-wrap rounded-lg border border-gray-100 bg-slate-50/60 px-3.5 py-3 text-sm leading-relaxed text-gray-900">{{ $tank->note }}</p>
                    @endcomponent
                    @endif

                    @component('partials.show-section', [
                        'id' => 'tank-show-history',
                        'title' => 'สถานะการใช้งาน',
                        'icon' => 'fas fa-history',
                        'accent' => 'violet',
                    ])
                        @include('partials.equipment-operational-status', ['operationalStatus' => $operationalStatus ?? []])
                    @endcomponent
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@if($tank->qrcode)
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var display = document.getElementById('tankQrDisplay');
        if (!display) return;

        var qrcode = @json($tank->qrcode);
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
