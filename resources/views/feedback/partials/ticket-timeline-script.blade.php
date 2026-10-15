@push('scripts')
<x-csp-script>
window.FeedbackTicketUI = (function () {
    const pendingFiles = [];

    function showCopyDone(btn) {
        const label = btn.querySelector('.feedback-copy-text-btn-label');
        const prevLabel = label ? label.textContent : '';
        btn.classList.add('text-emerald-700', 'border-emerald-200', 'bg-emerald-50');
        btn.disabled = true;
        if (label) {
            label.textContent = 'คัดลอกแล้ว';
        }
        if (typeof window.showAppToast === 'function') {
            window.showAppToast({ icon: 'success', title: 'คัดลอกเนื้อหาแล้ว', timer: 2000 });
        }
        setTimeout(function () {
            btn.classList.remove('text-emerald-700', 'border-emerald-200', 'bg-emerald-50');
            btn.disabled = false;
            if (label) {
                label.textContent = prevLabel || 'คัดลอก';
            }
        }, 2000);
    }

    function initCopyButtons(root) {
        (root || document).querySelectorAll('.feedback-copy-text-btn[data-copy-target]').forEach(function (btn) {
            if (btn.dataset.copyBound) {
                return;
            }
            btn.dataset.copyBound = '1';
            btn.addEventListener('click', function () {
                const target = document.getElementById(btn.dataset.copyTarget);
                if (!target) {
                    return;
                }
                const text = target.value || target.textContent || '';
                if (!text) {
                    return;
                }

                function onCopied() {
                    showCopyDone(btn);
                }

                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(onCopied).catch(function () {
                        target.classList.remove('sr-only');
                        target.focus();
                        target.select();
                        try {
                            document.execCommand('copy');
                            onCopied();
                        } catch (e) {
                            /* ignore */
                        }
                        target.classList.add('sr-only');
                    });
                    return;
                }

                target.classList.remove('sr-only');
                target.focus();
                target.select();
                try {
                    document.execCommand('copy');
                    onCopied();
                } catch (e) {
                    /* ignore */
                }
                target.classList.add('sr-only');
            });
        });
    }

    function initLightbox(root) {
        (root || document).querySelectorAll('.feedback-lightbox-trigger').forEach(function (btn) {
            if (btn.dataset.lbBound) return;
            btn.dataset.lbBound = '1';
            btn.addEventListener('click', function () {
                const src = btn.dataset.lightboxSrc;
                const title = btn.dataset.lightboxTitle || '';
                if (!src) return;
                Swal.fire({
                    imageUrl: src,
                    imageAlt: title,
                    title: title,
                    showConfirmButton: false,
                    showCloseButton: true,
                    width: 'auto',
                    padding: '1rem',
                    background: '#fff',
                });
            });
        });
    }

    function renderPendingPreviews() {
        const wrap = document.getElementById('feedback-pending-files');
        const input = document.getElementById('attachments');
        if (!wrap || !input) return;

        wrap.innerHTML = '';
        if (pendingFiles.length === 0) {
            wrap.classList.add('hidden');
            return;
        }
        wrap.classList.remove('hidden');

        pendingFiles.forEach(function (file, index) {
            const chip = document.createElement('div');
            chip.className = 'feedback-pending-thumb';
            if (file.type.startsWith('image/')) {
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                img.onload = function () { URL.revokeObjectURL(img.src); };
                chip.appendChild(img);
            } else {
                chip.className = 'flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs text-gray-700 max-w-[200px]';
                chip.innerHTML = '<i class="fas fa-file text-gray-400"></i><span class="truncate"></span>';
                chip.querySelector('span').textContent = file.name;
            }
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.innerHTML = '&times;';
            remove.title = 'ลบ';
            remove.addEventListener('click', function (e) {
                e.stopPropagation();
                pendingFiles.splice(index, 1);
                syncInputFiles();
                renderPendingPreviews();
            });
            if (file.type.startsWith('image/')) chip.appendChild(remove);
            else {
                const r = document.createElement('button');
                r.type = 'button';
                r.className = 'ml-2 text-red-600 hover:text-red-800';
                r.textContent = 'ลบ';
                r.addEventListener('click', function () {
                    pendingFiles.splice(index, 1);
                    syncInputFiles();
                    renderPendingPreviews();
                });
                chip.appendChild(r);
            }
            wrap.appendChild(chip);
        });
    }

    function syncInputFiles() {
        const input = document.getElementById('attachments');
        if (!input) return;
        const dt = new DataTransfer();
        pendingFiles.forEach(function (f) { dt.items.add(f); });
        input.files = dt.files;
    }

    function addPendingFiles(fileList) {
        const max = parseInt(document.getElementById('feedback-dropzone')?.dataset.max || '5', 10);
        const existing = parseInt(document.getElementById('feedback-dropzone')?.dataset.existing || '0', 10);
        const allowed = Math.max(0, max - existing);

        Array.from(fileList).forEach(function (file) {
            if (pendingFiles.length >= allowed) return;
            pendingFiles.push(file);
        });
        syncInputFiles();
        renderPendingPreviews();
    }

    function initDropzone() {
        const zone = document.getElementById('feedback-dropzone');
        const input = document.getElementById('attachments');
        const message = document.getElementById('message');
        if (!zone || !input) return;

        zone.addEventListener('click', function () { input.click(); });
        input.addEventListener('change', function () {
            addPendingFiles(input.files);
        });

        ['dragenter', 'dragover'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) {
                e.preventDefault();
                zone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) {
                e.preventDefault();
                zone.classList.remove('is-dragover');
            });
        });
        zone.addEventListener('drop', function (e) {
            if (e.dataTransfer?.files?.length) {
                addPendingFiles(e.dataTransfer.files);
            }
        });

        if (message) {
            message.addEventListener('paste', function (e) {
                const items = e.clipboardData?.items;
                if (!items) return;
                const files = [];
                for (let i = 0; i < items.length; i++) {
                    if (items[i].type.startsWith('image/')) {
                        const f = items[i].getAsFile();
                        if (f) files.push(f);
                    }
                }
                if (files.length) {
                    e.preventDefault();
                    addPendingFiles(files);
                }
            });
        }
    }

    function initReplyForm() {
        const form = document.getElementById('feedback-reply-form');
        if (!form || form.dataset.replyBound === '1') return;
        form.dataset.replyBound = '1';

        const thread = document.getElementById('feedback-thread');
        const submitBtn = document.getElementById('feedback-reply-submit');
        const statusWrap = document.querySelector('[data-ticket-status-wrap]');
        const sidebarCard = document.getElementById('ticket-sidebar-card');

        function parseActivityCount() {
            const fromForm = parseInt(form.dataset.activityCount || '0', 10);
            if (!Number.isNaN(fromForm) && fromForm >= 0) {
                return fromForm;
            }
            const countEl = document.getElementById('feedback-activity-count');
            if (!countEl) {
                return 0;
            }
            const match = (countEl.textContent || '').match(/(\d+)/);
            return match ? parseInt(match[1], 10) : 0;
        }

        async function verifyReplySaved(activityCountBefore) {
            const checkUrl = (form.dataset.replyCheckUrl || '').trim();
            if (!checkUrl) {
                return null;
            }

            const query = '?activity_count=' + encodeURIComponent(String(activityCountBefore));
            for (let attempt = 0; attempt < 6; attempt++) {
                if (attempt > 0) {
                    await new Promise(function (resolve) {
                        setTimeout(resolve, 1500);
                    });
                }
                try {
                    const checkResponse = await fetch(checkUrl + query, {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                        credentials: 'same-origin',
                    });
                    const checkData = await checkResponse.json().catch(function () {
                        return {};
                    });
                    if (checkResponse.ok && checkData.saved) {
                        return checkData;
                    }
                } catch (verifyErr) {
                    /* retry */
                }
            }

            return null;
        }

        function showReplySuccess(message, reload) {
            if (reload) {
                if (typeof window.showAppToast === 'function') {
                    window.showAppToast({
                        icon: 'success',
                        title: message || 'บันทึกเรียบร้อย — กำลังโหลดหน้าใหม่',
                        timer: 2500,
                    });
                }
                setTimeout(function () {
                    window.location.reload();
                }, 400);
                return;
            }

            if (typeof window.showAppToast === 'function') {
                window.showAppToast({
                    icon: 'success',
                    title: message || 'บันทึกเรียบร้อย',
                    timer: 4000,
                });
            } else {
                Swal.fire({
                    icon: 'success',
                    title: message || 'บันทึกเรียบร้อย',
                    toast: true,
                    position: 'bottom-end',
                    showConfirmButton: false,
                    showCloseButton: true,
                    timer: 4000,
                    timerProgressBar: true,
                });
            }
        }

        function applyReplyPayload(data) {
            document.getElementById('feedback-thread-empty')?.remove();

            if (data.activities_html && thread) {
                const timeline = thread.querySelector('.feedback-timeline') || thread;
                timeline.insertAdjacentHTML('beforeend', data.activities_html);
                const lastItem = timeline.lastElementChild;
                if (lastItem) {
                    lastItem.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
                initLightbox(thread);
            }

            if (data.status_html && statusWrap) {
                statusWrap.innerHTML = '<p class="text-xs font-medium text-gray-500 uppercase tracking-wide mb-2">สถานะปัจจุบัน</p>' + data.status_html;
            }
            if (data.sidebar_border && sidebarCard) {
                sidebarCard.classList.remove('border-l-amber-400', 'border-l-blue-500', 'border-l-emerald-500', 'border-l-gray-400', 'border-l-transparent');
                sidebarCard.classList.add(data.sidebar_border);
            }
            const assigneeWrap = document.getElementById('ticket-assignee-wrap');
            if (data.assignee_html && assigneeWrap) {
                assigneeWrap.outerHTML = data.assignee_html;
            }
            const countEl = document.getElementById('feedback-activity-count');
            if (countEl && data.activity_count !== undefined) {
                countEl.textContent = data.activity_count + ' รายการ';
                form.dataset.activityCount = String(data.activity_count);
            }
            const lastWrap = document.getElementById('ticket-last-activity-wrap');
            const lastAt = document.getElementById('ticket-last-activity-at');
            if (lastWrap && lastAt && data.last_activity_at) {
                lastWrap.classList.remove('hidden');
                lastAt.textContent = data.last_activity_at + ' น.';
            }

            form.querySelector('#message').value = '';
            const statusEl = form.querySelector('#status');
            const assigneeEl = form.querySelector('#assigned_to');
            if (statusEl) {
                statusEl.value = data.ticket_status || form.dataset.ticketStatus || statusEl.value;
                if (form.dataset.ticketStatus !== undefined) {
                    form.dataset.ticketStatus = statusEl.value;
                }
            }
            if (assigneeEl) {
                const assignee = data.ticket_assignee ?? form.dataset.ticketAssignee ?? '';
                assigneeEl.value = assignee !== '' && assignee !== null ? String(assignee) : '';
                if (data.ticket_assignee !== undefined) {
                    form.dataset.ticketAssignee = data.ticket_assignee ?? '';
                }
            }
            pendingFiles.length = 0;
            syncInputFiles();
            renderPendingPreviews();

            if (data.can_reply === false) {
                document.getElementById('reply-panel').innerHTML =
                    '<div class="border-t border-gray-200 bg-gray-50 px-5 py-4 text-sm text-gray-600 text-center"><i class="fas fa-lock mr-1 text-gray-400"></i> คำขอนี้ปิดเคสแล้ว</div>';
            }

            if (typeof window.loadNotifications === 'function') {
                window.loadNotifications();
            }
        }

        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            syncInputFiles();

            const formData = new FormData(form);
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
            const postUrl = (form.dataset.replyUrl || form.getAttribute('action') || '').trim();
            const activityCountBefore = parseActivityCount();

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>กำลังส่ง...';

            try {
                const response = await fetch(postUrl, {
                    method: 'POST',
                    body: formData,
                    redirect: 'manual',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                    },
                    credentials: 'same-origin',
                });

                if (response.type === 'opaqueredirect' || (response.status >= 300 && response.status < 400)) {
                    Swal.fire({
                        icon: 'error',
                        title: 'ส่งไม่สำเร็จ',
                        text: 'เซิร์ฟเวอร์เปลี่ยนเส้นทางคำขอ — กรุณารีเฟรชหน้าแล้วลองใหม่',
                    });
                    return;
                }

                const data = await response.json().catch(function () {
                    return {};
                });

                if (!response.ok || !data.success) {
                    const gatewayError = response.status === 502 || response.status === 503 || response.status === 504;
                    if (gatewayError || response.status === 0) {
                        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>กำลังตรวจสอบ...';
                        const verified = await verifyReplySaved(activityCountBefore);
                        if (verified) {
                            showReplySuccess('บันทึกแล้ว — กำลังโหลดหน้าใหม่', true);
                            return;
                        }
                    }

                    const errMsg = data.message
                        || (data.errors && Object.values(data.errors).flat()[0])
                        || (response.status === 405 ? 'คำขอถูกส่งผิดวิธี (405) — กรุณารีเฟรชหน้า (Ctrl+F5) แล้วลองใหม่' : null)
                        || (response.status === 419 ? 'เซสชันหมดอายุ — กรุณารีเฟรชหน้าแล้วลองใหม่' : null)
                        || (gatewayError ? 'เซิร์ฟเวอร์ตอบช้าเกินไป — ลองรีเฟรชหน้าเพื่อดูว่าบันทึกแล้วหรือยัง' : null)
                        || 'ไม่สามารถบันทึกได้';
                    Swal.fire({ icon: 'error', title: 'ส่งไม่สำเร็จ', text: errMsg });
                    return;
                }

                if (data.reload) {
                    showReplySuccess(data.message, true);
                    return;
                }

                applyReplyPayload(data);
                showReplySuccess(data.message, false);
            } catch (err) {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>กำลังตรวจสอบ...';
                const verified = await verifyReplySaved(parseActivityCount());
                if (verified) {
                    showReplySuccess('บันทึกแล้ว — กำลังโหลดหน้าใหม่', true);
                    return;
                }
                Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้' });
            } finally {
                submitBtn.disabled = false;
                if (submitBtn.innerHTML.indexOf('ตรวจสอบ') === -1) {
                    submitBtn.innerHTML = '<i class="fas fa-paper-plane mr-2"></i>ส่ง';
                }
            }
        });
    }

    return {
        init: function () {
            initLightbox(document);
            initCopyButtons(document);
            initDropzone();
            initReplyForm();
        },
    };
})();

(function () {
    function bootFeedbackTicketUi() {
        window.FeedbackTicketUI.init();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootFeedbackTicketUi);
    } else {
        bootFeedbackTicketUi();
    }
})();
</x-csp-script>
@endpush
