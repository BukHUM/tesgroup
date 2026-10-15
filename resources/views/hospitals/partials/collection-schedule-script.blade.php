@push('styles')
<style>
    .collection-schedule-day {
        display: flex;
        align-items: flex-start;
        gap: 0.5rem;
    }
    .collection-schedule-day .collection-day-label {
        flex: 0 0 4.75rem;
        padding-top: 0.5rem;
    }
    .collection-schedule-day .collection-day-slots {
        flex: 1 1 auto;
        min-width: 0;
        display: flex;
        flex-direction: column;
        gap: 0.65rem;
    }
    .collection-slot-row {
        display: inline-flex;
        flex-wrap: nowrap;
        align-items: center;
        gap: 0.35rem;
        max-width: 100%;
    }
    .collection-slot-row .collection-time-input {
        width: 4.5rem;
        min-width: 4.5rem;
        padding: 0.35rem 0.5rem;
        font-size: 0.8125rem;
        line-height: 1.2;
        font-family: ui-monospace, monospace;
        border-radius: 0.375rem;
        border: 1px solid #d1d5db;
        background: #fff;
        color: #111827;
    }
    .collection-slot-row .collection-time-input:focus {
        border-color: #6366f1;
        outline: none;
        box-shadow: 0 0 0 1px #6366f1;
    }
    .collection-slot-row .collection-time-input.border-red-500 {
        border-color: #ef4444;
    }
    .collection-slot-row .slot-separator {
        flex-shrink: 0;
        font-size: 0.75rem;
        color: #6b7280;
        padding: 0 0.1rem;
        white-space: nowrap;
    }
    .collection-slot-row .slot-remove {
        flex-shrink: 0;
        margin-left: 0.1rem;
    }
</style>
@endpush

@push('scripts')
<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    const builder = document.getElementById('collection-schedule-builder');
    const hiddenJson = document.getElementById('collection_schedule_json');
    const initialEl = document.getElementById('collection_schedule_initial_data');
    const form = builder?.closest('form');

    if (!builder || !hiddenJson) return;

    let state = { v: 1, remark: '', days: {} };
    try {
        state = JSON.parse(initialEl?.textContent || '{}');
    } catch (e) {
        state = { v: 1, remark: '', days: {} };
    }

    function emptyDay() {
        return { enabled: false, slots: [] };
    }

    function ensureDays() {
        for (let d = 1; d <= 7; d++) {
            const key = String(d);
            if (!state.days[key]) {
                state.days[key] = emptyDay();
            }
        }
    }

    function pad2(n) {
        return String(n).padStart(2, '0');
    }

    function normalizeTimeInput(val) {
        const s = (val || '').trim();
        if (s === '') return '';

        let m = s.match(/^(\d{1,2})\s*:\s*(\d{2})$/);
        if (m) {
            const h = parseInt(m[1], 10);
            const min = parseInt(m[2], 10);
            if (h >= 0 && h <= 23 && min >= 0 && min <= 59) {
                return pad2(h) + ':' + pad2(min);
            }
            return null;
        }

        m = s.match(/^(\d{2})(\d{2})$/);
        if (m) {
            const h = parseInt(m[1], 10);
            const min = parseInt(m[2], 10);
            if (h >= 0 && h <= 23 && min >= 0 && min <= 59) {
                return pad2(h) + ':' + pad2(min);
            }
            return null;
        }

        return null;
    }

    function displayTime(val) {
        const normalized = normalizeTimeInput(val);
        return normalized === null ? String(val || '').trim() : normalized;
    }

    function escAttr(s) {
        return String(s || '')
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/</g, '&lt;');
    }

    function slotRowHtml(from, to) {
        return (
            '<div class="collection-slot-row">' +
                '<input type="text" class="slot-from collection-time-input" value="' + escAttr(displayTime(from)) + '" ' +
                    'maxlength="5" inputmode="numeric" autocomplete="off" placeholder="09:00" aria-label="เวลาเริ่ม">' +
                '<span class="slot-separator">ถึง</span>' +
                '<input type="text" class="slot-to collection-time-input" value="' + escAttr(displayTime(to)) + '" ' +
                    'maxlength="5" inputmode="numeric" autocomplete="off" placeholder="ไม่บังคับ" aria-label="เวลาออก (ไม่บังคับ)">' +
                '<button type="button" class="slot-remove rounded p-1 text-gray-400 hover:bg-red-50 hover:text-red-600" title="ลบช่วงเวลา">' +
                    '<i class="fas fa-times text-xs"></i>' +
                '</button>' +
            '</div>'
        );
    }

    function readTimeFromInput(input) {
        if (!input) return '';
        const raw = input.value.trim();
        if (raw === '') return '';
        const normalized = normalizeTimeInput(raw);
        return normalized === null ? '' : normalized;
    }

    function bindTimeInput(input) {
        input.addEventListener('blur', function () {
            const raw = input.value.trim();
            if (raw === '') {
                input.classList.remove('border-red-500');
                return;
            }
            const normalized = normalizeTimeInput(raw);
            if (normalized === null) {
                input.classList.add('border-red-500');
            } else {
                input.value = normalized;
                input.classList.remove('border-red-500');
            }
            syncStateFromDom();
        });
        input.addEventListener('input', syncStateFromDom);
    }

    function readDayFromDom(dayKey) {
        const row = builder.querySelector('.collection-schedule-day[data-day="' + dayKey + '"]');
        if (!row) return emptyDay();
        const enabled = row.querySelector('.collection-day-enabled')?.checked || false;
        const slots = [];
        row.querySelectorAll('.collection-slot-row').forEach(function (slotRow) {
            const from = readTimeFromInput(slotRow.querySelector('.slot-from'));
            const to = readTimeFromInput(slotRow.querySelector('.slot-to'));
            if (from) {
                slots.push({ from: from, to: to || '' });
            }
        });
        return { enabled: enabled, slots: slots };
    }

    const strictCheckbox = builder.querySelector('.collection-schedule-strict');
    const strictHint = document.getElementById('collection_schedule_strict_hint');

    function scheduleHasAnySlot() {
        ensureDays();
        for (let d = 1; d <= 7; d++) {
            const day = state.days[String(d)];
            if (!day?.enabled) continue;
            if ((day.slots || []).some(function (slot) {
                return slot.from;
            })) {
                return true;
            }
        }

        return false;
    }

    function updateStrictHint() {
        if (!strictHint) return;
        const show = strictCheckbox?.checked && !scheduleHasAnySlot();
        strictHint.classList.toggle('hidden', !show);
    }

    function syncStateFromDom() {
        ensureDays();
        for (let d = 1; d <= 7; d++) {
            state.days[String(d)] = readDayFromDom(d);
        }
        state.remark = '';
        hiddenJson.value = JSON.stringify(state);
        updateStrictHint();
    }

    function clearSlotRow(slotRow) {
        slotRow.querySelectorAll('.collection-time-input').forEach(function (input) {
            input.value = '';
            input.classList.remove('border-red-500');
        });
    }

    function renderDay(dayKey, dayData) {
        const row = builder.querySelector('.collection-schedule-day[data-day="' + dayKey + '"]');
        if (!row) return;
        const enabledCb = row.querySelector('.collection-day-enabled');
        const slotsEl = row.querySelector('.collection-day-slots');
        const addBtn = row.querySelector('.collection-add-slot');
        const enabled = !!dayData.enabled;
        if (enabledCb) enabledCb.checked = enabled;
        if (addBtn) addBtn.disabled = !enabled;
        if (!slotsEl) return;
        slotsEl.innerHTML = '';
        const slots = dayData.slots && dayData.slots.length ? dayData.slots : (enabled ? [{ from: '', to: '' }] : []);
        slots.forEach(function (slot) {
            slotsEl.insertAdjacentHTML('beforeend', slotRowHtml(slot.from, slot.to));
        });
        bindSlotEvents(row);
    }

    function renderAll() {
        ensureDays();
        for (let d = 1; d <= 7; d++) {
            renderDay(d, state.days[String(d)] || emptyDay());
        }
        syncStateFromDom();
    }

    function bindSlotEvents(dayRow) {
        dayRow.querySelectorAll('.slot-remove').forEach(function (btn) {
            btn.onclick = function () {
                const slots = dayRow.querySelectorAll('.collection-slot-row');
                if (slots.length <= 1 && dayRow.querySelector('.collection-day-enabled')?.checked) {
                    const row = slots[0];
                    if (row) clearSlotRow(row);
                } else {
                    btn.closest('.collection-slot-row')?.remove();
                }
                syncStateFromDom();
            };
        });
        dayRow.querySelectorAll('.collection-time-input').forEach(bindTimeInput);
    }

    builder.querySelectorAll('.collection-day-enabled').forEach(function (cb) {
        cb.addEventListener('change', function () {
            const dayKey = cb.getAttribute('data-day');
            const row = builder.querySelector('.collection-schedule-day[data-day="' + dayKey + '"]');
            const addBtn = row?.querySelector('.collection-add-slot');
            const slotsEl = row?.querySelector('.collection-day-slots');
            if (cb.checked) {
                if (addBtn) addBtn.disabled = false;
                if (slotsEl && slotsEl.querySelectorAll('.collection-slot-row').length === 0) {
                    slotsEl.insertAdjacentHTML('beforeend', slotRowHtml('09:00', '11:00'));
                    bindSlotEvents(row);
                }
            } else {
                if (addBtn) addBtn.disabled = true;
                if (slotsEl) slotsEl.innerHTML = '';
            }
            syncStateFromDom();
        });
    });

    builder.querySelectorAll('.collection-add-slot').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const dayKey = btn.getAttribute('data-day');
            const row = builder.querySelector('.collection-schedule-day[data-day="' + dayKey + '"]');
            const slotsEl = row?.querySelector('.collection-day-slots');
            if (slotsEl) {
                slotsEl.insertAdjacentHTML('beforeend', slotRowHtml('', ''));
                bindSlotEvents(row);
                syncStateFromDom();
            }
        });
    });

    builder.querySelectorAll('[data-schedule-preset]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const preset = btn.getAttribute('data-schedule-preset');
            ensureDays();
            if (preset === 'all') {
                for (let d = 1; d <= 7; d++) {
                    const key = String(d);
                    const had = state.days[key]?.slots?.length;
                    state.days[key] = {
                        enabled: true,
                        slots: had ? state.days[key].slots : [{ from: '09:00', to: '11:00' }],
                    };
                }
            } else if (preset === 'alternate') {
                const start = parseInt(document.getElementById('collection_schedule_alternate_start')?.value || '1', 10);
                for (let d = 1; d <= 7; d++) {
                    const dist = (d - start + 7) % 7;
                    const enabled = dist % 2 === 0;
                    const key = String(d);
                    state.days[key] = {
                        enabled: enabled,
                        slots: enabled
                            ? (state.days[key]?.slots?.length ? state.days[key].slots : [{ from: '09:00', to: '11:00' }])
                            : [],
                    };
                }
            } else if (preset === 'none') {
                for (let d = 1; d <= 7; d++) {
                    state.days[String(d)] = emptyDay();
                }
            }
            renderAll();
        });
    });

    function prepareCollectionScheduleForSubmit() {
        builder.querySelectorAll('.collection-time-input').forEach(function (input) {
            const raw = input.value.trim();
            if (raw === '') return;
            const normalized = normalizeTimeInput(raw);
            if (normalized !== null) {
                input.value = normalized;
            }
        });
        syncStateFromDom();
    }

    window.hospitalFormSyncCollectionSchedule = prepareCollectionScheduleForSubmit;

    if (strictCheckbox) {
        strictCheckbox.addEventListener('change', updateStrictHint);
    }

    renderAll();
    updateStrictHint();
});
</x-csp-script>
@endpush
