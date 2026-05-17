@props([
    'bulkUrl',
    'prefix' => 'list',
    'showSuspend' => true,
    'showActivate' => true,
    'showDelete' => true,
])

<div id="{{ $prefix }}BulkActionBar" class="hidden px-6 py-3 bg-primary-50 border-b border-primary-100 flex flex-wrap items-center gap-3">
    <span class="text-sm text-primary-900">
        เลือกแล้ว <strong id="{{ $prefix }}BulkSelectedCount">0</strong> รายการ
    </span>
    @if($showSuspend)
        <button type="button" id="{{ $prefix }}BulkSuspendBtn"
                class="px-3 py-1.5 text-sm rounded-lg bg-amber-500 text-white hover:bg-amber-600">
            <i class="fas fa-user-slash mr-1"></i>ระงับที่เลือก
        </button>
    @endif
    @if($showActivate)
        <button type="button" id="{{ $prefix }}BulkActivateBtn"
                class="px-3 py-1.5 text-sm rounded-lg bg-green-600 text-white hover:bg-green-700">
            <i class="fas fa-user-check mr-1"></i>เปิดใช้งานที่เลือก
        </button>
    @endif
    @if($showDelete)
        <button type="button" id="{{ $prefix }}BulkDeleteBtn"
                class="px-3 py-1.5 text-sm rounded-lg bg-red-600 text-white hover:bg-red-700">
            <i class="fas fa-trash-alt mr-1"></i>ลบที่เลือก
        </button>
    @endif
    <button type="button" id="{{ $prefix }}BulkClearBtn"
            class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-white">
        ยกเลิกการเลือก
    </button>
</div>

