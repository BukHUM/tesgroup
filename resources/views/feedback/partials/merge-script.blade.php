<script>
(function () {
    const modal = document.getElementById('feedback-merge-modal');
    const form = document.getElementById('feedback-merge-form');
    const primaryList = document.getElementById('feedback-merge-primary-list');
    const emptyHint = document.getElementById('feedback-merge-empty');
    const submitBtn = document.getElementById('feedback-merge-submit');
    const openBtn = document.getElementById('feedback-merge-open');
    if (!modal || !form || !primaryList) return;

    const rowCheckboxes = () => Array.from(document.querySelectorAll('.feedback-merge-checkbox:checked'));

    function selectedTickets() {
        return rowCheckboxes().map(function (cb) {
            return {
                id: cb.value,
                subject: cb.dataset.subject || ('#' + cb.value),
            };
        });
    }

    function renderPrimaryOptions() {
        const items = selectedTickets();
        primaryList.innerHTML = '';
        form.querySelectorAll('input[name="ticket_ids[]"]').forEach(function (el) { el.remove(); });

        if (items.length < 2) {
            emptyHint.classList.remove('hidden');
            submitBtn.disabled = true;
            return;
        }

        emptyHint.classList.add('hidden');
        submitBtn.disabled = false;

        items.forEach(function (item, index) {
            const label = document.createElement('label');
            label.className = 'flex items-start gap-3 p-3 rounded-lg border border-gray-200 hover:bg-gray-50 cursor-pointer';
            const radio = document.createElement('input');
            radio.type = 'radio';
            radio.name = 'primary_id';
            radio.value = item.id;
            radio.className = 'mt-1 text-primary-600';
            radio.required = true;
            if (index === 0) radio.checked = true;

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
            form.appendChild(hidden);
        });
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function openModal() {
        renderPrimaryOptions();
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    document.querySelectorAll('[data-merge-close]').forEach(function (btn) {
        btn.addEventListener('click', closeModal);
    });

    modal.addEventListener('click', function (e) {
        if (e.target === modal) closeModal();
    });

    if (openBtn) {
        openBtn.addEventListener('click', function () {
            if (selectedTickets().length < 2) {
                alert('กรุณาเลือกอย่างน้อย 2 เคสจากตาราง');
                return;
            }
            openModal();
        });
    }

    document.querySelectorAll('.feedback-merge-checkbox').forEach(function (cb) {
        cb.addEventListener('change', function () {
            const count = rowCheckboxes().length;
            if (openBtn) openBtn.disabled = count < 2;
        });
        cb.addEventListener('click', function (e) {
            e.stopPropagation();
        });
    });

    document.querySelectorAll('.feedback-merge-checkbox').forEach(function (cb) {
        cb.closest('td')?.addEventListener('click', function (e) { e.stopPropagation(); });
    });
})();
</script>
