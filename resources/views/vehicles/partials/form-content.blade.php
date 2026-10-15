@php
    $car = $car ?? null;
    $routeZones = $routeZones ?? collect();
    $selectedRouteZoneIds = $selectedRouteZoneIds ?? ($car ? $car->parentZones->pluck('id')->all() : []);
    $cancelUrl = $cancelUrl ?? route('vehicles.index');
    extract(\App\Support\EquipmentFormFieldClasses::tokens(), EXTR_SKIP);
@endphp

<x-equipment-form-layout>
    <x-slot:main>
        @component('partials.show-section', [
            'id' => 'section-vehicle-general',
            'title' => 'ข้อมูลพื้นฐาน',
            'icon' => 'fas fa-truck',
            'accent' => 'primary',
        ])
            @include('vehicles.partials.form-general-fields', [
                'car' => $car,
                'fc' => $fc,
                'fl' => $fl,
                'fe' => $fe,
                'fh' => $fh,
                'fg' => $fg,
            ])
        @endcomponent

        @component('partials.show-section', [
            'id' => 'section-vehicle-routes',
            'title' => 'สายงานที่รับผิดชอบ',
            'icon' => 'fas fa-route',
            'accent' => 'emerald',
        ])
            @include('vehicles.partials.form-route-fields', [
                'routeZones' => $routeZones,
                'selectedRouteZoneIds' => $selectedRouteZoneIds,
                'fl' => $fl,
                'fe' => $fe,
            ])
        @endcomponent
    </x-slot:main>

    <x-slot:aside>
        @component('partials.show-section', [
            'id' => 'section-vehicle-note',
            'title' => 'หมายเหตุ',
            'icon' => 'fas fa-sticky-note',
            'accent' => 'amber',
        ])
            <label for="note" class="{{ $fl }}">ข้อความเพิ่มเติม</label>
            <textarea id="note" name="note" rows="4" class="{{ $fc }} @error('note') border-red-500 @enderror"
                      placeholder="หมายเหตุ (ถ้ามี)">{{ old('note', $car->note ?? '') }}</textarea>
            @error('note')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        @endcomponent

        @include('partials.form-sticky-toolbar', [
            'cancelUrl' => $cancelUrl,
            'formId' => 'vehicle-main-form',
        ])
    </x-slot:aside>
</x-equipment-form-layout>
