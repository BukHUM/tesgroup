{{-- Shared QR print modal for tanks / scales / printers / inverters / vehicles --}}
@props([
    'entity',
    'action',
    'routes' => [],
    'help' => null,
    'withHospital' => true,
    'routeRequired' => false,
    'submitDisabled' => false,
    'title' => 'พิมพ์ QR Code (PDF)',
])

@php
    $prefix = $entity.'_print';
    $routePrefix = $entity.'_print_route';
    $selectClass = 'w-full h-10 px-3 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500/40';
    $inputClass = 'w-full h-10 px-3 pr-9 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500/40';
    $help = $help ?? 'สายงานและโรงพยาบาลไม่บังคับ — ไม่เลือก = พิมพ์ทั้งหมด หรือเลือก “เฉพาะที่ยังไม่ผูกสายงาน” จากรายการสายงาน ไฟล์ PDF ขนาด A4 จัดสติกเกอร์ 4×6 ต่อหน้า';
@endphp

<x-print-qr-modal
    :entity="$entity"
    :title="$title"
    :action="$action"
    :submit-disabled="$submitDisabled"
>
    <p class="text-sm text-gray-600">{!! $help !!}</p>

    <div>
        @include('partials.searchable-route-dropdown', [
            'prefix' => $routePrefix,
            'hiddenName' => 'route_id',
            'hiddenId' => $prefix.'_route_id',
            'routes' => $routes,
            'selectedId' => null,
            'showRegion' => false,
            'required' => $routeRequired,
            'hint' => $routeRequired
                ? null
                : 'ไม่เลือก = พิมพ์ทั้งหมด · ในรายการมีตัวเลือก “เฉพาะที่ยังไม่ผูกสายงาน”',
            'labelClass' => 'block text-sm font-medium text-gray-700 mb-1',
            'inputClass' => $inputClass,
        ])
    </div>

    @if($withHospital)
        <div>
            <label for="{{ $prefix }}_hospital_id" class="block text-sm font-medium text-gray-700 mb-1">
                โรงพยาบาล <span class="text-gray-400 font-normal">(ไม่บังคับ)</span>
            </label>
            <select id="{{ $prefix }}_hospital_id"
                    name="hospital_id"
                    class="{{ $selectClass }}">
                <option value="">— ไม่ระบุโรงพยาบาล (พิมพ์ทั้งหมด) —</option>
            </select>
            <p id="{{ $entity }}-print-hospital-hint" class="mt-1 text-xs text-gray-500">ไม่เลือกสายงาน + ไม่เลือกโรงพยาบาล = พิมพ์ทั้งหมด (สูงสุด 500 รายการ)</p>
        </div>
    @endif
</x-print-qr-modal>
