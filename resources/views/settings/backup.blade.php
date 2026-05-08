@extends('layouts.app')

@section('title', 'สำรองข้อมูล - TES Group')

@section('content')
<div class="p-6">
    <div class="mb-8 flex items-start justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">สำรองข้อมูล</h2>
            <p class="text-gray-600">สร้างและจัดการไฟล์สำรองข้อมูลฐานข้อมูล (SQL)</p>
        </div>

        <div class="flex gap-3">
            <a href="{{ route('settings.index') }}"
               class="px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50">
                กลับไปตั้งค่า
            </a>
            <button onclick="createBackup()"
                    class="px-4 py-2 rounded-lg bg-green-600 text-white hover:bg-green-700">
                สร้างสำรองข้อมูล
            </button>
        </div>
    </div>

    @if (session('success'))
        <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-700">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-700">
            {{ session('error') }}
        </div>
    @endif

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="font-semibold text-gray-900">รายการไฟล์สำรองข้อมูล</h3>
            <div class="text-sm text-gray-500">
                {{ is_countable($backups) ? count($backups) : 0 }} ไฟล์
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ไฟล์</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ขนาด</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สร้างเมื่อ</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">จัดการ</th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($backups as $backup)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="font-medium text-gray-900">{{ $backup['name'] }}</div>
                            <div class="text-xs text-gray-500">{{ $backup['path'] }}</div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-700">
                            {{ number_format(($backup['size'] ?? 0) / 1024 / 1024, 2) }} MB
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-700">
                            {{ \Carbon\Carbon::createFromTimestamp($backup['created_at'] ?? time())->format('Y-m-d H:i:s') }}
                        </td>
                        <td class="px-6 py-4 text-right text-sm">
                            <a href="{{ route('settings.backup.download', ['filename' => $backup['name']]) }}"
                               class="inline-flex items-center px-3 py-2 rounded-lg bg-blue-600 text-white hover:bg-blue-700">
                                ดาวน์โหลด
                            </a>

                            <button onclick="deleteBackup('{{ $backup['name'] }}')"
                                    class="inline-flex items-center px-3 py-2 rounded-lg bg-red-600 text-white hover:bg-red-700 ml-2">
                                ลบ
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-10 text-center text-gray-500">
                            ยังไม่มีไฟล์สำรองข้อมูล
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-6 text-sm text-gray-600">
        <div class="font-medium text-gray-800 mb-1">ข้อควรทราบ</div>
        <ul class="list-disc ml-5 space-y-1">
            <li>การสร้าง backup ใช้คำสั่ง <code class="px-1 py-0.5 bg-gray-100 rounded">mysqldump</code> ต้องมีอยู่ในเครื่อง และ PHP ต้องอนุญาตให้เรียก <code class="px-1 py-0.5 bg-gray-100 rounded">exec</code></li>
            <li>ไฟล์ backup จะถูกเก็บใน <code class="px-1 py-0.5 bg-gray-100 rounded">storage/app/backups</code></li>
        </ul>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]').getAttribute('content');
}

function createBackup() {
    Swal.fire({
        title: 'สร้างสำรองข้อมูล',
        text: 'ต้องการสร้างไฟล์สำรองข้อมูลฐานข้อมูลหรือไม่?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'สร้าง',
        cancelButtonText: 'ยกเลิก',
        showLoaderOnConfirm: true,
        preConfirm: () => {
            return fetch('{{ route('settings.backup.create') }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken()
                }
            }).then(async (r) => {
                // controller returns redirect; treat non-OK as error
                if (!r.ok) throw new Error('สร้างสำรองข้อมูลไม่สำเร็จ');
                return true;
            }).catch(err => Swal.showValidationMessage(err.message));
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.reload();
        }
    });
}

function deleteBackup(filename) {
    Swal.fire({
        title: 'ยืนยันการลบไฟล์',
        text: `ต้องการลบ ${filename} หรือไม่?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'ลบ',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#dc2626',
        showLoaderOnConfirm: true,
        preConfirm: () => {
            return fetch(`{{ url('/settings/backup') }}/${encodeURIComponent(filename)}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken(),
                    'Content-Type': 'application/json'
                }
            }).then(async (r) => {
                if (!r.ok) throw new Error('ลบไฟล์ไม่สำเร็จ');
                return true;
            }).catch(err => Swal.showValidationMessage(err.message));
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.reload();
        }
    });
}
</script>
@endpush
@endsection

