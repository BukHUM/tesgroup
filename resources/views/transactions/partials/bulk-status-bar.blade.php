@php
    $statusOptions = \App\Support\TransactionBulkStatus::options();
@endphp

<div id="transactionBulkActionBar" class="hidden px-6 py-3 bg-primary-50 border-b border-primary-100 flex flex-wrap items-center gap-3">
    <span class="text-sm text-primary-900">
        เลือกแล้ว <strong id="transactionBulkSelectedCount">0</strong> รายการ
    </span>
    <label class="inline-flex items-center gap-2 text-sm text-primary-900">
        <span>เปลี่ยนเป็น</span>
        <select id="transactionBulkStatusSelect"
                class="rounded-lg border-gray-300 text-sm text-gray-900 focus:border-primary-500 focus:ring-primary-500 min-w-[14rem]">
            @foreach($statusOptions as $key => $option)
                <option value="{{ $key }}" title="{{ $option['hint'] }}">{{ $option['label'] }}</option>
            @endforeach
        </select>
    </label>
    <button type="button" id="transactionBulkApplyBtn"
            class="px-3 py-1.5 text-sm rounded-lg bg-primary-600 text-white hover:bg-primary-700">
        <i class="fas fa-check-double mr-1"></i>อัปเดตสถานะ
    </button>
    <button type="button" id="transactionBulkClearBtn"
            class="px-3 py-1.5 text-sm rounded-lg border border-gray-300 text-gray-700 hover:bg-white">
        ยกเลิกการเลือก
    </button>
</div>
