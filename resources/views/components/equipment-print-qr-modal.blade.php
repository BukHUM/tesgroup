{{-- Shared QR print modal for tanks / scales / printers / inverters --}}
@props([
    'entity',
    'action',
    'routes' => [],
    'help' => null,
])

@php
    $prefix = $entity.'_print';
    $modalId = $entity.'-print-qr-modal';
    $formId = $entity.'-print-qr-form';
    $dismissName = 'data-dismiss-'.$entity.'-print-qr';
    $routePrefix = $entity.'_print_route';
    $selectClass = 'w-full h-10 px-3 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500/40';
    $inputClass = 'w-full h-10 px-3 pr-9 text-sm border border-gray-300 rounded-lg bg-white focus:outline-none focus:ring-2 focus:ring-primary-500/40';
    $help = $help ?? 'สายงานและโรงพยาบาลไม่บังคับ — ไม่เลือก = พิมพ์ทั้งหมด หรือเลือก “เฉพาะที่ยังไม่ผูกสายงาน” จากรายการสายงาน ไฟล์ PDF ขนาด A4 จัดสติกเกอร์ 4×6 ต่อหน้า';
@endphp

<div id="{{ $modalId }}"
     class="fixed inset-0 z-[70] hidden overflow-y-auto"
     aria-hidden="true"
     role="dialog"
     aria-labelledby="{{ $modalId }}-title">
    <div class="fixed inset-0 bg-gray-900/50" {{ $dismissName }}></div>
    <div class="relative flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-lg rounded-xl bg-white shadow-xl border border-gray-200">
            <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                <h3 id="{{ $modalId }}-title" class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-qrcode text-primary-600 mr-2"></i>พิมพ์ QR Code (PDF)
                </h3>
                <button type="button"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        {{ $dismissName }}
                        aria-label="ปิด">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="{{ $formId }}" class="px-5 py-4 space-y-4" target="_blank" method="GET" action="{{ $action }}">
                <p class="text-sm text-gray-600">{!! $help !!}</p>

                <div>
                    @include('partials.searchable-route-dropdown', [
                        'prefix' => $routePrefix,
                        'hiddenName' => 'route_id',
                        'hiddenId' => $prefix.'_route_id',
                        'routes' => $routes,
                        'selectedId' => null,
                        'showRegion' => false,
                        'required' => false,
                        'hint' => 'ไม่เลือก = พิมพ์ทั้งหมด · ในรายการมีตัวเลือก “เฉพาะที่ยังไม่ผูกสายงาน”',
                        'labelClass' => 'block text-sm font-medium text-gray-700 mb-1',
                        'inputClass' => $inputClass,
                    ])
                </div>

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

                <div class="flex flex-wrap gap-2 justify-end border-t border-gray-100 pt-4">
                    <button type="button"
                            {{ $dismissName }}
                            class="inline-flex h-10 items-center px-4 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200">
                        ยกเลิก
                    </button>
                    <button type="submit"
                            id="{{ $entity }}-print-qr-submit"
                            class="inline-flex h-10 items-center px-4 text-sm font-medium text-white bg-primary-600 rounded-lg hover:bg-primary-700">
                        <i class="fas fa-file-pdf mr-2"></i>ดาวน์โหลด PDF
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
