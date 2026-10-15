@php
    $tank = $tank ?? null;
    $hospitals = $hospitals ?? collect();
    $routeZones = $routeZones ?? collect();
    $tankMaterials = $tankMaterials ?? collect();
    $tankColors = $tankColors ?? collect();
    $cancelUrl = $cancelUrl ?? route('tanks.index');
    extract(\App\Support\EquipmentFormFieldClasses::tokens(), EXTR_SKIP);
@endphp
<x-equipment-form-layout>
    <x-slot:main>
        @component('partials.show-section', [
            'id' => 'section-tank-general',
            'title' => 'ข้อมูลพื้นฐาน',
            'icon' => 'fas fa-trash-alt',
            'accent' => 'primary',
        ])
            @include('tanks.partials.form-general-fields', [
                'tank' => $tank,
                'tankMaterials' => $tankMaterials,
                'tankColors' => $tankColors,
                'fc' => $fc,
                'fl' => $fl,
                'fe' => $fe,
                'fh' => $fh,
                'fg' => $fg,
            ])
        @endcomponent

        @component('partials.show-section', [
            'id' => 'section-tank-routes',
            'title' => 'สายงานที่รับผิดชอบ',
            'icon' => 'fas fa-route',
            'accent' => 'emerald',
        ])
            @include('partials.equipment-work-route-fields', [
                'routeZones' => $routeZones,
                'selectedRouteZoneIds' => $tank ? $tank->parentZones->pluck('id')->all() : [],
                'fl' => $fl,
                'fe' => $fe,
            ])
        @endcomponent

        @component('partials.show-section', [
            'id' => 'section-tank-placement',
            'title' => 'สถานที่ตั้งและโรงพยาบาล',
            'icon' => 'fas fa-map-marker-alt',
            'accent' => 'emerald',
        ])
            @include('tanks.partials.form-placement-fields', [
                'tank' => $tank,
                'hospitals' => $hospitals,
                'fc' => $fc,
                'fl' => $fl,
                'fe' => $fe,
                'fh' => $fh,
                'fStack' => $fStack,
            ])
        @endcomponent
    </x-slot:main>

    <x-slot:aside>
        @component('partials.show-section', [
            'id' => 'section-tank-photo',
            'title' => 'รูปถัง',
            'icon' => 'fas fa-camera',
            'accent' => 'sky',
            'bodyClass' => 'p-4 sm:p-5',
        ])
            @include('partials.equipment-photo-upload', [
                'uid' => $tank ? 'tank-edit' : 'tank-create',
                'hideHeading' => true,
                'currentPhotoPath' => $tank->photo_path ?? null,
                'currentPhotoAlt' => $tank ? 'รูปถัง '.$tank->tank_code : null,
                'optionalLine' => $tank
                    ? 'อัปโหลดใหม่จะแทนที่รูปเดิม · JPEG, PNG, WebP · ไม่เกิน 4MB'
                    : 'JPEG, PNG, WebP · ไม่เกิน 4MB',
                'tallZone' => $tank ? (bool) $tank->photo_path : false,
                'fh' => $fh,
            ])
        @endcomponent

        @component('partials.show-section', [
            'id' => 'section-tank-note',
            'title' => 'หมายเหตุ',
            'icon' => 'fas fa-sticky-note',
            'accent' => 'amber',
        ])
            <label for="note" class="{{ $fl }}">ข้อความเพิ่มเติม</label>
            <textarea id="note" name="note" rows="4" class="{{ $fc }} @error('note') border-red-500 @enderror"
                      placeholder="หมายเหตุ (ถ้ามี)">{{ old('note', $tank->note ?? '') }}</textarea>
            @error('note')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        @endcomponent

        @include('partials.form-sticky-toolbar', [
            'cancelUrl' => $cancelUrl,
            'formId' => 'tank-main-form',
        ])
    </x-slot:aside>
</x-equipment-form-layout>
