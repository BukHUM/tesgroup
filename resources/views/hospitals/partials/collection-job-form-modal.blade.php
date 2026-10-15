<div id="collectionJobFormModal"
     class="fixed inset-0 z-[70] hidden"
     aria-hidden="true"
     role="dialog"
     aria-modal="true"
     aria-labelledby="collectionJobFormModalTitle">
    <div class="fixed inset-0 bg-gray-900/55 backdrop-blur-[1px]" data-dismiss-collection-job-modal></div>
    <div class="relative flex h-full flex-col">
        <div class="relative z-10 flex shrink-0 items-center justify-between border-b border-gray-200 bg-white px-4 py-3 shadow-sm sm:px-6">
            <div class="min-w-0 pr-4">
                <h3 id="collectionJobFormModalTitle" class="truncate text-lg font-semibold text-gray-900">รายการเก็บขน</h3>
                <p class="truncate text-sm text-gray-500">{{ $hospital->hospital_name }}</p>
            </div>
            <button type="button"
                    class="shrink-0 rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600"
                    data-dismiss-collection-job-modal
                    aria-label="ปิด">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>
        <div class="relative z-10 min-h-0 flex-1 bg-gray-100">
            <iframe id="collectionJobFormFrame"
                    title="ฟอร์มรายการเก็บขน"
                    class="h-full w-full border-0 bg-white"
                    src="about:blank"></iframe>
        </div>
    </div>
</div>

@push('scripts')
<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('collectionJobFormModal');
    const frame = document.getElementById('collectionJobFormFrame');
    const titleEl = document.getElementById('collectionJobFormModalTitle');
    if (!modal || !frame) {
        return;
    }

    let previousOverflow = '';

    function openModal(url, title) {
        if (titleEl && title) {
            titleEl.textContent = title;
        }
        frame.src = url;
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
        previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
    }

    function closeModal() {
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
        frame.src = 'about:blank';
        document.body.style.overflow = previousOverflow;
    }

    function finishAndReload(data) {
        closeModal();
        const go = function () {
            if (data.redirect) {
                window.location.assign(data.redirect);
            } else {
                window.location.reload();
            }
        };
        if (data.message && typeof Swal !== 'undefined') {
            Swal.fire({
                title: data.success === false ? 'ไม่สำเร็จ' : 'สำเร็จ',
                text: data.message,
                icon: data.success === false ? 'error' : 'success',
                confirmButtonText: 'ตกลง',
            }).then(go);
        } else {
            go();
        }
    }

    document.querySelectorAll('[data-open-collection-job-form]').forEach(function (trigger) {
        trigger.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            const url = trigger.getAttribute('data-url');
            const title = trigger.getAttribute('data-title') || 'รายการเก็บขน';
            if (url) {
                openModal(url, title);
            }
        });
    });

    modal.querySelectorAll('[data-dismiss-collection-job-modal]').forEach(function (el) {
        el.addEventListener('click', closeModal);
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    window.addEventListener('message', function (event) {
        if (!event.data || typeof event.data.type !== 'string') {
            return;
        }
        if (event.data.type === 'tes-tx-form-close') {
            closeModal();
            return;
        }
        if (event.data.type === 'tes-tx-form-saved') {
            finishAndReload(event.data);
        }
    });
});
</x-csp-script>
@endpush
