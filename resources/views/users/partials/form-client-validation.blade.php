@push('scripts')
<script>
(function () {
    var form = document.getElementById('user-edit-form') || document.getElementById('user-create-form');
    if (!form) {
        return;
    }

    form.addEventListener('submit', function (e) {
        var passwordEl = document.getElementById('password');
        var confirmEl = document.getElementById('password_confirmation');
        if (!passwordEl || !confirmEl) {
            return;
        }

        var password = passwordEl.value;
        var confirmPassword = confirmEl.value;
        var isCreate = form.id === 'user-create-form';

        if (isCreate || password !== '') {
            if (password !== confirmPassword) {
                e.preventDefault();
                Swal.fire({
                    title: 'รหัสผ่านไม่ตรงกัน',
                    text: 'กรุณาตรวจสอบรหัสผ่านและยืนยันรหัสผ่านให้ตรงกัน',
                    icon: 'warning'
                });
                return;
            }
            if (password.length < 8) {
                e.preventDefault();
                Swal.fire({
                    title: 'รหัสผ่านไม่ถูกต้อง',
                    text: 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร',
                    icon: 'warning'
                });
                return;
            }
        }

        var deptChecked = document.querySelectorAll('input[name="department_ids[]"]:checked').length;
        if (deptChecked < 1) {
            e.preventDefault();
            Swal.fire({
                title: 'เลือกแผนก/ตำแหน่ง',
                text: 'กรุณาเลือกอย่างน้อยหนึ่งแผนกหรือตำแหน่ง',
                icon: 'warning'
            });
            return;
        }

        if (typeof window.userFormDepartmentIdsRequireWorkRoutes === 'function'
            && window.userFormDepartmentIdsRequireWorkRoutes()) {
            var routeChecked = document.querySelectorAll('input[name="route_zone_ids[]"]:checked').length;
            if (routeChecked < 1) {
                e.preventDefault();
                Swal.fire({
                    title: 'เลือกสายงาน',
                    text: 'พนักงานเก็บขน/ขับรถ ต้องเลือกอย่างน้อยหนึ่งสายงาน',
                    icon: 'warning'
                });
                return;
            }
            var factoryChecked = document.querySelectorAll('input[name="factory_ids[]"]:checked').length;
            if (factoryChecked < 1) {
                e.preventDefault();
                Swal.fire({
                    title: 'เลือกโรงกำจัด',
                    text: 'พนักงานเก็บขน/ขับรถ ต้องเลือกอย่างน้อยหนึ่งโรงกำจัด',
                    icon: 'warning'
                });
            }
        }
    });
})();
</script>
@endpush
