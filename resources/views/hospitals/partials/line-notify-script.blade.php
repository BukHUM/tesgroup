@php
    $lineCreateMode = $lineCreateMode ?? false;
    $destroyUrlTemplate = (! $lineCreateMode && isset($hospital))
        ? route('hospitals.line-recipients.destroy', [$hospital->id, '__ID__'])
        : null;
@endphp
<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    const lineCreateMode = @json($lineCreateMode);
    const destroyUrlTemplate = @json($destroyUrlTemplate);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const list = document.getElementById('line-recipients-list');
    const lineSection = document.getElementById('line-notify-section');
    const hiddenStashInput = document.getElementById('line_recipients_json');
    const form = lineSection?.closest('form');
    const emptyListHint = 'ยังไม่มีผู้รับ — กด「ใช้รายนี้」จากรายการ LINE รอผูก';

    if (!lineSection || !list) return;

    const pendingStash = {};
    let localRecipients = [];

    function escapeHtml(text) {
        const d = document.createElement('div');
        d.textContent = text ?? '';
        return d.innerHTML;
    }

    function normalizeRecipientsArray(parsed) {
        if (Array.isArray(parsed)) {
            return parsed.filter(function (r) {
                return r && r.line_user_id;
            });
        }
        if (parsed && typeof parsed === 'object' && parsed.line_user_id) {
            return [parsed];
        }

        return [];
    }

    function lineProfileAvatarHtml(src, title, size) {
        if (!src) {
            return '<span class="' + size + ' flex shrink-0 items-center justify-center rounded-full bg-green-100 text-green-700"><i class="fab fa-line"></i></span>';
        }
        const t = escapeHtml(title || '');
        const s = escapeHtml(src);
        return '<button type="button" class="line-profile-lightbox ' + size + ' shrink-0 overflow-hidden rounded-full ring-2 ring-transparent transition hover:ring-primary-300 focus:outline-none focus:ring-2 focus:ring-primary-500" data-lightbox-src="' + s + '" data-lightbox-title="' + t + '" title="คลิกดูรูปใหญ่">'
            + '<img src="' + s + '" alt="' + t + '" class="' + size + ' rounded-full object-cover pointer-events-none" loading="lazy" referrerpolicy="no-referrer"></button>';
    }

    function syncLocalStashToForm() {
        if (!lineCreateMode || !hiddenStashInput) return;
        hiddenStashInput.value = JSON.stringify(localRecipients);
    }

    function recipientIdsSet() {
        const ids = new Set();
        if (lineCreateMode) {
            localRecipients.forEach(function (r) {
                if (r.line_user_id) ids.add(r.line_user_id);
            });
        } else {
            list.querySelectorAll('.line-recipient-item').forEach(function (li) {
                const id = li.dataset.lineUserId || '';
                if (id) ids.add(id);
            });
        }
        return ids;
    }

    function initLineProfileLightbox(root) {
        if (typeof window.initLineProfileLightbox === 'function') {
            window.initLineProfileLightbox(root);
            return;
        }
        (root || document).querySelectorAll('.line-profile-lightbox').forEach(function (btn) {
            if (btn.dataset.lbBound) return;
            btn.dataset.lbBound = '1';
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                const src = btn.getAttribute('data-lightbox-src') || '';
                const title = btn.getAttribute('data-lightbox-title') || '';
                if (!src || typeof Swal === 'undefined') return;
                const escapeAttr = function (value) {
                    return String(value)
                        .replace(/&/g, '&amp;')
                        .replace(/"/g, '&quot;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;');
                };
                Swal.fire({
                    title: title,
                    html: '<img src="' + escapeAttr(src) + '" alt="' + escapeAttr(title) + '" referrerpolicy="no-referrer" class="max-h-[80vh] max-w-full rounded-lg mx-auto">',
                    showConfirmButton: false,
                    showCloseButton: true,
                    width: 'auto',
                    padding: '1rem',
                    background: '#fff',
                });
            });
        });
    }

    function pendingDataFromRow(row) {
        if (!row) return null;
        return {
            line_user_id: row.getAttribute('data-line-user-id') || '',
            display_name: row.getAttribute('data-display-name') || '',
            line_picture_url: row.getAttribute('data-line-picture-url') || '',
            last_seen_at: row.getAttribute('data-last-seen-at') || '',
        };
    }

    function snapshotPendingFromDom() {
        document.querySelectorAll('.line-pending-item').forEach(function (row) {
            const data = pendingDataFromRow(row);
            if (data?.line_user_id) {
                pendingStash[data.line_user_id] = data;
            }
        });
    }

    function ensurePendingPanel() {
        document.getElementById('line-pending-empty-hint')?.remove();
        let panel = document.getElementById('line-pending-panel');
        if (panel) return panel;
        panel = document.createElement('div');
        panel.id = 'line-pending-panel';
        panel.className = 'rounded-md border border-gray-200 bg-white px-4 py-3';
        panel.className = 'mt-2 rounded-md border border-gray-200 bg-white px-4 py-3';
        panel.innerHTML = '<ul id="line-pending-list" class="max-h-40 space-y-3 overflow-y-auto text-sm text-gray-700"></ul>';
        const toolbar = document.getElementById('line-pending-toolbar');
        if (toolbar) {
            toolbar.insertAdjacentElement('afterend', panel);
        } else {
            const recipientsBox = lineSection.querySelector('.rounded-lg.border.border-gray-200.bg-white');
            if (recipientsBox) {
                lineSection.insertBefore(panel, recipientsBox);
            } else {
                lineSection.appendChild(panel);
            }
        }
        return panel;
    }

    function showPendingEmptyHint() {
        if (document.getElementById('line-pending-empty-hint')) {
            return;
        }
        const hint = document.createElement('div');
        hint.id = 'line-pending-empty-hint';
        hint.className = 'mt-2 rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-xs leading-relaxed text-amber-950';
        hint.innerHTML = '<p class="font-medium">ยังไม่มี LINE รอผูก</p>'
            + '<p class="mt-2">หลังลูกค้า Add Friend + ส่งข้อความ → กด「รีเฟรช」ด้านบน</p>';
        const toolbar = document.getElementById('line-pending-toolbar');
        if (toolbar) {
            toolbar.insertAdjacentElement('afterend', hint);
        } else {
            lineSection.appendChild(hint);
        }
    }

    function hidePendingEmptyHint() {
        document.getElementById('line-pending-empty-hint')?.remove();
    }

    function clearPendingListDom() {
        const pendingList = document.getElementById('line-pending-list');
        if (pendingList) {
            pendingList.innerHTML = '';
        }
    }

    function renderPendingFromServer(items) {
        const ids = recipientIdsSet();
        clearPendingListDom();
        hidePendingEmptyHint();

        let visibleCount = 0;
        (items || []).forEach(function (p) {
            if (!p?.line_user_id) return;
            pendingStash[p.line_user_id] = p;
            if (!ids.has(p.line_user_id)) {
                addPendingRow(p);
                visibleCount++;
            }
        });

        if (visibleCount === 0) {
            document.getElementById('line-pending-panel')?.remove();
            if (!items?.length) {
                showPendingEmptyHint();
            } else {
                hidePendingEmptyHint();
            }
        } else {
            hidePendingEmptyHint();
        }
        syncPendingPanelVisibility();
    }

    async function refreshPendingLinks() {
        const refreshUrl = lineSection?.dataset?.linePendingRefreshUrl;
        const btn = document.getElementById('line-pending-refresh-btn');
        const icon = document.getElementById('line-pending-refresh-icon');
        if (!refreshUrl || !btn) return;

        btn.disabled = true;
        if (icon) icon.classList.add('fa-spin');

        try {
            let url = refreshUrl;
            if (lineCreateMode) {
                const exclude = [...recipientIdsSet()];
                if (exclude.length) {
                    const qs = new URLSearchParams();
                    qs.set('exclude', exclude.join(','));
                    url += (url.includes('?') ? '&' : '?') + qs.toString();
                }
            }

            const res = await fetch(url, {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                throw new Error(firstValidationError(json) || json.message || 'โหลดรายการ LINE ไม่สำเร็จ');
            }

            renderPendingFromServer(json.pending || []);

            if (typeof Swal !== 'undefined') {
                const n = json.count ?? (json.pending || []).length;
                Swal.fire({
                    icon: n > 0 ? 'success' : 'info',
                    title: 'อัปเดตแล้ว',
                    text: n > 0
                        ? 'พบรายการรอผูก ' + n + ' รายการ (ไม่รวมที่ผูกแล้ว)'
                        : 'ยังไม่มี LINE รอผูก — รอลูกค้าทัก Official Account',
                    timer: 2200,
                    showConfirmButton: false,
                });
            }
        } catch (e) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'รีเฟรชไม่สำเร็จ', text: e.message });
            } else {
                alert(e.message);
            }
        } finally {
            btn.disabled = false;
            if (icon) icon.classList.remove('fa-spin');
        }
    }

    function addPendingRow(p) {
        if (!p?.line_user_id) return;
        if (recipientIdsSet().has(p.line_user_id)) return;

        let listEl = document.getElementById('line-pending-list');
        if (!listEl) {
            ensurePendingPanel();
            listEl = document.getElementById('line-pending-list');
        }
        if (!listEl) return;

        const uid = p.line_user_id;
        let exists = false;
        listEl.querySelectorAll('.line-pending-item').forEach(function (row) {
            if (row.getAttribute('data-line-user-id') === uid) {
                exists = true;
            }
        });
        if (exists) {
            return;
        }

        const li = document.createElement('li');
        li.className = 'line-pending-item flex flex-wrap items-center gap-3 rounded-md border border-gray-100 bg-gray-50/80 px-3 py-2.5';
        li.setAttribute('data-line-user-id', uid);
        li.setAttribute('data-display-name', p.display_name || '');
        li.setAttribute('data-line-picture-url', p.line_picture_url || '');
        li.setAttribute('data-last-seen-at', p.last_seen_at || '');
        const imgBlock = lineProfileAvatarHtml(p.line_picture_url, p.display_name || p.line_user_id, 'h-8 w-8');
        li.innerHTML = imgBlock
            + '<div class="min-w-0 flex-1"><p class="text-sm font-medium text-gray-900 truncate">' + escapeHtml(p.display_name || '(ยังดึงชื่อไม่ได้)') + '</p>'
            + '<code class="block truncate text-[11px] text-gray-500">' + escapeHtml(uid) + '</code></div>'
            + '<button type="button" class="line-use-pending shrink-0 text-xs font-medium text-primary-600 hover:underline" data-user-id="'
            + escapeHtml(uid) + '" data-display-name="' + escapeHtml(p.display_name || '') + '">ใช้รายนี้</button>';
        listEl.appendChild(li);
        initLineProfileLightbox(li);
    }

    function removePendingRow(lineUserId) {
        if (!lineUserId) return;
        const pendingList = document.getElementById('line-pending-list');
        if (!pendingList) return;
        pendingList.querySelectorAll('.line-pending-item').forEach(function (row) {
            if (row.getAttribute('data-line-user-id') === lineUserId) {
                row.remove();
            }
        });
        syncPendingPanelVisibility();
    }

    function syncPendingPanelVisibility() {
        const pendingList = document.getElementById('line-pending-list');
        const pendingPanel = document.getElementById('line-pending-panel');
        const ids = recipientIdsSet();

        Object.values(pendingStash).forEach(function (p) {
            if (p.line_user_id && !ids.has(p.line_user_id)) {
                addPendingRow(p);
            }
        });

        if (!pendingList || pendingList.querySelectorAll('.line-pending-item').length > 0) {
            return;
        }

        const hasStashedPending = Object.values(pendingStash).some(function (p) {
            return p.line_user_id && !ids.has(p.line_user_id);
        });

        if (!hasStashedPending && pendingPanel) {
            pendingPanel.remove();
        }
    }

    function pendingEntryFromRecipient(r) {
        if (!r?.line_user_id) return null;
        return {
            line_user_id: r.line_user_id,
            display_name: r.display_name || '',
            line_picture_url: r.line_picture_url || '',
            last_seen_at: '',
        };
    }

    function restorePendingFromStash(lineUserId, recipientFallback) {
        if (!lineUserId) return;
        const entry = pendingStash[lineUserId]
            || pendingEntryFromRecipient(recipientFallback);
        if (!entry) return;
        pendingStash[lineUserId] = entry;
        addPendingRow(entry);
    }

    async function handleUsePending(btn) {
        const userId = (btn.getAttribute('data-user-id') || '').trim();
        if (!userId) return;

        if (recipientIdsSet().has(userId)) {
            Swal.fire({ icon: 'info', title: 'มีในรายการแล้ว', text: 'ผู้รับ LINE นี้อยู่ในรายการแล้ว' });
            return;
        }

        const row = btn.closest('.line-pending-item');
        const data = pendingDataFromRow(row) || {
            line_user_id: userId,
            display_name: btn.getAttribute('data-display-name') || '',
            line_picture_url: row?.getAttribute('data-line-picture-url') || '',
            last_seen_at: row?.getAttribute('data-last-seen-at') || '',
        };
        pendingStash[userId] = data;

        if (lineCreateMode) {
            addLocalRecipient(userId, data.display_name || null, data.line_picture_url || null);
            return;
        }

        const storeUrl = lineSection?.dataset?.lineStoreUrl;
        if (!storeUrl) return;

        btn.disabled = true;
        try {
            const res = await fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({
                    line_user_id: userId,
                    display_name: data.display_name || null,
                    line_picture_url: data.line_picture_url || null,
                    role: 'primary',
                }),
            });
            const json = await res.json();
            if (!res.ok || !json.success) {
                throw new Error(firstValidationError(json) || 'เพิ่มผู้รับไม่สำเร็จ');
            }
            document.getElementById('line-recipients-empty')?.remove();
            appendRecipientRow(json.recipient, false);
            removePendingRow(json.recipient.line_user_id);
            delete pendingStash[json.recipient.line_user_id];
            syncPendingPanelVisibility();
        } catch (e) {
            Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: e.message });
        } finally {
            btn.disabled = false;
        }
    }

    function firstValidationError(data) {
        if (data.errors) {
            const first = Object.values(data.errors).flat()[0];
            if (first) return first;
        }
        return data.message || null;
    }

    function buildRecipientLi(r, isLocal) {
        const li = document.createElement('li');
        li.className = 'line-recipient-item' + (isLocal ? ' line-recipient-local' : '')
            + ' flex flex-wrap items-center justify-between gap-3 rounded-md border border-gray-100 bg-gray-50 px-3 py-2.5 text-sm';
        li.dataset.lineUserId = r.line_user_id;
        li.dataset.displayName = r.display_name || '';
        li.dataset.linePictureUrl = r.line_picture_url || '';
        if (!isLocal && r.id) {
            li.dataset.recipientId = String(r.id);
        }
        const imgHtml = lineProfileAvatarHtml(r.line_picture_url, r.display_name || r.line_user_id, 'h-8 w-8');
        const roleBadge = isLocal ? '' : '<span class="rounded bg-gray-200 px-1.5 py-0.5 text-xs">' + escapeHtml(r.role || 'primary') + '</span>';
        li.innerHTML = '<div class="flex min-w-0 items-center gap-2">' + imgHtml
            + '<div class="min-w-0"><span class="font-medium text-gray-900">' + escapeHtml(r.display_name || '—') + '</span>'
            + '<code class="block text-xs text-gray-500">' + escapeHtml(r.line_user_id) + '</code></div>'
            + roleBadge + '</div>'
            + '<button type="button" class="line-remove-recipient text-red-600 hover:text-red-800"><i class="fas fa-trash-alt"></i> ลบ</button>';
        const delBtn = li.querySelector('.line-remove-recipient');
        if (!isLocal && r.id && destroyUrlTemplate) {
            delBtn.dataset.url = destroyUrlTemplate.replace('__ID__', String(r.id));
        }
        bindRemove(delBtn);
        initLineProfileLightbox(li);
        return li;
    }

    function renderLocalRecipientsList() {
        if (!lineCreateMode) return;
        list.querySelectorAll('.line-recipient-item').forEach(function (el) {
            el.remove();
        });
        document.getElementById('line-recipients-empty')?.remove();

        if (localRecipients.length === 0) {
            const empty = document.createElement('li');
            empty.id = 'line-recipients-empty';
            empty.className = 'text-sm text-gray-500';
            empty.textContent = emptyListHint;
            list.appendChild(empty);
        } else {
            localRecipients.forEach(function (r) {
                list.appendChild(buildRecipientLi(r, true));
            });
        }
        syncLocalStashToForm();
    }

    function appendRecipientRow(r, isLocal) {
        document.getElementById('line-recipients-empty')?.remove();
        list.appendChild(buildRecipientLi(r, isLocal));
    }

    function loadInitialLocalRecipients() {
        const merged = new Map();

        list.querySelectorAll('.line-recipient-local').forEach(function (li) {
            const id = li.dataset.lineUserId || '';
            if (!id) return;
            merged.set(id, {
                line_user_id: id,
                display_name: li.dataset.displayName || null,
                line_picture_url: li.dataset.linePictureUrl || null,
                role: 'primary',
            });
        });

        if (hiddenStashInput?.value) {
            try {
                normalizeRecipientsArray(JSON.parse(hiddenStashInput.value)).forEach(function (r) {
                    merged.set(r.line_user_id, {
                        line_user_id: r.line_user_id,
                        display_name: r.display_name || null,
                        line_picture_url: r.line_picture_url || null,
                        role: r.role || 'primary',
                    });
                });
            } catch (e) {
                /* ignore */
            }
        }

        localRecipients = Array.from(merged.values());
        renderLocalRecipientsList();
    }

    function addLocalRecipient(lineUserId, displayName, pictureUrl) {
        if (localRecipients.some(function (r) { return r.line_user_id === lineUserId; })) {
            Swal.fire({ icon: 'warning', title: 'ซ้ำ', text: 'ผู้รับ LINE นี้อยู่ในรายการแล้ว' });
            return false;
        }
        localRecipients.push({
            line_user_id: lineUserId,
            display_name: displayName || null,
            line_picture_url: pictureUrl || null,
            role: 'primary',
        });
        renderLocalRecipientsList();
        removePendingRow(lineUserId);
        if (!pendingStash[lineUserId]) {
            pendingStash[lineUserId] = {
                line_user_id: lineUserId,
                display_name: displayName || '',
                line_picture_url: pictureUrl || '',
                last_seen_at: '',
            };
        }
        syncPendingPanelVisibility();
        return true;
    }

    function bindRemove(btn) {
        if (!btn || btn.dataset.removeBound) return;
        btn.dataset.removeBound = '1';
        btn.addEventListener('click', async function () {
            const li = btn.closest('li');
            const lineUserId = li?.dataset?.lineUserId || '';

            if (lineCreateMode || li?.classList.contains('line-recipient-local')) {
                const confirm = await Swal.fire({
                    title: 'ลบผู้รับ LINE?',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'ลบ',
                    cancelButtonText: 'ยกเลิก',
                });
                if (!confirm.isConfirmed) return;
                const removedRecipient = localRecipients.find(function (r) {
                    return r.line_user_id === lineUserId;
                });
                localRecipients = localRecipients.filter(function (r) {
                    return r.line_user_id !== lineUserId;
                });
                renderLocalRecipientsList();
                restorePendingFromStash(lineUserId, removedRecipient);
                syncPendingPanelVisibility();
                return;
            }

            const delUrl = btn.getAttribute('data-url');
            if (!delUrl) return;
            const confirm = await Swal.fire({
                title: 'ลบผู้รับ LINE?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'ลบ',
                cancelButtonText: 'ยกเลิก',
            });
            if (!confirm.isConfirmed) return;
            try {
                const res = await fetch(delUrl, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                });
                const data = await res.json();
                if (!res.ok || !data.success) throw new Error('ลบไม่สำเร็จ');
                const removedUserId = lineUserId;
                li?.remove();
                if (data.pending) {
                    pendingStash[data.pending.line_user_id] = data.pending;
                    addPendingRow(data.pending);
                }
                syncPendingPanelVisibility();
                if (list.querySelectorAll('li.line-recipient-item').length === 0) {
                    const empty = document.createElement('li');
                    empty.id = 'line-recipients-empty';
                    empty.className = 'text-sm text-gray-500';
                    empty.textContent = emptyListHint;
                    list.appendChild(empty);
                }
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: e.message });
            }
        });
    }

    snapshotPendingFromDom();

    document.getElementById('line-pending-refresh-btn')?.addEventListener('click', function () {
        refreshPendingLinks();
    });

    lineSection.addEventListener('click', function (e) {
        const btn = e.target.closest('.line-use-pending');
        if (btn) {
            e.preventDefault();
            handleUsePending(btn);
        }
    });

    initLineProfileLightbox(lineSection);
    document.querySelectorAll('.line-remove-recipient').forEach(bindRemove);

    if (lineCreateMode) {
        loadInitialLocalRecipients();
    }

    window.hospitalFormSyncLineRecipients = function () {
        if (lineCreateMode) {
            syncLocalStashToForm();
        }
    };

    function recipientsForTestPush() {
        const items = [];
        list.querySelectorAll('.line-recipient-item').forEach(function (li) {
            const id = li.dataset.lineUserId || '';
            if (!id) return;
            const name = (li.dataset.displayName || '').trim() || id;
            items.push({ id: id, name: name });
        });
        return items;
    }

    if (!lineCreateMode) {
        document.getElementById('line-test-push')?.addEventListener('click', async function () {
            const testUrl = lineSection?.dataset?.lineTestUrl;
            const recipients = recipientsForTestPush();
            if (!recipients.length) {
                Swal.fire({
                    icon: 'info',
                    title: 'ยังไม่มีผู้รับ',
                    text: 'กด「ใช้รายนี้」จากรายการ LINE รอผูกก่อน',
                });
                return;
            }

            let lineUserId = recipients[0].id;
            if (recipients.length > 1) {
                const options = {};
                recipients.forEach(function (r) {
                    options[r.id] = r.name;
                });
                const picked = await Swal.fire({
                    title: 'ทดสอบส่งถึง',
                    input: 'select',
                    inputOptions: options,
                    inputPlaceholder: 'เลือกผู้รับ',
                    showCancelButton: true,
                    confirmButtonText: 'ส่งทดสอบ',
                    cancelButtonText: 'ยกเลิก',
                });
                if (!picked.isConfirmed || !picked.value) return;
                lineUserId = picked.value;
            }

            try {
                const res = await fetch(testUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ line_user_id: lineUserId }),
                });
                const data = await res.json();
                Swal.fire({
                    icon: data.success ? 'success' : 'error',
                    title: data.success ? 'ส่งแล้ว' : 'ส่งไม่สำเร็จ',
                    text: data.success ? (data.message || '') : (firstValidationError(data) || data.message || ''),
                });
            } catch (e) {
                Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: e.message });
            }
        });
    }
});
</x-csp-script>
