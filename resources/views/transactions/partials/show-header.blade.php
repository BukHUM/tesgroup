@php
    use App\Support\BacklogResolutionPolicy;
    use App\Support\TransactionBacklogScope;
    $refNo = $transaction->display_ref_no;
    $allowInProgressCancel = auth()->user()
        && BacklogResolutionPolicy::canForceCancelInProgress(auth()->user());
    $canBacklogResolve = auth()->user()
        && BacklogResolutionPolicy::canResolve(auth()->user())
        && TransactionBacklogScope::canResolve($transaction, null, $allowInProgressCancel);
    $canEdit = ! $canBacklogResolve && \App\Support\TransactionEditEligibility::canEdit($transaction, ! empty($isArchived));
    $canDelete = \App\Support\TransactionEditEligibility::canDelete($transaction, ! empty($isArchived));
    $hasSeries = ! empty($transaction->recurrence_series_id);
    $awaitingEditApproval = empty($isArchived)
        && \App\Support\TransactionEditEligibility::awaitingEditApproval($transaction);
@endphp

@if(!empty($isArchived))
    <div class="mb-6 rounded-lg border border-slate-200 bg-slate-50 px-4 py-3 text-sm text-slate-700 flex items-start gap-2">
        <i class="fas fa-archive mt-0.5 text-slate-500"></i>
        <span>รายการนี้อยู่ใน Archive (อ่านอย่างเดียว) — ข้อมูลยังปรากฏในรายงานเมื่อเลือกช่วงวันที่ที่ครอบคลุม</span>
    </div>
@endif

<div class="mb-8 tes-page-header">
    <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
        <div class="min-w-0">
            <a href="{{ route('transactions.index') }}" class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900 mb-3">
                <i class="fas fa-arrow-left mr-2"></i>กลับรายการขนส่ง
            </a>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">รายละเอียดการขนส่ง</h2>
            <p class="text-gray-600">รหัสรายการ: <span class="font-medium text-gray-900">{{ $refNo }}</span>
                <span class="ml-2 inline-flex items-center rounded-full bg-violet-50 px-2 py-0.5 text-xs font-medium text-violet-800 ring-1 ring-inset ring-violet-200">เที่ยว {{ (int) ($transaction->trip_no ?? 1) }}</span>
            </p>
        </div>

        @unless(!empty($isArchived))
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                @if($awaitingEditApproval)
                    <span class="inline-flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm font-medium text-amber-900">
                        <i class="fas fa-clock"></i>รอการอนุมัติแก้ไข
                    </span>
                @endif

                @include('transactions.partials.show-collection-flow', ['layout' => 'header'])

                @if($canBacklogResolve)
                    <button type="button"
                            data-backlog-resolve-open
                            data-transaction-id="{{ $transaction->id }}"
                            data-preset-action="edit"
                            class="inline-flex items-center rounded-lg bg-amber-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-amber-700 transition-colors">
                        <i class="fas fa-tasks mr-2"></i>แก้ไขงานค้าง
                    </button>
                @endif

                @if($canEdit)
                    <a href="{{ route('transactions.edit', $transaction->id) }}"
                       class="inline-flex items-center rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-700 transition-colors">
                        <i class="fas fa-edit mr-2"></i>แก้ไข
                    </a>
                @endif

                @if($canDelete)
                    <button type="button" onclick="openTxDeleteModal()"
                            class="inline-flex items-center rounded-lg border border-red-300 bg-white px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50 transition-colors">
                        <i class="fas fa-trash mr-2"></i>ลบ
                    </button>
                @endif

                <div class="relative">
                    <details class="group">
                        <summary class="list-none inline-flex cursor-pointer items-center rounded-lg border border-indigo-300 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-800 hover:bg-indigo-100 transition-colors">
                            <i class="fas fa-print mr-2"></i>พิมพ์ ตช. / ใบน้ำหนัก
                            <i class="fas fa-chevron-down ml-2 text-xs opacity-70"></i>
                        </summary>
                        <div class="absolute right-0 z-20 mt-1 w-64 rounded-lg border border-gray-200 bg-white py-1 shadow-lg">
                            <a href="{{ route('transactions.tor-chor.all', $transaction) }}"
                               target="_blank" rel="noopener"
                               class="block px-4 py-2 text-sm font-medium text-indigo-800 hover:bg-indigo-50">
                                ตช. ทั้ง 6 ฉบับ (แนะนำ)
                            </a>
                            <hr class="my-1 border-gray-100">
                            <a href="{{ route('transactions.tor-chor.pdf', ['transaction' => $transaction->id, 'doc' => 'doc011']) }}"
                               target="_blank" rel="noopener" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">ตช.01/1 เท่านั้น</a>
                            <a href="{{ route('transactions.tor-chor.pdf', ['transaction' => $transaction->id, 'doc' => 'doc012']) }}"
                               target="_blank" rel="noopener" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">ตช.01/2 เท่านั้น</a>
                            <a href="{{ route('transactions.tor-chor.pdf', ['transaction' => $transaction->id, 'doc' => 'doc02']) }}"
                               target="_blank" rel="noopener" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">ตช.02 เท่านั้น</a>
                            <a href="{{ route('transactions.tor-chor.pdf', ['transaction' => $transaction->id, 'doc' => 'doc03']) }}"
                               target="_blank" rel="noopener" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">ตช.03 เท่านั้น</a>
                            <a href="{{ route('transactions.tor-chor.pdf', ['transaction' => $transaction->id, 'doc' => 'doc04']) }}"
                               target="_blank" rel="noopener" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">ตช.04 เท่านั้น</a>
                            <a href="{{ route('transactions.tor-chor.pdf', ['transaction' => $transaction->id, 'doc' => 'doc05']) }}"
                               target="_blank" rel="noopener" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">ตช.05 เท่านั้น</a>
                            <hr class="my-1 border-gray-100">
                            <a href="{{ route('transactions.weight-receipt.pdf', $transaction) }}"
                               target="_blank" rel="noopener" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">ใบตรวจรับน้ำหนักรายถัง</a>
                            <a href="{{ route('transactions.thermal-slip', $transaction) }}"
                               target="_blank" rel="noopener" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                สลิป thermal (เหมือนแอป)
                            </a>
                        </div>
                    </details>
                </div>

            </div>
        @else
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <div class="relative">
                    <details class="group">
                        <summary class="list-none inline-flex cursor-pointer items-center rounded-lg border border-indigo-300 bg-indigo-50 px-4 py-2 text-sm font-medium text-indigo-800 hover:bg-indigo-100 transition-colors">
                            <i class="fas fa-print mr-2"></i>พิมพ์ ตช. / ใบน้ำหนัก
                            <i class="fas fa-chevron-down ml-2 text-xs opacity-70"></i>
                        </summary>
                        <div class="absolute right-0 z-20 mt-1 w-64 rounded-lg border border-gray-200 bg-white py-1 shadow-lg">
                            <a href="{{ route('transactions.tor-chor.all', $transaction) }}"
                               target="_blank" rel="noopener"
                               class="block px-4 py-2 text-sm font-medium text-indigo-800 hover:bg-indigo-50">
                                ตช. ทั้ง 6 ฉบับ (แนะนำ)
                            </a>
                            <hr class="my-1 border-gray-100">
                            <a href="{{ route('transactions.weight-receipt.pdf', $transaction) }}"
                               target="_blank" rel="noopener" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">ใบตรวจรับน้ำหนักรายถัง</a>
                            <a href="{{ route('transactions.thermal-slip', $transaction) }}"
                               target="_blank" rel="noopener" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                                สลิป thermal (เหมือนแอป)
                            </a>
                        </div>
                    </details>
                </div>
            </div>
        @endunless
    </div>
</div>

@if($canDelete)
@include('transactions.partials.delete-series-script', [
    'transaction' => $transaction,
    'hasSeries' => $hasSeries,
])
@endif
