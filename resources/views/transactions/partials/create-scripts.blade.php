@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
@endpush

@push('scripts')
<x-csp-script src="https://cdn.jsdelivr.net/npm/flatpickr" />
@php
    $txDayCrewExcludeId = isset($transaction) ? (int) $transaction->id : null;
@endphp
<x-csp-script>
const TX_WORKER_SLOT_COUNT = {{ (int) config('transaction.worker_form_slots', 3) }};
const TX_DAY_CREW_LOOKUP_URL = @json(route('transactions.day-crew'));
const TX_DAY_HOSPITALS_LOOKUP_URL = @json(route('transactions.day-hospitals'));
const TX_DAY_PERSONNEL_LOOKUP_URL = @json(route('transactions.day-personnel'));
const TX_PERSONNEL_DIRECTORY_URL = @json(route('transactions.personnel-directory'));
const TX_DAY_CREW_EXCLUDE_ID = @json($txDayCrewExcludeId);
document.addEventListener('DOMContentLoaded', function() {
    // ตั้งค่า Flatpickr สำหรับ doc_date
    const docDateInput = document.getElementById('doc_date_display');
    const docDateHidden = document.getElementById('doc_date');
    
    function txLocalTodayIso() {
        const d = new Date();
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + day;
    }

    function txDateToLocalIso(d) {
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return y + '-' + m + '-' + day;
    }

    if (docDateInput) {
        const docDatePickerOptions = {
            dateFormat: "d/m/Y",
            altInput: false,
            allowInput: true,
            clickOpens: true,
            minDate: 'today',
            onChange: function(selectedDates, dateStr, instance) {
                if (selectedDates.length > 0) {
                    const isoDate = instance.formatDate(selectedDates[0], 'Y-m-d');
                    docDateHidden.value = isoDate;
                    docDateHidden.dispatchEvent(new Event('change', { bubbles: true }));
                    if (typeof fetchDailyCrew === 'function') fetchDailyCrew();
                    if (typeof fetchDayHospitals === 'function') fetchDayHospitals();
                    if (typeof fetchDayPersonnel === 'function') fetchDayPersonnel();
                    if (typeof countRecurrencePreview === 'function') countRecurrencePreview();
                    if (window.__lastPickedHospital) {
                        applyHospitalRoundTimes(window.__lastPickedHospital);
                        countRecurrencePreview();
                    }
                } else {
                    docDateHidden.value = '';
                    docDateHidden.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
        };
        flatpickr(docDateInput, docDatePickerOptions);
    }

    if (docDateHidden) {
        docDateHidden.addEventListener('change', function () {
            if (window.__lastPickedHospital) {
                applyHospitalRoundTimes(window.__lastPickedHospital);
            }
            if (typeof fetchDailyCrew === 'function') fetchDailyCrew();
            if (typeof fetchDayHospitals === 'function') fetchDayHospitals();
            if (typeof fetchDayPersonnel === 'function') fetchDayPersonnel();
        });
    }

    const repeatUntilDisplay = document.getElementById('repeat_until_display');
    const repeatUntilHidden = document.getElementById('repeat_until');
    let repeatUntilPicker = null;

    if (repeatUntilDisplay && repeatUntilHidden) {
        repeatUntilPicker = flatpickr(repeatUntilDisplay, {
            dateFormat: 'd/m/Y',
            allowInput: true,
            clickOpens: true,
            defaultDate: repeatUntilDisplay.value || null,
            onChange: function (selectedDates, dateStr, instance) {
                if (selectedDates.length > 0) {
                    repeatUntilHidden.value = instance.formatDate(selectedDates[0], 'Y-m-d');
                } else {
                    repeatUntilHidden.value = '';
                }
                if (typeof countRecurrencePreview === 'function') {
                    countRecurrencePreview();
                }
            },
            onClose: function (selectedDates, dateStr) {
                if (!dateStr.trim()) {
                    repeatUntilHidden.value = '';
                }
            },
        });
    }

    function syncRepeatUntilMinFromDocDate() {
        if (!repeatUntilPicker || !docDateHidden) {
            return;
        }
        const start = docDateHidden.value;
        if (start) {
            const parts = start.split('-');
            if (parts.length === 3) {
                repeatUntilPicker.set('minDate', new Date(
                    parseInt(parts[0], 10),
                    parseInt(parts[1], 10) - 1,
                    parseInt(parts[2], 10)
                ));
            }
        } else {
            repeatUntilPicker.set('minDate', null);
        }
    }

    if (docDateHidden) {
        docDateHidden.addEventListener('change', syncRepeatUntilMinFromDocDate);
    }
    syncRepeatUntilMinFromDocDate();

    const tankcarSelect = document.getElementById('tankcar');
    const qtyInput = document.getElementById('qty');

    function toggleQtyField() {
        if (!qtyInput) return;
        // ขยะโยนไม่กรอกจำนวนถุงบนเว็บ — คงค่าเดิมถ้ามี ไม่เช่นนั้นเป็น 0
        if (tankcarSelect && tankcarSelect.value !== 'N') {
            qtyInput.value = 0;
        } else if (String(qtyInput.value ?? '').trim() === '') {
            qtyInput.value = 0;
        }
    }

    function applyHospitalCollectionDefaults(item) {
        if (!item || !tankcarSelect) return;
        // ค่าเริ่มต้นจากโรงพยาบาลก่อน → ค่าสัญญา (ถ้ามี) → ขยะโยน
        const valid = (v) => ['N', 'Y', 'X'].includes(String(v || '').trim().toUpperCase());
        const tc = valid(item.default_tankcar)
            ? String(item.default_tankcar).trim().toUpperCase()
            : (valid(item.contract_tankcar) ? String(item.contract_tankcar).trim().toUpperCase() : 'N');
        tankcarSelect.value = tc;
        toggleQtyField();
    }
    
    tankcarSelect.addEventListener('change', toggleQtyField);
    
    // Initial check
    toggleQtyField();
    
    // Accordion functions
    window.toggleOptionalInfo = function() {
        const content = document.getElementById('optional-info-content');
        const icon = document.getElementById('optional-info-icon');
        
        if (content.classList.contains('hidden')) {
            content.classList.remove('hidden');
            icon.classList.remove('fa-chevron-down');
            icon.classList.add('fa-chevron-up');
        } else {
            content.classList.add('hidden');
            icon.classList.remove('fa-chevron-up');
            icon.classList.add('fa-chevron-down');
        }
    }
    
    // ข้อมูลทั้งหมด (จาก PHP)
    const allHospitals = {!! json_encode($hospitals) !!};
    const allFactories = {!! json_encode($factories) !!};
    const allUsersSeed = {!! json_encode($users) !!};
    let allUsers = Array.isArray(allUsersSeed) ? allUsersSeed.slice() : [];
    const allCars = {!! json_encode($cars ?? []) !!};
    const allRoutes = {!! json_encode($parentZoneRoutes) !!};

    const routeHidden = document.getElementById('route_parent_zone_id');
    const routeSearchInput = document.getElementById('route_search');
    const regionDisp = document.getElementById('route_region_display');
    const TX_HOSPITAL_LOCKED = !!document.getElementById('tx-edit-form');
    const hospitalSearch = document.getElementById('hospital_search');
    const hospitalHint = document.getElementById('hospital_route_hint');
    const factorySearch = document.getElementById('factory_search');
    const factoryHint = document.getElementById('factory_route_hint');
    const destinationFactoryBlock = document.getElementById('destination_factory_block');
    const destinationFactoryDeferred = document.getElementById('destination_factory_deferred');
    const factoryHidden = document.getElementById('factory_id');
    const transferFactorySearch = document.getElementById('transfer_factory_search');
    const transferFactoryHint = document.getElementById('transfer_factory_route_hint');
    const transferFactoryHidden = document.getElementById('transfer_factory_id');
    const deliveryModeSelect = document.getElementById('delivery_mode');
    const personnelHint = document.getElementById('personnel_route_hint');
    const dailyCrewHint = document.getElementById('personnel_daily_crew_hint');
    const dailyCrewHintText = document.getElementById('personnel_daily_crew_hint_text');
    const otherTripsHint = document.getElementById('personnel_other_trips_hint');
    const otherTripsHintText = document.getElementById('personnel_other_trips_hint_text');
    const tripNoSelect = document.getElementById('trip_no');
    const driverSearch = document.getElementById('driver_search');
    const driverHidden = document.getElementById('driver_id');
    const carSearch = document.getElementById('car_search');
    const carHidden = document.getElementById('car_id');

    let dailyCrewState = {
        locked: false,
        tripNo: 1,
        workers: {},
        workerLabels: {},
        carId: null,
        carNo: null,
        blockedCarIds: [],
        sourceTransactionId: null,
        otherTrips: [],
    };
    let dailyCrewFetchToken = 0;
    let blockedHospitalIds = [];
    let dayHospitalsFetchToken = 0;
    let blockedPersonnelIds = [];
    let personnelAssignments = {};
    let dayPersonnelFetchToken = 0;

    function hospitalIsBlockedForDate(item) {
        if (!item || TX_HOSPITAL_LOCKED) {
            return false;
        }
        return blockedHospitalIds.includes(parseInt(item.id, 10));
    }

    function personnelAssignmentRole(userId) {
        const key = String(userId);
        return personnelAssignments[key] ? personnelAssignments[key].role : null;
    }

    function personnelAssignmentDriverId(userId) {
        const key = String(userId);
        const row = personnelAssignments[key];
        if (!row) {
            return 0;
        }
        return parseInt(row.driver_id, 10) || 0;
    }

    function selectedFormDriverId() {
        return driverHidden && driverHidden.value ? parseInt(driverHidden.value, 10) : 0;
    }

    /** พนักงาน/คนขับที่อยู่ในทีมคนขับที่เลือกอยู่ — ใช้ซ้ำหลายงานต่อวันได้ */
    function personnelIsOnSelectedDriverCrew(userId) {
        const selectedDriverId = selectedFormDriverId();
        if (!selectedDriverId) {
            return false;
        }
        const assignedDriverId = personnelAssignmentDriverId(userId);
        return assignedDriverId > 0 && assignedDriverId === selectedDriverId;
    }

    function personnelIsBlockedForDriver(item, currentUserId) {
        if (currentUserId && String(item.id) === String(currentUserId)) {
            return false;
        }
        const role = personnelAssignmentRole(item.id);
        if (role === 'driver') {
            return false;
        }
        if (personnelIsOnSelectedDriverCrew(item.id)) {
            return false;
        }
        return role === 'worker' || blockedPersonnelIds.includes(parseInt(item.id, 10));
    }

    function personnelIsBlockedForWorker(item, currentUserId) {
        if (currentUserId && String(item.id) === String(currentUserId)) {
            return false;
        }
        if (personnelIsOnSelectedDriverCrew(item.id)) {
            return false;
        }
        return personnelAssignmentRole(item.id) !== null
            || blockedPersonnelIds.includes(parseInt(item.id, 10));
    }

    function syncDailyCrewFieldLocks() {
        if (!dailyCrewState.locked) {
            return;
        }
        for (let i = 1; i <= TX_WORKER_SLOT_COUNT; i++) {
            const ws = document.getElementById('worker_search' + i);
            if (ws) ws.disabled = true;
        }
        if (dailyCrewState.carId && carSearch) {
            carSearch.disabled = true;
        }
    }

    const hospitalWorkflowBlock = document.getElementById('hospital_workflow_block');
    const contractPanel = document.getElementById('hospital_contract_panel');
    const contractNameLine = document.getElementById('hospital_contract_name');
    const contractPeriodLine = document.getElementById('hospital_contract_period_line');
    const contractStrictBadge = document.getElementById('hospital_contract_strict_badge');
    const contractStrictChoice = document.getElementById('hospital_contract_strict_choice');
    const contractStrictCheckbox = document.getElementById('hospital_contract_strict_checkbox');
    const contractStrictHidden = document.getElementById('hospital_contract_strict_hidden');
    const contractLegacyTimes = document.getElementById('hospital_contract_legacy_times');
    const contractLegacyTimesText = document.getElementById('hospital_contract_legacy_times_text');
    const contractScheduleArea = document.getElementById('hospital_contract_schedule_area');
    const contractScheduleContent = document.getElementById('hospital_contract_schedule_content');
    const contractEmptySchedule = document.getElementById('hospital_contract_empty_schedule');
    const hospitalTimesSourceHint = document.getElementById('hospital_times_source_hint');
    const hospitalRecurrenceScheduleNote = document.getElementById('hospital_recurrence_schedule_note');
    const hospitalRecurrenceScheduleNoteText = document.getElementById('hospital_recurrence_schedule_note_text');
    const btnApplyHospitalTimes = document.getElementById('btn_apply_hospital_times');
    const txRoundTimesBlock = document.getElementById('tx_round_times_block');
    const repeatEnabled = document.getElementById('repeat_enabled');
    const recurrenceFields = document.getElementById('recurrence_fields');
    const repeatUntilInput = document.getElementById('repeat_until');
    const repeatFrequencySelect = document.getElementById('repeat_frequency');
    const repeatPreview = document.getElementById('repeat_preview');
    const repeatContractCap = document.getElementById('repeat_contract_cap');
    function getSelectedRouteContext() {
        if (!routeHidden || !routeHidden.value) {
            return { routeId: 0, regionId: 0, regionName: '', appliesAllRegions: false, hospitalTypeIds: [] };
        }
        const routeId = parseInt(routeHidden.value, 10) || 0;
        let regionId = parseInt(routeHidden.getAttribute('data-parent') || '0', 10) || 0;
        let regionName = routeHidden.getAttribute('data-region') || '';
        let appliesAllRegions = routeHidden.getAttribute('data-all-regions') === '1';
        let hospitalTypeIds = [];
        const rr = allRoutes.find(x => String(x.id) === String(routeId));
        if (rr) {
            regionId = parseInt(rr.parent_id, 10) || regionId;
            regionName = rr.region_name || regionName;
            appliesAllRegions = !!rr.applies_all_regions;
            hospitalTypeIds = Array.isArray(rr.hospital_type_ids)
                ? rr.hospital_type_ids.map(id => parseInt(id, 10)).filter(id => id > 0)
                : [];
            if (regionId) routeHidden.setAttribute('data-parent', String(regionId));
            if (regionName) routeHidden.setAttribute('data-region', regionName);
            routeHidden.setAttribute('data-all-regions', appliesAllRegions ? '1' : '0');
        }
        return { routeId, regionId, regionName, appliesAllRegions, hospitalTypeIds };
    }

    function getSelectedHospitalId() {
        const hid = document.getElementById('hospital_id');
        return hid && hid.value ? parseInt(hid.value, 10) || 0 : 0;
    }

    function normalizeTimeForInput(val) {
        if (val === null || val === undefined || val === '') return '';
        const s = String(val).trim();
        if (/^\d{6}$/.test(s)) {
            return s.slice(0, 2) + ':' + s.slice(2, 4) + ':' + s.slice(4, 6);
        }
        if (/^\d{4}$/.test(s)) {
            return s.slice(0, 2) + ':' + s.slice(2, 4);
        }
        return s;
    }

    function timeForHtmlInput(val) {
        const n = normalizeTimeForInput(val);
        if (!n) return '';
        const short = n.length >= 8 ? n.slice(0, 5) : (n.length === 5 ? n : n);
        if (typeof window.tesNormalizeTimeInput === 'function') {
            const normalized = window.tesNormalizeTimeInput(short);
            return normalized === null ? short : normalized;
        }
        return short;
    }

    function formatThaiDate(iso) {
        if (!iso) return '';
        const p = String(iso).split('-');
        if (p.length !== 3) return iso;
        return p[2] + '/' + p[1] + '/' + p[0];
    }

    function jsDayOfWeekIso(dateObj) {
        const d = dateObj.getDay();
        return d === 0 ? 7 : d;
    }

    function hospitalHasCollectionSchedule(item) {
        if (!item) return false;
        if (item.has_collection_schedule) return true;
        if (typeof window.txRecurrenceScheduleHasSlots === 'function') {
            return window.txRecurrenceScheduleHasSlots(item.collection_schedule);
        }
        return false;
    }

    function timesFromScheduleForDocDate(schedule, docIso) {
        if (!schedule || !schedule.days || !docIso) return null;
        const dayKey = String(jsDayOfWeekIso(new Date(docIso + 'T12:00:00')));
        const day = schedule.days[dayKey];
        if (!day || !day.enabled || !Array.isArray(day.slots)) return null;
        for (let i = 0; i < day.slots.length; i++) {
            const slot = day.slots[i];
            if (slot && slot.from) {
                return { time_in: slot.from, time_out: slot.to || '' };
            }
        }
        return null;
    }

    function firstSlotFromSchedule(schedule) {
        if (!schedule || !schedule.days) return null;
        for (let d = 1; d <= 7; d++) {
            const day = schedule.days[String(d)];
            if (!day || !day.enabled || !Array.isArray(day.slots)) continue;
            for (let i = 0; i < day.slots.length; i++) {
                const slot = day.slots[i];
                if (slot && slot.from) {
                    return { time_in: slot.from, time_out: slot.to || '' };
                }
            }
        }
        return null;
    }

    function isCollectionScheduleStrictActive() {
        if (contractStrictBadge && !contractStrictBadge.classList.contains('hidden')) {
            return true;
        }
        if (contractStrictCheckbox && !contractStrictCheckbox.disabled && contractStrictCheckbox.checked) {
            return true;
        }
        const item = window.__lastPickedHospital;
        return hospitalStrictDefinedAtHospital(item);
    }

    function syncTimeInRequired() {
        const ti = document.getElementById('time_in');
        if (!ti) return;
        const workflowOn = hospitalWorkflowBlock && !hospitalWorkflowBlock.classList.contains('hidden');
        const required = workflowOn && isCollectionScheduleStrictActive();
        ti.required = required;
        const mark = document.getElementById('time_in_required_mark');
        if (mark) {
            mark.classList.toggle('hidden', !required);
        }
    }

    function ensureTimeInForSubmit() {
        const ti = document.getElementById('time_in');
        const to = document.getElementById('time_out');
        if (!ti) return true;
        if (ti.value.trim()) return true;

        const item = window.__lastPickedHospital;
        if (item) {
            applyHospitalRoundTimes(item);
            if (ti.value.trim()) return true;
        }

        if (repeatEnabled && repeatEnabled.checked && repeatFrequencySelect && repeatFrequencySelect.value === 'flexible') {
            const hidden = document.getElementById('repeat_schedule_json');
            const docHidden = document.getElementById('doc_date');
            const start = docHidden ? docHidden.value : '';
            const until = repeatUntilInput && repeatUntilInput.value ? repeatUntilInput.value : start;
            if (hidden && start) {
                const occ = countFlexibleOccurrences(start, until || start, hidden.value);
                if (occ.length > 0) {
                    const a = timeForHtmlInput(occ[0].time_in);
                    const b = timeForHtmlInput(occ[0].time_out);
                    if (a) ti.value = a;
                    if (to && b) to.value = b;
                    if (ti.value.trim()) return true;
                }
            }
        }

        if (item && hospitalHasCollectionSchedule(item) && item.collection_schedule) {
            const slot = firstSlotFromSchedule(item.collection_schedule);
            if (slot) {
                const a = timeForHtmlInput(slot.time_in);
                const b = timeForHtmlInput(slot.time_out);
                if (a) ti.value = a;
                if (to && b) to.value = b;
                if (ti.value.trim()) return true;
            }
        }

        return !!ti.value.trim();
    }

    function syncHospitalRoundTimesVisibility(item) {
        const hasSchedule = !!(item && hospitalHasCollectionSchedule(item));
        window.__hospitalScheduleLoaded = hasSchedule;
        if (txRoundTimesBlock) {
            txRoundTimesBlock.classList.toggle('hidden', hasSchedule);
        }
        if (hospitalTimesSourceHint) {
            hospitalTimesSourceHint.classList.add('hidden');
        }
        syncTimeInRequired();
    }

    function applyHospitalRoundTimes(item) {
        if (!item) return;
        const ti = document.getElementById('time_in');
        const to = document.getElementById('time_out');
        if (!ti) return;

        const hasSchedule = hospitalHasCollectionSchedule(item);
        syncHospitalRoundTimesVisibility(item);

        const docIso = document.getElementById('doc_date') ? document.getElementById('doc_date').value : '';
        let slot = docIso ? timesFromScheduleForDocDate(item.collection_schedule, docIso) : null;
        if (!slot) {
            const a = timeForHtmlInput(item.time_in);
            const b = timeForHtmlInput(item.time_out);
            if (a || b) slot = { time_in: a, time_out: b };
        }
        if (!slot) {
            if (!hasSchedule && hospitalTimesSourceHint) {
                hospitalTimesSourceHint.textContent = 'โรงพยาบาลนี้ยังไม่ระบุเวลา — กรุณากรอกเวลาเอง';
                hospitalTimesSourceHint.classList.remove('hidden');
            }
            return;
        }
        const a = timeForHtmlInput(slot.time_in);
        const b = timeForHtmlInput(slot.time_out);
        if (a) ti.value = a;
        if (to && b) to.value = b;
        if (!hasSchedule && hospitalTimesSourceHint) {
            hospitalTimesSourceHint.textContent = 'ใส่เวลารอบนี้จากข้อมูลโรงพยาบาลแล้ว (' + (a || '—') + ' – ' + (b || '—') + ') — แก้ไขได้';
            hospitalTimesSourceHint.classList.remove('hidden');
        }
    }

    function applyHospitalScheduleToRecurrence(item) {
        const hasSchedule = hospitalHasCollectionSchedule(item);
        syncHospitalRoundTimesVisibility(item);

        if (hospitalRecurrenceScheduleNote) {
            hospitalRecurrenceScheduleNote.classList.toggle('hidden', !hasSchedule);
        }
        if (hospitalRecurrenceScheduleNoteText && item && item.hospital_name) {
            hospitalRecurrenceScheduleNoteText.textContent = 'ดึงตารางเข้าเก็บจาก ' + item.hospital_name + ' แล้ว — ปรับได้ก่อนสร้างรายการซ้ำ';
        }

        if (!hasSchedule) {
            if (repeatFrequencySelect && repeatFrequencySelect.value === 'flexible' && repeatEnabled && !repeatEnabled.checked) {
                /* keep user choice */
            }
            syncRecurrenceFrequencyUi();
            return;
        }

        if (typeof window.txRecurrenceScheduleLoad === 'function' && item.collection_schedule) {
            window.txRecurrenceScheduleLoad(item.collection_schedule);
        }

        if (repeatEnabled) {
            repeatEnabled.checked = true;
        }
        if (recurrenceFields) {
            recurrenceFields.classList.remove('hidden');
        }
        if (repeatFrequencySelect) {
            repeatFrequencySelect.value = 'flexible';
        }
        syncRecurrenceFrequencyUi();
        countRecurrencePreview();
    }

    function applyHospitalTimesFromRecord(item) {
        if (!item) return;
        applyHospitalRoundTimes(item);
        applyHospitalScheduleToRecurrence(item);
    }

    if (btnApplyHospitalTimes) {
        btnApplyHospitalTimes.addEventListener('click', function () {
            const item = window.__lastPickedHospital;
            if (!item) return;
            applyHospitalRoundTimes(item);
            if (hospitalHasCollectionSchedule(item)) {
                applyHospitalScheduleToRecurrence(item);
            }
        });
    }

    function setHospitalWorkflowEnabled(enabled) {
        if (hospitalWorkflowBlock) {
            hospitalWorkflowBlock.classList.toggle('hidden', !enabled);
        }
        syncTimeInRequired();
    }

    function syncRepeatUntilCap(item) {
        if (!repeatUntilInput || !repeatContractCap) return;
        const end = item && item.contract_end_date ? String(item.contract_end_date) : '';
        if (end) {
            repeatContractCap.textContent = 'สูงสุดตามสัญญาโรงพยาบาล: ' + formatThaiDate(end);
            if (repeatUntilPicker) {
                const parts = end.split('-');
                if (parts.length === 3) {
                    const endDate = new Date(
                        parseInt(parts[0], 10),
                        parseInt(parts[1], 10) - 1,
                        parseInt(parts[2], 10)
                    );
                    repeatUntilPicker.set('maxDate', endDate);
                    const current = repeatUntilInput.value;
                    if (!current || current > end) {
                        repeatUntilPicker.setDate(endDate, true);
                    }
                }
            } else if (!repeatUntilInput.value || repeatUntilInput.value > end) {
                repeatUntilInput.value = end;
            }
        } else {
            if (repeatUntilPicker) {
                repeatUntilPicker.set('maxDate', null);
            } else {
                repeatUntilInput.removeAttribute('max');
            }
            repeatContractCap.textContent = 'โรงพยาบาลนี้ยังไม่ระบุวันสิ้นสุดสัญญา — กรุณาระบุวันสิ้นสุดทำซ้ำเอง';
        }
        syncRepeatUntilMinFromDocDate();
    }

    const recurrenceFlexiblePanel = document.getElementById('recurrence_flexible_panel');
    const recurrenceFlexibleTimesNote = document.getElementById('recurrence_flexible_times_note');

    function countFlexibleOccurrences(start, cap, scheduleJson) {
        let state;
        try {
            state = JSON.parse(scheduleJson || '{}');
        } catch (e) {
            return [];
        }
        const list = [];
        let cur = new Date(start + 'T12:00:00');
        const end = new Date(cap + 'T12:00:00');
        let guard = 0;
        while (cur <= end && guard < 366) {
            const dayKey = String(jsDayOfWeekIso(cur));
            const day = state.days && state.days[dayKey] ? state.days[dayKey] : null;
            if (day && day.enabled && Array.isArray(day.slots)) {
                day.slots.forEach(function (slot) {
                    if (slot.from) {
                        list.push({ doc_date: txDateToLocalIso(cur), time_in: slot.from, time_out: slot.to || '' });
                    }
                });
            }
            cur.setDate(cur.getDate() + 1);
            guard++;
        }
        return list;
    }

    function syncRecurrenceFrequencyUi() {
        const freq = repeatFrequencySelect ? repeatFrequencySelect.value : 'weekly';
        const repeatOn = repeatEnabled && repeatEnabled.checked;
        const isFlexible = freq === 'flexible';
        if (recurrenceFlexiblePanel) {
            recurrenceFlexiblePanel.classList.toggle('hidden', !repeatOn || !isFlexible);
        }
        if (recurrenceFlexibleTimesNote) {
            recurrenceFlexibleTimesNote.classList.toggle('hidden', !repeatOn || !isFlexible);
        }
        if (txRoundTimesBlock && !window.__hospitalScheduleLoaded) {
            txRoundTimesBlock.classList.toggle('opacity-60', repeatOn && isFlexible);
        }
        syncTimeInRequired();
    }

    function countRecurrencePreview() {
        syncRecurrenceFrequencyUi();
        if (!repeatPreview || !repeatEnabled || !repeatEnabled.checked) {
            if (repeatPreview) repeatPreview.classList.add('hidden');
            return;
        }
        const docHidden = document.getElementById('doc_date');
        const freq = repeatFrequencySelect ? repeatFrequencySelect.value : 'weekly';
        const until = repeatUntilInput ? repeatUntilInput.value : '';
        const start = docHidden ? docHidden.value : '';
        if (!start || !until || until < start) {
            repeatPreview.classList.add('hidden');
            return;
        }
        const item = window.__lastPickedHospital;
        const contractEnd = item && item.contract_end_date ? item.contract_end_date : null;
        let cap = until;
        if (contractEnd && contractEnd < cap) cap = contractEnd;

        let total = 0;
        let firstDate = '';
        let lastDate = '';
        let future = 0;
        const today = txLocalTodayIso();

        if (freq === 'flexible') {
            const hidden = document.getElementById('repeat_schedule_json');
            const occ = countFlexibleOccurrences(start, cap, hidden ? hidden.value : '');
            total = occ.length;
            if (total > 0) {
                firstDate = occ[0].doc_date;
                lastDate = occ[occ.length - 1].doc_date;
                future = occ.filter(o => o.doc_date > today).length;
            }
        } else {
            const dates = [];
            let cur = new Date(start + 'T12:00:00');
            const end = new Date(cap + 'T12:00:00');
            let guard = 0;
            while (cur <= end && guard < 366) {
                dates.push(txDateToLocalIso(cur));
                guard++;
                if (freq === 'daily') cur.setDate(cur.getDate() + 1);
                else if (freq === 'weekly') cur.setDate(cur.getDate() + 7);
                else if (freq === 'biweekly') cur.setDate(cur.getDate() + 14);
                else if (freq === 'monthly') cur.setMonth(cur.getMonth() + 1);
                else cur.setDate(cur.getDate() + 7);
            }
            total = dates.length;
            if (total > 0) {
                firstDate = dates[0];
                lastDate = dates[dates.length - 1];
                future = dates.filter(d => d > today).length;
            }
        }

        if (total <= 0) {
            repeatPreview.textContent = 'ยังไม่มีรายการในช่วงวันที่ — ตรวจสอบตารางวัน–เวลาหรือช่วงวันที่';
            repeatPreview.classList.remove('hidden');
            return;
        }
        if (total === 1) {
            repeatPreview.textContent = 'จะสร้าง 1 รายการ (' + formatThaiDate(firstDate) + ')';
            repeatPreview.classList.remove('hidden');
            return;
        }
        repeatPreview.textContent = 'จะสร้าง ' + total + ' รายการ (' + formatThaiDate(firstDate) + ' ถึง ' + formatThaiDate(lastDate) +
            (future ? ' · ' + future + ' รายการรอถึงวันเก็บขน' : '') + ')';
        repeatPreview.classList.remove('hidden');
    }
    window.countRecurrencePreview = countRecurrencePreview;

    function escHtml(s) {
        return String(s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/"/g, '&quot;');
    }

    function renderHospitalContractScheduleContent(display) {
        const d = display || {};
        const rows = Array.isArray(d.rows) ? d.rows : [];
        if (rows.length === 0 && d.legacyNote) {
            return '<div class="rounded-lg border border-emerald-100 bg-white/90 px-3 py-2.5 text-sm leading-relaxed text-gray-800 whitespace-pre-wrap">' +
                escHtml(d.legacyNote) + '</div>';
        }
        if (rows.length === 0) return '';

        let html = '';
        const uniform = d.uniformSlots;
        const isAllWeek = rows.length === 7;

        if (uniform && uniform.length && rows.length >= 2) {
            html += '<div class="mb-3 flex flex-wrap items-center gap-2 rounded-lg border border-emerald-200/90 bg-emerald-50/70 px-3 py-2.5">' +
                '<span class="inline-flex items-center rounded-md bg-emerald-700 px-2.5 py-1 text-xs font-semibold text-white">' +
                escHtml(isAllWeek ? 'ทุกวัน' : 'ช่วงเวลาเดียวกัน') + '</span>';
            uniform.forEach(function (slot) {
                html += '<span class="inline-flex items-center rounded-md border border-emerald-200 bg-white px-3 py-1.5 font-mono text-sm font-semibold text-emerald-900 shadow-sm">' +
                    '<i class="fas fa-truck-clock mr-1.5 text-emerald-600 text-xs"></i>' + escHtml(slot) + '</span>';
            });
            if (!isAllWeek) {
                html += '<span class="w-full text-xs text-emerald-800/80 sm:w-auto">' + rows.length + ' วัน</span>';
            }
            html += '</div>';
        }

        const showGrid = !(uniform && rows.length >= 2);
        if (showGrid) {
            html += '<ul class="grid grid-cols-1 gap-2 sm:grid-cols-2" role="list">';
            rows.forEach(function (row) {
                html += '<li class="flex items-center gap-2.5 rounded-lg border border-emerald-100/90 bg-white px-3 py-2 shadow-sm">' +
                    '<span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100 text-xs font-bold text-emerald-800" title="' + escHtml(row.label) + '">' +
                    escHtml(row.short) + '</span>' +
                    '<div class="min-w-0 flex-1">' +
                    '<p class="text-sm font-medium text-gray-800">' + escHtml(row.label) + '</p>' +
                    '<div class="mt-0.5 flex flex-wrap gap-1">';
                (row.slots || []).forEach(function (slot) {
                    html += '<span class="inline-flex items-center rounded-md bg-emerald-50 px-2 py-0.5 font-mono text-sm font-medium text-emerald-900 ring-1 ring-emerald-100">' +
                        escHtml(slot) + '</span>';
                });
                html += '</div></div></li>';
            });
            html += '</ul>';
        } else {
            html += '<details class="group">' +
                '<summary class="cursor-pointer text-xs font-medium text-emerald-800 hover:text-emerald-950">' +
                '<i class="fas fa-chevron-down mr-1 transition-transform group-open:rotate-180"></i>ดูรายวัน</summary>' +
                '<ul class="mt-2 grid grid-cols-1 gap-1.5 sm:grid-cols-2" role="list">';
            rows.forEach(function (row) {
                html += '<li class="flex items-center gap-2 rounded-md border border-gray-200/80 bg-gray-50/80 px-2.5 py-1.5">' +
                    '<span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded bg-gray-200/80 text-[10px] font-bold text-gray-700">' +
                    escHtml(row.short) + '</span>' +
                    '<span class="min-w-0 flex-1 text-xs text-gray-800">' +
                    '<span class="font-medium">' + escHtml(row.label) + '</span> ' +
                    '<span class="font-mono text-emerald-900">' + escHtml((row.slots || []).join(', ')) + '</span></span></li>';
            });
            html += '</ul></details>';
        }

        if (d.remark) {
            html += '<div class="mt-2 flex gap-2 rounded-lg border border-amber-100 bg-amber-50/80 px-3 py-2 text-xs text-amber-950">' +
                '<i class="fas fa-sticky-note mt-0.5 shrink-0 text-amber-600"></i>' +
                '<p class="min-w-0 leading-relaxed"><span class="font-medium">หมายเหตุ:</span> ' + escHtml(d.remark) + '</p></div>';
        }

        return html;
    }

    function hospitalStrictDefinedAtHospital(item) {
        if (!item || !item.collection_schedule_strict) {
            return false;
        }

        return hospitalHasCollectionSchedule(item) || !!(item.time_in || item.time_out);
    }

    function setHospitalContractStrictUi(item) {
        const showBadge = hospitalStrictDefinedAtHospital(item);
        const showChoice = !showBadge;

        if (contractStrictBadge) {
            contractStrictBadge.classList.toggle('hidden', !showBadge);
        }
        if (contractStrictChoice) {
            contractStrictChoice.classList.toggle('hidden', !showChoice);
        }
        if (contractStrictCheckbox) {
            contractStrictCheckbox.disabled = !showChoice;
            if (!showChoice) {
                contractStrictCheckbox.checked = false;
            }
        }
        if (contractStrictHidden) {
            contractStrictHidden.disabled = !showChoice;
        }
        syncTimeInRequired();
    }

    function updateHospitalContractPanel(item) {
        if (!item || !item.id) {
            setHospitalWorkflowEnabled(false);
            if (contractPanel) contractPanel.classList.add('hidden');
            if (hospitalTimesSourceHint) hospitalTimesSourceHint.classList.add('hidden');
            if (hospitalRecurrenceScheduleNote) hospitalRecurrenceScheduleNote.classList.add('hidden');
            window.__hospitalScheduleLoaded = false;
            if (txRoundTimesBlock) txRoundTimesBlock.classList.remove('hidden');
            if (hospitalTimesSourceHint) hospitalTimesSourceHint.classList.add('hidden');
            setHospitalContractStrictUi(null);
            if (contractStrictChoice) contractStrictChoice.classList.add('hidden');
            if (contractStrictBadge) contractStrictBadge.classList.add('hidden');
            return;
        }

        setHospitalWorkflowEnabled(true);
        syncRepeatUntilCap(item);

        const display = item.schedule_display || {};
        const tin = item.time_in;
        const tout = item.time_out;
        const cStart = item.contract_start_date;
        const cEnd = item.contract_end_date;
        const hasScheduleRows = Array.isArray(display.rows) && display.rows.length > 0;
        const hasLegacyTimes = !!(tin || tout);
        const hasContent = !!display.hasContent || hasLegacyTimes;

        if (contractNameLine) contractNameLine.textContent = item.hospital_name || '—';

        if (contractPanel) {
            contractPanel.classList.remove('hidden');

            setHospitalContractStrictUi(item);

            if (contractPeriodLine) {
                if (cStart || cEnd) {
                    contractPeriodLine.innerHTML = '<i class="fas fa-file-contract text-emerald-600/80"></i>' +
                        '<span>สัญญา</span> <span class="font-medium text-gray-800">' +
                        (cStart ? formatThaiDate(cStart) : '—') + ' – ' + (cEnd ? formatThaiDate(cEnd) : '—') + '</span>';
                } else {
                    contractPeriodLine.innerHTML = '<i class="fas fa-file-contract text-gray-400"></i>' +
                        '<span class="text-gray-500">ยังไม่ระบุวันเริ่ม–สิ้นสุดสัญญา</span>';
                }
            }

            if (contractLegacyTimes && contractLegacyTimesText) {
                if (hasScheduleRows) {
                    contractLegacyTimes.classList.add('hidden');
                } else if (hasLegacyTimes) {
                    contractLegacyTimes.classList.remove('hidden');
                    const a = tin ? normalizeTimeForInput(tin).slice(0, 5) : '—';
                    const b = tout ? normalizeTimeForInput(tout).slice(0, 5) : '—';
                    contractLegacyTimesText.textContent = 'เข้า ' + a + ' · ออก ' + b;
                } else {
                    contractLegacyTimes.classList.add('hidden');
                }
            }

            if (contractScheduleArea && contractScheduleContent) {
                const scheduleHtml = renderHospitalContractScheduleContent(display);
                if (hasScheduleRows || (display.legacyNote && !hasScheduleRows)) {
                    contractScheduleArea.classList.remove('hidden');
                    contractScheduleContent.innerHTML = scheduleHtml;
                } else {
                    contractScheduleArea.classList.add('hidden');
                    contractScheduleContent.innerHTML = '';
                }
            }

            if (contractEmptySchedule) {
                contractEmptySchedule.classList.toggle('hidden', hasContent);
            }
        }

        applyHospitalTimesFromRecord(item);
        applyHospitalCollectionDefaults(item);
        countRecurrencePreview();
    }

    window.__lastPickedHospital = null;

    if (repeatEnabled && recurrenceFields) {
        repeatEnabled.addEventListener('change', function() {
            recurrenceFields.classList.toggle('hidden', !this.checked);
            syncRecurrenceFrequencyUi();
            countRecurrencePreview();
        });
    }
    if (repeatUntilInput) {
        repeatUntilInput.addEventListener('change', countRecurrencePreview);
    }
    if (repeatFrequencySelect) {
        repeatFrequencySelect.addEventListener('change', function() {
            syncRecurrenceFrequencyUi();
            countRecurrencePreview();
        });
    }
    syncRecurrenceFrequencyUi();
    if (contractStrictCheckbox) {
        contractStrictCheckbox.addEventListener('change', syncTimeInRequired);
    }
    syncTimeInRequired();

    function txFormEscapeHtml(text) {
        return String(text == null ? '' : text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function showTxFormValidationSwal(issues) {
        if (!issues || issues.length === 0) {
            return;
        }
        if (typeof Swal === 'undefined') {
            window.alert(issues.map(function (issue) {
                return issue.label + ': ' + issue.message;
            }).join('\n'));
            return;
        }
        let html = '<ul class="mt-1 list-none space-y-2 pl-0 text-left text-sm">';
        issues.forEach(function (issue) {
            html += '<li class="flex gap-2 rounded-md border border-amber-100 bg-amber-50/90 px-3 py-2.5">' +
                '<i class="fas fa-exclamation-circle mt-0.5 shrink-0 text-amber-600"></i>' +
                '<span class="min-w-0"><strong class="text-gray-900">' + txFormEscapeHtml(issue.label) + '</strong>' +
                '<br><span class="text-gray-600">' + txFormEscapeHtml(issue.message) + '</span></span></li>';
        });
        html += '</ul>';
        html += '<p class="mt-3 text-left text-xs text-gray-500">ระบบจะเลื่อนไปยังช่องแรกที่ต้องแก้ไขให้อัตโนมัติ</p>';
        Swal.fire({
            icon: 'warning',
            title: issues.length === 1 ? 'กรุณาแก้ไขข้อมูล' : 'ข้อมูลยังไม่ครบ (' + issues.length + ' จุด)',
            html: html,
            confirmButtonText: 'ตกลง',
            focusConfirm: true,
        });
    }

    function txRevealFieldContext(focusFieldId) {
        if (focusFieldId === 'time_in' || focusFieldId === 'time_out') {
            setHospitalWorkflowEnabled(true);
            if (txRoundTimesBlock) {
                txRoundTimesBlock.classList.remove('hidden');
            }
            syncTimeInRequired();
        }
        if (focusFieldId === 'hospital_search' || focusFieldId === 'factory_search' ||
            focusFieldId === 'repeat_until_display' || focusFieldId === 'recurrence_flexible_panel') {
            setHospitalWorkflowEnabled(true);
        }
        if (focusFieldId === 'repeat_until_display' || focusFieldId === 'recurrence_flexible_panel') {
            if (repeatEnabled) {
                repeatEnabled.checked = true;
            }
            if (recurrenceFields) {
                recurrenceFields.classList.remove('hidden');
            }
            syncRecurrenceFrequencyUi();
        }
        if (focusFieldId === 'qty') {
            if (qtyFieldWrap) {
                qtyFieldWrap.classList.remove('hidden');
            }
        }
    }

    function txFocusValidationField(focusFieldId) {
        if (!focusFieldId) {
            return;
        }
        txRevealFieldContext(focusFieldId);
        const el = document.getElementById(focusFieldId);
        if (!el) {
            return;
        }
        el.classList.add('border-red-500');
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (typeof el.focus === 'function') {
            el.focus({ preventScroll: true });
        }
    }

    function validateTxFormBeforeSubmit() {
        const issues = [];
        let focusFieldId = null;

        function addIssue(label, message, fieldId) {
            issues.push({ label: label, message: message });
            if (!focusFieldId && fieldId) {
                focusFieldId = fieldId;
            }
            const el = document.getElementById(fieldId);
            if (el) {
                el.classList.add('border-red-500');
            }
        }

        if (typeof window.txRecurrenceScheduleSync === 'function') {
            window.txRecurrenceScheduleSync();
        }
        syncTimeInRequired();
        ensureTimeInForSubmit();

        const docDateEl = document.getElementById('doc_date');
        const docDateVal = docDateEl ? String(docDateEl.value || '').trim() : '';
        if (!docDateVal) {
            addIssue('วันที่เข้าเก็บขน', 'กรุณาเลือกวันที่เข้าเก็บขน', 'doc_date_display');
        } else if (docDateVal < txLocalTodayIso()) {
            addIssue('วันที่เข้าเก็บขน', 'ไม่สามารถเลือกวันที่ก่อนวันนี้ได้ — สั่งงานได้ตั้งแต่วันนี้เป็นต้นไป', 'doc_date_display');
        }

        const wasteTypeEl = document.getElementById('waste_type_id');
        if (!wasteTypeEl || !String(wasteTypeEl.value || '').trim()) {
            addIssue('ประเภทขยะ', 'กรุณาเลือกประเภทขยะ', 'waste_type_id');
        }

        if (!routeHidden || !String(routeHidden.value || '').trim()) {
            addIssue('สายงาน', 'กรุณาเลือกสายงานก่อน — จึงจะเลือกโรงพยาบาลและบุคลากรในสายได้', 'route_search');
        }

        const hospitalIdEl = document.getElementById('hospital_id');
        if (!hospitalIdEl || !String(hospitalIdEl.value || '').trim()) {
            addIssue('โรงพยาบาล', 'กรุณาเลือกโรงพยาบาลในสายงานที่เลือก', 'hospital_search');
        }

        if (!isViaTransferMode() && (!factoryHidden || !String(factoryHidden.value || '').trim())) {
            addIssue('โรงกำจัดมูลฝอย', 'กรุณาเลือกโรงกำจัดที่อนุญาตสำหรับโรงพยาบาลและสายงานนี้', 'factory_search');
        }

        const ti = document.getElementById('time_in');
        const to = document.getElementById('time_out');
        const timeInRequired = isCollectionScheduleStrictActive()
            && hospitalWorkflowBlock
            && !hospitalWorkflowBlock.classList.contains('hidden');
        const timeInVal = ti ? String(ti.value || '').trim() : '';

        if (timeInRequired && !timeInVal) {
            addIssue(
                'เวลาเข้าเก็บขน',
                'รายการนี้ต้องเข้าตามเวลาที่กำหนด — กรุณาระบุเวลาเข้าเก็บขน (เช่น 0900 → 09:00)',
                'time_in'
            );
        } else if (timeInVal && typeof window.tesNormalizeTimeInput === 'function') {
            const normalizedIn = window.tesNormalizeTimeInput(timeInVal);
            if (normalizedIn === null) {
                addIssue('เวลาเข้าเก็บขน', 'รูปแบบเวลาไม่ถูกต้อง — ใช้ HH:MM เช่น 09:00 หรือ 17:30', 'time_in');
            } else if (ti) {
                ti.value = normalizedIn;
            }
        }

        if (to && String(to.value || '').trim() && typeof window.tesNormalizeTimeInput === 'function') {
            const normalizedOut = window.tesNormalizeTimeInput(String(to.value).trim());
            if (normalizedOut === null) {
                addIssue('เวลาออก', 'รูปแบบเวลาไม่ถูกต้อง — ใช้ HH:MM เช่น 17:00 หรือ 18:30', 'time_out');
            } else {
                to.value = normalizedOut;
            }
        }

        if (repeatEnabled && repeatEnabled.checked) {
            const untilVal = repeatUntilInput ? String(repeatUntilInput.value || '').trim() : '';
            if (!untilVal) {
                addIssue('ทำซ้ำถึงวันที่', 'เปิดใช้รายการซ้ำแล้ว — กรุณาระบุวันสิ้นสุดที่ต้องการสร้างรายการ', 'repeat_until_display');
            }
            const freq = repeatFrequencySelect ? repeatFrequencySelect.value : '';
            if (freq === 'flexible') {
                const hidden = document.getElementById('repeat_schedule_json');
                let scheduleData = null;
                try {
                    scheduleData = JSON.parse(hidden && hidden.value ? hidden.value : '{}');
                } catch (err) {
                    scheduleData = null;
                }
                const hasSlots = typeof window.txRecurrenceScheduleHasSlots === 'function'
                    ? window.txRecurrenceScheduleHasSlots(scheduleData)
                    : false;
                if (!hasSlots) {
                    addIssue(
                        'ตารางวัน–เวลาเข้าเก็บ',
                        'เลือกความถี่ «แบบยืดหยุ่น» — กรุณาเลือกอย่างน้อยหนึ่งวันและระบุช่วงเวลาเข้าเก็บขน',
                        'recurrence_flexible_panel'
                    );
                }
            }
        }

        if (!driverHidden || !String(driverHidden.value || '').trim()) {
            addIssue('คนขับรถ', 'กรุณาเลือกคนขับรถในสายงาน', 'driver_search');
        }

        if (!tankcarSelect || !String(tankcarSelect.value || '').trim()) {
            addIssue('สถานะการขนย้ายถัง', 'กรุณาเลือกสถานะการเก็บขน (ขยะโยน / ต้องนำขึ้นรถ / บางถัง)', 'tankcar');
        }

        return {
            ok: issues.length === 0,
            issues: issues,
            focusFieldId: focusFieldId,
        };
    }

    function getTxBatchCreateCount() {
        if (!repeatEnabled || !repeatEnabled.checked || !repeatPreview) {
            return 1;
        }
        const text = String(repeatPreview.textContent || '').trim();
        const match = text.match(/จะสร้าง\s+(\d+)\s+รายการ/);
        if (match) {
            return Math.max(1, parseInt(match[1], 10) || 1);
        }
        return 1;
    }

    function getTxSubmitProgressMessage(form) {
        const isEdit = form && form.id === 'tx-edit-form';
        const batchCount = getTxBatchCreateCount();

        if (!isEdit && repeatEnabled && repeatEnabled.checked && batchCount > 1) {
            return {
                title: 'กำลังสร้าง ' + batchCount + ' รายการ',
                detail: 'ระบบกำลังบันทึกรายการเก็บขนตามช่วงวันที่ — อาจใช้เวลาสักครู่ กรุณาอย่าปิดหน้าจอหรือกดรีเฟรช',
            };
        }

        if (isEdit && form.dataset.txSeriesConfirmed === '1') {
            const scope = document.getElementById('edit_scope');
            const previewBox = document.getElementById('tx-series-preview');
            if (scope && scope.value === 'this_and_following' && previewBox) {
                const previewText = String(previewBox.textContent || '').trim();
                if (previewText !== '') {
                    return {
                        title: 'กำลังบันทึกการแก้ไข',
                        detail: previewText + ' — กรุณารอสักครู่',
                    };
                }
            }
        }

        return {
            title: isEdit ? 'กำลังบันทึกการแก้ไข' : 'กำลังบันทึกรายการ',
            detail: 'กรุณารอสักครู่ — อย่าปิดหน้าจอหรือกดรีเฟรช',
        };
    }

    function showTxFormSubmittingOverlay(form) {
        if (!form || form.dataset.txSubmitOverlayShown === '1') {
            return;
        }

        const msg = getTxSubmitProgressMessage(form);
        let overlay = document.getElementById('tx-form-submit-overlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'tx-form-submit-overlay';
            overlay.className = 'fixed inset-0 z-[200] flex items-center justify-center bg-slate-900/45 px-4 backdrop-blur-[2px]';
            overlay.setAttribute('role', 'alertdialog');
            overlay.setAttribute('aria-modal', 'true');
            overlay.setAttribute('aria-live', 'assertive');
            overlay.innerHTML =
                '<div class="w-full max-w-md rounded-2xl border border-white/20 bg-white p-6 text-center shadow-2xl">' +
                    '<div class="mx-auto mb-4 flex h-12 w-12 items-center justify-center rounded-full bg-primary-50 text-primary-600" aria-hidden="true">' +
                        '<i class="fas fa-spinner fa-spin text-xl"></i>' +
                    '</div>' +
                    '<p id="tx-form-submit-overlay-title" class="text-lg font-semibold text-gray-900"></p>' +
                    '<p id="tx-form-submit-overlay-detail" class="mt-2 text-sm leading-relaxed text-gray-600"></p>' +
                '</div>';
            document.body.appendChild(overlay);
        }

        const titleEl = document.getElementById('tx-form-submit-overlay-title');
        const detailEl = document.getElementById('tx-form-submit-overlay-detail');
        if (titleEl) titleEl.textContent = msg.title;
        if (detailEl) detailEl.textContent = msg.detail;

        overlay.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        form.setAttribute('aria-busy', 'true');
        form.dataset.txSubmitOverlayShown = '1';

        const submitButtons = [];
        form.querySelectorAll('button[type="submit"]').forEach(btn => submitButtons.push(btn));
        if (form.id) {
            document.querySelectorAll('button[type="submit"][form="' + form.id + '"]').forEach(btn => {
                if (!submitButtons.includes(btn)) submitButtons.push(btn);
            });
        }

        submitButtons.forEach(function (btn) {
            if (!btn.dataset.txSubmitOriginalHtml) {
                btn.dataset.txSubmitOriginalHtml = btn.innerHTML;
            }
            btn.disabled = true;
            btn.setAttribute('aria-disabled', 'true');
            btn.classList.add('opacity-70', 'cursor-not-allowed');
            btn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2" aria-hidden="true"></i>' + msg.title;
        });

        document.querySelectorAll('[data-tx-form-cancel]').forEach(function (el) {
            el.setAttribute('aria-disabled', 'true');
            el.classList.add('pointer-events-none', 'opacity-60');
            if (el.tagName === 'BUTTON') {
                el.disabled = true;
            }
        });
    }

    const txForm = document.querySelector('form[action*="transactions"]');
    if (txForm) {
        txForm.addEventListener('submit', function(e) {
            e.preventDefault();
            if (txForm.dataset.txSubmitting === '1') {
                return;
            }

            txForm.querySelectorAll('input, select, textarea').forEach(function(field) {
                field.classList.remove('border-red-500');
            });

            syncTimeInRequired();
            const result = validateTxFormBeforeSubmit();
            if (!result.ok) {
                delete txForm.dataset.txSeriesConfirmed;
                showTxFormValidationSwal(result.issues);
                txFocusValidationField(result.focusFieldId);
                return;
            }

            syncTimeInRequired();

            // แก้ไขรายการในชุดสร้างล่วงหน้า — ให้ edit-series-script เปิด modal เลือก scope ก่อน (bubble phase)
            const seriesEditModal = document.getElementById('tx-series-edit-modal');
            if (seriesEditModal && txForm.dataset.txSeriesConfirmed !== '1') {
                return;
            }

            txForm.dataset.txSubmitting = '1';
            showTxFormSubmittingOverlay(txForm);
            HTMLFormElement.prototype.submit.call(txForm);
        }, true);
    }
    if (docDateHidden) docDateHidden.addEventListener('change', countRecurrencePreview);

    function syncRouteUi() {
        if (!routeHidden || !regionDisp) return;
        const { routeId, regionName } = getSelectedRouteContext();
        const hasRoute = routeId > 0;
        const hasHospital = getSelectedHospitalId() > 0;
        regionDisp.textContent = hasRoute ? (regionName || '—') : '—';
        if (hospitalSearch && !TX_HOSPITAL_LOCKED) {
            hospitalSearch.disabled = !hasRoute;
        }
        const viaTransferMode = isViaTransferMode();
        if (factorySearch) factorySearch.disabled = !(hasHospital || viaTransferMode);
        if (transferFactorySearch) {
            transferFactorySearch.disabled = !hasHospital || !viaTransferMode;
        }
        if (hospitalHint) hospitalHint.classList.toggle('hidden', hasRoute || TX_HOSPITAL_LOCKED);
        if (factoryHint) factoryHint.classList.toggle('hidden', hasHospital || viaTransferMode);
        syncDeferredDestination();
        if (transferFactoryHint) transferFactoryHint.classList.toggle('hidden', hasHospital);
        if (personnelHint) personnelHint.classList.toggle('hidden', hasRoute);
        if (driverSearch) driverSearch.disabled = !hasRoute;
        if (carSearch) carSearch.disabled = !hasRoute;
        for (let i = 1; i <= TX_WORKER_SLOT_COUNT; i++) {
            const ws = document.getElementById('worker_search' + i);
            if (ws) ws.disabled = !hasRoute;
        }
        syncDailyCrewFieldLocks();
        if (!hasRoute && !TX_HOSPITAL_LOCKED) {
            if (hospitalSearch) hospitalSearch.value = '';
            const hid = document.getElementById('hospital_id');
            if (hid) hid.value = '';
            window.__lastPickedHospital = null;
            setHospitalWorkflowEnabled(false);
            if (contractPanel) contractPanel.classList.add('hidden');
            if (factorySearch) factorySearch.value = '';
            if (factoryHidden) factoryHidden.value = '';
            if (transferFactorySearch) transferFactorySearch.value = '';
            if (transferFactoryHidden) transferFactoryHidden.value = '';
            if (driverSearch) driverSearch.value = '';
            if (driverHidden) driverHidden.value = '';
            if (carSearch) carSearch.value = '';
            if (carHidden) carHidden.value = '';
            for (let i = 1; i <= TX_WORKER_SLOT_COUNT; i++) {
                const wh = document.getElementById('worker_id' + i);
                const ws = document.getElementById('worker_search' + i);
                if (wh) wh.value = '';
                if (ws) ws.value = '';
            }
        }
    }

    function applyRouteChangeSideEffects() {
        syncRouteUi();
        const { routeId, regionId } = getSelectedRouteContext();

        if (routeId > 0) {
            refreshPersonnelDirectoryForRoute(routeId);
        } else {
            personnelDirectoryRouteId = null;
        }

        if (!TX_HOSPITAL_LOCKED) {
            const hid = document.getElementById('hospital_id');
            if (hid && hid.value) {
                const h = allHospitals.find(x => String(x.id) === String(hid.value));
                if (!h || !hospitalMatchesRoute(h)) {
                    hid.value = '';
                    if (hospitalSearch) hospitalSearch.value = '';
                    window.__lastPickedHospital = null;
                    updateHospitalContractPanel(null);
                    setHospitalWorkflowEnabled(false);
                }
            }
        }

        clearFactoryIfInvalid();
        clearTransferFactoryIfInvalid();

        if (driverHidden && driverHidden.value) {
            const d = allDrivers.find(x => String(x.id) === String(driverHidden.value));
            if (!d || !personnelMatchesRoute(d)) {
                driverHidden.value = '';
                if (driverSearch) driverSearch.value = '';
            }
        }
        for (let i = 1; i <= TX_WORKER_SLOT_COUNT; i++) {
            const wh = document.getElementById('worker_id' + i);
            const ws = document.getElementById('worker_search' + i);
            if (!wh || !wh.value) continue;
            const w = allUsers.find(x => String(x.id) === String(wh.value));
            if (!w || !personnelMatchesRoute(w)) {
                wh.value = '';
                if (ws) ws.value = '';
            }
        }

        if (carHidden && carHidden.value) {
            const c = allCars.find(x => String(x.id) === String(carHidden.value));
            if (!c || !carMatchesRoute(c)) {
                carHidden.value = '';
                if (carSearch) carSearch.value = '';
            }
        }
    }

    syncRouteUi();

    // กรองข้อมูลคนขับรถและพนักงาน (รองรับหลายแผนก + คนขับที่ทำหน้าที่เก็บขนด้วย)
    const DEPT_COLLECTION_WORKER = '101';
    const DEPT_DRIVER = '501';

    function normalizeDeptId(id) {
        const s = String(id ?? '').trim();
        if (s === '') return '';
        return s.endsWith('.0') ? s.slice(0, -2) : s;
    }

    function userDepartmentIdSet(user) {
        const ids = new Set();
        if (user.user_level != null && String(user.user_level).trim() !== '') {
            ids.add(normalizeDeptId(user.user_level));
        }
        (user.department_ids || []).forEach(depId => {
            const n = normalizeDeptId(depId);
            if (n) ids.add(n);
        });
        return ids;
    }

    function userHasDepartment(user, depId) {
        return userDepartmentIdSet(user).has(normalizeDeptId(depId));
    }

    let allDrivers = [];
    let baseCollectionWorkers = [];
    let personnelDirectoryFetchToken = 0;
    let personnelDirectoryRouteId = null;

    function rebuildPersonnelPools() {
        allDrivers = allUsers.filter(user => userHasDepartment(user, DEPT_DRIVER));
        baseCollectionWorkers = allUsers.filter(user => userHasDepartment(user, DEPT_COLLECTION_WORKER));
    }

    function upsertPersonnelDirectory(freshUsers) {
        if (!Array.isArray(freshUsers) || freshUsers.length === 0) {
            rebuildPersonnelPools();
            return;
        }
        const byId = new Map(allUsers.map(user => [String(user.id), user]));
        freshUsers.forEach(user => {
            if (user && user.id != null) {
                byId.set(String(user.id), user);
            }
        });
        allUsers = Array.from(byId.values());
        rebuildPersonnelPools();
    }

    async function refreshPersonnelDirectoryForRoute(routeId) {
        const id = parseInt(routeId, 10) || 0;
        if (id < 1) {
            return;
        }
        if (personnelDirectoryRouteId === id) {
            return;
        }

        const token = ++personnelDirectoryFetchToken;
        const params = new URLSearchParams({ route_parent_zone_id: String(id) });
        try {
            const response = await fetch(TX_PERSONNEL_DIRECTORY_URL + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok || token !== personnelDirectoryFetchToken) {
                return;
            }
            const data = await response.json();
            if (token !== personnelDirectoryFetchToken) {
                return;
            }
            upsertPersonnelDirectory(data.users || []);
            personnelDirectoryRouteId = id;
            if (driverHidden && driverHidden.value) {
                const d = allDrivers.find(x => String(x.id) === String(driverHidden.value));
                if (!d || !personnelMatchesRoute(d)) {
                    driverHidden.value = '';
                    if (driverSearch) driverSearch.value = '';
                }
            }
            for (let i = 1; i <= TX_WORKER_SLOT_COUNT; i++) {
                const wh = document.getElementById('worker_id' + i);
                const ws = document.getElementById('worker_search' + i);
                if (!wh || !wh.value) continue;
                const w = allUsers.find(x => String(x.id) === String(wh.value));
                if (!w || !personnelMatchesRoute(w)) {
                    wh.value = '';
                    if (ws) ws.value = '';
                }
            }
            if (driverSearch) {
                const driverDd = document.getElementById('driver_dropdown');
                if (driverDd && !driverDd.classList.contains('hidden')) {
                    driverSearch.dispatchEvent(new Event('input'));
                }
            }
            refreshWorkerDropdowns();
        } catch (err) {
            console.warn('personnel-directory lookup failed', err);
        }
    }

    rebuildPersonnelPools();

    function selectedTripNo() {
        const raw = tripNoSelect && tripNoSelect.value ? parseInt(tripNoSelect.value, 10) : 1;
        return (raw >= 1 && raw <= 5) ? raw : 1;
    }

    function formatWorkerTeam(labels) {
        const names = Object.keys(labels || {})
            .sort((a, b) => parseInt(a, 10) - parseInt(b, 10))
            .map(seq => labels[seq])
            .filter(Boolean);
        return names.length ? names.join(', ') : 'ไม่ระบุทีม';
    }

    function updateOtherTripsHint(trips) {
        if (!otherTripsHint || !otherTripsHintText) {
            return;
        }
        const list = Array.isArray(trips) ? trips : [];
        if (!list.length) {
            otherTripsHint.classList.add('hidden');
            otherTripsHintText.textContent = '';
            return;
        }
        const parts = list.map(function (trip) {
            const tripNo = trip.trip_no || '?';
            const car = trip.car_no ? ' (รถ ' + trip.car_no + ')' : '';
            return 'เที่ยว ' + tripNo + car;
        });
        otherTripsHintText.textContent = 'วันนี้มี' + parts.join(', ') + ' แล้ว';
        otherTripsHint.classList.remove('hidden');
    }

    function updateDailyCrewHintText() {
        if (!dailyCrewHintText) {
            return;
        }
        if (!dailyCrewState.locked) {
            return;
        }
        const trip = dailyCrewState.tripNo || selectedTripNo();
        const car = dailyCrewState.carNo || '—';
        const team = formatWorkerTeam(dailyCrewState.workerLabels);
        dailyCrewHintText.textContent = 'เที่ยวที่ ' + trip + ' ใช้ ' + car + ' และทีม ' + team;
    }

    function resetDailyCrewState() {
        dailyCrewState = {
            locked: false,
            tripNo: selectedTripNo(),
            workers: {},
            workerLabels: {},
            carId: null,
            carNo: null,
            blockedCarIds: [],
            sourceTransactionId: null,
            otherTrips: [],
        };
    }

    function applyDailyCrewUI() {
        updateDailyCrewHintText();
        if (dailyCrewHint) {
            dailyCrewHint.classList.toggle('hidden', !dailyCrewState.locked);
        }
        updateOtherTripsHint(dailyCrewState.otherTrips);

        if (!dailyCrewState.locked) {
            syncRouteUi();
            return;
        }

        for (let i = 1; i <= TX_WORKER_SLOT_COUNT; i++) {
            const wh = document.getElementById('worker_id' + i);
            const ws = document.getElementById('worker_search' + i);
            if (!wh || !ws) continue;
            const workerId = dailyCrewState.workers[i];
            if (workerId) {
                const user = allUsers.find(u => String(u.id) === String(workerId));
                wh.value = workerId;
                ws.value = user ? user.full_name : (dailyCrewState.workerLabels[i] || '');
            } else {
                wh.value = '';
                ws.value = '';
            }
            ws.disabled = true;
        }

        if (dailyCrewState.carId && carHidden && carSearch) {
            carHidden.value = dailyCrewState.carId;
            carSearch.value = dailyCrewState.carNo || '';
            const carItem = allCars.find(c => String(c.id) === String(dailyCrewState.carId));
            if (carItem && !dailyCrewState.carNo) {
                carSearch.value = carItem.car_no || '';
            }
            carSearch.disabled = true;
        } else {
            syncRouteUi();
        }
    }

    function releaseDailyCrewUI() {
        resetDailyCrewState();
        if (dailyCrewHint) dailyCrewHint.classList.add('hidden');
        updateOtherTripsHint([]);
        syncRouteUi();
    }

    function carIsBlockedForDailyCrew(carItem) {
        if (!carItem) return false;
        const id = parseInt(carItem.id, 10);
        if (dailyCrewState.blockedCarIds.includes(id)) return true;
        if (dailyCrewState.locked && dailyCrewState.carId && id !== parseInt(dailyCrewState.carId, 10)) {
            return true;
        }
        return false;
    }

    async function fetchDailyCrew() {
        const driverId = driverHidden && driverHidden.value ? parseInt(driverHidden.value, 10) : 0;
        const docDate = docDateHidden && docDateHidden.value ? docDateHidden.value : '';
        if (!driverId || !docDate) {
            releaseDailyCrewUI();
            return;
        }

        const token = ++dailyCrewFetchToken;
        const tripNo = selectedTripNo();
        const params = new URLSearchParams({
            driver_id: String(driverId),
            doc_date: docDate,
            trip_no: String(tripNo),
        });
        if (TX_DAY_CREW_EXCLUDE_ID) {
            params.set('exclude_transaction_id', String(TX_DAY_CREW_EXCLUDE_ID));
        }

        try {
            const response = await fetch(TX_DAY_CREW_LOOKUP_URL + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok || token !== dailyCrewFetchToken) {
                return;
            }
            const data = await response.json();
            if (token !== dailyCrewFetchToken) {
                return;
            }

            dailyCrewState.blockedCarIds = Array.isArray(data.blocked_car_ids)
                ? data.blocked_car_ids.map(id => parseInt(id, 10)).filter(id => id > 0)
                : [];
            dailyCrewState.otherTrips = Array.isArray(data.other_trips) ? data.other_trips : [];
            dailyCrewState.tripNo = data.trip_no ? parseInt(data.trip_no, 10) : tripNo;

            if (data.locked) {
                dailyCrewState.locked = true;
                dailyCrewState.workers = data.workers || {};
                dailyCrewState.workerLabels = data.worker_labels || {};
                dailyCrewState.carId = data.car_id ? parseInt(data.car_id, 10) : null;
                dailyCrewState.carNo = data.car_no || null;
                dailyCrewState.sourceTransactionId = data.source_transaction_id || null;
                applyDailyCrewUI();
            } else {
                dailyCrewState.locked = false;
                dailyCrewState.workers = {};
                dailyCrewState.workerLabels = {};
                dailyCrewState.carId = null;
                dailyCrewState.carNo = null;
                dailyCrewState.sourceTransactionId = null;
                if (dailyCrewHint) dailyCrewHint.classList.add('hidden');
                updateOtherTripsHint(dailyCrewState.otherTrips);
                syncRouteUi();
                if (carHidden && carHidden.value && carIsBlockedForDailyCrew(allCars.find(c => String(c.id) === String(carHidden.value)))) {
                    carHidden.value = '';
                    if (carSearch) carSearch.value = '';
                }
            }
        } catch (err) {
            console.warn('day-crew lookup failed', err);
        }
    }

    if (tripNoSelect) {
        tripNoSelect.addEventListener('change', function () {
            if (typeof fetchDailyCrew === 'function') fetchDailyCrew();
        });
    }

    function clearHospitalIfBlockedForDate() {
        if (TX_HOSPITAL_LOCKED) {
            return;
        }
        const hid = document.getElementById('hospital_id');
        if (!hid || !hid.value) {
            return;
        }
        if (!blockedHospitalIds.includes(parseInt(hid.value, 10))) {
            return;
        }
        hid.value = '';
        if (hospitalSearch) hospitalSearch.value = '';
        window.__lastPickedHospital = null;
        updateHospitalContractPanel(null);
        setHospitalWorkflowEnabled(false);
        clearFactoryIfInvalid();
        clearTransferFactoryIfInvalid();
        syncRouteUi();
    }

    async function fetchDayHospitals() {
        if (TX_HOSPITAL_LOCKED) {
            return;
        }
        const docDate = docDateHidden && docDateHidden.value ? docDateHidden.value : '';
        if (!docDate) {
            blockedHospitalIds = [];
            return;
        }

        const token = ++dayHospitalsFetchToken;
        const params = new URLSearchParams({ doc_date: docDate });
        if (TX_DAY_CREW_EXCLUDE_ID) {
            params.set('exclude_transaction_id', String(TX_DAY_CREW_EXCLUDE_ID));
        }

        try {
            const response = await fetch(TX_DAY_HOSPITALS_LOOKUP_URL + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok || token !== dayHospitalsFetchToken) {
                return;
            }
            const data = await response.json();
            if (token !== dayHospitalsFetchToken) {
                return;
            }

            blockedHospitalIds = Array.isArray(data.blocked_hospital_ids)
                ? data.blocked_hospital_ids.map(id => parseInt(id, 10)).filter(id => id > 0)
                : [];

            clearHospitalIfBlockedForDate();

            const hospitalDd = document.getElementById('hospital_dropdown');
            if (hospitalSearch && hospitalDd && !hospitalDd.classList.contains('hidden')) {
                hospitalSearch.dispatchEvent(new Event('input'));
            }
        } catch (err) {
            console.warn('day-hospitals lookup failed', err);
        }
    }

    function clearPersonnelIfBlockedForDate() {
        if (driverHidden && driverHidden.value && personnelIsBlockedForDriver({ id: driverHidden.value }, null)) {
            driverHidden.value = '';
            if (driverSearch) driverSearch.value = '';
            releaseDailyCrewUI();
        }
        for (let i = 1; i <= TX_WORKER_SLOT_COUNT; i++) {
            const wh = document.getElementById('worker_id' + i);
            const ws = document.getElementById('worker_search' + i);
            if (!wh || !wh.value) continue;
            if (personnelIsBlockedForWorker({ id: wh.value }, wh.value)) {
                wh.value = '';
                if (ws) ws.value = '';
            }
        }
        refreshWorkerDropdowns();
    }

    async function fetchDayPersonnel() {
        const docDate = docDateHidden && docDateHidden.value ? docDateHidden.value : '';
        if (!docDate) {
            blockedPersonnelIds = [];
            return;
        }

        const token = ++dayPersonnelFetchToken;
        const params = new URLSearchParams({ doc_date: docDate });
        if (TX_DAY_CREW_EXCLUDE_ID) {
            params.set('exclude_transaction_id', String(TX_DAY_CREW_EXCLUDE_ID));
        }

        try {
            const response = await fetch(TX_DAY_PERSONNEL_LOOKUP_URL + '?' + params.toString(), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok || token !== dayPersonnelFetchToken) {
                return;
            }
            const data = await response.json();
            if (token !== dayPersonnelFetchToken) {
                return;
            }

            blockedPersonnelIds = Array.isArray(data.blocked_user_ids)
                ? data.blocked_user_ids.map(id => parseInt(id, 10)).filter(id => id > 0)
                : [];
            personnelAssignments = (data.assignments && typeof data.assignments === 'object')
                ? data.assignments
                : {};

            clearPersonnelIfBlockedForDate();

            if (driverSearch) {
                const driverDd = document.getElementById('driver_dropdown');
                if (driverDd && !driverDd.classList.contains('hidden')) {
                    driverSearch.dispatchEvent(new Event('input'));
                }
            }
        } catch (err) {
            console.warn('day-personnel lookup failed', err);
        }
    }

    function getDriversForDropdown() {
        const currentId = driverHidden ? driverHidden.value : '';
        return allDrivers.filter(user => !personnelIsBlockedForDriver(user, currentId));
    }

    function getWorkerPoolForSlot(slot) {
        const poolById = new Map();
        baseCollectionWorkers.forEach(user => poolById.set(user.id, user));

        const driverId = driverHidden && driverHidden.value ? String(driverHidden.value) : '';
        if (driverId) {
            const driverUser = allUsers.find(u => String(u.id) === driverId);
            if (driverUser) poolById.set(driverUser.id, driverUser);
        }

        const excludeIds = new Set();
        for (let j = 1; j <= TX_WORKER_SLOT_COUNT; j++) {
            if (j === slot) continue;
            const otherId = document.getElementById('worker_id' + j);
            if (otherId && otherId.value) excludeIds.add(String(otherId.value));
        }

        let pool = [...poolById.values()].filter(user => !excludeIds.has(String(user.id)));

        if (dailyCrewState.locked && Object.keys(dailyCrewState.workers).length > 0) {
            const allowedIds = new Set(Object.values(dailyCrewState.workers).map(String));
            pool = pool.filter(user => allowedIds.has(String(user.id)));
        } else {
            pool = pool.filter(user => !personnelIsBlockedForWorker(user, null));
        }

        return pool;
    }

    function syncWorkerSlotExclusivity(changedSlot) {
        const changedHidden = document.getElementById('worker_id' + changedSlot);
        if (!changedHidden || !changedHidden.value) return;
        const pickedId = String(changedHidden.value);
        for (let j = 1; j <= TX_WORKER_SLOT_COUNT; j++) {
            if (j === changedSlot) continue;
            const otherHidden = document.getElementById('worker_id' + j);
            const otherSearch = document.getElementById('worker_search' + j);
            if (otherHidden && String(otherHidden.value) === pickedId) {
                otherHidden.value = '';
                if (otherSearch) otherSearch.value = '';
            }
        }
    }

    function refreshWorkerDropdowns(exceptSlot) {
        for (let i = 1; i <= TX_WORKER_SLOT_COUNT; i++) {
            if (exceptSlot && i === exceptSlot) continue;
            const ws = document.getElementById('worker_search' + i);
            const dd = document.getElementById('worker_dropdown' + i);
            if (ws && dd && !dd.classList.contains('hidden')) {
                ws.dispatchEvent(new Event('input'));
            }
        }
    }

    function hospitalMatchesRoute(item) {
        const { routeId, regionId, appliesAllRegions, hospitalTypeIds } = getSelectedRouteContext();
        if (!routeId) return false;
        if (appliesAllRegions) {
            if (!hospitalTypeIds || hospitalTypeIds.length === 0) {
                return true;
            }
            const typeId = item.hospital_type_id != null ? parseInt(item.hospital_type_id, 10) : 0;
            return typeId > 0 && hospitalTypeIds.includes(typeId);
        }
        const pz = item.parent_zone_id != null ? parseInt(item.parent_zone_id, 10) : NaN;
        return pz === routeId || (regionId > 0 && pz === regionId);
    }

    function hospitalLinkedFactoryIds(hospital) {
        if (!hospital || !Array.isArray(hospital.factory_ids)) {
            return [];
        }
        return hospital.factory_ids.map(fid => parseInt(fid, 10)).filter(fid => fid > 0);
    }

    function hospitalRegionId(hospital) {
        if (!hospital) return 0;
        const fromHospital = hospital.region_id != null ? parseInt(hospital.region_id, 10) : 0;
        if (fromHospital > 0) return fromHospital;
        const { regionId } = getSelectedRouteContext();
        return regionId > 0 ? regionId : 0;
    }

    /** ลำดับ: สัญญาโรงพยาบาล → สายงาน → ภูมิภาค → ทั้งหมด (null = ทั้งหมด) */
    function resolveAllowedFactoryIds(hospital) {
        const linked = hospitalLinkedFactoryIds(hospital);
        if (linked.length > 0) return linked;

        const { routeId } = getSelectedRouteContext();
        if (routeId > 0) {
            const routeLinked = allFactories
                .filter(f => parseInt(f.parent_zone_id, 10) === routeId)
                .map(f => parseInt(f.id, 10))
                .filter(id => id > 0);
            if (routeLinked.length > 0) return routeLinked;
        }

        const regionId = hospitalRegionId(hospital);
        if (regionId > 0) {
            const regional = allFactories
                .filter(f => {
                    const rid = parseInt(f.region_id, 10) || 0;
                    const pz = parseInt(f.parent_zone_id, 10) || 0;
                    return rid === regionId || pz === regionId;
                })
                .map(f => parseInt(f.id, 10))
                .filter(id => id > 0);
            if (regional.length > 0) return regional;
        }

        return null;
    }

    function factoryMatchesSelectedHospital(item) {
        const hospitalId = getSelectedHospitalId();
        if (!hospitalId) return false;
        const factoryId = parseInt(item.id, 10) || 0;
        if (factoryId <= 0) return false;
        const hospital = allHospitals.find(x => String(x.id) === String(hospitalId));
        if (!hospital) return false;
        const allowed = resolveAllowedFactoryIds(hospital);
        return allowed === null || allowed.includes(factoryId);
    }

    function isViaTransferMode() {
        return !!deliveryModeSelect && deliveryModeSelect.value === 'via_transfer';
    }

    /** โหมดพักศูนย์ไม่ให้เลือกโรงกำจัดปลายทางในหน้านี้ และไม่ส่งค่าเดิมไปกับฟอร์ม */
    function syncDeferredDestination() {
        const via = isViaTransferMode();
        if (destinationFactoryBlock) destinationFactoryBlock.classList.toggle('hidden', via);
        if (destinationFactoryDeferred) destinationFactoryDeferred.classList.toggle('hidden', !via);
        if (!factoryHidden) return;
        if (via) {
            factoryHidden.removeAttribute('required');
            factoryHidden.value = '';
            if (factorySearch) factorySearch.value = '';
        } else {
            factoryHidden.setAttribute('required', 'required');
        }
    }

    /**
     * โรงกำจัดปลายทาง: โหมดพักศูนย์ขนถ่าย เลือกได้ทุกโรง ไม่จำกัดสายงาน/ภูมิภาค
     * (เจ้าหน้าที่ส่งต่อหลายที่หลายภาค) — โหมดส่งตรงยังกรองตามโรงพยาบาลเหมือนเดิม
     * ส่วนศูนย์พัก (transfer_factory) ยังใช้ factoryMatchesSelectedHospital เสมอ
     */
    function factoryMatchesDestination(item) {
        if (isViaTransferMode()) {
            return (parseInt(item.id, 10) || 0) > 0;
        }
        return factoryMatchesSelectedHospital(item);
    }

    function clearFactoryIfInvalid() {
        if (!factoryHidden || !factoryHidden.value) return;
        const f = allFactories.find(x => String(x.id) === String(factoryHidden.value));
        if (!f || !factoryMatchesDestination(f)) {
            factoryHidden.value = '';
            if (factorySearch) factorySearch.value = '';
        }
    }

    /** ศูนย์พักใช้ลิสต์ + ตรรกะกรองเดียวกับโรงกำจัด — ล้างเมื่อไม่อยู่ในรายการที่อนุญาตแล้ว */
    function clearTransferFactoryIfInvalid() {
        if (!transferFactoryHidden || !transferFactoryHidden.value) return;
        const f = allFactories.find(x => String(x.id) === String(transferFactoryHidden.value));
        if (!f || !factoryMatchesSelectedHospital(f)) {
            transferFactoryHidden.value = '';
            if (transferFactorySearch) transferFactorySearch.value = '';
        }
    }

    function personnelMatchesRoute(item) {
        const { routeId } = getSelectedRouteContext();
        if (!routeId) return false;
        const ids = item.work_route_ids || [];
        if (!Array.isArray(ids) || ids.length === 0) return false;
        return ids.some(id => parseInt(id, 10) === routeId);
    }

    function carMatchesRoute(item) {
        const { routeId } = getSelectedRouteContext();
        if (!routeId) return false;
        const ids = item.work_route_ids || [];
        if (!Array.isArray(ids) || ids.length === 0) return false;
        return ids.some(id => parseInt(id, 10) === routeId);
    }

    const dropdownListTypes = new Set(['route', 'hospital', 'factory', 'transfer_factory', 'driver', 'worker', 'car']);

    function getFormSectionCard(el) {
        return el ? el.closest('.tes-form-section') : null;
    }

    function setDropdownSectionLift(dropdown, lift) {
        const card = getFormSectionCard(dropdown);
        if (!card) return;
        card.classList.toggle('tes-dropdown-section-active', !!lift);
    }

    function rememberDropdownHome(dropdown) {
        if (!dropdown || dropdown._tesPortalHome) return;
        dropdown._tesPortalHome = {
            parent: dropdown.parentNode,
            next: dropdown.nextSibling,
        };
    }

    function portalSearchableDropdown(dropdown) {
        if (!dropdown) return;
        rememberDropdownHome(dropdown);
        if (dropdown.parentNode !== document.body) {
            document.body.appendChild(dropdown);
        }
        dropdown.setAttribute('data-tes-portaled', '1');
    }

    function restoreSearchableDropdownDom(dropdown) {
        if (!dropdown) return;
        const home = dropdown._tesPortalHome;
        if (!home || !home.parent) return;
        if (dropdown.parentNode === document.body) {
            if (home.next && home.next.parentNode === home.parent) {
                home.parent.insertBefore(dropdown, home.next);
            } else {
                home.parent.appendChild(dropdown);
            }
        }
        dropdown.removeAttribute('data-tes-portaled');
    }

    function resetSearchableDropdown(dropdown) {
        if (!dropdown) return;
        dropdown.style.position = '';
        dropdown.style.top = '';
        dropdown.style.left = '';
        dropdown.style.width = '';
        dropdown.style.maxHeight = '';
        dropdown.style.zIndex = '';
        dropdown.removeAttribute('data-tes-floating');
    }

    function floatSearchableDropdown(dropdown, searchInput) {
        if (!dropdown || !searchInput || dropdown.classList.contains('hidden')) return;
        const rect = searchInput.getBoundingClientRect();
        const gap = 4;
        const cap = Math.min(320, Math.floor(window.innerHeight * 0.5));
        const spaceBelow = window.innerHeight - rect.bottom - gap - 12;
        const spaceAbove = rect.top - gap - 12;
        let maxH = cap;
        let top = rect.bottom + gap;
        if (spaceBelow < 180 && spaceAbove > spaceBelow) {
            maxH = Math.min(cap, spaceAbove);
            top = Math.max(8, rect.top - gap - maxH);
        } else {
            maxH = Math.min(cap, Math.max(160, spaceBelow));
        }
        dropdown.style.position = 'fixed';
        dropdown.style.top = `${top}px`;
        dropdown.style.left = `${rect.left}px`;
        dropdown.style.width = `${Math.max(rect.width, 220)}px`;
        dropdown.style.maxHeight = `${maxH}px`;
        dropdown.style.zIndex = '10050';
        dropdown.setAttribute('data-tes-floating', '1');
    }

    function showSearchableDropdown(dropdown, searchInput) {
        if (!dropdown || !searchInput) return;
        dropdown.classList.remove('hidden');
        setDropdownSectionLift(dropdown, true);
        portalSearchableDropdown(dropdown);
        floatSearchableDropdown(dropdown, searchInput);
    }

    function hideSearchableDropdown(dropdown, suggestions) {
        if (!dropdown) return;
        dropdown.classList.add('hidden');
        resetSearchableDropdown(dropdown);
        restoreSearchableDropdownDom(dropdown);
        setDropdownSectionLift(dropdown, false);
        if (suggestions) suggestions.innerHTML = '';
    }

    function hideAllSearchableDropdowns() {
        document.querySelectorAll('[id$="_dropdown"]:not(.hidden)').forEach(function(dd) {
            const suggestions = document.getElementById(dd.id.replace(/_dropdown$/, '_suggestions'));
            hideSearchableDropdown(dd, suggestions);
        });
    }

    function repositionOpenSearchableDropdowns() {
        document.querySelectorAll('[id$="_dropdown"][data-tes-portaled="1"]:not(.hidden)').forEach(function(dd) {
            const inputId = dd.id.replace(/_dropdown$/, '_search');
            const input = document.getElementById(inputId);
            if (input) floatSearchableDropdown(dd, input);
        });
    }

    let dropdownRepositionTimer = null;
    function scheduleDropdownReposition() {
        if (dropdownRepositionTimer) clearTimeout(dropdownRepositionTimer);
        dropdownRepositionTimer = setTimeout(repositionOpenSearchableDropdowns, 16);
    }

    window.addEventListener('scroll', scheduleDropdownReposition, true);
    window.addEventListener('resize', scheduleDropdownReposition);

    if (!window.__tesDropdownDismissBound) {
        window.__tesDropdownDismissBound = true;
        document.addEventListener('pointerdown', function(e) {
            if (e.target.closest('[id$="_search"], [id$="_dropdown"], label[for]')) {
                return;
            }
            hideAllSearchableDropdowns();
        });
    }

    // Searchable dropdown functionality
    function initSearchableDropdown(searchInputId, dropdownId, hiddenInputId, suggestionsId, dataSource, type) {
        const searchInput = document.getElementById(searchInputId);
        const dropdown = document.getElementById(dropdownId);
        const hiddenInput = document.getElementById(hiddenInputId);
        const suggestions = document.getElementById(suggestionsId);
        if (!searchInput || !dropdown || !hiddenInput || !suggestions) return;

        function resolveDataArray() {
            return typeof dataSource === 'function' ? dataSource() : dataSource;
        }

        function openAndRenderSuggestions() {
            if (searchInput.disabled) return;
            showSearchableDropdown(dropdown, searchInput);
            searchInput.dispatchEvent(new Event('input'));
            floatSearchableDropdown(dropdown, searchInput);
        }

        const kbNav = typeof window.tesAttachDropdownKeyboardNav === 'function'
            ? window.tesAttachDropdownKeyboardNav({
                searchInput: searchInput,
                dropdown: dropdown,
                getOptions: function () {
                    const sticky = Array.from(dropdown.querySelectorAll('.sticky button, .sticky [data-tes-dd-option]'));
                    const rows = Array.from(suggestions.querySelectorAll(':scope > .cursor-pointer'));
                    return sticky.concat(rows);
                },
                isOpen: function () { return !dropdown.classList.contains('hidden'); },
                onOpen: openAndRenderSuggestions,
                onClose: function () { hideSearchableDropdown(dropdown, suggestions); },
            })
            : null;

        // Show dropdown on focus — แสดงรายการทั้งหมดที่กรองแล้วเมื่อยังไม่พิมพ์ (dropdown + search)
        searchInput.addEventListener('focus', function() {
            if (searchInput.disabled) return;
            showSearchableDropdown(dropdown, searchInput);
            if (dropdownListTypes.has(type)) {
                requestAnimationFrame(function() {
                    searchInput.dispatchEvent(new Event('input'));
                    floatSearchableDropdown(dropdown, searchInput);
                    if (kbNav) kbNav.reset();
                });
            }
        });

        // Search functionality
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase().trim();

            suggestions.innerHTML = '';

            if (!dropdownListTypes.has(type) && searchTerm.length === 0) {
                return;
            }

            const filteredData = resolveDataArray().filter(item => {
                if (type === 'hospital') {
                    if (!hospitalMatchesRoute(item)) return false;
                    if (hospitalIsBlockedForDate(item)) return false;
                    if (searchTerm.length === 0) return true;
                    const subline = (item.list_subline || '').toLowerCase();
                    const code = (item.hospital_code || '').toLowerCase();
                    return item.hospital_name.toLowerCase().includes(searchTerm) ||
                           item.id.toString().includes(searchTerm) ||
                           subline.includes(searchTerm) ||
                           code.includes(searchTerm);
                } else if (type === 'factory') {
                    if (!factoryMatchesDestination(item)) return false;
                    if (searchTerm.length === 0) return true;
                    return item.full_name.toLowerCase().includes(searchTerm) ||
                           item.id.toString().includes(searchTerm);
                } else if (type === 'transfer_factory') {
                    if (!factoryMatchesSelectedHospital(item)) return false;
                    if (searchTerm.length === 0) return true;
                    return item.full_name.toLowerCase().includes(searchTerm) ||
                           item.id.toString().includes(searchTerm);
                } else if (type === 'driver' || type === 'worker') {
                    if (!personnelMatchesRoute(item)) return false;
                    const currentId = hiddenInput ? hiddenInput.value : '';
                    if (type === 'driver' && personnelIsBlockedForDriver(item, currentId)) return false;
                    if (type === 'worker' && personnelIsBlockedForWorker(item, currentId)) return false;
                    if (searchTerm.length === 0) return true;
                    return item.full_name.toLowerCase().includes(searchTerm) ||
                           item.id.toString().includes(searchTerm) ||
                           (item.uname && item.uname.toLowerCase().includes(searchTerm)) ||
                           (item.user_code && item.user_code.toLowerCase().includes(searchTerm));
                } else if (type === 'car') {
                    if (!carMatchesRoute(item)) return false;
                    if (carIsBlockedForDailyCrew(item)) return false;
                    if (searchTerm.length === 0) return true;
                    return item.car_no.toLowerCase().includes(searchTerm) ||
                           item.id.toString().includes(searchTerm);
                } else if (type === 'route') {
                    if (searchTerm.length === 0) return true;
                    const lab = (item.label || '').toLowerCase();
                    const reg = (item.region_name || '').toLowerCase();
                    return lab.includes(searchTerm) || reg.includes(searchTerm) || String(item.id).includes(searchTerm);
                }
                return false;
            });

            if (type === 'hospital') {
                filteredData.sort((a, b) => {
                    const aHas = a.has_route ? 1 : 0;
                    const bHas = b.has_route ? 1 : 0;
                    if (bHas !== aHas) {
                        return bHas - aHas;
                    }
                    return String(a.hospital_name || '').localeCompare(String(b.hospital_name || ''), 'th');
                });
            }
            
            // แสดง suggestions
            if (filteredData.length > 0) {
                filteredData.forEach(item => {
                    const suggestionDiv = document.createElement('div');
                    suggestionDiv.className = 'cursor-pointer border-b border-gray-50 p-3 last:border-b-0 hover:bg-primary-50';
                    
                    let dataId, dataName, iconClass, iconText, searchField;
                    
                    if (type === 'hospital') {
                        dataId = item.id;
                        dataName = item.hospital_name;
                        searchField = item.hospital_name;
                        iconClass = 'fas fa-hospital';
                        iconText = 'โรงพยาบาล';
                    } else if (type === 'factory') {
                        dataId = item.id;
                        dataName = item.full_name;
                        searchField = item.full_name;
                        iconClass = 'fas fa-industry';
                        iconText = 'โรงกำจัด';
                    } else if (type === 'transfer_factory') {
                        dataId = item.id;
                        dataName = item.full_name;
                        searchField = item.full_name;
                        iconClass = 'fas fa-warehouse';
                        iconText = 'ศูนย์พัก / ขนถ่าย';
                    } else if (type === 'driver') {
                        dataId = item.id;
                        dataName = item.full_name;
                        searchField = item.full_name;
                        iconClass = 'fas fa-user';
                        iconText = 'คนขับรถ';
                    } else if (type === 'car') {
                        dataId = item.id;
                        dataName = item.car_no;
                        searchField = item.car_no;
                        iconClass = 'fas fa-truck';
                        iconText = 'รถ';
                    } else if (type === 'route') {
                        dataId = item.id;
                        dataName = item.label;
                        searchField = item.label;
                        iconClass = 'fas fa-road';
                        iconText = 'สายงาน';
                    } else if (type === 'worker') {
                        dataId = item.id;
                        dataName = item.full_name;
                        searchField = item.full_name;
                        iconClass = 'fas fa-user';
                        iconText = 'พนักงาน';
                    }
                    
                    suggestionDiv.setAttribute(`data-${type}-id`, dataId);
                    suggestionDiv.setAttribute(`data-${type}-name`, dataName);
                    
                    function escapeHtml(text) {
                        return String(text)
                            .replace(/&/g, '&amp;')
                            .replace(/</g, '&lt;')
                            .replace(/>/g, '&gt;')
                            .replace(/"/g, '&quot;');
                    }

                    // ไฮไลท์เฉพาะคำค้นหาภาษาอังกฤษ/ตัวเลข — หลีกเลี่ยง regex ทับสระภาษาไทย
                    function highlightKeyword(text, keyword) {
                        const safe = escapeHtml(text);
                        if (!keyword || /[^\x00-\x7F]/.test(keyword)) {
                            return safe;
                        }
                        const regex = new RegExp(`(${keyword.replace(/[.*+?^${}()|[\]\\]/g, '\\$&')})`, 'gi');
                        return safe.replace(regex, '<mark class="bg-yellow-200 text-yellow-800 px-1 rounded font-semibold">$1</mark>');
                    }

                    const highlightedName = highlightKeyword(dataName, searchTerm);
                    const highlightedId = highlightKeyword(dataId.toString(), searchTerm);

                    let additionalInfo = '';
                    if (type === 'driver' || type === 'worker') {
                        const uname = item.uname ? `<span class="bg-gray-100 px-2 py-1 rounded-full text-xs mr-1">ชื่อผู้ใช้: ${highlightKeyword(item.uname, searchTerm)}</span>` : '';
                        const userCode = item.user_code ? `<span class="bg-blue-100 px-2 py-1 rounded-full text-xs">รหัส: ${highlightKeyword(item.user_code, searchTerm)}</span>` : '';
                        additionalInfo = `<div class="flex flex-wrap gap-1 mt-1">${uname}${userCode}</div>`;
                    }

                    let metaLines;
                    if (type === 'route') {
                        const highlightedRegion = highlightKeyword(String(item.region_name || '—'), searchTerm);
                        metaLines = `<div class="break-words text-sm text-gray-500">ภูมิภาค: ${highlightedRegion}</div>`;
                    } else if (type === 'hospital') {
                        const highlightedSubline = highlightKeyword(String(item.list_subline || '—'), searchTerm);
                        metaLines = `<div class="break-words text-sm text-gray-500">${highlightedSubline}</div>`;
                    } else {
                        metaLines = `<div class="text-sm text-gray-500">${iconText} (ID: ${highlightedId})</div>${additionalInfo}`;
                    }

                    suggestionDiv.innerHTML = `
                        <div class="flex min-w-0 items-start gap-3">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-primary-50">
                                <i class="${iconClass} text-sm text-primary-600"></i>
                            </div>
                            <div class="min-w-0 flex-1 break-words">
                                <div class="text-base font-medium text-gray-900">${highlightedName}</div>
                                ${metaLines}
                            </div>
                        </div>
                    `;
                    
                    // เพิ่ม event listener สำหรับการคลิก
                    suggestionDiv.addEventListener('click', function() {
                        const id = this.getAttribute(`data-${type}-id`);
                        const name = this.getAttribute(`data-${type}-name`);
                        
                        // อัปเดต hidden input
                        hiddenInput.value = id;
                        
                        // อัปเดต display input
                        searchInput.value = name;
                        
                        // ซ่อน dropdown
                        hideSearchableDropdown(dropdown, suggestions);

                        if (type === 'hospital') {
                            const picked = resolveDataArray().find(x => String(x.id) === String(id));
                            window.__lastPickedHospital = picked || null;
                            updateHospitalContractPanel(picked || null);
                            clearFactoryIfInvalid();
                            clearTransferFactoryIfInvalid();
                            syncRouteUi();
                        }
                        if (type === 'route') {
                            if (id) {
                                const picked = resolveDataArray().find(x => String(x.id) === String(id));
                                if (picked) {
                                    hiddenInput.setAttribute('data-region', picked.region_name || '');
                                    hiddenInput.setAttribute('data-parent', picked.parent_id != null ? String(picked.parent_id) : '');
                                    hiddenInput.setAttribute('data-all-regions', picked.applies_all_regions ? '1' : '0');
                                }
                            } else {
                                hiddenInput.removeAttribute('data-region');
                                hiddenInput.removeAttribute('data-parent');
                                hiddenInput.removeAttribute('data-all-regions');
                            }
                            applyRouteChangeSideEffects();
                        }
                        if (type === 'driver') {
                            refreshWorkerDropdowns();
                            fetchDailyCrew();
                        }
                        if (type === 'worker') {
                            const slotMatch = searchInputId.match(/worker_search(\d+)/);
                            if (slotMatch) {
                                const slot = parseInt(slotMatch[1], 10);
                                syncWorkerSlotExclusivity(slot);
                                refreshWorkerDropdowns(slot);
                            }
                        }
                    });
                    
                    suggestions.appendChild(suggestionDiv);
                });
            } else {
                // แสดงข้อความไม่พบผลลัพธ์
                const noResultsDiv = document.createElement('div');
                noResultsDiv.className = 'p-8 text-center text-gray-500';
                
                let tipText = 'เคล็ดลับ: ลองค้นหาด้วย ID หรือชื่อบางส่วน';
                if (type === 'route') {
                    tipText = 'เคล็ดลับ: ลองค้นหาด้วยชื่อสายงาน หรือภูมิภาค';
                } else if (type === 'hospital') {
                    const ctx = getSelectedRouteContext();
                    tipText = ctx.appliesAllRegions
                        ? 'ไม่มีโรงพยาบาลตามประเภทที่สายนี้กำหนด หรือลองค้นหาด้วยชื่อบางส่วน'
                        : 'ไม่มีโรงพยาบาลในสายนี้ หรือลองค้นหาด้วยชื่อบางส่วน';
                } else if (type === 'factory') {
                    if (isViaTransferMode()) {
                        tipText = 'ไม่พบโรงกำจัดที่ค้นหา — โหมดพักศูนย์เลือกปลายทางได้ทุกโรง ลองค้นหาด้วยชื่อบางส่วน';
                    } else {
                        const h = allHospitals.find(x => String(x.id) === String(getSelectedHospitalId()));
                        tipText = h && hospitalUsesAllFactories(h)
                            ? 'ไม่พบโรงกำจัดที่ค้นหา — ลองค้นหาด้วยชื่อบางส่วน'
                            : 'ไม่มีโรงกำจัดที่ผูกกับโรงพยาบาลนี้ หรือลองค้นหาด้วยชื่อบางส่วน';
                    }
                } else if (type === 'transfer_factory') {
                    const h = allHospitals.find(x => String(x.id) === String(getSelectedHospitalId()));
                    tipText = h && hospitalUsesAllFactories(h)
                        ? 'ไม่พบศูนย์พักที่ค้นหา — ลองค้นหาด้วยชื่อบางส่วน'
                        : 'ไม่มีศูนย์พักในสายงาน/ภูมิภาคของโรงพยาบาลนี้ (ลิสต์เดียวกับโรงกำจัด) หรือลองค้นหาด้วยชื่อบางส่วน';
                } else if (type === 'driver') {
                    const ctx = getSelectedRouteContext();
                    tipText = !ctx.routeId
                        ? 'เลือกสายงานก่อน — ช่องนี้แสดงเฉพาะตำแหน่งพนักงานขับรถ (501)'
                        : 'ช่องนี้เฉพาะพนักงานขับรถ (501) ในสายที่เลือก — พนักงานเก็บขนให้เลือกที่ช่องพนักงานด้านล่าง หรือลองค้นหาด้วยชื่อ/รหัส';
                } else if (type === 'worker') {
                    const ctx = getSelectedRouteContext();
                    tipText = !ctx.routeId
                        ? 'เลือกสายงานก่อน — ช่องนี้แสดงเฉพาะตำแหน่งพนักงานเก็บขน (101) ที่ผูกสายนี้'
                        : 'ช่องนี้เฉพาะพนักงานเก็บขน (101) ในสายที่เลือก — ลองค้นหาชื่อ เช่น นายเก็บ / รหัส DRIVER002 หรือรีเฟรชหน้าหากเพิ่งเพิ่มพนักงาน';
                } else if (type === 'car') {
                    tipText = 'ไม่มีรถในสายนี้ หรือถูกล็อกกับทีมเที่ยวอื่น — ลองค้นหาทะเบียน';
                }
                
                noResultsDiv.innerHTML = `
                    <div class="w-16 h-16 bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center mx-auto mb-4 shadow-sm">
                        <i class="fas fa-search text-gray-400 text-lg"></i>
                    </div>
                    <div class="text-sm font-semibold mb-2 text-gray-600">ไม่พบข้อมูลที่ค้นหา</div>
                    <div class="text-xs text-gray-400 mb-3">ลองใช้คำค้นหาอื่น หรือตรวจสอบการสะกด</div>
                    <div class="text-xs text-gray-300 bg-gray-50 px-3 py-2 rounded-lg inline-block">
                        <i class="fas fa-lightbulb mr-1"></i>
                        ${tipText}
                    </div>
                `;
                suggestions.appendChild(noResultsDiv);
            }

            if (!dropdown.classList.contains('hidden')) {
                floatSearchableDropdown(dropdown, searchInput);
            }
            if (kbNav) kbNav.reset();
        });
    }

    // Initialize all searchable dropdowns
    initSearchableDropdown('route_search', 'route_dropdown', 'route_parent_zone_id', 'route_suggestions', allRoutes, 'route');
    if (!TX_HOSPITAL_LOCKED) {
        initSearchableDropdown('hospital_search', 'hospital_dropdown', 'hospital_id', 'hospital_suggestions', allHospitals, 'hospital');
    }
    initSearchableDropdown('factory_search', 'factory_dropdown', 'factory_id', 'factory_suggestions', allFactories, 'factory');
    initSearchableDropdown('transfer_factory_search', 'transfer_factory_dropdown', 'transfer_factory_id', 'transfer_factory_suggestions', allFactories, 'transfer_factory');
    initSearchableDropdown('driver_search', 'driver_dropdown', 'driver_id', 'driver_suggestions', getDriversForDropdown, 'driver');
    initSearchableDropdown('car_search', 'car_dropdown', 'car_id', 'car_suggestions', allCars, 'car');
    
    // Initialize worker dropdowns (แต่ละช่องกรองคนที่ช่องอื่นเลือกแล้ว + รวมคนขับที่เลือก)
    for (let i = 1; i <= TX_WORKER_SLOT_COUNT; i++) {
        const slot = i;
        initSearchableDropdown(
            `worker_search${i}`,
            `worker_dropdown${i}`,
            `worker_id${i}`,
            `worker_suggestions${i}`,
            () => getWorkerPoolForSlot(slot),
            'worker'
        );
    }

    const routeClearBtn = document.getElementById('route_clear_choice');
    if (routeClearBtn && routeHidden && routeSearchInput) {
        routeClearBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            routeHidden.value = '';
            routeHidden.removeAttribute('data-region');
            routeHidden.removeAttribute('data-parent');
            routeHidden.removeAttribute('data-all-regions');
            routeSearchInput.value = '';
            hideSearchableDropdown(
                document.getElementById('route_dropdown'),
                document.getElementById('route_suggestions')
            );
            applyRouteChangeSideEffects();
        });
    }

    const hospitalClearBtn = document.getElementById('hospital_clear_choice');
    if (!TX_HOSPITAL_LOCKED && hospitalClearBtn) {
        hospitalClearBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const hid = document.getElementById('hospital_id');
            if (hid) hid.value = '';
            if (hospitalSearch) hospitalSearch.value = '';
            window.__lastPickedHospital = null;
            updateHospitalContractPanel(null);
            hideSearchableDropdown(
                document.getElementById('hospital_dropdown'),
                document.getElementById('hospital_suggestions')
            );
            clearFactoryIfInvalid();
            clearTransferFactoryIfInvalid();
            syncRouteUi();
        });
    }

    const factoryClearBtn = document.getElementById('factory_clear_choice');
    if (factoryClearBtn && factoryHidden && factorySearch) {
        factoryClearBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            factoryHidden.value = '';
            factorySearch.value = '';
            hideSearchableDropdown(
                document.getElementById('factory_dropdown'),
                document.getElementById('factory_suggestions')
            );
        });
    }

    const transferFactoryClearBtn = document.getElementById('transfer_factory_clear_choice');
    if (transferFactoryClearBtn && transferFactoryHidden && transferFactorySearch) {
        transferFactoryClearBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            transferFactoryHidden.value = '';
            transferFactorySearch.value = '';
            hideSearchableDropdown(
                document.getElementById('transfer_factory_dropdown'),
                document.getElementById('transfer_factory_suggestions')
            );
        });
    }

    if (deliveryModeSelect) {
        deliveryModeSelect.addEventListener('change', function() {
            syncRouteUi();
            // สลับโหมดแล้วปลายทาง/ศูนย์พักที่เลือกไว้ต้องยังอยู่ในรายการที่อนุญาตของโหมดใหม่
            clearFactoryIfInvalid();
            clearTransferFactoryIfInvalid();
        });
    }

    const driverClearBtn = document.getElementById('driver_clear_choice');
    if (driverClearBtn && driverHidden && driverSearch) {
        driverClearBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            driverHidden.value = '';
            driverSearch.value = '';
            hideSearchableDropdown(
                document.getElementById('driver_dropdown'),
                document.getElementById('driver_suggestions')
            );
            refreshWorkerDropdowns();
            releaseDailyCrewUI();
        });
    }

    const carClearBtn = document.getElementById('car_clear_choice');
    if (carClearBtn && carHidden && carSearch) {
        carClearBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            carHidden.value = '';
            carSearch.value = '';
            hideSearchableDropdown(
                document.getElementById('car_dropdown'),
                document.getElementById('car_suggestions')
            );
        });
    }

    for (let i = 1; i <= TX_WORKER_SLOT_COUNT; i++) {
        const wClear = document.getElementById('worker_clear_choice' + i);
        const wHidden = document.getElementById('worker_id' + i);
        const wSearch = document.getElementById('worker_search' + i);
        if (!wClear || !wHidden || !wSearch) continue;
        wClear.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            wHidden.value = '';
            wSearch.value = '';
            hideSearchableDropdown(
                document.getElementById('worker_dropdown' + i),
                document.getElementById('worker_suggestions' + i)
            );
            refreshWorkerDropdowns(i);
        });
    }

    // Set initial values from existing transaction data
    function setInitialValues() {
        if (routeHidden && routeSearchInput && routeHidden.value) {
            const rr = allRoutes.find(x => String(x.id) === String(routeHidden.value));
            if (rr) {
                if (!routeSearchInput.value || !String(routeSearchInput.value).trim()) {
                    routeSearchInput.value = rr.label;
                }
                if (rr.parent_id != null) {
                    routeHidden.setAttribute('data-parent', String(rr.parent_id));
                }
                if (rr.region_name) {
                    routeHidden.setAttribute('data-region', rr.region_name);
                }
                routeHidden.setAttribute('data-all-regions', rr.applies_all_regions ? '1' : '0');
            }
        }

        const hospitalId = document.getElementById('hospital_id').value;
        if (hospitalId) {
            const h = allHospitals.find(x => String(x.id) === String(hospitalId));
            if (h) {
                document.getElementById('hospital_search').value = h.hospital_name;
                window.__lastPickedHospital = h;
                updateHospitalContractPanel(h);
            }
        }

        const factoryId = document.getElementById('factory_id').value;
        if (factoryId) {
            const f = allFactories.find(x => String(x.id) === String(factoryId));
            if (f) document.getElementById('factory_search').value = f.full_name;
        }

        const transferFactoryId = transferFactoryHidden ? transferFactoryHidden.value : '';
        if (transferFactoryId && transferFactorySearch) {
            const tf = allFactories.find(x => String(x.id) === String(transferFactoryId));
            if (tf) transferFactorySearch.value = tf.full_name;
        }

        const driverId = document.getElementById('driver_id').value;
        if (driverId) {
            const d = allDrivers.find(x => String(x.id) === String(driverId));
            if (d) document.getElementById('driver_search').value = d.full_name;
        }

        const carId = document.getElementById('car_id').value;
        if (carId) {
            const c = allCars.find(x => String(x.id) === String(carId));
            if (c) document.getElementById('car_search').value = c.car_no;
        }

        for (let i = 1; i <= TX_WORKER_SLOT_COUNT; i++) {
            const workerId = document.getElementById(`worker_id${i}`).value;
            if (workerId) {
                const w = allUsers.find(x => String(x.id) === String(workerId));
                if (w) document.getElementById(`worker_search${i}`).value = w.full_name;
            }
        }
    }

    setInitialValues();
    syncRouteUi();
    fetchDayHospitals();
    fetchDayPersonnel();
    fetchDailyCrew();
});
</x-csp-script>

<style>
/* Form sections: lift stacking when a searchable dropdown is open */
.tes-form-section.tes-dropdown-section-active {
    z-index: 50;
}

/* Searchable dropdown */
[id$="_dropdown"] {
    box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    border: 1px solid #e5e7eb;
    border-radius: 12px;
    margin-top: 4px;
    overflow-x: hidden;
    z-index: 60;
}

[id$="_dropdown"][data-tes-portaled="1"] {
    margin-top: 0;
    position: fixed !important;
    z-index: 10050 !important;
}

[id$="_suggestions"] {
    overflow-x: hidden;
}

[id$="_dropdown"] .border-gray-50 {
    border-color: #f9fafb;
}

[id$="_dropdown"] .border-gray-100 {
    border-color: #f3f4f6;
}

/* ปรับแต่ง Worker Dropdown (ขนาดเล็ก) */
[id*="worker_dropdown"] {
    box-shadow: 0 8px 20px -5px rgba(0, 0, 0, 0.1), 0 8px 8px -5px rgba(0, 0, 0, 0.04);
    border: 1px solid #e5e7eb;
    border-radius: 8px;
    margin-top: 2px;
}

[id*="worker_dropdown"] {
    overflow-x: hidden;
}

/* Highlight styles for search suggestions */
[id$="_suggestions"] mark {
    background-color: #fef3c7 !important;
    color: #92400e !important;
    padding: 2px 4px !important;
    border-radius: 4px !important;
    font-weight: 600 !important;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1) !important;
}

/* Improved no results styling */
[id$="_suggestions"] .bg-gradient-to-br {
    background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
}

/* Smooth animations */
[id$="_suggestions"] > div {
    animation: slideIn 0.2s ease-out;
}

@keyframes slideIn {
    from {
        opacity: 0;
        transform: translateY(-5px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* ปรับแต่ง Flatpickr */
.flatpickr-input {
    cursor: pointer;
}

.flatpickr-calendar {
    z-index: 10000;
    font-family: inherit;
    border-radius: 0.5rem;
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
}

.flatpickr-day.selected {
    background: #3b82f6;
    border-color: #3b82f6;
}

.flatpickr-day.today {
    border-color: #3b82f6;
}

.flatpickr-day.today:hover {
    background: #3b82f6;
    color: white;
}
</style>
@endpush