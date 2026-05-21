@props([
    'photoPath' => null,
    'title' => 'รูปอุปกรณ์',
    'alt' => 'รูปอุปกรณ์',
    'editRoute' => null,
    'placeholderIcon' => 'fa-image',
    'emptyHint' => 'ยังไม่มีรูป — กดแก้ไขเพื่ออัปโหลด',
    /** default | hospital — ให้สอดคล้องการ์ดหน้า hospitals/show */
    'variant' => 'default',
])

@php
    $isHospitalVariant = $variant === 'hospital';
    $uploadBtnClass = $isHospitalVariant
        ? 'mt-4 flex w-full items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50'
        : 'mt-4 flex w-full items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50';
    $iconAccent = $isHospitalVariant ? 'text-blue-600' : 'text-primary-600';
@endphp

<div class="bg-white rounded-lg shadow-sm border border-gray-200 {{ $isHospitalVariant ? '' : 'p-6' }}">
    @if($isHospitalVariant)
        <div class="p-6 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900">{{ $title }}</h3>
        </div>
        <div class="p-6">
    @else
        <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
            <i class="fas fa-camera {{ $iconAccent }} mr-2"></i>
            {{ $title }}
        </h3>
    @endif

    @if($photoPath)
        <div class="text-center">
            <a href="{{ asset('storage/' . $photoPath) }}" target="_blank" rel="noopener"
               class="group inline-block max-w-full">
                <img src="{{ asset('storage/' . $photoPath) }}" alt="{{ $alt }}"
                     class="mx-auto max-h-64 w-full rounded-lg border border-gray-200 object-contain shadow-sm transition group-hover:opacity-95">
            </a>
            <p class="mt-2 text-xs text-gray-500">คลิกรูปเพื่อดูขนาดเต็ม</p>
        </div>
    @else
        <div class="flex flex-col items-center justify-center rounded-lg border-2 border-dashed border-gray-200 bg-gray-50/80 py-10 px-4 text-center">
            <span class="mb-3 inline-flex h-14 w-14 items-center justify-center rounded-full bg-gray-100 text-gray-400">
                <i class="fas {{ $placeholderIcon }} text-2xl"></i>
            </span>
            <p class="text-sm text-gray-600">{{ $emptyHint }}</p>
        </div>
    @endif

    @if($editRoute)
        <a href="{{ $editRoute }}" class="{{ $uploadBtnClass }}">
            <i class="fas fa-upload mr-2 {{ $iconAccent }}"></i>
            {{ $photoPath ? 'เปลี่ยนรูป' : 'อัปโหลดรูป' }}
        </a>
    @endif

    @if($isHospitalVariant)
        </div>
    @endif
</div>
