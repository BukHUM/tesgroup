@extends('layouts.app')

@section('title', 'สำรองข้อมูล - TES Group')

@section('content')
<div class="p-6">
    <div class="mb-8 flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-gray-900 mb-2">สำรองข้อมูล</h2>
            <p class="text-gray-600">สร้างและจัดการไฟล์สำรองฐานข้อมูล ไฟล์ระบบ หรือทั้งหมด</p>
        </div>
        <a href="{{ route('settings.index') }}"
           class="inline-flex items-center justify-center px-4 py-2 rounded-lg border border-gray-300 text-gray-700 hover:bg-gray-50">
            <i class="fas fa-arrow-left mr-2"></i>
            กลับไปตั้งค่า
        </a>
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

    {{-- Create backup actions --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-8">
        <button type="button" onclick="createBackup('database')"
                class="group bg-white rounded-lg shadow-sm border border-gray-200 p-5 text-left hover:border-primary-300 hover:shadow-md transition-all">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-lg bg-primary-100 flex items-center justify-center group-hover:bg-primary-200 transition-colors">
                    <i class="fas fa-database text-primary-700 text-xl"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900">สำรองฐานข้อมูล</h3>
                    <p class="text-sm text-gray-500 mt-0.5">เฉพาะ SQL ในไฟล์ zip</p>
                </div>
            </div>
        </button>

        <button type="button" onclick="createBackup('files')"
                class="group bg-white rounded-lg shadow-sm border border-gray-200 p-5 text-left hover:border-green-300 hover:shadow-md transition-all">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-lg bg-green-100 flex items-center justify-center group-hover:bg-green-200 transition-colors">
                    <i class="fas fa-folder-open text-green-700 text-xl"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900">สำรองไฟล์</h3>
                    <p class="text-sm text-gray-500 mt-0.5">โค้ดและไฟล์ระบบหลัก</p>
                </div>
            </div>
        </button>

        <button type="button" onclick="createBackup('all')"
                class="group bg-white rounded-lg shadow-sm border border-gray-200 p-5 text-left hover:border-purple-300 hover:shadow-md transition-all">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-lg bg-purple-100 flex items-center justify-center group-hover:bg-purple-200 transition-colors">
                    <i class="fas fa-layer-group text-purple-700 text-xl"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-gray-900">สำรองทั้งหมด</h3>
                    <p class="text-sm text-gray-500 mt-0.5">ฐานข้อมูล + ไฟล์ระบบ</p>
                </div>
            </div>
        </button>
    </div>

    {{-- Backup list --}}
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between">
            <h3 class="font-semibold text-gray-900">รายการสำรองข้อมูล</h3>
            <span class="text-sm text-gray-500">{{ count($backups) }} รายการ</span>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ชื่อไฟล์</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ประเภท</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">คอมเมนต์</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ขนาด</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">วันที่สร้าง</th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะ</th>
                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">จัดการ</th>
                </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($backups as $backup)
                    @php
                        $typeClass = match($backup['type']) {
                            'database' => 'bg-primary-100 text-primary-800',
                            'files' => 'bg-green-100 text-green-800',
                            'all' => 'bg-purple-100 text-purple-800',
                            default => 'bg-gray-100 text-gray-800',
                        };
                    @endphp
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="flex items-start gap-3">
                                <div class="w-9 h-9 rounded-lg bg-gray-100 flex items-center justify-center flex-shrink-0 mt-0.5">
                                    <i class="fas fa-file-archive text-gray-600"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="font-medium text-gray-900 truncate">{{ $backup['title'] }}</div>
                                    <div class="text-xs text-gray-500 font-mono truncate">{{ $backup['name'] }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium {{ $typeClass }}">
                                {{ $backup['type_label'] }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 hidden lg:table-cell max-w-[200px] truncate">
                            {{ $backup['comment'] !== '' ? $backup['comment'] : 'ไม่มีคอมเมนต์' }}
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-700 whitespace-nowrap">
                            {{ number_format(($backup['size'] ?? 0) / 1024 / 1024, 1) }} MB
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-700 whitespace-nowrap">
                            {{ $backup['created_at_formatted'] }}
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1.5 text-xs font-medium text-green-700">
                                <span class="w-2 h-2 rounded-full bg-green-500"></span>
                                {{ $backup['status_label'] }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-right whitespace-nowrap">
                            <div class="inline-flex items-center gap-1">
                                <button type="button"
                                        onclick="viewBackup('{{ $backup['name'] }}')"
                                        class="p-2 rounded-lg text-gray-600 hover:bg-primary-50 hover:text-primary-700"
                                        title="ดูเนื้อหา">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <a href="{{ route('settings.backup.download', ['filename' => $backup['name']]) }}"
                                   class="p-2 rounded-lg text-gray-600 hover:bg-blue-50 hover:text-blue-700"
                                   title="ดาวน์โหลด">
                                    <i class="fas fa-download"></i>
                                </a>
                                <button type="button"
                                        onclick="deleteBackup('{{ $backup['name'] }}')"
                                        class="p-2 rounded-lg text-gray-600 hover:bg-red-50 hover:text-red-700"
                                        title="ลบ">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-archive text-3xl text-gray-300 mb-3"></i>
                            <p>ยังไม่มีไฟล์สำรองข้อมูล</p>
                            <p class="text-sm mt-1">กดปุ่มด้านบนเพื่อสร้างสำรองข้อมูล</p>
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
            <li>ไฟล์สำรองเก็บที่ <code class="px-1 py-0.5 bg-gray-100 rounded text-xs">storage/app/backups</code> เป็นรูปแบบ ZIP</li>
            <li>สำรองฐานข้อมูลใช้ <code class="px-1 py-0.5 bg-gray-100 rounded text-xs">mysqldump</code> (ถ้ามี) หรือสำรองผ่าน PHP โดยตรง</li>
            <li>สำรองไฟล์รวม app, config, database, public, resources, routes และไฟล์หลัก — ไม่รวม vendor, node_modules, logs</li>
        </ul>
    </div>
</div>

{{-- View backup modal --}}
<div id="backupViewModal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
    <div class="absolute inset-0 bg-gray-900/50" onclick="closeBackupViewModal()"></div>
    <div class="absolute inset-4 md:inset-8 lg:inset-12 flex flex-col bg-white rounded-xl shadow-xl overflow-hidden">
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200 flex-shrink-0">
            <div class="min-w-0">
                <h3 id="backupViewTitle" class="text-lg font-semibold text-gray-900 truncate">โครงสร้างไฟล์ในสำรองข้อมูล</h3>
                <p class="text-sm text-gray-500 mt-0.5">คลิกโฟลเดอร์เพื่อขยาย/ย่อ · คลิกไอคอนตาเพื่อดูเนื้อหาไฟล์</p>
            </div>
            <button type="button" onclick="closeBackupViewModal()"
                    class="p-2 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-700">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>
        <div id="backupTreeLoading" class="flex-1 flex items-center justify-center text-gray-500 hidden">
            <i class="fas fa-spinner fa-spin mr-2"></i> กำลังโหลด...
        </div>
        <div id="backupTreeError" class="flex-1 flex items-center justify-center text-red-600 hidden"></div>
        <div id="backupTreeContainer" class="flex-1 overflow-y-auto p-4 hidden"></div>
    </div>
</div>

{{-- File preview modal --}}
<div id="filePreviewModal" class="fixed inset-0 z-[60] hidden" aria-hidden="true">
    <div class="absolute inset-0 bg-gray-900/40" onclick="closeFilePreviewModal()"></div>
    <div class="absolute inset-x-4 top-16 bottom-16 md:inset-x-auto md:left-1/2 md:-translate-x-1/2 md:w-full md:max-w-4xl flex flex-col bg-white rounded-xl shadow-xl overflow-hidden">
        <div class="flex items-center justify-between px-5 py-3 border-b border-gray-200 flex-shrink-0">
            <h4 id="filePreviewTitle" class="font-medium text-gray-900 truncate text-sm font-mono"></h4>
            <button type="button" onclick="closeFilePreviewModal()" class="p-2 rounded-lg text-gray-500 hover:bg-gray-100">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <pre id="filePreviewContent" class="flex-1 overflow-auto p-4 text-xs text-gray-800 bg-gray-50 font-mono leading-relaxed"></pre>
    </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
const BACKUP_TYPES = {
    database: { title: 'สำรองฐานข้อมูล', text: 'สร้างไฟล์สำรองเฉพาะฐานข้อมูล (SQL ใน zip)?' },
    files: { title: 'สำรองไฟล์ระบบ', text: 'สร้างไฟล์สำรองไฟล์ระบบ (โค้ดหลัก)?' },
    all: { title: 'สำรองทั้งหมด', text: 'สร้างไฟล์สำรองฐานข้อมูลและไฟล์ระบบรวมกัน?' },
};

let currentBackupFilename = null;

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]').getAttribute('content');
}

function formatBytes(bytes) {
    if (bytes < 1024) return bytes + ' bytes';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / 1024 / 1024).toFixed(1) + ' MB';
}

function fileExtBadge(path) {
    const ext = (path.split('.').pop() || 'file').toUpperCase().slice(0, 6);
    const colors = { SQL: 'bg-amber-100 text-amber-800', PHP: 'bg-indigo-100 text-indigo-800', JSON: 'bg-green-100 text-green-800', JS: 'bg-yellow-100 text-yellow-800' };
    return colors[ext] || 'bg-gray-100 text-gray-700';
}

function backupProgressHtml() {
    return `
        <div class="text-left w-full max-w-md mx-auto">
            <div class="flex justify-between text-xs text-gray-500 mb-1">
                <span id="backupProgressLabel">กำลังเริ่มต้น...</span>
                <span id="backupProgressPercent">0%</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2.5 overflow-hidden">
                <div id="backupProgressBar" class="bg-primary-600 h-2.5 rounded-full transition-all duration-300" style="width:0%"></div>
            </div>
            <p id="backupProgressStatus" class="text-sm text-gray-600 mt-3 min-h-[2.5rem]">เตรียมงานสำรองข้อมูล</p>
            <p id="backupProgressStep" class="text-xs text-gray-400 mt-1"></p>
        </div>
    `;
}

function setBackupProgress(percent, status, stepLabel) {
    const bar = document.getElementById('backupProgressBar');
    const pct = document.getElementById('backupProgressPercent');
    const statusEl = document.getElementById('backupProgressStatus');
    const stepEl = document.getElementById('backupProgressStep');
    const labelEl = document.getElementById('backupProgressLabel');
    const p = Math.max(0, Math.min(100, percent || 0));
    if (bar) bar.style.width = p + '%';
    if (pct) pct.textContent = p + '%';
    if (statusEl && status) statusEl.textContent = status;
    if (stepEl) stepEl.textContent = stepLabel ? 'ขั้นตอน: ' + stepLabel : '';
    if (labelEl) labelEl.textContent = p >= 100 ? 'เสร็จสิ้น' : 'กำลังดำเนินการ';
}

async function postBackupJson(url, body) {
    const r = await fetch(url, {
        method: 'POST',
        headers: {
            'X-CSRF-TOKEN': csrfToken(),
            'Content-Type': 'application/json',
            'Accept': 'application/json',
        },
        body: JSON.stringify(body),
    });
    const data = await r.json().catch(() => ({}));
    if (!r.ok || data.success === false) {
        throw new Error(data.message || 'เกิดข้อผิดพลาด');
    }
    return data;
}

async function runBackupJob(type, comment) {
    const init = await postBackupJson('{{ route('settings.backup.create.init') }}', {
        type,
        comment: comment || '',
    });

    setBackupProgress(0, init.message || 'เริ่มสำรองข้อมูล', '');

    const jobId = init.job_id;
    const plannedSteps = init.steps || [];
    let plannedIndex = 0;

    while (true) {
        if (plannedSteps[plannedIndex]) {
            const label = plannedSteps[plannedIndex].label;
            setBackupProgress(
                plannedIndex > 0 ? Math.round((plannedIndex / plannedSteps.length) * 100) : 0,
                'กำลัง ' + label + '...',
                label
            );
        }

        const step = await postBackupJson('{{ route('settings.backup.create.step') }}', { job_id: jobId });

        setBackupProgress(
            step.progress ?? 0,
            step.message || 'กำลังดำเนินการ...',
            step.current_step || ''
        );

        plannedIndex++;

        if (step.done) {
            if (!step.success) {
                throw new Error(step.message || 'สร้างสำรองข้อมูลไม่สำเร็จ');
            }
            return step;
        }
    }
}

function createBackup(type) {
    const cfg = BACKUP_TYPES[type] || BACKUP_TYPES.database;

    Swal.fire({
        title: cfg.title,
        text: cfg.text,
        input: 'text',
        inputLabel: 'คอมเมนต์ (ไม่บังคับ)',
        inputPlaceholder: 'เช่น ก่อนอัปเดตระบบ',
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'สร้างสำรอง',
        cancelButtonText: 'ยกเลิก',
        confirmButtonColor: '#42a5f5',
    }).then(async (result) => {
        if (!result.isConfirmed) return;

        const comment = result.value || '';

        Swal.fire({
            title: 'กำลังสำรองข้อมูล',
            html: backupProgressHtml(),
            allowOutsideClick: false,
            allowEscapeKey: false,
            showConfirmButton: false,
            didOpen: async () => {
                try {
                    await runBackupJob(type, comment);
                    Swal.close();
                    await Swal.fire({
                        title: 'สำเร็จ!',
                        text: 'สร้างสำรองข้อมูลเรียบร้อยแล้ว',
                        icon: 'success',
                        confirmButtonColor: '#42a5f5',
                    });
                    window.location.reload();
                } catch (err) {
                    Swal.close();
                    await Swal.fire({
                        title: 'ไม่สำเร็จ',
                        text: err.message || 'สร้างสำรองข้อมูลไม่สำเร็จ',
                        icon: 'error',
                        confirmButtonColor: '#42a5f5',
                    });
                }
            },
        });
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
                    'Accept': 'application/json',
                },
            })
            .then(async (r) => {
                const data = await r.json();
                if (!r.ok || !data.success) {
                    throw new Error(data.message || 'ลบไฟล์ไม่สำเร็จ');
                }
                return true;
            })
            .catch(err => Swal.showValidationMessage(err.message));
        },
        allowOutsideClick: () => !Swal.isLoading(),
    }).then((result) => {
        if (result.isConfirmed) {
            window.location.reload();
        }
    });
}

function viewBackup(filename) {
    currentBackupFilename = filename;
    const modal = document.getElementById('backupViewModal');
    const loading = document.getElementById('backupTreeLoading');
    const error = document.getElementById('backupTreeError');
    const container = document.getElementById('backupTreeContainer');

    modal.classList.remove('hidden');
    loading.classList.remove('hidden');
    error.classList.add('hidden');
    container.classList.add('hidden');
    container.innerHTML = '';
    document.getElementById('backupViewTitle').textContent = 'โครงสร้างไฟล์ในสำรองข้อมูล';

    fetch(`{{ url('/settings/backup') }}/${encodeURIComponent(filename)}/contents`, {
        headers: { 'Accept': 'application/json' },
    })
    .then(async (r) => {
        const data = await r.json().catch(() => ({}));
        loading.classList.add('hidden');
        if (!r.ok || !data.success) {
            error.textContent = data.message || 'โหลดไม่สำเร็จ';
            error.classList.remove('hidden');
            return;
        }
        if (data.meta?.title) {
            document.getElementById('backupViewTitle').textContent = data.meta.title;
        }
        const nodes = Array.isArray(data.tree?.children) ? data.tree.children : [];
        container.innerHTML = renderTree(nodes, 0);
        container.classList.remove('hidden');
        bindTreeToggles(container);
    })
    .catch(() => {
        loading.classList.add('hidden');
        error.textContent = 'เกิดข้อผิดพลาดในการโหลด';
        error.classList.remove('hidden');
    });
}

function closeBackupViewModal() {
    document.getElementById('backupViewModal').classList.add('hidden');
    currentBackupFilename = null;
}

function bindTreeToggles(root) {
    root.querySelectorAll('[data-folder-toggle]').forEach(btn => {
        btn.addEventListener('click', () => {
            const target = btn.closest('[data-tree-node]').querySelector(':scope > [data-children]');
            const icon = btn.querySelector('i.fa-chevron-right');
            if (!target) return;
            target.classList.toggle('hidden');
            icon?.classList.toggle('rotate-90');
        });
    });
}

function renderTree(nodes, depth) {
    if (!nodes?.length) {
        return '<p class="text-sm text-gray-500 py-4 text-center">ไม่มีไฟล์ในแพ็กนี้</p>';
    }

    return nodes.map(node => {
        if (node.type === 'folder') {
            const children = renderTree(node.children || [], depth + 1);
            return `
                <div data-tree-node class="select-none" style="padding-left: ${depth * 16}px">
                    <button type="button" data-folder-toggle
                            class="w-full flex items-center gap-2 py-1.5 px-2 rounded-lg hover:bg-gray-50 text-left">
                        <i class="fas fa-chevron-right text-gray-400 text-xs w-3 transition-transform"></i>
                        <i class="fas fa-folder text-amber-500"></i>
                        <span class="text-sm font-medium text-gray-800">${escapeHtml(node.name)}</span>
                        <span class="ml-auto text-xs px-2 py-0.5 rounded-full bg-primary-100 text-primary-800">โฟลเดอร์</span>
                    </button>
                    <div data-children class="${depth > 0 ? 'hidden' : ''}">${children}</div>
                </div>
            `;
        }

        const ext = (node.path.split('.').pop() || 'file').toUpperCase();
        const badgeClass = fileExtBadge(node.path);
        const sizeLabel = formatBytes(node.size || 0);
        const compLabel = node.compressed_size ? ` (บีบอัด: ${formatBytes(node.compressed_size)})` : '';

        return `
            <div class="flex items-center gap-2 py-1.5 px-2 rounded-lg hover:bg-gray-50 group"
                 style="padding-left: ${depth * 16 + 20}px">
                <i class="fas fa-file-alt text-gray-400 w-3"></i>
                <div class="flex-1 min-w-0">
                    <div class="text-sm text-gray-800 truncate">${escapeHtml(node.name)}</div>
                    <div class="text-xs text-gray-500">${sizeLabel}${compLabel}</div>
                </div>
                <span class="text-xs px-2 py-0.5 rounded font-medium ${badgeClass}">${escapeHtml(ext)}</span>
                <button type="button"
                        onclick="previewFile('${escapeJs(node.path)}')"
                        class="p-1.5 rounded-lg text-gray-400 hover:text-primary-700 hover:bg-primary-50 opacity-70 group-hover:opacity-100"
                        title="ดูเนื้อหา">
                    <i class="fas fa-eye text-sm"></i>
                </button>
            </div>
        `;
    }).join('');
}

function previewFile(innerPath) {
    if (!currentBackupFilename) return;

    const modal = document.getElementById('filePreviewModal');
    const content = document.getElementById('filePreviewContent');
    const title = document.getElementById('filePreviewTitle');

    modal.classList.remove('hidden');
    title.textContent = innerPath;
    content.textContent = 'กำลังโหลด...';

    const url = `{{ url('/settings/backup') }}/${encodeURIComponent(currentBackupFilename)}/file?path=${encodeURIComponent(innerPath)}`;

    fetch(url, { headers: { 'Accept': 'application/json' } })
        .then(r => r.json())
        .then(data => {
            if (!data.success) {
                content.textContent = data.message || 'อ่านไฟล์ไม่ได้';
                return;
            }
            let text = data.content || '';
            if (data.truncated) {
                text += '\n\n--- แสดงเฉพาะส่วนต้นของไฟล์ ---';
            }
            content.textContent = text;
        })
        .catch(() => {
            content.textContent = 'เกิดข้อผิดพลาดในการโหลดไฟล์';
        });
}

function closeFilePreviewModal() {
    document.getElementById('filePreviewModal').classList.add('hidden');
}

function escapeHtml(str) {
    const d = document.createElement('div');
    d.textContent = str;
    return d.innerHTML;
}

function escapeJs(str) {
    return String(str).replace(/\\/g, '\\\\').replace(/'/g, "\\'");
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closeFilePreviewModal();
        closeBackupViewModal();
    }
});
</script>
@endpush
@endsection
