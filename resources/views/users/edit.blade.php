@extends('layouts.app')

@section('title', 'แก้ไขข้อมูลพนักงาน - TES Group')

@section('content')
@php
    $fc = 'w-full rounded-md border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = 'mb-2 block text-sm font-medium text-gray-700';
    $fh = 'mt-2 text-[11px] leading-relaxed text-gray-500';
    $fe = 'mt-1.5 text-sm text-red-600';
    $fg = 'gap-5';
@endphp
<div class="p-4 md:p-6">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h2 class="text-xl font-bold text-gray-900">แก้ไขข้อมูลพนักงาน</h2>
            <p class="truncate text-sm text-gray-600">{{ $user->display_name }} · {{ $user->uname }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('users.show', $user) }}"
               class="inline-flex items-center rounded-md bg-gray-600 px-3 py-2 text-sm font-medium text-white hover:bg-gray-700">
                <i class="fas fa-eye mr-1.5"></i>ดูข้อมูล
            </a>
            <a href="{{ route('users.index') }}"
               class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                <i class="fas fa-arrow-left mr-1.5"></i>กลับ
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-800">
            <i class="fas fa-check-circle mr-1"></i>{{ session('success') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
            <i class="fas fa-exclamation-circle mr-1"></i>{{ session('error') }}
        </div>
    @endif

    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm">
        <div class="border-b border-gray-200 bg-slate-50 px-4 py-3">
            <p class="text-sm text-gray-600">
                ช่องที่มี <span class="text-red-500">*</span> ต้องกรอก · แก้ไขแล้วกดบันทึกที่ด้านล่าง
            </p>
        </div>

        <form id="user-edit-form" action="{{ route('users.update', $user) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('partials.form-return-to')

            <div class="grid grid-cols-1 gap-6 p-5 xl:grid-cols-12 xl:gap-6 xl:p-6">
                <div class="space-y-6 xl:col-span-8">
                    @include('users.partials.edit-form-fields', compact(
                        'user', 'roles', 'departments', 'routeZones', 'factories',
                        'canAssignRoles', 'canAssignDepartments', 'canChangeUserCode', 'canChangeWorkRoutes',
                        'fc', 'fl', 'fh', 'fe', 'fg'
                    ))
                </div>

                <div class="space-y-4 xl:col-span-4">
                    @include('users.partials.edit-form-sidebar', compact(
                        'user', 'canChangeAccountStatus', 'canChangeMobileTrainingMode'
                    ))
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-gray-200 bg-gray-50/90 px-5 py-4 sm:flex-row sm:justify-end xl:px-6">
                <a href="{{ route('users.show', $user) }}"
                   class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    ยกเลิก
                </a>
                <button type="submit"
                        class="inline-flex items-center justify-center rounded-md bg-primary-600 px-4 py-2 text-sm font-medium text-white hover:bg-primary-700">
                    <i class="fas fa-save mr-1.5"></i>บันทึกการเปลี่ยนแปลง
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
@include('users.partials.form-qr-script')
@include('users.partials.uppercase-identifiers-script')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('partials.bind-phone-input-script')
@include('partials.validation-swal', [
    'validationSwalTitle' => 'ไม่สามารถบันทึกข้อมูลพนักงานได้',
    'validationSwalHint' => 'ตรวจสอบช่องที่มีเครื่องหมาย * และข้อความใต้ฟอร์ม',
])
<script>
(function () {
    var deptSearch = document.getElementById('department-search');
    if (deptSearch) {
        deptSearch.addEventListener('input', function () {
            var q = this.value.trim().toLowerCase();
            document.querySelectorAll('#department-list .department-item').forEach(function (row) {
                var hay = row.getAttribute('data-search') || '';
                row.classList.toggle('hidden', q !== '' && hay.indexOf(q) === -1);
            });
        });
    }

    var form = document.getElementById('user-edit-form');
    if (!form) {
        return;
    }

    form.addEventListener('submit', function (e) {
        var password = document.getElementById('password').value;
        var confirmPassword = document.getElementById('password_confirmation').value;

        if (password && password !== confirmPassword) {
            e.preventDefault();
            Swal.fire({
                title: 'รหัสผ่านไม่ตรงกัน',
                text: 'กรุณาตรวจสอบรหัสผ่านและยืนยันรหัสผ่านให้ตรงกัน',
                icon: 'warning'
            });
            return;
        }

        if (password && password.length < 8) {
            e.preventDefault();
            Swal.fire({
                title: 'รหัสผ่านไม่ถูกต้อง',
                text: 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร',
                icon: 'warning'
            });
            return;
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
                    title: 'เลือกโรoงกำจัด',
                    text: 'พนักงานเก็บขน/ขับรถ ต้องเลือกอย่างน้อยหนึ่งโรoงกำจัด',
                    icon: 'warning'
                });
            }
        }
    });

    @if(session('success'))
        Swal.fire({
            title: 'สำเร็จ!',
            text: @json(session('success')),
            icon: 'success',
            timer: 3000,
            showConfirmButton: false
        });
    @endif
})();
</script>
@endpush
