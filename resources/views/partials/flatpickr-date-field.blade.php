{{--
  ช่องวันที่มาตรฐานรายงาน: แสดง วว/ดด/ปปปป (d/m/Y) ส่งค่า Y-m-d ใน hidden
  ต้อง @include('partials.flatpickr-dmy-assets') หนึ่งครั้งต่อหน้า
--}}
@php
    $name = $name ?? 'date';
    $id = $id ?? $name;
    $displayId = $displayId ?? ($id.'_display');
    $value = $value ?? '';
    $label = $label ?? null;
    $required = (bool) ($required ?? false);
    $placeholder = $placeholder ?? 'วว/ดด/ปปปป';
    $inputClass = $inputClass ?? 'w-full px-3 py-2 pr-10 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500';
    $labelClass = $labelClass ?? 'block text-sm font-medium text-gray-700 mb-1';
    $displayValue = '';
    if ($value !== null && $value !== '') {
        try {
            $displayValue = \Carbon\Carbon::parse($value)->format('d/m/Y');
        } catch (\Throwable) {
            $displayValue = '';
        }
    }
@endphp
@if($label !== null)
    <label for="{{ $displayId }}" class="{{ $labelClass }}">{{ $label }}</label>
@endif
<div class="relative">
    <input type="text"
           id="{{ $displayId }}"
           value="{{ $displayValue }}"
           placeholder="{{ $placeholder }}"
           class="js-flatpickr-dmy {{ $inputClass }}"
           readonly
           @if($required) aria-required="true" @endif
           autocomplete="off">
    <input type="hidden"
           name="{{ $name }}"
           id="{{ $id }}"
           value="{{ $value }}"
           @if($required) required @endif>
    <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
        <i class="fas fa-calendar-alt text-gray-400"></i>
    </div>
</div>
