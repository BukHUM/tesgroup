@php
    use App\Support\TransactionListStatus;
    use App\Support\TransactionCollectionWebPolicy;
    $isArchived = ! empty($isArchived);
    $canStartDeparture = TransactionListStatus::canStartDeparture($transaction, $isArchived);
    $canCheckIn = TransactionListStatus::canCheckIn($transaction, $isArchived);
    $canCheckOutHospital = TransactionListStatus::canCheckOutHospital($transaction, $isArchived);
    $canFinishFactory = TransactionListStatus::canFinishAtFactory($transaction, $isArchived);
    $canReceiveAtHub = TransactionListStatus::canReceiveAtTransferHub($transaction, $isArchived);
    $canOverrideCollectionStatus = auth()->user() && TransactionCollectionWebPolicy::canOverrideCollectionStatus(auth()->user());
    $canFactoryWeb = auth()->user() && TransactionCollectionWebPolicy::canPerformFactoryActions(auth()->user(), $transaction);
    $hasFlowActions = ($canStartDeparture || $canCheckIn || $canCheckOutHospital) && $canOverrideCollectionStatus
        || ($canFinishFactory && $canFactoryWeb)
        || ($canReceiveAtHub && $canOverrideCollectionStatus);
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
    $activeDetailWeights = $transaction->details
        ->where('inactive', 0)
        ->filter(fn ($d) => empty($d->delete_at))
        ->sortBy('seq')
        ->values();
    $prefillCheckoutDetails = $activeDetailWeights->isNotEmpty()
        ? $activeDetailWeights
        : collect([(object) ['qrcode' => null, 'tank_weight' => null, 'waste_weight' => null]]);
    $prefillFactoryDetails = $activeDetailWeights->isNotEmpty()
        ? $activeDetailWeights
        : collect([(object) ['qrcode' => null, 'gross_weight' => null]]);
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

        @if($canCheckOutHospital && $canOverrideCollectionStatus && ! $isHeader)
            <button type="button"
                    class="{{ $btnClass }} bg-amber-600 hover:bg-amber-700"
                    data-open-hospital-checkout-modal>
                <i class="fas fa-sign-out-alt"></i>เช็คเอาท์ รพ.
            </button>
            <p class="{{ $stepHintClass }}">ขั้นที่ 3 — ออกจากหน้างาน + บันทึกน้ำหนัก + ส่ง LINE แจ้งลูกค้าและลิงก์ประเมิน</p>
        @endif

        @if($canReceiveAtHub && $canOverrideCollectionStatus && ! $isHeader)
            <form method="POST"
                  action="{{ route('transfer-hub.receive', $transaction) }}"
                  onsubmit="return confirm('ยืนยันจบขาเก็บที่ศูนย์พัก?\n\nรายการจะหายจากลิสต์เก็บมือถือ และเข้าคิวรอถ่ายขึ้นทบ. (ยังไม่เสร็จสิ้นกำจัด)')">
                @csrf
                <button type="submit" class="{{ $btnClass }} bg-violet-600 hover:bg-violet-700">
                    <i class="fas fa-warehouse"></i>จบขาเก็บที่ศูนย์พัก
                </button>
            </form>
            <p class="{{ $stepHintClass }}">โหมดพักศูนย์ — ไม่ชั่งที่นี่ · ไม่ตั้ง completed_at · ไปคิวถ่ายขึ้นทบ. ต่อ</p>
            <a href="{{ route('transfer-hub.yard', ['transfer_factory_id' => $transaction->transfer_factory_id]) }}"
               class="inline-flex items-center text-xs font-semibold text-violet-800 hover:underline">
                <i class="fas fa-truck mr-1"></i>ไปคิวศูนย์พัก/ขนถ่าย
            </a>
        @endif

        @if($canFinishFactory && $canFactoryWeb && ! $isHeader)
            <button type="button"
                    class="{{ $btnClass }} bg-emerald-600 hover:bg-emerald-700"
                    data-open-factory-complete-modal>
                <i class="fas fa-industry"></i>รับที่ศูนย์กำจัด
            </button>
            <p class="{{ $stepHintClass }}">ขั้นที่ 4 — เจ้าหน้าที่ศูนย์รับมอบ + บันทึกน้ำหนักรวมถัง (ไม่แจ้ง LINE ลูกค้า)</p>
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

    @if($canCheckOutHospital && $canOverrideCollectionStatus && ! $isHeader)
        <div id="hospital-checkout-modal"
             class="fixed inset-0 z-[70] hidden overflow-y-auto"
             aria-hidden="true"
             role="dialog"
             aria-labelledby="hospital-checkout-modal-title">
            <div class="fixed inset-0 bg-gray-900/50" data-dismiss-hospital-checkout-modal></div>
            <div class="relative flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-2xl rounded-xl bg-white shadow-xl border border-gray-200">
                    <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                        <h3 id="hospital-checkout-modal-title" class="text-lg font-semibold text-gray-900">
                            <i class="fas fa-sign-out-alt text-amber-600 mr-2"></i>เช็คเอาท์จากโรงพยาบาล
                        </h3>
                        <button type="button"
                                class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                                data-dismiss-hospital-checkout-modal
                                aria-label="ปิด">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <form method="POST"
                          action="{{ route('transactions.hospital-check-out', ['transaction' => $transaction->id], false) }}"
                          id="hospital-checkout-form"
                          class="px-5 py-5 space-y-4">
                        @csrf
                        <p class="text-sm text-gray-600">
                            บันทึกรายละเอียดถังและน้ำหนักที่เก็บได้ — ปกติพนักงานชั่งจากแอปมือถือ (ทดสอบ flow จากเว็บ)
                        </p>
                        <div class="overflow-x-auto rounded-lg border border-gray-200">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 w-10">#</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600">รหัสถัง / QR</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 w-28">น้ำหนักถัง</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 w-28">น้ำหนักขยะ</th>
                                        <th class="px-3 py-2 w-10"></th>
                                    </tr>
                                </thead>
                                <tbody id="hospital-checkout-details-rows" class="divide-y divide-gray-100">
                                    @foreach($prefillCheckoutDetails as $index => $detail)
                                        <tr class="hospital-checkout-detail-row">
                                            <td class="px-3 py-2 text-xs text-gray-500 row-index">{{ $index + 1 }}</td>
                                            <td class="px-3 py-2">
                                                <input type="text"
                                                       name="details[{{ $index }}][qrcode]"
                                                       value="{{ ($detail instanceof \App\Models\TransactionDtl) ? ($detail->displayQrcode() ?? '') : '' }}"
                                                       maxlength="50"
                                                       placeholder="รหัสถัง (ถ้ามี)"
                                                       class="w-full h-9 px-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-amber-500">
                                            </td>
                                            <td class="px-3 py-2">
                                                <input type="number"
                                                       name="details[{{ $index }}][tank_weight]"
                                                       step="0.01"
                                                       min="0"
                                                       required
                                                       value="{{ isset($detail->tank_weight) && (float) $detail->tank_weight > 0 ? number_format((float) $detail->tank_weight, 2, '.', '') : '' }}"
                                                       placeholder="0.00"
                                                       class="w-full h-9 px-2 text-sm border border-gray-300 rounded-md tabular-nums focus:ring-2 focus:ring-amber-500">
                                            </td>
                                            <td class="px-3 py-2">
                                                <input type="number"
                                                       name="details[{{ $index }}][waste_weight]"
                                                       step="0.01"
                                                       min="0"
                                                       required
                                                       value="{{ isset($detail->waste_weight) && (float) $detail->waste_weight > 0 ? number_format((float) $detail->waste_weight, 2, '.', '') : '' }}"
                                                       placeholder="0.00"
                                                       class="w-full h-9 px-2 text-sm border border-gray-300 rounded-md tabular-nums focus:ring-2 focus:ring-amber-500">
                                            </td>
                                            <td class="px-3 py-2 text-center">
                                                <button type="button"
                                                        class="text-gray-400 hover:text-red-600 text-sm"
                                                        data-remove-hospital-checkout-row
                                                        title="ลบแถว"
                                                        aria-label="ลบแถว">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <button type="button"
                                id="hospital-checkout-add-row"
                                class="inline-flex items-center gap-1.5 text-sm font-medium text-amber-700 hover:text-amber-900">
                            <i class="fas fa-plus-circle"></i>เพิ่มถัง
                        </button>
                        <div class="rounded-lg border border-amber-100 bg-amber-50/70 px-4 py-3 text-xs text-amber-900 space-y-2">
                            <p>หลังบันทึก ระบบจะเช็คเอาท์จาก รพ. และส่ง LINE แจ้งลูกค้าพร้อมลิงก์ประเมิน</p>
                            @if($canOverrideCollectionStatus)
                                <p class="font-medium text-amber-950">
                                    <i class="fas fa-user-shield mr-1" aria-hidden="true"></i>
                                    Admin: ข้ามกฎมือถืออัตโนมัติ (ไม่ต้องถ่ายรูป / ยืนยันลูกค้า / สแกนอุปกรณ์) — ใช้เคลียร์งานค้างจากหลังบ้าน
                                </p>
                            @endif
                        </div>
                        <div class="flex justify-end gap-2 pt-1">
                            <button type="button"
                                    data-dismiss-hospital-checkout-modal
                                    class="px-4 py-2 rounded-lg text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 transition-colors">
                                ยกเลิก
                            </button>
                            <button type="submit"
                                    class="px-4 py-2 rounded-lg text-sm font-semibold text-white bg-amber-600 hover:bg-amber-700 transition-colors border-0 cursor-pointer">
                                ยืนยันเช็คเอาท์
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <template id="hospital-checkout-row-template">
            <tr class="hospital-checkout-detail-row">
                <td class="px-3 py-2 text-xs text-gray-500 row-index">1</td>
                <td class="px-3 py-2">
                    <input type="text" data-field="qrcode" maxlength="50" placeholder="รหัสถัง (ถ้ามี)"
                           class="w-full h-9 px-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-amber-500">
                </td>
                <td class="px-3 py-2">
                    <input type="number" data-field="tank_weight" step="0.01" min="0" required placeholder="0.00"
                           class="w-full h-9 px-2 text-sm border border-gray-300 rounded-md tabular-nums focus:ring-2 focus:ring-amber-500">
                </td>
                <td class="px-3 py-2">
                    <input type="number" data-field="waste_weight" step="0.01" min="0" required placeholder="0.00"
                           class="w-full h-9 px-2 text-sm border border-gray-300 rounded-md tabular-nums focus:ring-2 focus:ring-amber-500">
                </td>
                <td class="px-3 py-2 text-center">
                    <button type="button" class="text-gray-400 hover:text-red-600 text-sm"
                            data-remove-hospital-checkout-row title="ลบแถว" aria-label="ลบแถว">
                        <i class="fas fa-times"></i>
                    </button>
                </td>
            </tr>
        </template>
        @push('scripts')
            <x-csp-script>
                (function () {
                    const modal = document.getElementById('hospital-checkout-modal');
                    const tbody = document.getElementById('hospital-checkout-details-rows');
                    const template = document.getElementById('hospital-checkout-row-template');
                    const addBtn = document.getElementById('hospital-checkout-add-row');
                    if (!modal || !tbody || !template) return;

                    const reindexRows = () => {
                        tbody.querySelectorAll('.hospital-checkout-detail-row').forEach((row, index) => {
                            const idx = row.querySelector('.row-index');
                            if (idx) idx.textContent = String(index + 1);
                            row.querySelectorAll('[data-field]').forEach((input) => {
                                const field = input.getAttribute('data-field');
                                if (field) input.name = `details[${index}][${field}]`;
                            });
                            row.querySelectorAll('input[name^="details["]').forEach((input) => {
                                const match = input.name.match(/details\[\d+]\[(\w+)]/);
                                if (match) input.name = `details[${index}][${match[1]}]`;
                            });
                        });
                    };

                    const bindRemove = (row) => {
                        const btn = row.querySelector('[data-remove-hospital-checkout-row]');
                        if (!btn) return;
                        btn.addEventListener('click', () => {
                            const rows = tbody.querySelectorAll('.hospital-checkout-detail-row');
                            if (rows.length <= 1) return;
                            row.remove();
                            reindexRows();
                        });
                    };

                    tbody.querySelectorAll('.hospital-checkout-detail-row').forEach(bindRemove);

                    addBtn?.addEventListener('click', () => {
                        const clone = template.content.cloneNode(true);
                        const row = clone.querySelector('.hospital-checkout-detail-row');
                        tbody.appendChild(clone);
                        if (row) bindRemove(row);
                        reindexRows();
                        const last = tbody.querySelector('.hospital-checkout-detail-row:last-child input');
                        if (last) last.focus();
                    });

                    const open = () => {
                        modal.classList.remove('hidden');
                        modal.setAttribute('aria-hidden', 'false');
                        const first = tbody.querySelector('input[name*="[tank_weight]"], input[data-field="tank_weight"]');
                        if (first) first.focus();
                    };
                    const close = () => {
                        modal.classList.add('hidden');
                        modal.setAttribute('aria-hidden', 'true');
                    };

                    document.querySelectorAll('[data-open-hospital-checkout-modal]').forEach((btn) => {
                        btn.addEventListener('click', open);
                    });
                    modal.querySelectorAll('[data-dismiss-hospital-checkout-modal]').forEach((el) => {
                        el.addEventListener('click', close);
                    });
                    document.addEventListener('keydown', (e) => {
                        if (e.key === 'Escape' && !modal.classList.contains('hidden')) close();
                    });
                })();
            </x-csp-script>
        @endpush
    @endif

    @if($canFinishFactory && $canFactoryWeb && ! $isHeader)
        <div id="factory-complete-modal"
             class="fixed inset-0 z-[70] hidden overflow-y-auto"
             aria-hidden="true"
             role="dialog"
             aria-labelledby="factory-complete-modal-title">
            <div class="fixed inset-0 bg-gray-900/50" data-dismiss-factory-complete-modal></div>
            <div class="relative flex min-h-full items-center justify-center p-4">
                <div class="relative w-full max-w-2xl rounded-xl bg-white shadow-xl border border-gray-200">
                    <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                        <h3 id="factory-complete-modal-title" class="text-lg font-semibold text-gray-900">
                            <i class="fas fa-industry text-emerald-600 mr-2"></i>รับมอบที่ศูนย์กำจัด
                        </h3>
                        <button type="button"
                                class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                                data-dismiss-factory-complete-modal
                                aria-label="ปิด">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <form method="POST"
                          action="{{ route('transactions.factory-complete', ['transaction' => $transaction->id], false) }}"
                          class="px-5 py-5 space-y-4">
                        @csrf
                        <p class="text-sm text-gray-600">
                            บันทึกน้ำหนักขยะรวมถังที่รับมอบ — ปกติชั่งจากแอปมือถือ (ทดสอบ flow จากเว็บ)
                        </p>
                        <div class="overflow-x-auto rounded-lg border border-gray-200">
                            <table class="w-full text-sm">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600 w-10">#</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600">รหัสถัง / QR</th>
                                        <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600">น้ำหนักรวม (รวมถัง) กก.</th>
                                        <th class="px-3 py-2 w-10"></th>
                                    </tr>
                                </thead>
                                <tbody id="factory-complete-details-rows" class="divide-y divide-gray-100">
                                    @foreach($prefillFactoryDetails as $index => $detail)
                                        <tr class="factory-complete-detail-row">
                                            <td class="px-3 py-2 text-xs text-gray-500 row-index">{{ $index + 1 }}</td>
                                            <td class="px-3 py-2">
                                                <input type="text"
                                                       name="details[{{ $index }}][qrcode]"
                                                       value="{{ ($detail instanceof \App\Models\TransactionDtl) ? ($detail->displayQrcode() ?? '') : '' }}"
                                                       maxlength="50"
                                                       placeholder="รหัสถัง (ถ้ามี)"
                                                       class="w-full h-9 px-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-emerald-500">
                                            </td>
                                            <td class="px-3 py-2">
                                                <input type="number"
                                                       name="details[{{ $index }}][gross_weight]"
                                                       step="0.01"
                                                       min="0.01"
                                                       required
                                                       value="{{ isset($detail->tank_waste_weight) && (float) $detail->tank_waste_weight > 0 ? number_format((float) $detail->tank_waste_weight, 2, '.', '') : '' }}"
                                                       placeholder="0.00"
                                                       class="w-full h-9 px-2 text-sm border border-gray-300 rounded-md tabular-nums focus:ring-2 focus:ring-emerald-500">
                                            </td>
                                            <td class="px-3 py-2 text-center">
                                                <button type="button"
                                                        class="text-gray-400 hover:text-red-600 text-sm"
                                                        data-remove-factory-complete-row
                                                        title="ลบแถว"
                                                        aria-label="ลบแถว">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <button type="button"
                                id="factory-complete-add-row"
                                class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700 hover:text-emerald-900">
                            <i class="fas fa-plus-circle"></i>เพิ่มถัง
                        </button>
                        <div class="rounded-lg border border-emerald-100 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                            หลังบันทึก ระบบจะรับมอบรายการที่ศูนย์กำจัดและอัปเดตน้ำหนัก
                        </div>
                        <div class="flex justify-end gap-2 pt-1">
                            <button type="button"
                                    data-dismiss-factory-complete-modal
                                    class="px-4 py-2 rounded-lg text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 transition-colors">
                                ยกเลิก
                            </button>
                            <button type="submit"
                                    class="px-4 py-2 rounded-lg text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 transition-colors border-0 cursor-pointer">
                                ยืนยันรับมอบ
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <template id="factory-complete-row-template">
            <tr class="factory-complete-detail-row">
                <td class="px-3 py-2 text-xs text-gray-500 row-index">1</td>
                <td class="px-3 py-2">
                    <input type="text" data-field="qrcode" maxlength="50" placeholder="รหัสถัง (ถ้ามี)"
                           class="w-full h-9 px-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-emerald-500">
                </td>
                <td class="px-3 py-2">
                    <input type="number" data-field="gross_weight" step="0.01" min="0.01" required placeholder="0.00"
                           class="w-full h-9 px-2 text-sm border border-gray-300 rounded-md tabular-nums focus:ring-2 focus:ring-emerald-500">
                </td>
                <td class="px-3 py-2 text-center">
                    <button type="button" class="text-gray-400 hover:text-red-600 text-sm"
                            data-remove-factory-complete-row title="ลบแถว" aria-label="ลบแถว">
                        <i class="fas fa-times"></i>
                    </button>
                </td>
            </tr>
        </template>
        @push('scripts')
            <x-csp-script>
                (function () {
                    const modal = document.getElementById('factory-complete-modal');
                    const tbody = document.getElementById('factory-complete-details-rows');
                    const template = document.getElementById('factory-complete-row-template');
                    const addBtn = document.getElementById('factory-complete-add-row');
                    if (!modal || !tbody || !template) return;

                    const reindexRows = () => {
                        tbody.querySelectorAll('.factory-complete-detail-row').forEach((row, index) => {
                            const idx = row.querySelector('.row-index');
                            if (idx) idx.textContent = String(index + 1);
                            row.querySelectorAll('[data-field]').forEach((input) => {
                                const field = input.getAttribute('data-field');
                                if (field) input.name = `details[${index}][${field}]`;
                            });
                            row.querySelectorAll('input[name^="details["]').forEach((input) => {
                                const match = input.name.match(/details\[\d+]\[(\w+)]/);
                                if (match) input.name = `details[${index}][${match[1]}]`;
                            });
                        });
                    };

                    const bindRemove = (row) => {
                        const btn = row.querySelector('[data-remove-factory-complete-row]');
                        if (!btn) return;
                        btn.addEventListener('click', () => {
                            const rows = tbody.querySelectorAll('.factory-complete-detail-row');
                            if (rows.length <= 1) return;
                            row.remove();
                            reindexRows();
                        });
                    };

                    tbody.querySelectorAll('.factory-complete-detail-row').forEach(bindRemove);

                    addBtn?.addEventListener('click', () => {
                        const clone = template.content.cloneNode(true);
                        const row = clone.querySelector('.factory-complete-detail-row');
                        tbody.appendChild(clone);
                        if (row) bindRemove(row);
                        reindexRows();
                        const last = tbody.querySelector('.factory-complete-detail-row:last-child input');
                        if (last) last.focus();
                    });

                    const open = () => {
                        modal.classList.remove('hidden');
                        modal.setAttribute('aria-hidden', 'false');
                        const first = tbody.querySelector('input[name*="[gross_weight]"], input[data-field="gross_weight"]');
                        if (first) first.focus();
                    };
                    const close = () => {
                        modal.classList.add('hidden');
                        modal.setAttribute('aria-hidden', 'true');
                    };

                    document.querySelectorAll('[data-open-factory-complete-modal]').forEach((btn) => {
                        btn.addEventListener('click', open);
                    });
                    modal.querySelectorAll('[data-dismiss-factory-complete-modal]').forEach((el) => {
                        el.addEventListener('click', close);
                    });
                    document.addEventListener('keydown', (e) => {
                        if (e.key === 'Escape' && !modal.classList.contains('hidden')) close();
                    });
                })();
            </x-csp-script>
        @endpush
    @endif
@endif

