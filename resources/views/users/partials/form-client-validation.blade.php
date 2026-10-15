@push('scripts')
<x-csp-script>
(function () {
    var form = document.getElementById('user-edit-form') || document.getElementById('user-create-form');
    if (!form) {
        return;
    }

    // Avoid silent HTML5 failure on fields inside hidden tabs (Chrome blocks submit with no popup).
    form.setAttribute('novalidate', 'novalidate');

    function activatePanelFor(el) {
        if (!el || typeof window.userFormActivateTab !== 'function') {
            return;
        }
        var panel = el.closest('[data-user-form-panel]');
        if (panel) {
            window.userFormActivateTab(panel.getAttribute('data-user-form-panel'), false);
        }
    }

    function warn(title, text, focusEl) {
        activatePanelFor(focusEl);
        if (focusEl && typeof focusEl.focus === 'function') {
            setTimeout(function () {
                focusEl.focus({ preventScroll: false });
                if (typeof focusEl.select === 'function') {
                    try {
                        focusEl.select();
                    } catch (err) {}
                }
            }, 50);
        }
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                text: text,
                icon: 'warning',
                confirmButtonText: 'ตกลง',
            });
            return;
        }
        window.alert(title + '\n' + text);
    }

    form.addEventListener('submit', function (e) {
        var userCodeEl = document.getElementById('user_code');
        if (userCodeEl && !userCodeEl.disabled && !userCodeEl.readOnly) {
            var code = (userCodeEl.value || '').trim();
            if (code === '') {
                e.preventDefault();
                warn('ยังไม่ได้ใส่รหัสพนักงาน', 'กรุณากรอกรหัสพนักงานก่อนบันทึก (เช่น TESD003)', userCodeEl);
                return;
            }
        }

        var roleEl = document.getElementById('role_id');
        if (roleEl && roleEl.tagName === 'SELECT' && !roleEl.disabled) {
            if (!(roleEl.value || '').trim()) {
                e.preventDefault();
                warn('ยังไม่ได้เลือกบทบาท', 'กรุณาเลือกบทบาท/สิทธิ์ก่อนบันทึก', roleEl);
                return;
            }
        }

        var passwordEl = document.getElementById('password');
        var confirmEl = document.getElementById('password_confirmation');
        if (passwordEl && confirmEl) {
            var password = passwordEl.value;
            var confirmPassword = confirmEl.value;
            var isCreate = form.id === 'user-create-form';

            if (isCreate || password !== '') {
                if (password !== confirmPassword) {
                    e.preventDefault();
                    warn('รหัสผ่านไม่ตรงกัน', 'กรุณาตรวจสอบรหัสผ่านและยืนยันรหัสผ่านให้ตรงกัน', confirmEl);
                    return;
                }
                if (password.length < 8) {
                    e.preventDefault();
                    warn('รหัสผ่านไม่ถูกต้อง', 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร', passwordEl);
                    return;
                }
            }
        }

        var deptChecked = document.querySelectorAll('input[name="department_ids[]"]:checked').length;
        if (deptChecked < 1) {
            e.preventDefault();
            var deptBox = document.getElementById('department-list') || document.getElementById('department-search');
            warn('เลือกแผนก/ตำแหน่ง', 'กรุณาเลือกอย่างน้อยหนึ่งแผนกหรือตำแหน่ง', deptBox);
            return;
        }

        if (typeof window.userFormDepartmentIdsRequireWorkRoutes === 'function'
            && window.userFormDepartmentIdsRequireWorkRoutes()) {
            var routeChecked = document.querySelectorAll('input[name="route_zone_ids[]"]:checked').length;
            if (routeChecked < 1) {
                e.preventDefault();
                var routeBox = document.querySelector('input[name="route_zone_ids[]"]');
                warn('เลือกสายงาน', 'พนักงานเก็บขน/ขับรถ ต้องเลือกอย่างน้อยหนึ่งสายงาน', routeBox);
                return;
            }
            var factoryChecked = document.querySelectorAll('input[name="factory_ids[]"]:checked').length;
            if (factoryChecked < 1) {
                e.preventDefault();
                var factoryBox = document.querySelector('input[name="factory_ids[]"]');
                warn('เลือกโรงกำจัด', 'พนักงานเก็บขน/ขับรถ ต้องเลือกอย่างน้อยหนึ่งโรงกำจัด', factoryBox);
            }
        }
    });
})();
</x-csp-script>
@endpush
