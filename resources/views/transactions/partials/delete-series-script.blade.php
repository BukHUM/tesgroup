<div id="tx-delete-modal" class="fixed inset-0 z-50 hidden" aria-modal="true" role="dialog">
    <div class="absolute inset-0 bg-gray-900/50" data-tx-delete-dismiss></div>
    <div class="relative flex min-h-full items-center justify-center p-4">
        <div class="w-full max-w-md rounded-xl bg-white shadow-xl ring-1 ring-gray-200">
            <div class="border-b border-gray-100 px-5 py-4">
                <h3 class="text-lg font-semibold text-gray-900">ยืนยันการลบ</h3>
                <p class="mt-1 text-sm text-gray-600">ต้องการลบรายการนี้อย่างไร?</p>
            </div>
            <form id="tx-delete-form" method="POST"
                  action="{{ ($dynamic ?? false) ? '#' : route('transactions.destroy', $transaction) }}"
                  class="px-5 py-4 space-y-3">
                @csrf
                @method('DELETE')
                @include('partials.form-return-to')
                <input type="hidden" name="delete_scope" id="tx_delete_scope" value="single">

                <div id="tx-delete-series-options" class="space-y-3 {{ ($dynamic ?? false) ? 'hidden' : '' }}">
                    @if($dynamic ?? false)
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 p-3">
                            <input type="radio" name="tx_delete_scope_choice" value="single" class="mt-1" checked>
                            <span class="text-sm">ลบเฉพาะรายการนี้</span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 p-3">
                            <input type="radio" name="tx_delete_scope_choice" value="this_and_following" class="mt-1">
                            <span class="text-sm">ลบรายการนี้และที่เหลือ (ข้ามรายการที่ลบไม่ได้)</span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-red-200 bg-red-50/50 p-3">
                            <input type="radio" name="tx_delete_scope_choice" value="entire_series" class="mt-1">
                            <span class="text-sm">ลบทั้งชุดล่วงหน้า (ข้ามรายการที่ลบไม่ได้)</span>
                        </label>
                    @elseif($hasSeries ?? false)
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 p-3">
                            <input type="radio" name="tx_delete_scope_choice" value="single" class="mt-1" checked>
                            <span class="text-sm">ลบเฉพาะรายการนี้</span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-gray-200 p-3">
                            <input type="radio" name="tx_delete_scope_choice" value="this_and_following" class="mt-1">
                            <span class="text-sm">ลบรายการนี้และที่เหลือ (ข้ามรายการที่ลบไม่ได้)</span>
                        </label>
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-red-200 bg-red-50/50 p-3">
                            <input type="radio" name="tx_delete_scope_choice" value="entire_series" class="mt-1">
                            <span class="text-sm">ลบทั้งชุดล่วงหน้า (ข้ามรายการที่ลบไม่ได้)</span>
                        </label>
                    @else
                        <p class="text-sm text-gray-700">รายการนี้จะถูกลบถาวร</p>
                    @endif
                </div>

                <p id="tx-delete-single-msg" class="{{ ($dynamic ?? false) ? 'text-sm text-gray-700' : 'hidden' }}">
                    รายการนี้จะถูกลบถาวร
                </p>

                <div id="tx-delete-status" class="hidden rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900" role="status" aria-live="polite">
                    <div class="flex items-start gap-3">
                        <i class="fas fa-spinner fa-spin mt-0.5 text-blue-600" aria-hidden="true"></i>
                        <div>
                            <p class="font-medium">กำลังลบรายการ…</p>
                            <p id="tx-delete-status-detail" class="mt-1 text-blue-800/80">กรุณารอสักครู่ อย่าปิดหน้าต่างนี้</p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-col-reverse gap-2 border-t border-gray-100 pt-4 sm:flex-row sm:justify-end">
                    <button type="button" class="rounded-lg border border-gray-300 px-4 py-2 text-sm" data-tx-delete-dismiss>ยกเลิก</button>
                    <button type="submit" id="tx-delete-submit" class="inline-flex items-center justify-center rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white hover:bg-red-700 disabled:cursor-not-allowed disabled:opacity-70">
                        <span id="tx-delete-submit-label">ลบ</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('tx-delete-modal');
    const form = document.getElementById('tx-delete-form');
    const scopeInput = document.getElementById('tx_delete_scope');
    const seriesOptions = document.getElementById('tx-delete-series-options');
    const singleMsg = document.getElementById('tx-delete-single-msg');
    const deleteStatus = document.getElementById('tx-delete-status');
    const deleteStatusDetail = document.getElementById('tx-delete-status-detail');
    const submitBtn = document.getElementById('tx-delete-submit');
    const submitLabel = document.getElementById('tx-delete-submit-label');
    const isDynamic = {{ ($dynamic ?? false) ? 'true' : 'false' }};
    let isDeleting = false;
    if (!modal || !form) return;

    function deleteStatusMessage(scope) {
        if (scope === 'entire_series') {
            return 'กำลังลบทั้งชุดล่วงหน้า อาจใช้เวลาหลายวินาที';
        }
        if (scope === 'this_and_following') {
            return 'กำลังลบรายการนี้และรายการถัดไป';
        }
        return 'กำลังลบรายการนี้ กรุณารอสักครู่';
    }

    function lockFormInputs() {
        form.querySelectorAll('input:not([type="hidden"])').forEach(function (el) {
            el.disabled = true;
        });
    }

    function unlockFormInputs() {
        form.querySelectorAll('input:not([type="hidden"])').forEach(function (el) {
            el.disabled = false;
        });
    }

    function resetDeletingState() {
        isDeleting = false;
        if (deleteStatus) {
            deleteStatus.classList.add('hidden');
        }
        unlockFormInputs();
        modal.querySelectorAll('[data-tx-delete-dismiss]').forEach(function (el) {
            el.disabled = false;
        });
        if (submitBtn) {
            submitBtn.disabled = false;
        }
        if (submitLabel) {
            submitLabel.textContent = 'ลบ';
        }
    }

    function setDeletingState(scope) {
        isDeleting = true;
        if (deleteStatus) {
            deleteStatus.classList.remove('hidden');
        }
        if (deleteStatusDetail) {
            deleteStatusDetail.textContent = deleteStatusMessage(scope);
        }
        lockFormInputs();
        modal.querySelectorAll('[data-tx-delete-dismiss]').forEach(function (el) {
            el.disabled = true;
        });
        if (submitBtn) {
            submitBtn.disabled = true;
        }
        if (submitLabel) {
            submitLabel.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>กำลังลบ…';
        }
    }

    function closeModal() {
        if (isDeleting) {
            return;
        }
        resetDeletingState();
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function setScopeVisibility(hasSeries, defaultScope) {
        if (!seriesOptions || !singleMsg) return;
        let scope = defaultScope || 'single';
        if (hasSeries) {
            seriesOptions.classList.remove('hidden');
            singleMsg.classList.add('hidden');
            const radios = seriesOptions.querySelectorAll('input[name="tx_delete_scope_choice"]');
            let matched = false;
            radios.forEach(function (radio) {
                if (radio.value === scope) {
                    radio.checked = true;
                    matched = true;
                }
            });
            if (!matched) {
                const singleRadio = seriesOptions.querySelector('input[value="single"]');
                if (singleRadio) singleRadio.checked = true;
            }
        } else {
            seriesOptions.classList.add('hidden');
            singleMsg.classList.remove('hidden');
            scope = 'single';
        }
        if (scopeInput) {
            scopeInput.value = scope;
        }
    }

    window.openTxDeleteModal = function (options) {
        resetDeletingState();
        if (isDynamic && options && options.destroyUrl) {
            form.action = options.destroyUrl;
            setScopeVisibility(!!options.hasSeries, options.defaultScope);
        } else if (options && options.defaultScope) {
            setScopeVisibility(true, options.defaultScope);
        }
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    };

    window.openTxDeleteEntireSeries = function (destroyUrl) {
        openTxDeleteModal({
            destroyUrl: destroyUrl,
            hasSeries: true,
            defaultScope: 'entire_series',
        });
    };

    modal.querySelectorAll('[data-tx-delete-dismiss]').forEach(function (el) {
        el.addEventListener('click', closeModal);
    });

    form.addEventListener('submit', function (event) {
        if (isDeleting) {
            event.preventDefault();
            return;
        }

        const checked = document.querySelector('input[name="tx_delete_scope_choice"]:checked');
        if (checked && scopeInput) {
            scopeInput.value = checked.value;
        }

        const scope = checked ? checked.value : (scopeInput ? scopeInput.value : 'single');
        setDeletingState(scope);

        if (!isDynamic) {
            return;
        }

        event.preventDefault();
        const body = new FormData(form);
        body.append('return_to', window.location.href);
        new URLSearchParams(window.location.search).forEach(function (value, key) {
            if (key !== 'return_to') body.append(key, value);
        });

        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

        fetch(form.action, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body,
            credentials: 'same-origin',
        })
        .then(async function (response) {
            const data = await response.json().catch(function () { return {}; });
            if (!response.ok || data.success === false) {
                throw new Error(data.message || 'ไม่สามารถลบได้');
            }
            return data;
        })
        .then(function (data) {
            closeModal();
            const go = function () { window.location.assign(data.redirect || window.location.href); };
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'สำเร็จ!',
                    text: data.message || 'ลบเรียบร้อยแล้ว',
                    icon: 'success',
                    confirmButtonText: 'ตกลง',
                }).then(go);
            } else {
                go();
            }
        })
        .catch(function (error) {
            resetDeletingState();
            if (typeof Swal !== 'undefined') {
                Swal.fire({ title: 'เกิดข้อผิดพลาด!', text: error.message || 'ไม่สามารถลบได้', icon: 'error' });
            } else {
                alert(error.message || 'ไม่สามารถลบได้');
            }
        });
    });
})();
</script>
@endpush
