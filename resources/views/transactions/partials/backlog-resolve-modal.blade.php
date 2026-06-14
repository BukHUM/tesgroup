@php
    $reasonOptions = \App\Support\TransactionBacklogReason::options();
    $actionOptions = [
        'cancel' => \App\Support\TransactionBacklogReason::actionLabel('cancel'),
        'merge_to_today' => \App\Support\TransactionBacklogReason::actionLabel('merge_to_today'),
        'merge_to_date' => \App\Support\TransactionBacklogReason::actionLabel('merge_to_date'),
    ];
    $fieldClass = 'w-full px-3 py-2 text-sm border border-gray-300 rounded-lg bg-white text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500';
    $backlogTargetDateDisplay = now()->format('d/m/Y');
    $backlogTargetDateIso = now()->format('Y-m-d');
@endphp

@include('transactions.partials.backlog-resolve-assets')

<div id="transactionBacklogResolveModal"
     class="fixed inset-0 z-[70] hidden overflow-y-auto"
     aria-hidden="true"
     role="dialog"
     aria-labelledby="transactionBacklogResolveModalTitle">
    <div class="fixed inset-0 bg-gray-900/50" data-dismiss-backlog-resolve-modal></div>
    <div class="relative flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-lg rounded-xl bg-white shadow-xl border border-amber-100">
            <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                <div>
                    <h3 id="transactionBacklogResolveModalTitle" class="text-lg font-semibold text-gray-900">
                        <i class="fas fa-tasks text-amber-600 mr-2"></i>จัดการงานค้าง
                    </h3>
                    <p id="transactionBacklogResolveModalSubtitle" class="mt-1 text-sm text-gray-600">
                        0 รายการ
                    </p>
                </div>
                <button type="button"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        data-dismiss-backlog-resolve-modal
                        aria-label="ปิด">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="px-5 py-4 space-y-4">
                <label class="block">
                    <span class="block text-sm font-medium text-gray-700 mb-1">การดำเนินการ</span>
                    <select id="transactionBacklogModalActionSelect"
                            class="{{ $fieldClass }}">
                        @foreach($actionOptions as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label id="transactionBacklogModalTargetDateWrap" class="hidden block">
                    <span class="block text-sm font-medium text-gray-700 mb-1">วันรวมเก็บ</span>
                    <div class="relative">
                        <input type="text"
                               id="transactionBacklogModalTargetDateDisplay"
                               value="{{ $backlogTargetDateDisplay }}"
                               placeholder="dd/mm/yyyy"
                               autocomplete="off"
                               class="{{ $fieldClass }} pr-10">
                        <input type="hidden"
                               id="transactionBacklogModalTargetDate"
                               value="{{ $backlogTargetDateIso }}">
                        <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 text-xs">
                            <i class="fas fa-calendar-alt"></i>
                        </span>
                    </div>
                </label>

                <label class="block">
                    <span class="block text-sm font-medium text-gray-700 mb-1">เหตุผล</span>
                    <select id="transactionBacklogModalReasonSelect"
                            class="{{ $fieldClass }}">
                        @foreach($reasonOptions as $code => $label)
                            <option value="{{ $code }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="block">
                    <span class="block text-sm font-medium text-gray-700 mb-1">หมายเหตุ (ถ้ามี)</span>
                    <input type="text"
                           id="transactionBacklogModalReasonNote"
                           maxlength="1000"
                           placeholder="รายละเอียดเพิ่มเติม"
                           class="{{ $fieldClass }}">
                </label>

                <div class="flex flex-wrap gap-2 justify-end border-t border-gray-100 pt-4">
                    <button type="button"
                            data-dismiss-backlog-resolve-modal
                            class="inline-flex h-10 items-center px-4 text-sm font-medium text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200">
                        ปิด
                    </button>
                    <button type="button"
                            id="transactionBacklogModalSubmitBtn"
                            class="inline-flex h-10 items-center px-4 text-sm font-medium text-white bg-amber-600 rounded-lg hover:bg-amber-700">
                        <i class="fas fa-check mr-2"></i>ยืนยันจัดการงานค้าง
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
