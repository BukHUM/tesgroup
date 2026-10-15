<x-csp-script>
(function () {
    const mergeModal = document.getElementById('feedback-merge-modal');
    const mergeForm = document.getElementById('feedback-merge-form');
    const primaryList = document.getElementById('feedback-merge-primary-list');
    const emptyHint = document.getElementById('feedback-merge-empty');
    const mergeSubmitBtn = document.getElementById('feedback-merge-submit');
    const mergeOpenBtn = document.getElementById('feedback-merge-open');
    const bulkDeleteBtn = document.getElementById('feedback-bulk-delete-btn');
    const bulkDeleteForm = document.getElementById('feedback-bulk-delete-form');

    const rowCheckboxes = () => Array.from(document.querySelectorAll('.feedback-merge-checkbox:checked'));

    function selectedTickets() {
        return rowCheckboxes().map(function (cb) {
            return {
                id: cb.value,
                subject: cb.dataset.subject || ('#' + cb.value),
            };
        });
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function updateBulkActionButtons() {
        const count = rowCheckboxes().length;
        if (mergeOpenBtn) {
            mergeOpenBtn.disabled = count < 2;
        }
        if (bulkDeleteBtn) {
            bulkDeleteBtn.disabled = count < 1;
        }
    }

    function renderPrimaryOptions() {
        if (!mergeForm || !primaryList || !mergeSubmitBtn || !emptyHint) {
            return;
        }

        const items = selectedTickets();
        primaryList.innerHTML = '';
        mergeForm.querySelectorAll('input[name="ticket_ids[]"]').forEach(function (el) { el.remove(); });

        if (items.length < 2) {
            emptyHint.classList.remove('hidden');
            mergeSubmitBtn.disabled = true;
            return;
        }

        emptyHint.classList.add('hidden');
        mergeSubmitBtn.disabled = false;

        items.forEach(function (item, index) {
            const label = document.createElement('label');
            label.className = 'flex items-start gap-3 p-3 rounded-lg border border-gray-200 hover:bg-gray-50 cursor-pointer';
            const radio = document.createElement('input');
            radio.type = 'radio';
            radio.name = 'primary_id';
            radio.value = item.id;
            radio.className = 'mt-1 text-primary-600';
            radio.required = true;
            if (index === 0) {
                radio.checked = true;
            }

            const text = document.createElement('span');
            text.className = 'text-sm text-gray-900';
            text.innerHTML = '<span class="font-mono text-gray-500">#' + item.id + '</span> — ' + escapeHtml(item.subject);

            label.appendChild(radio);
            label.appendChild(text);
            primaryList.appendChild(label);

            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'ticket_ids[]';
            hidden.value = item.id;
            mergeForm.appendChild(hidden);
        });
    }

    function openMergeModal() {
        if (!mergeModal) {
            return;
        }
        renderPrimaryOptions();
        mergeModal.classList.remove('hidden');
        mergeModal.classList.add('flex');
    }

    function closeMergeModal() {
        if (!mergeModal) {
            return;
        }
        mergeModal.classList.add('hidden');
        mergeModal.classList.remove('flex');
    }

    if (mergeModal) {
        document.querySelectorAll('[data-merge-close]').forEach(function (btn) {
            btn.addEventListener('click', closeMergeModal);
        });

        mergeModal.addEventListener('click', function (e) {
            if (e.target === mergeModal) {
                closeMergeModal();
            }
        });
    }

    if (mergeOpenBtn) {
        mergeOpenBtn.addEventListener('click', function () {
            if (selectedTickets().length < 2) {
                alert('กรุณาเลือกอย่างน้อย 2 เคสจากตาราง');
                return;
            }
            openMergeModal();
        });
    }

    if (bulkDeleteBtn && bulkDeleteForm) {
        bulkDeleteBtn.addEventListener('click', function () {
            const items = selectedTickets();
            if (items.length < 1) {
                alert('กรุณาเลือกคำขอที่จะลบจากตาราง');
                return;
            }

            const idList = items.map(function (item) { return '#' + item.id; }).join(', ');
            const confirmMsg = 'ลบคำขอที่เลือก ' + items.length + ' รายการถาวร?\n\n'
                + idList
                + '\n\nข้อความ ไฟล์แนบ และประวัติจะถูกลบทั้งหมด — ไม่สามารถกู้คืนได้';

            if (!window.confirm(confirmMsg)) {
                return;
            }

            bulkDeleteForm.querySelectorAll('input[name="ticket_ids[]"]').forEach(function (el) {
                el.remove();
            });

            items.forEach(function (item) {
                const hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'ticket_ids[]';
                hidden.value = item.id;
                bulkDeleteForm.appendChild(hidden);
            });

            const returnToInput = bulkDeleteForm.querySelector('input[name="return_to"]');
            if (returnToInput) {
                returnToInput.value = window.location.pathname + window.location.search;
            }

            bulkDeleteForm.submit();
        });
    }

    document.querySelectorAll('.feedback-merge-checkbox').forEach(function (cb) {
        cb.addEventListener('change', updateBulkActionButtons);
        cb.addEventListener('click', function (e) {
            e.stopPropagation();
        });
        cb.closest('td')?.addEventListener('click', function (e) {
            e.stopPropagation();
        });
    });

    updateBulkActionButtons();
})();
</x-csp-script>
