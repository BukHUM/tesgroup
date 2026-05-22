@php
    use App\Support\TransactionListStatus;
    $isArchived = ! empty($isArchived);
    $canStartDeparture = TransactionListStatus::canStartDeparture($transaction, $isArchived);
    $canCheckIn = TransactionListStatus::canCheckIn($transaction, $isArchived);
    $canCheckOut = TransactionListStatus::canCheckOut($transaction, $isArchived);
    $layout = $layout ?? 'sidebar';
    $isHeader = $layout === 'header';
    $btnClass = $isHeader
        ? 'inline-flex items-center rounded-lg px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors'
        : 'w-full inline-flex items-center justify-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-white transition-colors';
    $stepHintClass = 'mt-2 text-xs text-gray-500 leading-relaxed' . ($isHeader ? ' max-w-md' : '');
@endphp

@if($canStartDeparture || $canCheckIn || $canCheckOut)
    <div class="{{ $isHeader ? 'flex flex-wrap items-center gap-2' : 'mt-4 pt-4 border-t border-gray-100 space-y-3' }}">
        @unless($isHeader)
            <p class="text-xs font-semibold text-gray-700 uppercase tracking-wide">ทดสอบสถานะเก็บขน (3 ขั้น)</p>
        @endunless

        @if($canStartDeparture)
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
                <p class="{{ $stepHintClass }}">ขั้นที่ 1 — ลูกค้าได้รับ LINE + ลิงก์ติดตามตำแหน่ง</p>
            @endunless
        @endif

        @if($canCheckIn)
            <form method="POST"
                  action="{{ route('transactions.check-in', ['transaction' => $transaction->id], false) }}"
                  class="{{ $isHeader ? 'inline' : '' }}"
                  onsubmit="return confirm('ยืนยันเช็คอิน (ถึงหน้างาน)?')">
                @csrf
                <button type="submit" class="{{ $btnClass }} bg-blue-600 hover:bg-blue-700">
                    <i class="fas fa-map-marker-alt{{ $isHeader ? ' mr-2' : '' }}"></i>บันทึกเช็คอิน
                </button>
            </form>
            @unless($isHeader)
                <p class="{{ $stepHintClass }}">ขั้นที่ 2 — บันทึกเวลาเข้าทำงานจริง</p>
            @endunless
        @endif

        @if($canCheckOut)
            <form method="POST"
                  action="{{ route('transactions.mark-complete', ['transaction' => $transaction->id], false) }}"
                  class="{{ $isHeader ? 'inline' : ($canCheckIn ? 'mt-0' : '') }}"
                  onsubmit="return confirm('ยืนยันเสร็จสิ้น?\n\nจะบันทึกเวลาออกและส่ง LINE ประเมินให้ลูกค้า')">
                @csrf
                <button type="submit" class="{{ $btnClass }} bg-emerald-600 hover:bg-emerald-700">
                    <i class="fas fa-check-circle{{ $isHeader ? ' mr-2' : '' }}"></i>เสร็จสิ้น
                </button>
            </form>
            @unless($isHeader)
                <p class="{{ $stepHintClass }}">ขั้นที่ 3 — เช็คเอาท์ + LINE ประเมิน (ไม่มีลิงก์ติดตาม)</p>
            @endunless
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
    </div>
@endif
