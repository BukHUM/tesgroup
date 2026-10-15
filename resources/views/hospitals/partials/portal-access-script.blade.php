<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    const panel = document.getElementById('portal-access-panel');
    if (!panel) return;

    const indexUrl = panel.dataset.indexUrl;
    const storeUrl = panel.dataset.storeUrl;
    const baseUrl = panel.dataset.baseUrl || '';
    const listEl = document.getElementById('portal-access-list');
    const form = document.getElementById('portal-access-form');
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    if (!indexUrl || !listEl) return;

    async function loadList() {
        listEl.textContent = 'กำลังโหลด...';
        try {
            const res = await fetch(indexUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
            const data = await res.json();
            const rows = data.access || [];
            if (!rows.length) {
                listEl.innerHTML = '<p class="text-gray-500">ยังไม่มีสิทธิ์ Web</p>';
                return;
            }
            listEl.innerHTML = '<ul class="divide-y divide-gray-200 rounded-lg border border-gray-200 bg-white">' +
                rows.map(r => `
                    <li class="flex flex-wrap items-center justify-between gap-2 px-3 py-2">
                        <div>
                            <p class="font-medium text-gray-900">${escapeHtml(r.email || r.line_user_id || '—')}</p>
                            <p class="text-xs text-gray-500">${r.display_name ? escapeHtml(r.display_name) + ' · ' : ''}${r.is_active ? 'ใช้งาน' : 'ปิดแล้ว'} · เข้าล่าสุด ${r.last_login_at || '—'}</p>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" data-toggle-id="${r.id}" class="text-xs text-amber-700 hover:underline">${r.is_active ? 'ปิด' : 'เปิด'}</button>
                            <button type="button" data-delete-id="${r.id}" class="text-xs text-red-600 hover:underline">ลบ</button>
                        </div>
                    </li>
                `).join('') + '</ul>';
            bindRowActions();
        } catch (e) {
            listEl.textContent = 'โหลดไม่สำเร็จ';
        }
    }

    function escapeHtml(s) {
        return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
    }

    function bindRowActions() {
        listEl.querySelectorAll('[data-toggle-id]').forEach(btn => {
            btn.addEventListener('click', async () => {
                const id = btn.dataset.toggleId;
                await fetch(`${baseUrl}/${id}/toggle`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                loadList();
            });
        });
        listEl.querySelectorAll('[data-delete-id]').forEach(btn => {
            btn.addEventListener('click', async () => {
                if (!confirm('ลบสิทธิ์พอร์ทัลนี้?')) return;
                const id = btn.dataset.deleteId;
                await fetch(`${baseUrl}/${id}`, {
                    method: 'DELETE',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                loadList();
            });
        });
    }

    document.getElementById('portal-access-submit-btn')?.addEventListener('click', async () => {
        const email = String(document.getElementById('portal_email')?.value || '').trim();
        const password = String(document.getElementById('portal_password')?.value || '').trim();
        const displayName = String(document.getElementById('portal_display_name')?.value || '').trim();
        if (!email || !password) {
            alert('กรุณากรอกอีเมลและรหัสผ่านก่อนเพิ่มสิทธิ์');
            return;
        }
        if (password.length < 8) {
            alert('รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร');
            return;
        }
        const body = {
            email: email,
            password: password,
            display_name: displayName || null,
        };
        const res = await fetch(storeUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(body),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.success === false) {
            alert(data.message || 'ไม่สามารถเพิ่มสิทธิ์ได้');
            return;
        }
        document.getElementById('portal_email').value = '';
        document.getElementById('portal_password').value = '';
        document.getElementById('portal_display_name').value = '';
        loadList();
    });

    loadList();
});
</x-csp-script>
