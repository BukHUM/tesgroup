@php
    $car = $car ?? null;
    $routeZones = $routeZones ?? collect();
    $selectedRouteZoneIds = $selectedRouteZoneIds ?? ($car ? $car->parentZones->pluck('id')->all() : []);

    $fc = 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = 'mb-2 block text-[11px] font-semibold uppercase tracking-wider text-gray-500';
    $fh = 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fe = 'mt-1.5 text-sm text-red-600';
    $fg = 'gap-3';
    $cancelUrl = $cancelUrl ?? route('vehicles.index');
@endphp

<div class="grid grid-cols-1 items-start xl:grid-cols-12">
    <div class="order-2 xl:order-1 xl:col-span-8">
        <div class="flex flex-col gap-4 pt-4 pb-4 sm:pt-5 sm:pb-5">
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
        </div>
    </div>

    <aside class="order-1 border-b border-gray-200/80 bg-slate-50/40 xl:order-2 xl:col-span-4 xl:border-b-0 xl:border-l xl:border-gray-200/80">
        <div class="flex flex-col gap-4 pt-4 pb-4 sm:pt-5 sm:pb-5">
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
        </div>
    </aside>
</div>
