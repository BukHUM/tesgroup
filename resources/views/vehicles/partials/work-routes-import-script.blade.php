<x-csp-script>
(function () {
    const modal = document.getElementById('vehicle-work-routes-import-modal');
    const openBtn = document.getElementById('vehicle-work-routes-import-open-btn');
    const fileInput = document.getElementById('vehicle_work_routes_import_file');
    const formFileInput = document.getElementById('vehicle_work_routes_import_form_file');
    const checkBtn = document.getElementById('vehicle-work-routes-import-check-btn');
    const submitBtn = document.getElementById('vehicle-work-routes-import-submit-btn');
    const form = document.getElementById('vehicle-work-routes-import-form');
    const previewBox = document.getElementById('vehicle-work-routes-import-preview');
    const previewTableWrap = document.getElementById('vehicle-work-routes-import-preview-table-wrap');
    const previewBody = document.getElementById('vehicle-work-routes-import-preview-body');
    const emptyNote = document.getElementById('vehicle-work-routes-import-empty-note');
    const errorEl = document.getElementById('vehicle-work-routes-import-error');
    const previewUrl = @json(route('vehicles.import.preview'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    if (!modal || !openBtn) {
        return;
    }

    function openModal() {
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        resetState();
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        resetState();
    }

    function resetState() {
        if (fileInput) {
            fileInput.value = '';
        }
        if (formFileInput) {
            formFileInput.value = '';
        }
        previewBox?.classList.add('hidden');
        previewTableWrap?.classList.add('hidden');
        emptyNote?.classList.add('hidden');
        errorEl?.classList.add('hidden');
        if (errorEl) {
            errorEl.textContent = '';
        }
        if (previewBody) {
            previewBody.innerHTML = '';
        }
        if (submitBtn) {
            submitBtn.disabled = true;
        }
    }

    function setCounts(data) {
        document.getElementById('vehicle-work-routes-import-update-count').textContent = String(data.update_count ?? 0);
        document.getElementById('vehicle-work-routes-import-skipped-count').textContent = String(data.skipped_same ?? 0);
        document.getElementById('vehicle-work-routes-import-not-found-count').textContent = String(data.not_found ?? 0);
        document.getElementById('vehicle-work-routes-import-no-routes-count').textContent = String(data.skipped_no_routes ?? 0);
        document.getElementById('vehicle-work-routes-import-unresolved-count').textContent = String(data.unresolved_routes ?? 0);
    }

    function renderPreviewRows(rows) {
        if (!previewBody) {
            return;
        }

        previewBody.innerHTML = '';
        rows.forEach((row) => {
            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="px-3 py-2 font-medium text-gray-900">${escapeHtml(row.car_no ?? '')}</td>
                <td class="px-3 py-2 text-gray-600">${escapeHtml((row.from_routes || []).join(', ') || '—')}</td>
                <td class="px-3 py-2 text-primary-700">${escapeHtml((row.to_routes || []).join(', ') || '—')}</td>
            `;
            previewBody.appendChild(tr);
        });
    }

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    async function runPreview() {
        const file = fileInput?.files?.[0];
        if (!file) {
            errorEl?.classList.remove('hidden');
            if (errorEl) {
                errorEl.textContent = 'กรุณาเลือกไฟล์ Excel ก่อน';
            }
            return;
        }

        errorEl?.classList.add('hidden');
        checkBtn.disabled = true;
        checkBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>กำลังตรวจสอบ…';

        const formData = new FormData();
        formData.append('file', file);
        formData.append('_token', csrfToken);

        try {
            const response = await fetch(previewUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            const data = await response.json();

            if (!response.ok) {
                const message = data?.message
                    || data?.errors?.file?.[0]
                    || 'ไม่สามารถตรวจสอบไฟล์ได้';
                throw new Error(message);
            }

            previewBox?.classList.remove('hidden');
            setCounts(data);

            const rows = Array.isArray(data.preview) ? data.preview : [];
            if (rows.length > 0) {
                previewTableWrap?.classList.remove('hidden');
                emptyNote?.classList.add('hidden');
                renderPreviewRows(rows);
            } else {
                previewTableWrap?.classList.add('hidden');
                emptyNote?.classList.remove('hidden');
            }

            if (formFileInput) {
                const transfer = new DataTransfer();
                transfer.items.add(file);
                formFileInput.files = transfer.files;
            }

            if (submitBtn) {
                submitBtn.disabled = (data.update_count ?? 0) === 0;
            }
        } catch (error) {
            errorEl?.classList.remove('hidden');
            if (errorEl) {
                errorEl.textContent = error.message || 'เกิดข้อผิดพลาดในการตรวจสอบไฟล์';
            }
            if (submitBtn) {
                submitBtn.disabled = true;
            }
        } finally {
            checkBtn.disabled = false;
            checkBtn.innerHTML = '<i class="fas fa-search mr-2"></i>ตรวจสอบไฟล์';
        }
    }

    openBtn.addEventListener('click', openModal);

    modal.querySelectorAll('[data-dismiss-vehicle-work-routes-import]').forEach((el) => {
        el.addEventListener('click', closeModal);
    });

    checkBtn?.addEventListener('click', runPreview);

    form?.addEventListener('submit', function (e) {
        if (!formFileInput?.files?.length) {
            e.preventDefault();
            errorEl?.classList.remove('hidden');
            if (errorEl) {
                errorEl.textContent = 'กรุณาตรวจสอบไฟล์ก่อนยืนยันนำเข้า';
            }
            return;
        }

        if (!confirm('ยืนยันนำเข้าสายงานรถตามผลการตรวจสอบ?')) {
            e.preventDefault();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });
})();
</x-csp-script>
