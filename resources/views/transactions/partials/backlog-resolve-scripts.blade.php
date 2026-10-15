<x-csp-script>
(function () {
    const resolveUrl = @json(route('transactions.resolve-backlog'));
    const checkboxClass = 'transaction-backlog-checkbox';
    const selectAllId = 'selectAllBacklogTransactions';

    const bar = document.getElementById('transactionBacklogResolveBar');
    const countEl = document.getElementById('transactionBacklogSelectedCount');
    const selectAllEl = document.getElementById(selectAllId);

    const modal = document.getElementById('transactionBacklogResolveModal');
    const modalSubtitle = document.getElementById('transactionBacklogResolveModalSubtitle');
    const actionSelect = document.getElementById('transactionBacklogModalActionSelect');
    const reasonSelect = document.getElementById('transactionBacklogModalReasonSelect');
    const reasonNoteEl = document.getElementById('transactionBacklogModalReasonNote');
    const targetDateWrap = document.getElementById('transactionBacklogModalTargetDateWrap');
    const targetDateDisplayEl = document.getElementById('transactionBacklogModalTargetDateDisplay');
    const targetDateEl = document.getElementById('transactionBacklogModalTargetDate');
    const submitBtn = document.getElementById('transactionBacklogModalSubmitBtn');

    let pendingIds = [];
    let targetDatePicker = null;

    function localTodayIso() {
        const d = new Date();
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + day;
    }

    function isoToDisplay(iso) {
        if (!iso || iso.length < 10) return '';
        const parts = iso.substring(0, 10).split('-');
        if (parts.length !== 3) return '';
        return parts[2] + '/' + parts[1] + '/' + parts[0];
    }

    function initTargetDatePicker() {
        if (!targetDateDisplayEl || typeof flatpickr === 'undefined') {
            return targetDatePicker;
        }
        if (targetDatePicker) {
            return targetDatePicker;
        }

        targetDatePicker = flatpickr(targetDateDisplayEl, {
            dateFormat: 'd/m/Y',
            allowInput: true,
            clickOpens: true,
            minDate: 'today',
            defaultDate: targetDateDisplayEl.value || localTodayIso(),
            onChange: function (selectedDates, dateStr, instance) {
                if (!targetDateEl) return;
                targetDateEl.value = selectedDates.length > 0
                    ? instance.formatDate(selectedDates[0], 'Y-m-d')
                    : '';
            },
        });

        return targetDatePicker;
    }

    function resetTargetDateToToday() {
        const iso = localTodayIso();
        if (targetDateEl) {
            targetDateEl.value = iso;
        }
        const picker = initTargetDatePicker();
        if (picker) {
            picker.setDate(iso, true);
        } else if (targetDateDisplayEl) {
            targetDateDisplayEl.value = isoToDisplay(iso);
        }
    }

    function getBoxes() {
        return [...document.querySelectorAll('.' + checkboxClass + ':not(:disabled)')];
    }

    function getSelectedIds() {
        return getBoxes().filter(cb => cb.checked).map(cb => parseInt(cb.value, 10));
    }

    function syncTargetDateVisibility() {
        if (!targetDateWrap || !actionSelect) return;
        const show = actionSelect.value === 'merge_to_date';
        targetDateWrap.classList.toggle('hidden', !show);
        if (show) {
            resetTargetDateToToday();
        }
    }

    function updateBar() {
        const count = getSelectedIds().length;
        if (!bar || !countEl) return;
        countEl.textContent = String(count);
        bar.classList.toggle('hidden', count === 0);
        if (selectAllEl) {
            const boxes = getBoxes();
            selectAllEl.checked = boxes.length > 0 && boxes.every(cb => cb.checked);
            selectAllEl.indeterminate = count > 0 && !selectAllEl.checked;
        }
    }

    function showModal() {
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
    }

    function hideModal() {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
    }

    function openBacklogResolveModal(ids, presetAction) {
        if (!ids.length) {
            Swal.fire({ icon: 'warning', title: 'กรุณาเลือกรายการอย่างน้อย 1 รายการ' });
            return;
        }

        pendingIds = ids;

        if (modalSubtitle) {
            modalSubtitle.textContent = ids.length === 1
                ? '1 รายการ'
                : ids.length + ' รายการ';
        }

        if (actionSelect) {
            if (presetAction && actionSelect.querySelector('option[value="' + presetAction + '"]')) {
                actionSelect.value = presetAction;
            } else if (actionSelect.options.length) {
                actionSelect.selectedIndex = 0;
            }
        }

        if (reasonNoteEl) {
            reasonNoteEl.value = '';
        }

        syncTargetDateVisibility();
        showModal();
    }

    async function submitBacklogResolve() {
        const ids = pendingIds.slice();
        if (!ids.length) {
            Swal.fire({ icon: 'warning', title: 'ไม่พบรายการที่เลือก' });
            return;
        }

        const action = actionSelect?.value ?? '';
        const actionLabel = actionSelect?.selectedOptions?.[0]?.textContent?.trim() ?? action;
        const reasonCode = reasonSelect?.value ?? '';
        const reasonLabel = reasonSelect?.selectedOptions?.[0]?.textContent?.trim() ?? reasonCode;
        const reasonNote = reasonNoteEl?.value?.trim() ?? '';
        const targetDocDate = action === 'merge_to_date' ? (targetDateEl?.value ?? '') : null;

        if (action === 'merge_to_date' && !targetDocDate) {
            Swal.fire({ icon: 'warning', title: 'กรุณาเลือกวันรวมเก็บ' });
            return;
        }

        const confirm = await Swal.fire({
            title: 'ยืนยันจัดการงานค้าง',
            html: 'จัดการ <strong>' + ids.length + '</strong> รายการ<br>'
                + '<strong>' + actionLabel + '</strong><br>'
                + '<span class="text-sm text-gray-500">เหตุผล: ' + reasonLabel + '</span>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d97706',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'ยืนยัน',
            cancelButtonText: 'ยกเลิก',
        });
        if (!confirm.isConfirmed) return;

        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        const params = new URLSearchParams(window.location.search);
        params.set('return_to', window.location.href);

        const body = {
            ids,
            action,
            reason_code: reasonCode,
            reason_note: reasonNote || null,
        };
        if (targetDocDate) {
            body.target_doc_date = targetDocDate;
        }

        submitBtn?.setAttribute('disabled', 'disabled');

        try {
            const res = await fetch(resolveUrl + '?' + params.toString(), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify(body),
                credentials: 'same-origin',
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || data.success === false) {
                throw new Error(data.message || 'ไม่สามารถดำเนินการได้');
            }

            hideModal();
            pendingIds = [];

            let detail = data.message || 'ดำเนินการเรียบร้อยแล้ว';
            if (Array.isArray(data.skipped) && data.skipped.length) {
                const lines = data.skipped.slice(0, 5).map(s => {
                    const id = s.id ?? s.transaction_id ?? '?';
                    const reason = s.reason ?? s.message ?? '';
                    return '• #' + id + ': ' + reason;
                });
                if (data.skipped.length > 5) {
                    lines.push('• ... และอีก ' + (data.skipped.length - 5) + ' รายการ');
                }
                detail += '\n\n' + lines.join('\n');
            }
            Swal.fire({ icon: 'success', title: 'สำเร็จ!', text: detail, confirmButtonText: 'ตกลง' })
                .then(() => window.location.assign(data.redirect || window.location.href));
        } catch (e) {
            Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: e.message || 'ไม่สามารถดำเนินการได้' });
        } finally {
            submitBtn?.removeAttribute('disabled');
        }
    }

    actionSelect?.addEventListener('change', syncTargetDateVisibility);

    document.querySelectorAll('.' + checkboxClass).forEach(cb => cb.addEventListener('change', updateBar));

    selectAllEl?.addEventListener('change', () => {
        const checked = selectAllEl.checked;
        getBoxes().forEach(cb => { cb.checked = checked; });
        updateBar();
    });

    document.getElementById('transactionBacklogClearBtn')?.addEventListener('click', () => {
        getBoxes().forEach(cb => { cb.checked = false; });
        if (selectAllEl) {
            selectAllEl.checked = false;
            selectAllEl.indeterminate = false;
        }
        updateBar();
    });

    document.getElementById('transactionBacklogOpenModalBtn')?.addEventListener('click', () => {
        openBacklogResolveModal(getSelectedIds());
    });

    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-backlog-resolve-open]');
        if (!btn) return;
        e.preventDefault();
        e.stopPropagation();

        const id = parseInt(btn.getAttribute('data-transaction-id') || '', 10);
        if (!id) return;

        const preset = btn.getAttribute('data-preset-action') || '';
        const presetAction = preset === 'cancel'
            ? 'cancel'
            : (preset === 'edit' ? 'merge_to_today' : null);

        openBacklogResolveModal([id], presetAction);
    });

    modal?.querySelectorAll('[data-dismiss-backlog-resolve-modal]').forEach(el => {
        el.addEventListener('click', hideModal);
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            hideModal();
        }
    });

    submitBtn?.addEventListener('click', submitBacklogResolve);

    function bootBacklogResolveUi() {
        initTargetDatePicker();
        syncTargetDateVisibility();
        updateBar();
    }

    if (typeof flatpickr !== 'undefined') {
        bootBacklogResolveUi();
    } else {
        document.addEventListener('DOMContentLoaded', bootBacklogResolveUi, { once: true });
    }
})();
</x-csp-script>
