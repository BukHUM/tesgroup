@php
    $tank = $tank ?? null;
    $hospitals = $hospitals ?? collect();
    $routeZones = $routeZones ?? collect();
    $tankMaterials = $tankMaterials ?? collect();
    $tankColors = $tankColors ?? collect();

    $fc = 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = 'mb-2 block text-[11px] font-semibold uppercase tracking-wider text-gray-500';
    $fh = 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fe = 'mt-1.5 text-sm text-red-600';
    $fg = 'gap-3';
    $fStack = 'space-y-4';
    $cancelUrl = $cancelUrl ?? route('tanks.index');
@endphp

<div class="grid grid-cols-1 items-start xl:grid-cols-12">
    <div class="order-2 xl:order-1 xl:col-span-8">
        <div class="flex flex-col gap-4 pt-4 pb-4 sm:pt-5 sm:pb-5">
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
        </div>
    </div>

    <aside class="order-1 border-b border-gray-200/80 bg-slate-50/40 xl:order-2 xl:col-span-4 xl:border-b-0 xl:border-l xl:border-gray-200/80">
        <div class="flex flex-col gap-4 pt-4 pb-4 sm:pt-5 sm:pb-5">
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
                    'currentPhotoAlt' => $tank ? 'รูปถัง ' . $tank->tank_code : null,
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
        </div>
    </aside>
</div>
