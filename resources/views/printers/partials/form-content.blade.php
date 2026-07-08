@php
    $printer = $printer ?? null;
    $routeZones = $routeZones ?? collect();
    $cancelUrl = $cancelUrl ?? route('printers.index');

    $fc = 'w-full rounded-lg border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = 'mb-2 block text-[11px] font-semibold uppercase tracking-wider text-gray-500';
    $fh = 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fe = 'mt-1.5 text-sm text-red-600';
    $fg = 'gap-3';
@endphp

<div class="grid grid-cols-1 items-start xl:grid-cols-12">
    <div class="order-2 xl:order-1 xl:col-span-8">
        <div class="flex flex-col gap-4 pt-4 pb-4 sm:pt-5 sm:pb-5">
            @component('partials.show-section', [
                'id' => 'section-printer-qr',
                'title' => 'QR Code',
                'icon' => 'fas fa-qrcode',
                'accent' => 'indigo',
            ])
                @include('printers.partials.form-qr-fields', [
                    'printer' => $printer,
                    'suggestedQrCode' => $suggestedQrCode ?? null,
                    'fc' => $fc,
                    'fl' => $fl,
                    'fe' => $fe,
                    'fh' => $fh,
                ])
            @endcomponent

            @component('partials.show-section', [
                'id' => 'section-printer-general',
                'title' => 'ข้อมูลพื้นฐาน',
                'icon' => 'fas fa-print',
                'accent' => 'primary',
            ])
                @include('printers.partials.form-basic-fields', [
                    'printer' => $printer,
                    'fc' => $fc,
                    'fl' => $fl,
                    'fe' => $fe,
                    'fg' => $fg,
                ])
            @endcomponent

            @component('partials.show-section', [
                'id' => 'section-printer-spec',
                'title' => 'ข้อมูลเทคนิค',
                'icon' => 'fas fa-cogs',
                'accent' => 'emerald',
            ])
                @include('printers.partials.form-spec-fields', [
                    'printer' => $printer,
                    'fc' => $fc,
                    'fl' => $fl,
                    'fe' => $fe,
                    'fg' => $fg,
                ])
            @endcomponent

            @component('partials.show-section', [
                'id' => 'section-printer-routes',
                'title' => 'สายงานที่รับผิดชอบ',
                'icon' => 'fas fa-route',
                'accent' => 'emerald',
            ])
                @include('partials.equipment-work-route-fields', [
                    'routeZones' => $routeZones,
                    'selectedRouteZoneIds' => $printer ? $printer->parentZones->pluck('id')->all() : [],
                    'fl' => $fl,
                    'fe' => $fe,
                ])
            @endcomponent
        </div>
    </div>

    <aside class="order-1 border-b border-gray-200/80 bg-slate-50/40 xl:order-2 xl:col-span-4 xl:border-b-0 xl:border-l xl:border-gray-200/80">
        <div class="flex flex-col gap-4 pt-4 pb-4 sm:pt-5 sm:pb-5">
            @component('partials.show-section', [
                'id' => 'section-printer-photo',
                'title' => 'รูปปริ๊นเตอร์',
                'icon' => 'fas fa-camera',
                'accent' => 'sky',
                'bodyClass' => 'p-4 sm:p-5',
            ])
                @include('partials.equipment-photo-upload', [
                    'uid' => $printer ? 'printer-edit' : 'printer-create',
                    'hideHeading' => true,
                    'currentPhotoPath' => $printer->photo_path ?? null,
                    'currentPhotoAlt' => $printer ? 'รูปปริ๊นเตอร์ ' . $printer->model : null,
                    'optionalLine' => $printer
                        ? 'อัปโหลดใหม่จะแทนที่รูปเดิม · JPEG, PNG, WebP · ไม่เกิน 4MB'
                        : 'JPEG, PNG, WebP · ไม่เกิน 4MB',
                    'tallZone' => $printer ? (bool) $printer->photo_path : false,
                    'fh' => $fh,
                ])
            @endcomponent

            @component('partials.show-section', [
                'id' => 'section-printer-note',
                'title' => 'หมายเหตุ',
                'icon' => 'fas fa-sticky-note',
                'accent' => 'amber',
            ])
                <label for="notes" class="{{ $fl }}">ข้อความเพิ่มเติม</label>
                <textarea id="notes" name="notes" rows="4"
                          class="{{ $fc }} @error('notes') border-red-500 @enderror"
                          placeholder="เช่น ข้อมูลการซ่อมบำรุง, การใช้งานพิเศษ">{{ old('notes', $printer->notes ?? '') }}</textarea>
                @error('notes')
                    <p class="{{ $fe }}">{{ $message }}</p>
                @enderror
            @endcomponent

            @include('partials.form-sticky-toolbar', [
                'cancelUrl' => $cancelUrl,
                'formId' => 'printer-main-form',
                'submitLabel' => $printer ? 'บันทึกการเปลี่ยนแปลง' : 'บันทึกข้อมูล',
            ])
        </div>
    </aside>
</div>
