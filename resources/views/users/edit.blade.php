@extends('layouts.app')

@section('title', 'แก้ไขข้อมูลพนักงาน - TES Group')

@section('content')
@php
    $fc = 'w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm transition focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500';
    $fl = 'mb-1.5 block text-sm font-medium text-gray-700';
    $fh = 'mt-1 text-[11px] leading-relaxed text-gray-500';
    $fe = 'mt-1 text-sm text-red-600';
    $fg = 'gap-4';
@endphp
@include('users.partials.form-tabs-styles')

<div class="user-form-page p-4 md:p-6">
    <div class="user-page-header">
        <div class="min-w-0">
            <h2 class="text-xl font-bold text-gray-900">แก้ไขข้อมูลพนักงาน</h2>
            <p class="truncate text-sm text-gray-600">{{ $user->display_name }} · {{ $user->user_code ?: $user->uname }}</p>
        </div>
        <div class="user-page-actions">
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

    <div class="user-form-shell">
        <form id="user-edit-form" class="block" action="{{ route('users.update', $user) }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')
            @include('partials.form-return-to')

            <div class="user-form-layout user-form-layout--padded p-0 xl:p-5">
                <div class="user-form-layout__main">
                    @include('users.partials.edit-form-fields', compact(
                        'user', 'roles', 'departments', 'routeZones', 'factories',
                        'canAssignRoles', 'canAssignDepartments', 'canChangeUserCode', 'canChangeWorkRoutes',
                        'fc', 'fl', 'fh', 'fe', 'fg'
                    ))
                </div>

                <div class="user-form-layout__sidebar user-form-sidebar-stack">
                    @include('users.partials.form-sidebar', [
                        'user' => $user,
                        'isCreate' => false,
                        'canChangeAccountStatus' => $canChangeAccountStatus,
                        'canChangeMobileTrainingMode' => $canChangeMobileTrainingMode,
                    ])
                </div>
            </div>

            <div class="user-form-sticky-actions">
                <div class="user-form-sticky-actions__inner">
                <a href="{{ route('users.show', $user) }}"
                   class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">
                    ยกเลิก
                </a>
                <button type="submit"
                        class="inline-flex items-center justify-center rounded-md bg-primary-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm hover:bg-primary-700">
                    <i class="fas fa-save mr-1.5"></i><span class="sm:hidden">บันทึก</span><span class="hidden sm:inline">บันทึกการเปลี่ยนแปลง</span>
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
