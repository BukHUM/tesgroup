@php
    use App\Support\TransactionListStatus;
    use App\Support\TransactionCollectionWebPolicy;
    $isArchived = ! empty($isArchived);
    $canStartDeparture = TransactionListStatus::canStartDeparture($transaction, $isArchived);
    $canCheckIn = TransactionListStatus::canCheckIn($transaction, $isArchived);
    $canCheckOutHospital = TransactionListStatus::canCheckOutHospital($transaction, $isArchived);
    $canFinishFactory = TransactionListStatus::canFinishAtFactory($transaction, $isArchived);
    $canOverrideCollectionStatus = auth()->user() && TransactionCollectionWebPolicy::canOverrideCollectionStatus(auth()->user());
    $canFactoryWeb = auth()->user() && TransactionCollectionWebPolicy::canPerformFactoryActions(auth()->user(), $transaction);
    $hasFlowActions = ($canStartDeparture || $canCheckIn || $canCheckOutHospital) && $canOverrideCollectionStatus
        || ($canFinishFactory && $canFactoryWeb);
    $factoryTruckUrl = ($transaction->car_id && $transaction->factory_id && TransactionListStatus::docDateYmd($transaction))
        ? route('factory-visits.truck', [
            'car' => $transaction->car_id,
            'factory_id' => $transaction->factory_id,
            'date' => TransactionListStatus::docDateYmd($transaction),
        ], false)
        : null;
    $hasFlowInfo = ($transaction->track_token && TransactionListStatus::isDeparting($transaction))
        || TransactionListStatus::isEnRouteToFactory($transaction);
    $layout = $layout ?? 'sidebar';
    $isHeader = $layout === 'header';
    $btnClass = $isHeader
        ? 'inline-flex items-center rounded-lg px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors'
        : 'w-full inline-flex items-center justify-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-white transition-colors';
    $stepHintClass = 'mt-2 text-xs text-gray-500 leading-relaxed' . ($isHeader ? ' max-w-md' : '');
@endphp

@if($hasFlowActions || $hasFlowInfo)
    <div class="{{ $isHeader ? 'flex flex-wrap items-center gap-2' : 'mt-4 pt-4 border-t border-gray-100 space-y-3' }}">
        @if($hasFlowActions)
        @unless($isHeader)
            <p class="text-xs font-semibold text-gray-700 uppercase tracking-wide">สถานะเก็บขน (4 ขั้น)</p>
        @endunless

        @if($canStartDeparture && $canOverrideCollectionStatus)
            <form method="POST"
                  action="{{ route('transactions.start-departure', ['transaction' => $transaction->id], false) }}"
                  class="{{ $isHeader ? 'inline' : '' }}"
                  onsubmit="return confirm('ยืนยันเริ่มเดินทาง?\n\nระบบจะส่ง LINE แจ้งลูกค้าพร้อมลิงก์ดูแผนที่ (ถ้าตั้งค่าไว้)')">
                @csrf
                <button type="submit" class="{{ $btnClass }} bg-sky-600 hover:bg-sky-700">
                    <i class="fas fa-truck{{ $isHeader ? ' mr-2' : '' }}"></i>กำลังเดินทาง
                </button>
            </form>
            @unless($isHeader)
                <p class="{{ $stepHintClass }}">ขั้นที่ 1 — แจ้งลูกค้าว่ากำลังมุ่งหาโรงพยาบาล (LINE + ลิงก์ติดตาม)</p>
            @endunless
        @endif

        @if($canCheckIn && $canOverrideCollectionStatus)
            <form method="POST"
                  action="{{ route('transactions.check-in', ['transaction' => $transaction->id], false) }}"
                  class="{{ $isHeader ? 'inline' : '' }}"
                  onsubmit="return confirm('ยืนยันเช็คอิน (ถึงหน้างาน รพ.)?')">
                @csrf
                <button type="submit" class="{{ $btnClass }} bg-blue-600 hover:bg-blue-700">
                    <i class="fas fa-map-marker-alt{{ $isHeader ? ' mr-2' : '' }}"></i>เช็คอิน รพ.
                </button>
            </form>
            @unless($isHeader)
                <p class="{{ $stepHintClass }}">ขั้นที่ 2 — ถึงหน้างานแล้ว เริ่มเก็บขนจริง</p>
            @endunless
        @endif

        @if($canCheckOutHospital && $canOverrideCollectionStatus)
            <form method="POST"
                  action="{{ route('transactions.hospital-check-out', ['transaction' => $transaction->id], false) }}"
                  class="{{ $isHeader ? 'inline' : '' }}"
                  onsubmit="return confirm('ยืนยันเช็คเอาท์จากโรงพยาบาล?\n\nจบขาเก็บที่ รพ. + ส่ง LINE แจ้งลูกค้าและลิงก์ประเมิน')">
                @csrf
                <button type="submit" class="{{ $btnClass }} bg-amber-600 hover:bg-amber-700">
                    <i class="fas fa-sign-out-alt{{ $isHeader ? ' mr-2' : '' }}"></i>เช็คเอาท์ รพ.
                </button>
            </form>
            @unless($isHeader)
                <p class="{{ $stepHintClass }}">ขั้นที่ 3 — ออกจากหน้างาน + ส่ง LINE แจ้งลูกค้าและลิงก์ประเมิน</p>
            @endunless
        @endif

        @if($canFinishFactory && $canFactoryWeb)
            <form method="POST"
                  action="{{ route('transactions.factory-complete', ['transaction' => $transaction->id], false) }}"
                  class="{{ $isHeader ? 'inline' : '' }}"
                  onsubmit="return confirm('ยืนยันรับมอบที่ศูนย์กำจัด?\n\nบันทึกเสร็จสิ้นรายการ (ไม่ส่ง LINE ลูกค้า)')">
                @csrf
                <button type="submit" class="{{ $btnClass }} bg-emerald-600 hover:bg-emerald-700">
                    <i class="fas fa-industry{{ $isHeader ? ' mr-2' : '' }}"></i>รับที่ศูนย์กำจัด
                </button>
            </form>
            @unless($isHeader)
                <p class="{{ $stepHintClass }}">ขั้นที่ 4 — เจ้าหน้าที่ศูนย์รับมอบ ลงนาม/น้ำหนัก/ถัง + พิกัด (ไม่แจ้ง LINE ลูกค้า)</p>
            @endunless
        @endif
        @endif

        @if($transaction->track_token && TransactionListStatus::isDeparting($transaction))
            <div class="{{ $isHeader ? 'w-full basis-full' : 'rounded-lg bg-sky-50 border border-sky-100 px-3 py-2' }}">
                <p class="text-xs text-sky-800 font-medium">ลิงก์ติดตามลูกค้า</p>
                <a href="{{ route('track.show', $transaction->track_token) }}" target="_blank" rel="noopener"
                   class="text-xs text-primary-600 hover:underline break-all">
                    {{ route('track.show', $transaction->track_token) }}
                </a>
            </div>
        @endif

        @if(TransactionListStatus::isEnRouteToFactory($transaction))
            <div class="{{ $isHeader ? 'w-full basis-full' : 'rounded-lg border border-indigo-100 bg-indigo-50 px-3 py-2' }}">
                <p class="text-xs font-medium text-indigo-900">
                    <i class="fas fa-truck-loading mr-1"></i>กำลังส่งไปยังศูนย์กำจัด
                    @if($transaction->hospital_checked_out_at)
                        — ออกจาก รพ. {{ $transaction->hospital_checked_out_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                    @endif
                </p>
                @if($factoryTruckUrl && $canFactoryWeb)
                    <a href="{{ $factoryTruckUrl }}"
                       class="mt-2 inline-flex items-center text-xs font-semibold text-indigo-800 hover:text-indigo-950">
                        <i class="fas fa-industry mr-1"></i>ไปรับมอบที่โรงกำจัด
                    </a>
                @endif
            </div>
        @endif
    </div>
@endif
