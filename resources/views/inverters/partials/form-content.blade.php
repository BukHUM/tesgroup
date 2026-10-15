@php
    $inverter = $inverter ?? null;
    $hospitals = $hospitals ?? collect();
    $routeZones = $routeZones ?? collect();
    $submitLabel = $submitLabel ?? 'บันทึก';
    $cancelUrl = $cancelUrl ?? route('inverters.index');
    extract(\App\Support\EquipmentFormFieldClasses::tokens(), EXTR_SKIP);
@endphp
<x-equipment-form-layout>
    <x-slot:main>
        @component('partials.show-section', [
            'id' => 'section-inverter-qr',
            'title' => 'QR Code',
            'icon' => 'fas fa-qrcode',
            'accent' => 'indigo',
        ])
            @include('inverters.partials.form-qr-fields', [
                'inverter' => $inverter,
                'suggestedQrCode' => $suggestedQrCode ?? null,
                'fc' => $fc,
                'fl' => $fl,
                'fe' => $fe,
                'fh' => $fh,
            ])
        @endcomponent

        @component('partials.show-section', [
            'id' => 'section-inverter-general',
            'title' => 'ข้อมูลพื้นฐาน',
            'icon' => 'fas fa-bolt',
            'accent' => 'primary',
        ])
            @include('inverters.partials.form-general-fields', [
                'inverter' => $inverter,
                'fc' => $fc,
                'fl' => $fl,
                'fe' => $fe,
                'fh' => $fh,
                'fg' => $fg,
            ])
        @endcomponent

        @component('partials.show-section', [
            'id' => 'section-inverter-spec',
            'title' => 'ข้อมูลเทคนิค',
            'icon' => 'fas fa-cogs',
            'accent' => 'violet',
        ])
            @include('inverters.partials.form-spec-fields', [
                'inverter' => $inverter,
                'fc' => $fc,
                'fl' => $fl,
                'fe' => $fe,
                'fg' => $fg,
            ])
        @endcomponent

        @component('partials.show-section', [
            'id' => 'section-inverter-routes',
            'title' => 'สายงานที่รับผิดชอบ',
            'icon' => 'fas fa-route',
            'accent' => 'emerald',
        ])
            @include('partials.equipment-work-route-fields', [
                'routeZones' => $routeZones,
                'selectedRouteZoneIds' => $inverter ? $inverter->parentZones->pluck('id')->all() : [],
                'fl' => $fl,
                'fe' => $fe,
            ])
        @endcomponent

        @component('partials.show-section', [
            'id' => 'section-inverter-location',
            'title' => 'สถานที่ตั้งและโรงพยาบาล',
            'icon' => 'fas fa-map-marker-alt',
            'accent' => 'emerald',
        ])
            @include('inverters.partials.form-location-fields', [
                'inverter' => $inverter,
                'hospitals' => $hospitals,
                'fc' => $fc,
                'fl' => $fl,
                'fe' => $fe,
                'fh' => $fh,
                'fg' => $fg,
                'fStack' => $fStack,
            ])
        @endcomponent
    </x-slot:main>

    <x-slot:aside>
        @component('partials.show-section', [
            'id' => 'section-inverter-photo',
            'title' => 'รูปเครื่องแปลงไฟ',
            'icon' => 'fas fa-camera',
            'accent' => 'sky',
            'bodyClass' => 'p-4 sm:p-5',
        ])
            @include('partials.equipment-photo-upload', [
                'uid' => $inverter ? 'inverter-edit' : 'inverter-create',
                'hideHeading' => true,
                'currentPhotoPath' => $inverter->photo_path ?? null,
                'currentPhotoAlt' => $inverter ? 'รูปเครื่องแปลงไฟ '.$inverter->model : null,
                'optionalLine' => $inverter
                    ? 'อัปโหลดใหม่จะแทนที่รูปเดิม · JPEG, PNG, WebP · ไม่เกิน 4MB'
                    : 'JPEG, PNG, WebP · ไม่เกิน 4MB',
                'tallZone' => $inverter ? (bool) $inverter->photo_path : false,
                'fh' => $fh,
            ])
        @endcomponent

        @component('partials.show-section', [
            'id' => 'section-inverter-notes',
            'title' => 'หมายเหตุ',
            'icon' => 'fas fa-sticky-note',
            'accent' => 'amber',
        ])
            <label for="notes" class="{{ $fl }}">ข้อความเพิ่มเติม</label>
            <textarea name="notes" id="notes" rows="4"
                      placeholder="หมายเหตุ (ถ้ามี)"
                      class="{{ $fc }} @error('notes') border-red-500 @enderror">{{ old('notes', $inverter->notes ?? '') }}</textarea>
            @error('notes')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        @endcomponent

        @include('partials.form-sticky-toolbar', [
            'cancelUrl' => $cancelUrl,
            'formId' => 'inverter-main-form',
            'submitLabel' => $submitLabel,
        ])
    </x-slot:aside>
</x-equipment-form-layout>
