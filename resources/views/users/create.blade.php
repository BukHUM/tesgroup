@extends('layouts.app')

@section('title', 'เพิ่มผู้ใช้งานใหม่ - TES Group')

@section('content')
@php
    $fc = 'w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = 'mb-1.5 block text-sm font-medium text-gray-700';
    $fh = 'mt-1 text-[11px] leading-relaxed text-gray-500';
    $fe = 'mt-1 text-sm text-red-600';
    $fg = 'gap-4';
    $user = null;
    $canAssignDepartments = true;
    $canChangeWorkRoutes = true;
    $canChangeUserCode = true;
    $canChangeAccountStatus = true;
    $canChangeMobileTrainingMode = true;
@endphp
@include('users.partials.form-tabs-styles')

<div class="user-form-page p-4 md:p-6">
    <div class="user-page-header">
        <div>
            <h2 class="text-xl font-bold text-gray-900">เพิ่มผู้ใช้งานใหม่</h2>
            <p class="text-sm text-gray-600">กรอกข้อมูลตามแท็บ — บันทึกได้ตลอดจากแถบด้านล่าง</p>
        </div>
        <div class="user-page-actions">
        <a href="{{ route('users.index') }}"
           class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
            <i class="fas fa-arrow-left mr-1.5"></i>กลับ
        </a>
        </div>
    </div>

    @if(session('error'))
        <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800">
            <i class="fas fa-exclamation-circle mr-1"></i>{{ session('error') }}
        </div>
    @endif

    <div class="user-form-shell">
        <form id="user-create-form" class="block" action="{{ route('users.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @include('partials.form-return-to', ['fallback' => route('users.index', session('users.index.last_query', []))])

            <div class="user-form-layout user-form-layout--padded p-0 xl:p-5">
                <div class="user-form-layout__main">
                    @include('users.partials.form-main-fields', compact(
                        'user', 'roles', 'departments', 'routeZones', 'factories',
                        'canAssignRoles', 'canAssignDepartments', 'canChangeUserCode', 'canChangeWorkRoutes',
                        'fc', 'fl', 'fh', 'fe', 'fg'
                    ) + ['isCreate' => true])
                </div>

                <div class="user-form-layout__sidebar user-form-sidebar-stack">
                    @include('users.partials.form-sidebar', [
                        'user' => null,
                        'isCreate' => true,
                        'canChangeAccountStatus' => true,
                        'canChangeMobileTrainingMode' => true,
                    ])
                </div>
            </div>

            <div class="user-form-sticky-actions">
                <div class="user-form-sticky-actions__inner">
                <a href="{{ route('users.index') }}"
                   class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">
                    ยกเลิก
                </a>
                <button type="submit"
                        class="inline-flex items-center justify-center rounded-md bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700">
                    <i class="fas fa-save mr-1.5"></i>บันทึกข้อมูล
                </button>
                </div>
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
@include('users.partials.form-client-validation')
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

    @if(session('success'))
        Swal.fire({ title: 'สำเร็จ!', text: @json(session('success')), icon: 'success', timer: 3000 });
    @endif
    @if(session('error'))
        Swal.fire({ title: 'เกิดข้อผิดพลาด', text: @json(session('error')), icon: 'error' });
    @endif
})();
</script>
@endpush
