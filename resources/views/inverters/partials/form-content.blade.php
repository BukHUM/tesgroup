@php
    $inverter = $inverter ?? null;
    $hospitals = $hospitals ?? collect();
    $routeZones = $routeZones ?? collect();
    $submitLabel = $submitLabel ?? 'บันทึก';

    $fc = 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = 'mb-2 block text-[11px] font-semibold uppercase tracking-wider text-gray-500';
    $fh = 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fe = 'mt-1.5 text-sm text-red-600';
    $fg = 'gap-3';
    $fStack = 'space-y-4';
    $cancelUrl = $cancelUrl ?? route('inverters.index');
@endphp

<div class="grid grid-cols-1 items-start xl:grid-cols-12">
    <div class="order-2 xl:order-1 xl:col-span-8">
        <div class="flex flex-col gap-4 pt-4 pb-4 sm:pt-5 sm:pb-5">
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
        </div>
    </div>

    <aside class="order-1 border-b border-gray-200/80 bg-slate-50/40 xl:order-2 xl:col-span-4 xl:border-b-0 xl:border-l xl:border-gray-200/80">
        <div class="flex flex-col gap-4 pt-4 pb-4 sm:pt-5 sm:pb-5">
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
                    'currentPhotoAlt' => $inverter ? 'รูปเครื่องแปลงไฟ ' . $inverter->model : null,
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
        </div>
    </aside>
</div>
