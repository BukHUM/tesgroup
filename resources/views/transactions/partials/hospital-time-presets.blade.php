@php
    $fh = $fh ?? 'mt-1.5 text-sm leading-snug text-gray-500';
@endphp
<div id="hospital_time_presets_block" class="mt-4 hidden">
    <p class="mb-2 text-sm font-medium text-gray-700">
        <i class="fas fa-hand-pointer mr-1 text-emerald-600"></i>เลือกจากเวลาที่กำหนดไว้
    </p>
    <div id="hospital_time_presets_list" class="flex flex-col gap-2 sm:flex-row sm:flex-wrap"></div>
    <p id="hospital_time_presets_doc_hint" class="{{ $fh }} mt-2 hidden text-gray-600"></p>
</div>
