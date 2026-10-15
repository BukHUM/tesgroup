<x-csp-script>
(function () {
    const assignBtnClass = 'inline-flex items-center rounded-md border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-medium text-gray-700 shadow-sm hover:bg-gray-50';

    function openModal(modal) {
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
    }

    function closeModal(modal) {
        if (!modal) return;
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        const anyOpen = ['assignStaffModal', 'assignHospitalsModal', 'assignFactoriesModal', 'editRouteModal', 'createRouteModal']
            .some((id) => {
                const el = document.getElementById(id);
                return el && !el.classList.contains('hidden');
            });
        if (!anyOpen) {
            document.body.classList.remove('overflow-hidden');
        }
    }

    function closeAllAssignModals() {
        ['assignStaffModal', 'assignHospitalsModal', 'assignFactoriesModal'].forEach((id) => closeModal(document.getElementById(id)));
    }

    document.querySelectorAll('[data-assign-modal-close]').forEach((btn) => {
        btn.addEventListener('click', () => {
            closeModal(btn.closest('#assignStaffModal') || btn.closest('#assignHospitalsModal') || btn.closest('#assignFactoriesModal'));
        });
    });

    document.querySelectorAll('[data-assign-modal-backdrop]').forEach((backdrop) => {
        backdrop.addEventListener('click', () => {
            closeModal(backdrop.closest('#assignStaffModal') || backdrop.closest('#assignHospitalsModal') || backdrop.closest('#assignFactoriesModal'));
        });
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAllAssignModals();
    });

    document.getElementById('btnOpenAssignStaffModal')?.addEventListener('click', () => openModal(document.getElementById('assignStaffModal')));
    document.getElementById('btnOpenAssignHospitalsModal')?.addEventListener('click', () => openModal(document.getElementById('assignHospitalsModal')));
    document.getElementById('btnOpenAssignFactoriesModal')?.addEventListener('click', () => openModal(document.getElementById('assignFactoriesModal')));

    function bindSearch(inputId, itemSelector) {
        const input = document.getElementById(inputId);
        if (!input) return;
        input.addEventListener('input', () => {
            const q = input.value.trim().toLowerCase();
            document.querySelectorAll(itemSelector).forEach((row) => {
                const hay = row.getAttribute('data-search') || '';
                row.classList.toggle('hidden', q !== '' && !hay.includes(q));
            });
        });
    }

    bindSearch('assign-staff-search', '.assign-staff-item');
    bindSearch('assign-hospitals-search', '.assign-hospitals-item');
    bindSearch('assign-factories-search', '.assign-factories-item');

    function bindBulkToggle(selectId, clearId, checkboxClass) {
        const selectBtn = document.getElementById(selectId);
        const clearBtn = document.getElementById(clearId);
        if (!selectBtn || !clearBtn) return;

        function visibleCheckboxes() {
            return Array.from(document.querySelectorAll('.' + checkboxClass)).filter((cb) => {
                const row = cb.closest('label');
                return row && !row.classList.contains('hidden');
            });
        }

        selectBtn.addEventListener('click', () => {
            visibleCheckboxes().forEach((cb) => { cb.checked = true; });
        });
        clearBtn.addEventListener('click', () => {
            visibleCheckboxes().forEach((cb) => { cb.checked = false; });
        });
    }

    bindBulkToggle('assign-hospitals-select-all', 'assign-hospitals-clear-all', 'assign-hospitals-checkbox');
    bindBulkToggle('assign-factories-select-all', 'assign-factories-clear-all', 'assign-factories-checkbox');

    @php
        $openAssign = request()->query('open');
    @endphp
    @if($openAssign === 'assign-staff')
    openModal(document.getElementById('assignStaffModal'));
    @elseif($openAssign === 'assign-hospitals')
    openModal(document.getElementById('assignHospitalsModal'));
    @elseif($openAssign === 'assign-factories')
    openModal(document.getElementById('assignFactoriesModal'));
    @endif
})();
</x-csp-script>
