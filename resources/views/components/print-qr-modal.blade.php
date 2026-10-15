{{-- Shared chrome for print-QR modals (users / vehicles / equipment variants) --}}
@props([
    'entity',
    'title' => 'พิมพ์ QR Code (PDF)',
    'action',
    'submitDisabled' => false,
])

@php
    $modalId = $entity.'-print-qr-modal';
    $formId = $entity.'-print-qr-form';
    $dismissName = 'data-dismiss-'.$entity.'-print-qr';
    $submitId = $entity.'-print-qr-submit';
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
                    <i class="fas fa-qrcode text-primary-600 mr-2"></i>{{ $title }}
                </h3>
                <button type="button"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        {{ $dismissName }}
                        aria-label="ปิด">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="{{ $formId }}" class="px-5 py-4 space-y-4" target="_blank" method="GET" action="{{ $action }}">
                {{ $slot }}

                <div class="flex flex-wrap gap-2 justify-end border-t border-gray-100 pt-4">
                    <button type="button"
                            {{ $dismissName }}
                            class="inline-flex h-10 items-center px-4 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200">
                        ยกเลิก
                    </button>
                    <button type="submit"
                            id="{{ $submitId }}"
                            @if($submitDisabled) disabled @endif
                            class="inline-flex h-10 items-center px-4 text-sm font-medium text-white bg-primary-600 rounded-lg hover:bg-primary-700 disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fas fa-file-pdf mr-2"></i>ดาวน์โหลด PDF
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
