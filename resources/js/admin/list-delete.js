import { csrfToken } from './csrf';

export function initListDelete() {
    window.submitListDelete = function submitListDelete(options) {
        const opts = Object.assign({
            url: '',
            method: 'POST',
            useMethodSpoof: true,
            confirmTitle: 'ยืนยันการลบ',
            confirmText: 'คุณแน่ใจหรือไม่ที่จะลบรายการนี้?',
            successTitle: 'สำเร็จ!',
        }, options || {});

        if (!opts.url) return;

        const run = () => {
            const body = new FormData();
            if (opts.useMethodSpoof) {
                body.append('_method', 'DELETE');
            }
            body.append('return_to', window.location.href);
            new URLSearchParams(window.location.search).forEach((value, key) => {
                if (key !== 'return_to') body.append(key, value);
            });

            fetch(opts.url, {
                method: opts.method,
                headers: {
                    'X-CSRF-TOKEN': csrfToken(),
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body,
                credentials: 'same-origin',
            })
                .then(async (response) => {
                    const data = await response.json().catch(() => ({}));
                    if (!response.ok || data.success === false) {
                        throw new Error(data.message || 'ไม่สามารถลบได้');
                    }
                    return data;
                })
                .then((data) => {
                    const go = () => window.location.assign(data.redirect || window.location.href);
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            title: opts.successTitle,
                            text: data.message || 'ลบเรียบร้อยแล้ว',
                            icon: 'success',
                            confirmButtonText: 'ตกลง',
                        }).then(go);
                    } else {
                        go();
                    }
                })
                .catch((error) => {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ title: 'เกิดข้อผิดพลาด!', text: error.message || 'ไม่สามารถลบได้', icon: 'error' });
                    } else {
                        alert(error.message || 'ไม่สามารถลบได้');
                    }
                });
        };

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: opts.confirmTitle,
                text: opts.confirmText,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'ลบ',
                cancelButtonText: 'ยกเลิก',
            }).then((result) => { if (result.isConfirmed) run(); });
        } else if (confirm(opts.confirmText)) {
            run();
        }
    };
}
