@extends('layouts.app')

@section('title', 'ข้อมูลพนักงาน - TES Group')

@section('content')
@php
    $canManage = auth()->user()->canWebManageWebUser($user);
@endphp
@include('users.partials.form-tabs-styles')

<div class="user-form-page p-4 md:p-6">
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h2 class="text-xl font-bold text-gray-900">ข้อมูลพนักงาน</h2>
            <p class="truncate text-sm text-gray-600">{{ $user->display_name }} · {{ $user->uname }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if($canManage)
                <a href="{{ route('users.edit', $user) }}"
                   class="inline-flex items-center rounded-md bg-primary-600 px-3 py-2 text-sm font-medium text-white hover:bg-primary-700">
                    <i class="fas fa-edit mr-1.5"></i>แก้ไขข้อมูล
                </a>
            @endif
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

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-12 xl:gap-5">
        <div class="user-form-tabs__panel xl:col-span-8">
            @include('users.partials.show-main', compact('user', 'canManage', 'startWorkFactory'))
        </div>
        <div class="user-form-sidebar-stack xl:col-span-4">
            @include('users.partials.show-sidebar', compact('user', 'canManage'))
            @if($canManage || filled($user->qrcode))
                @include('users.partials.show-qr-section', compact('user', 'canManage'))
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@include('users.partials.image-lightbox-init')
<script>
    function toggleUserStatus(id, currentStatus) {
        const action = currentStatus === 'true' ? 'ระงับ' : 'เปิดใช้งาน';

        Swal.fire({
            title: 'ยืนยันการดำเนินการ',
            text: `คุณต้องการ${action}ผู้ใช้นี้หรือไม่?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: currentStatus === 'true' ? '#d97706' : '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: `ใช่, ${action}`,
            cancelButtonText: 'ยกเลิก'
        }).then((result) => {
            if (!result.isConfirmed) return;

            fetch(`/users/${id}/toggle-status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                }
            })
            .then(response => response.json().then(data => ({ ok: response.ok, data })))
            .then(({ ok, data }) => {
                if (ok && data.success) {
                    Swal.fire({ title: 'สำเร็จ!', text: data.message, icon: 'success', timer: 2000 })
                        .then(() => location.reload());
                } else {
                    Swal.fire({
                        title: 'ไม่สามารถดำเนินการ',
                        text: data.message || 'คุณอาจไม่มีสิทธิ์ดำเนินการกับผู้ใช้นี้',
                        icon: 'error'
                    });
                }
            })
            .catch(() => {
                Swal.fire({ title: 'เกิดข้อผิดพลาด!', text: 'ไม่สามารถดำเนินการได้', icon: 'error' });
            });
        });
    }

    function deleteUser(id) {
        Swal.fire({
            title: 'ยืนยันการลบ',
            text: 'คุณแน่ใจหรือไม่ที่จะลบผู้ใช้นี้? การดำเนินการนี้ไม่สามารถย้อนกลับได้',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'ใช่, ลบเลย!',
            cancelButtonText: 'ยกเลิก'
        }).then((result) => {
            if (!result.isConfirmed) return;

            const referrer = document.referrer || '';
            const listUrl = (referrer.includes('/users') && !/\/users\/\d+/.test(referrer))
                ? referrer
                : @json(route('users.index'));

            const body = new FormData();
            body.append('_method', 'DELETE');
            body.append('return_to', listUrl);
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

            fetch(`/users/${id}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body,
                credentials: 'same-origin',
            })
            .then(async (response) => {
                const data = await response.json().catch(() => ({}));
                if (!response.ok || data.success === false) {
                    throw new Error(data.message || 'ไม่สามารถลบผู้ใช้ได้');
                }
                return data;
            })
            .then((data) => {
                Swal.fire({
                    title: 'สำเร็จ!',
                    text: data.message || 'ลบผู้ใช้เรียบร้อยแล้ว',
                    icon: 'success',
                    confirmButtonText: 'ตกลง',
                }).then(() => window.location.assign(data.redirect || listUrl));
            })
            .catch((error) => {
                Swal.fire({
                    title: 'เกิดข้อผิดพลาด!',
                    text: error.message || 'ไม่สามารถลบผู้ใช้ได้',
                    icon: 'error',
                });
            });
        });
    }

    @if(session('success'))
        Swal.fire({ title: 'สำเร็จ!', text: @json(session('success')), icon: 'success', timer: 3000, showConfirmButton: false });
    @endif
    @if(session('error'))
        Swal.fire({ title: 'เกิดข้อผิดพลาด!', text: @json(session('error')), icon: 'error' });
    @endif
</script>
@include('users.partials.user-qr-shared')
@if(filled($user->qrcode))
<script>
    document.addEventListener('DOMContentLoaded', function () {
        var display = document.getElementById('employeeShowQrDisplay');
        if (!display || typeof showEmployeeQRCodeModal !== 'function') return;
        var qrcode = @json($user->qrcode);
        var size = Math.min(200, Math.floor(window.innerWidth * 0.4));
        var url = 'https://api.qrserver.com/v1/create-qr-code/?size=' + size + 'x' + size + '&data=' + encodeURIComponent(qrcode);
        var img = document.createElement('img');
        img.src = url;
        img.alt = 'QR Code';
        img.width = size;
        img.height = size;
        img.className = 'rounded-lg';
        img.onerror = function () {
            img.src = 'https://chart.googleapis.com/chart?chs=' + size + 'x' + size + '&cht=qr&chl=' + encodeURIComponent(qrcode);
        };
        display.appendChild(img);
    });
</script>
@endif
@endpush
