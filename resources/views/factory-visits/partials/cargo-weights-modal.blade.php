@php
    $cargoWeightsActionTemplate = route(
        'factory-visits.update-cargo-weights',
        ['visit' => $visitId, 'transaction' => 999999999],
        false,
    );
@endphp
<div id="cargo-weights-modal"
     class="fixed inset-0 z-[70] hidden overflow-y-auto"
     aria-hidden="true"
     role="dialog"
     aria-labelledby="cargo-weights-modal-title">
    <div class="fixed inset-0 bg-gray-900/50" data-dismiss-cargo-weights-modal></div>
    <div class="relative flex min-h-full items-center justify-center p-4">
        <div class="relative w-full max-w-2xl rounded-xl bg-white shadow-xl border border-gray-200">
            <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                <h3 id="cargo-weights-modal-title" class="text-lg font-semibold text-gray-900">
                    <i class="fas fa-industry text-emerald-600 mr-2"></i>รับมอบที่ศูนย์กำจัด
                </h3>
                <button type="button"
                        class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                        data-dismiss-cargo-weights-modal
                        aria-label="ปิด">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST"
                  id="cargo-weights-form"
                  action="#"
                  class="px-5 py-5 space-y-4">
                @csrf
                <p class="text-sm text-gray-600">
                    แก้ไขน้ำหนักขยะรวมถังที่รับมอบ
                    <span id="cargo-weights-ref" class="font-medium text-gray-900"></span>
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
                        <tbody id="cargo-weights-details-rows" class="divide-y divide-gray-100"></tbody>
                    </table>
                </div>
                <button type="button"
                        id="cargo-weights-add-row"
                        class="inline-flex items-center gap-1.5 text-sm font-medium text-emerald-700 hover:text-emerald-900">
                    <i class="fas fa-plus-circle"></i>เพิ่มถัง
                </button>
                <div class="rounded-lg border border-emerald-100 bg-emerald-50/70 px-4 py-3 text-xs text-emerald-900">
                    หลังบันทึก ระบบจะอัปเดตน้ำหนักบรรทุกและคำนวณส่วนต่างชั่งใหม่
                </div>
                <div class="flex justify-end gap-2 pt-1">
                    <button type="button"
                            data-dismiss-cargo-weights-modal
                            class="px-4 py-2 rounded-lg text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 transition-colors">
                        ยกเลิก
                    </button>
                    <button type="submit"
                            class="px-4 py-2 rounded-lg text-sm font-semibold text-white bg-emerald-600 hover:bg-emerald-700 transition-colors border-0 cursor-pointer">
                        บันทึกน้ำหนัก
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<template id="cargo-weights-row-template">
    <tr class="cargo-weights-detail-row">
        <td class="px-3 py-2 text-xs text-gray-500 row-index">1</td>
        <td class="px-3 py-2">
            <input type="text" data-field="qrcode" maxlength="50" placeholder="รหัสถัง (ถ้ามี)"
                   class="w-full h-9 px-2 text-sm border border-gray-300 rounded-md focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
        </td>
        <td class="px-3 py-2">
            <input type="number" data-field="gross_weight" step="0.01" min="0.01" required placeholder="0.00"
                   class="w-full h-9 px-2 text-sm border border-gray-300 rounded-md tabular-nums focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
        </td>
        <td class="px-3 py-2 text-center">
            <button type="button" class="text-gray-400 hover:text-red-600 text-sm"
                    data-remove-cargo-weights-row title="ลบแถว" aria-label="ลบแถว">
                <i class="fas fa-times"></i>
            </button>
        </td>
    </tr>
</template>

@push('scripts')
<script>
    (function () {
        const modal = document.getElementById('cargo-weights-modal');
        const form = document.getElementById('cargo-weights-form');
        const tbody = document.getElementById('cargo-weights-details-rows');
        const template = document.getElementById('cargo-weights-row-template');
        const addBtn = document.getElementById('cargo-weights-add-row');
        const refEl = document.getElementById('cargo-weights-ref');
        const actionTemplate = @json($cargoWeightsActionTemplate);

        if (!modal || !form || !tbody || !template) {
            return;
        }

        const buildRow = (detail, index) => {
            const clone = template.content.cloneNode(true);
            const row = clone.querySelector('.cargo-weights-detail-row');
            if (!row) {
                return null;
            }

            const qrcodeInput = row.querySelector('[data-field="qrcode"]');
            const grossInput = row.querySelector('[data-field="gross_weight"]');
            if (qrcodeInput) {
                qrcodeInput.name = `details[${index}][qrcode]`;
                qrcodeInput.value = detail?.qrcode ?? '';
            }
            if (grossInput) {
                grossInput.name = `details[${index}][gross_weight]`;
                grossInput.value = detail?.gross_weight ?? '';
            }

            const idx = row.querySelector('.row-index');
            if (idx) {
                idx.textContent = String(index + 1);
            }

            bindRemove(row);
            return row;
        };

        const reindexRows = () => {
            tbody.querySelectorAll('.cargo-weights-detail-row').forEach((row, index) => {
                const idx = row.querySelector('.row-index');
                if (idx) {
                    idx.textContent = String(index + 1);
                }
                row.querySelectorAll('[data-field]').forEach((input) => {
                    const field = input.getAttribute('data-field');
                    if (field) {
                        input.name = `details[${index}][${field}]`;
                    }
                });
            });
        };

        const bindRemove = (row) => {
            const btn = row.querySelector('[data-remove-cargo-weights-row]');
            if (!btn) {
                return;
            }
            btn.addEventListener('click', () => {
                const rows = tbody.querySelectorAll('.cargo-weights-detail-row');
                if (rows.length <= 1) {
                    return;
                }
                row.remove();
                reindexRows();
            });
        };

        const renderRows = (details) => {
            tbody.innerHTML = '';
            const rows = Array.isArray(details) && details.length > 0
                ? details
                : [{ qrcode: '', gross_weight: '' }];

            rows.forEach((detail, index) => {
                const row = buildRow(detail, index);
                if (row) {
                    tbody.appendChild(row);
                }
            });
        };

        const open = (button) => {
            const transactionId = button.getAttribute('data-transaction-id');
            const refNo = button.getAttribute('data-ref-no') || '';
            let details = [];

            try {
                details = JSON.parse(button.getAttribute('data-details') || '[]');
            } catch (error) {
                details = [];
            }

            if (!transactionId) {
                return;
            }

            form.action = actionTemplate.replace('999999999', String(transactionId));
            if (refEl) {
                refEl.textContent = refNo ? `(${refNo})` : '';
            }

            renderRows(details);
            modal.classList.remove('hidden');
            modal.setAttribute('aria-hidden', 'false');

            const first = tbody.querySelector('input[name*="[gross_weight]"]');
            if (first) {
                first.focus();
            }
        };

        const close = () => {
            modal.classList.add('hidden');
            modal.setAttribute('aria-hidden', 'true');
        };

        addBtn?.addEventListener('click', () => {
            const index = tbody.querySelectorAll('.cargo-weights-detail-row').length;
            const row = buildRow({ qrcode: '', gross_weight: '' }, index);
            if (row) {
                tbody.appendChild(row);
                const last = tbody.querySelector('.cargo-weights-detail-row:last-child input');
                if (last) {
                    last.focus();
                }
            }
        });

        document.querySelectorAll('[data-open-cargo-weights-modal]').forEach((button) => {
            button.addEventListener('click', () => open(button));
        });

        modal.querySelectorAll('[data-dismiss-cargo-weights-modal]').forEach((el) => {
            el.addEventListener('click', close);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
                close();
            }
        });
    })();
</script>
@endpush
