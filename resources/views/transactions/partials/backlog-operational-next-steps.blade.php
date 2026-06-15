@php
    use App\Support\TransactionCollectionWebPolicy;
    use App\Support\TransactionListStatus;

    $canFactoryWeb = auth()->user() && TransactionCollectionWebPolicy::canPerformFactoryActions(auth()->user(), $transaction);
    $canFinishFactory = TransactionListStatus::canFinishAtFactory($transaction, ! empty($transaction->is_archived));
    $needsFactoryReceipt = TransactionListStatus::isEnRouteToFactory($transaction)
        || TransactionListStatus::hasFactoryCheckedIn($transaction);
    $factoryTruckUrl = ($transaction->car_id && $transaction->factory_id && TransactionListStatus::docDateYmd($transaction))
        ? route('factory-visits.truck', [
            'car' => $transaction->car_id,
            'factory_id' => $transaction->factory_id,
            'date' => TransactionListStatus::docDateYmd($transaction),
        ], false)
        : null;
@endphp

<div class="tes-list-row-actions flex flex-col items-start gap-1.5">
    <p class="text-xs leading-snug text-gray-500" title="{{ $backlogSkipReasonRow }}">
        {{ $backlogSkipReasonRow ?? 'จัดการไม่ได้' }}
    </p>

    @if($needsFactoryReceipt && $factoryTruckUrl && $canFactoryWeb)
        <a href="{{ $factoryTruckUrl }}"
           class="inline-flex items-center text-xs font-semibold text-indigo-700 hover:text-indigo-900"
           onclick="event.stopPropagation()">
            <i class="fas fa-industry mr-1"></i>รับที่โรงกำจัด
        </a>
    @elseif($needsFactoryReceipt)
        <p class="text-xs text-gray-400">ติดต่อเจ้าหน้าที่โรงกำจัดเพื่อรับมอบ</p>
    @endif

    @if($canFactoryWeb && $canFinishFactory)
        <form method="POST"
              action="{{ route('transactions.factory-complete', ['transaction' => $transaction->id], false) }}"
              class="inline"
              onsubmit="return confirm('รับมอบที่ศูนย์กำจัด?')"
              onclick="event.stopPropagation()">
            @csrf
            @if(isset($returnTo))
                <input type="hidden" name="return_to" value="{{ $returnTo }}">
            @else
                @include('partials.form-return-to')
            @endif
            <button type="submit" class="text-xs font-semibold text-emerald-700 hover:text-emerald-900">
                บันทึกเสร็จสิ้น
            </button>
        </form>
    @endif

    <a href="{{ route('transactions.show', $transaction->id) }}"
       class="text-xs text-primary-600 hover:text-primary-900"
       onclick="event.stopPropagation()">
        ดูรายละเอียด
    </a>
</div>
