@php
    $hideHospitalColumn = $hideHospitalColumn ?? false;
    $useFormModal = $useFormModal ?? false;
    $highlightTransactionId = $highlightTransactionId ?? null;
    $showBulkSelect = $showBulkSelect ?? false;
    $showBacklogResolveSelect = $showBacklogResolveSelect ?? false;
    $showBacklogOperationalOnly = $showBacklogOperationalOnly ?? false;
    $colspan = ($hideHospitalColumn ? 6 : 7) + ($showBulkSelect || $showBacklogResolveSelect ? 1 : 0);
@endphp
<div class="overflow-x-auto">
    <table class="w-full">
        <thead class="bg-gray-50">
            <tr>
                @if($showBulkSelect)
                    <th class="px-4 py-3 text-center w-12">
                        <input type="checkbox" id="selectAllTransactions" class="rounded border-gray-300 text-primary-600 focus:ring-primary-500" title="เลือกทั้งหมดในหน้านี้">
                    </th>
                @elseif($showBacklogResolveSelect)
                    <th class="px-4 py-3 text-center w-12">
                        <input type="checkbox" id="selectAllBacklogTransactions" class="rounded border-gray-300 text-amber-600 focus:ring-amber-500" title="เลือกทั้งหมดในหน้านี้">
                    </th>
                @endif
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">รหัสรายการ</th>
                @unless($hideHospitalColumn)
                    <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">โรงพยาบาล</th>
                @endunless
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">เจ้าหน้าที่เก็บขน</th>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">วันที่</th>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">สถานะ</th>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">ประเมิน</th>
                <th class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                    @if($showBacklogResolveSelect)
                        จัดการงานค้าง
                    @else
                        การดำเนินการ
                    @endif
                </th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 bg-white">
            @forelse($transactions ?? [] as $transaction)
                <x-list-row :href="route('transactions.show', $transaction->id)"
                            @class([
                                'transaction-row',
                                'bg-violet-50/50' => $highlightTransactionId && (int) $highlightTransactionId === (int) $transaction->id,
                            ])>
                    @if($showBulkSelect)
                        @php
                            $canBulkSelect = \App\Support\TransactionBulkStatus::canSelectForBulk($transaction, ! empty($transaction->is_archived));
                            $bulkSkipReason = \App\Support\TransactionBulkStatus::skipReason($transaction, ! empty($transaction->is_archived));
                        @endphp
                        <x-list-row-select
                            :value="$transaction->id"
                            checkbox-class="transaction-bulk-checkbox"
                            :disabled="! $canBulkSelect"
                            :title="$canBulkSelect ? null : $bulkSkipReason"
                            :subject="$transaction->display_ref_no"
                            :aria-label="'เลือก '.$transaction->display_ref_no"
                        />
                    @elseif($showBacklogResolveSelect)
                        @php
                            $allowInProgressCancel = auth()->user()
                                && \App\Support\BacklogResolutionPolicy::canForceCancelInProgress(auth()->user());
                            $canBacklogResolve = \App\Support\TransactionBacklogScope::canResolve(
                                $transaction,
                                null,
                                $allowInProgressCancel,
                            );
                            $backlogSkipReason = \App\Support\TransactionBacklogScope::skipReason(
                                $transaction,
                                null,
                                $allowInProgressCancel,
                            );
                        @endphp
                        <x-list-row-select
                            :value="$transaction->id"
                            checkbox-class="transaction-backlog-checkbox"
                            :disabled="! $canBacklogResolve"
                            :title="$canBacklogResolve ? null : $backlogSkipReason"
                            :subject="$transaction->display_ref_no"
                            :aria-label="'เลือก '.$transaction->display_ref_no"
                        />
                    @endif
                    <td class="whitespace-nowrap px-6 py-4">
                        <div class="text-sm font-medium text-gray-900">{{ $transaction->display_ref_no }}</div>
                        @php
                            $tankcarLabel = \App\Support\TransactionCollectionMode::indexListTankcarLabel($transaction->tankcar ?? null);
                        @endphp
                        @if($tankcarLabel !== 'ไม่ระบุ')
                            <div class="mt-0.5 text-xs text-slate-600">{{ $tankcarLabel }}</div>
                        @endif
                        @if(!empty($transaction->is_archived))
                            <div class="mt-0.5 text-xs text-slate-500">Archive</div>
                        @endif
                        @if($hideHospitalColumn && ! empty($transaction->route_display_label))
                            <div class="mt-1 text-xs font-medium text-violet-700">
                                <i class="fas fa-route mr-0.5 opacity-80"></i>{{ $transaction->route_display_label }}
                            </div>
                        @endif
                    </td>
                    @unless($hideHospitalColumn)
                        <td class="whitespace-nowrap px-6 py-4">
                            @if(! empty($transaction->route_display_label))
                                <div class="mb-0.5 text-xs font-medium text-violet-700">
                                    <i class="fas fa-route mr-0.5 opacity-80"></i>{{ $transaction->route_display_label }}
                                </div>
                            @endif
                            <div class="text-sm text-gray-900">{{ $transaction->hospital->hospital_name ?? 'ไม่ระบุโรงพยาบาล' }}</div>
                            <div class="text-sm text-gray-500">{{ $transaction->factory?->full_name ?: 'ไม่ระบุโรงงาน' }}</div>
                        </td>
                    @endunless
                    <td class="px-6 py-4">
                        @php
                            $carNo = ($transaction->car && ! $transaction->car->isSentinel())
                                ? $transaction->car->car_no
                                : null;
                            $driverName = $transaction->driver
                                ? ($transaction->driver->full_name ?: $transaction->driver->uname)
                                : null;
                            $workerNames = ($transaction->collection_workers ?? collect())
                                ->map(fn ($w) => $w->full_name ?: $w->uname)
                                ->filter()
                                ->values();
                        @endphp
                        <div class="text-sm text-gray-900">
                            <span class="text-gray-500">ทะเบียน:</span>
                            {{ $carNo ?: 'ไม่ระบุ' }}
                        </div>
                        <div class="text-sm text-gray-900">
                            <span class="text-gray-500">ขับรถ:</span>
                            {{ $driverName ?? 'ไม่ระบุ' }}
                        </div>
                        <div class="text-sm text-gray-500">
                            <span class="text-gray-400">เก็บขน:</span>
                            @if($workerNames->isNotEmpty())
                                {{ $workerNames->join(', ') }}
                            @else
                                <span class="text-gray-400">ไม่ระบุ</span>
                            @endif
                        </div>
                    </td>
                    <td class="whitespace-nowrap px-6 py-4">
                        <div class="text-sm text-gray-900">{{ \Carbon\Carbon::parse($transaction->doc_date)->format('d/m/Y') }}</div>
                        <div class="mt-1">
                            <span class="inline-flex items-center rounded-full bg-violet-50 px-2 py-0.5 text-xs font-medium text-violet-800 ring-1 ring-inset ring-violet-200">เที่ยว {{ (int) ($transaction->trip_no ?? 1) }}</span>
                        </div>
                        <div class="text-sm text-gray-500">
                            @if($transaction->time_in)
                                เข้า: {{ $transaction->time_in }}
                            @endif
                            @if($transaction->time_out)
                                ออก: {{ $transaction->time_out }}
                            @endif
                        </div>
                    </td>
                    <td class="whitespace-nowrap px-6 py-4">
                        @php
                            $listStatus = \App\Support\TransactionListStatus::resolve($transaction);
                            $seriesNote = \App\Support\TransactionListStatus::seriesBadge(
                                $transaction->recurrence_series_id ?? null,
                                (int) ($transaction->recurrence_index ?? 0)
                            );
                        @endphp
                        <span class="{{ $listStatus['badge_class'] }}">{{ $listStatus['label'] }}</span>
                        @php
                            $cancelBadge = \App\Support\CollectionCancelStatus::indexListBadge(
                                is_array($transaction->cancel_request ?? null) ? $transaction->cancel_request : null
                            );
                        @endphp
                        @if($cancelBadge)
                            <div class="mt-1">
                                @if(($cancelBadge['key'] ?? '') === \App\Support\CollectionCancelStatus::PENDING
                                    && Route::has('collection-cancel-requests.index'))
                                    <a href="{{ route('collection-cancel-requests.index', ['status' => 'pending']) }}"
                                       class="{{ $cancelBadge['badge_class'] }} hover:underline"
                                       title="{{ $cancelBadge['title'] ?? 'ไปหน้ารายการขอยกเลิก' }}">
                                        <i class="fas fa-ban mr-0.5"></i>{{ $cancelBadge['label'] }}
                                    </a>
                                @else
                                    <span class="{{ $cancelBadge['badge_class'] }}"
                                          @if(!empty($cancelBadge['title'])) title="{{ $cancelBadge['title'] }}" @endif>
                                        <i class="fas fa-ban mr-0.5"></i>{{ $cancelBadge['label'] }}
                                    </span>
                                @endif
                            </div>
                        @endif
                        @if($seriesNote)
                            <div class="mt-1 text-xs text-violet-700" title="ชุดรายการล่วงหน้า">
                                <i class="fas fa-layer-group mr-0.5"></i>{{ $seriesNote }}
                            </div>
                        @endif
                    </td>
                    <td class="whitespace-nowrap px-6 py-4">
                        @php
                            $surveyStatus = \App\Support\TransactionSurveyStatus::resolve(
                                $transaction,
                                $transaction->collectionSatisfaction ?? null
                            );
                        @endphp
                        <span class="{{ $surveyStatus['badge_class'] }}" title="ความพึงพอใจจากลูกค้า">
                            {{ $surveyStatus['label'] }}
                        </span>
                    </td>
                    <td class="whitespace-nowrap px-6 py-4 text-sm font-medium">
                        @if($showBacklogResolveSelect)
                            @php
                                $allowInProgressCancelRow = auth()->user()
                                    && \App\Support\BacklogResolutionPolicy::canForceCancelInProgress(auth()->user());
                                $canBacklogResolveRow = \App\Support\TransactionBacklogScope::canResolve(
                                    $transaction,
                                    null,
                                    $allowInProgressCancelRow,
                                );
                                $backlogSkipReasonRow = \App\Support\TransactionBacklogScope::skipReason(
                                    $transaction,
                                    null,
                                    $allowInProgressCancelRow,
                                );
                            @endphp
                            <div class="tes-list-row-actions flex flex-col items-start gap-1.5">
                                @if($canBacklogResolveRow)
                                    <button type="button"
                                            class="text-xs font-semibold text-amber-700 hover:text-amber-900"
                                            data-backlog-resolve-open
                                            data-transaction-id="{{ $transaction->id }}"
                                            data-preset-action="edit">
                                        แก้ไขงาน
                                    </button>
                                @elseif(\App\Support\TransactionListStatus::hasOperationalActivity($transaction))
                                    @include('transactions.partials.backlog-operational-next-steps', [
                                        'transaction' => $transaction,
                                        'backlogSkipReasonRow' => $backlogSkipReasonRow,
                                        'returnTo' => $returnTo ?? null,
                                    ])
                                @else
                                    <p class="text-xs leading-snug text-gray-500" title="{{ $backlogSkipReasonRow }}">
                                        {{ $backlogSkipReasonRow ?? 'จัดการไม่ได้' }}
                                    </p>
                                    <a href="{{ route('transactions.show', $transaction->id) }}"
                                       class="text-xs text-primary-600 hover:text-primary-900"
                                       onclick="event.stopPropagation()">
                                        ดูรายละเอียด
                                    </a>
                                @endif
                                @if($canBacklogResolveRow)
                                <a href="{{ route('transactions.show', $transaction->id) }}"
                                   class="text-xs text-primary-600 hover:text-primary-900"
                                   onclick="event.stopPropagation()">
                                    ดูรายละเอียด
                                </a>
                                @endif
                            </div>
                        @elseif($showBacklogOperationalOnly)
                            @php
                                $backlogSkipReasonRow = \App\Support\TransactionBacklogScope::skipReason($transaction);
                            @endphp
                            <div class="tes-list-row-actions flex flex-col items-start gap-1.5">
                                @if(\App\Support\TransactionListStatus::hasOperationalActivity($transaction))
                                    @include('transactions.partials.backlog-operational-next-steps', [
                                        'transaction' => $transaction,
                                        'backlogSkipReasonRow' => $backlogSkipReasonRow,
                                        'returnTo' => $returnTo ?? null,
                                    ])
                                @else
                                    <p class="text-xs leading-snug text-gray-500" title="จัดการงานค้างต้องใช้สิทธิ์เจ้าหน้าที่โรงกำจัด">
                                        ดูได้อย่างเดียว — จัดการงานค้างต้องใช้สิทธิ์เจ้าหน้าที่โรงกำจัด
                                    </p>
                                    <a href="{{ route('transactions.show', $transaction->id) }}"
                                       class="text-xs text-primary-600 hover:text-primary-900"
                                       onclick="event.stopPropagation()">
                                        ดูรายละเอียด
                                    </a>
                                @endif
                            </div>
                        @else
                        <div class="tes-list-row-actions flex flex-nowrap items-center gap-x-2 whitespace-nowrap">
                            @php
                                $canEditRow = \App\Support\TransactionEditEligibility::canEdit($transaction, false);
                                $canDeleteRow = \App\Support\TransactionEditEligibility::canDelete($transaction, false);
                            @endphp
                            <a href="{{ route('transactions.show', $transaction->id) }}" class="text-primary-600 hover:text-primary-900">ดู</a>
                            @if(empty($transaction->is_archived))
                                @if($canEditRow)
                                    @if($useFormModal)
                                        <button type="button"
                                                data-open-collection-job-form
                                                data-title="แก้ไขรายการเก็บขน"
                                                data-url="{{ route('transactions.edit', array_merge(['transaction' => $transaction->id, 'embed' => 1], isset($returnTo) ? ['return_to' => $returnTo] : [])) }}"
                                                class="text-success-600 hover:text-success-900">แก้ไข</button>
                                    @else
                                        <a href="{{ route('transactions.edit', array_merge(['transaction' => $transaction->id], isset($returnTo) ? ['return_to' => $returnTo] : [])) }}" class="text-success-600 hover:text-success-900">แก้ไข</a>
                                    @endif
                                @endif
                                @if(auth()->user() && \App\Support\TransactionCollectionWebPolicy::canOverrideCollectionStatus(auth()->user()) && \App\Support\TransactionListStatus::canCheckOutHospital($transaction))
                                    <form method="POST" action="{{ route('transactions.hospital-check-out', ['transaction' => $transaction->id], false) }}" class="inline"
                                          onsubmit="return confirm('เช็คเอาท์จากโรงพยาบาล?')">
                                        @csrf
                                        @if(isset($returnTo))
                                            <input type="hidden" name="return_to" value="{{ $returnTo }}">
                                        @else
                                            @include('partials.form-return-to')
                                        @endif
                                        <button type="submit" class="font-medium text-amber-700 hover:text-amber-900">เช็คเอาท์ รพ.</button>
                                    </form>
                                @endif
                                @if(auth()->user() && \App\Support\TransactionCollectionWebPolicy::canPerformFactoryActions(auth()->user(), $transaction) && \App\Support\TransactionListStatus::canFinishAtFactory($transaction))
                                    <form method="POST" action="{{ route('transactions.factory-complete', ['transaction' => $transaction->id], false) }}" class="inline"
                                          onsubmit="return confirm('รับมอบที่ศูนย์กำจัด?')">
                                        @csrf
                                        @if(isset($returnTo))
                                            <input type="hidden" name="return_to" value="{{ $returnTo }}">
                                        @else
                                            @include('partials.form-return-to')
                                        @endif
                                        <button type="submit" class="text-green-700 hover:text-green-900 font-medium">
                                            {{ ! empty($transaction->factory_weighing_complete) ? 'อนุมัติ' : 'รับที่ศูนย์' }}
                                        </button>
                                    </form>
                                @endif
                                @if($canDeleteRow)
                                    <button type="button"
                                            onclick="deleteTransaction({{ $transaction->id }}, {{ ! empty($transaction->recurrence_series_id) ? 'true' : 'false' }})"
                                            class="text-error-600 hover:text-error-900">ลบ</button>
                                @endif
                            @else
                                <span class="text-xs text-gray-400">Archive</span>
                            @endif
                        </div>
                        @endif
                    </td>
                </x-list-row>
            @empty
                <tr>
                    <td colspan="{{ $colspan }}" class="px-6 py-4 text-center text-gray-500">
                        {{ $emptyMessage ?? 'ไม่มีข้อมูลรายการขนส่ง' }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if(($transactions ?? null) && $transactions->hasPages())
    <div class="border-t border-gray-200 px-6 py-4">
        <div class="flex items-center justify-between">
            <div class="text-sm text-gray-700">
                แสดง <span class="font-medium">{{ $transactions->firstItem() }}</span> ถึง <span class="font-medium">{{ $transactions->lastItem() }}</span>
                จากทั้งหมด <span class="font-medium">{{ $transactions->total() }}</span> รายการ
            </div>
            <div class="flex items-center space-x-2">
                {{ $transactions->appends(request()->query())->links() }}
            </div>
        </div>
    </div>
@endif
