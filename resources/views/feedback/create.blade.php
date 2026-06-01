@extends('layouts.app')

@section('title', 'แจ้งปัญหา / ขอฟีเจอร์ - TES Group')

@section('content')
@php
    $maxFiles = (int) config('feedback.attachments.max_per_ticket', 5);
    $maxImageMb = round(config('feedback.attachments.max_image_bytes', 5 * 1024 * 1024) / 1024 / 1024);
    $maxDocMb = round(config('feedback.attachments.max_document_bytes', 15 * 1024 * 1024) / 1024 / 1024);
    $oldBody = old('body')
        ? \App\Support\FeedbackHtml::sanitize(\App\Support\FeedbackHtml::stripEmbeddedImages(old('body')))
        : '';
@endphp
<div class="p-6 max-w-4xl mx-auto">
    <div class="tes-page-header mb-8 flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
        <div>
            <a href="{{ route('feedback.mine') }}" class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900 mb-3">
                <i class="fas fa-arrow-left mr-2"></i>คำขอของฉัน
            </a>
            <h2 class="text-2xl font-bold text-gray-900 mb-2 flex items-center gap-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-amber-100 text-amber-600">
                    <i class="fas fa-life-ring text-sm"></i>
                </span>
                แจ้งปัญหา / ขอฟีเจอร์
            </h2>
            <p class="text-gray-600 mt-1">อธิบายปัญหาหรือไอเดียให้ทีมพัฒนา — ติดตามสถานะได้ที่เมนู “คำขอของฉัน”</p>
        </div>
        <a href="{{ route('feedback.mine') }}"
           class="inline-flex items-center justify-center text-sm font-medium text-primary-600 hover:text-primary-800 border border-primary-200 bg-primary-50 px-4 py-2 rounded-lg whitespace-nowrap">
            <i class="fas fa-list mr-2"></i>ดูคำขอของฉัน
        </a>
    </div>

    <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
        <div class="px-5 py-3 border-b border-gray-200 bg-gray-50">
            <h3 class="text-sm font-semibold text-gray-900">ฟอร์มส่งคำขอ</h3>
        </div>

        <form id="feedback-create-form"
              action="{{ url('/feedback/store') }}"
              data-store-url="{{ url('/feedback/store') }}"
              data-store-check-url="{{ url('/feedback/store-check') }}"
              method="POST"
              enctype="multipart/form-data"
              class="p-6 space-y-6">
            @csrf

            <div>
                <label class="block text-xs font-medium text-gray-600 uppercase tracking-wide mb-2">ประเภท *</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <label class="cursor-pointer">
                        <input type="radio" name="type" value="bug" class="peer sr-only" {{ old('type') === 'bug' ? 'checked' : '' }} required>
                        <div class="flex items-center gap-3 rounded-xl border-2 border-gray-200 p-4 transition-all peer-checked:border-red-400 peer-checked:bg-red-50 hover:border-gray-300">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-red-100 text-red-600">
                                <i class="fas fa-bug"></i>
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-gray-900">แจ้ง Bug</p>
                                <p class="text-xs text-gray-500 mt-0.5">ระบบทำงานผิดพลาด</p>
                            </div>
                        </div>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="type" value="feature" class="peer sr-only" {{ old('type', 'feature') === 'feature' ? 'checked' : '' }}>
                        <div class="flex items-center gap-3 rounded-xl border-2 border-gray-200 p-4 transition-all peer-checked:border-violet-400 peer-checked:bg-violet-50 hover:border-gray-300">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-violet-100 text-violet-600">
                                <i class="fas fa-lightbulb"></i>
                            </span>
                            <div>
                                <p class="text-sm font-semibold text-gray-900">ขอฟีเจอร์</p>
                                <p class="text-xs text-gray-500 mt-0.5">เสนอความสามารถใหม่</p>
                            </div>
                        </div>
                    </label>
                </div>
                @error('type')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="subject" class="block text-xs font-medium text-gray-600 mb-1">หัวข้อ *</label>
                <input type="text" id="subject" name="subject" value="{{ old('subject') }}"
                       class="tes-input w-full px-4 py-2.5 border border-gray-300 rounded-lg text-sm @error('subject') border-red-500 @enderror"
                       placeholder="สั้นๆ ว่าปัญหาหรือฟีเจอร์คืออะไร" required maxlength="255">
                @error('subject')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="body" class="block text-xs font-medium text-gray-600 mb-1">รายละเอียด *</label>
                <div id="feedback-body-editor" class="@error('body') ql-error @enderror">
                    <div id="body-editor">{!! $oldBody !!}</div>
                </div>
                <textarea id="body" name="body" class="sr-only" aria-hidden="true">{{ $oldBody }}</textarea>
                <p class="mt-1 text-xs text-gray-500">จัดรูปแบบข้อความได้ — ตัวหนา รายการ ลิงก์ · วางรูปจากคลิปบอร์ดจะเพิ่มเป็นไฟล์แนบอัตโนมัติ</p>
                <p id="feedback-paste-hint" class="mt-1 text-xs text-primary-600 hidden"></p>
                @error('body')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="priority" class="block text-xs font-medium text-gray-600 mb-1">ความสำคัญ</label>
                <select id="priority" name="priority"
                        class="tes-input w-full sm:max-w-xs px-4 py-2.5 border border-gray-300 rounded-lg text-sm bg-white">
                    <option value="low" {{ old('priority') === 'low' ? 'selected' : '' }}>ต่ำ</option>
                    <option value="normal" {{ old('priority', 'normal') === 'normal' ? 'selected' : '' }}>ปกติ</option>
                    <option value="high" {{ old('priority') === 'high' ? 'selected' : '' }}>สูง</option>
                </select>
                @error('priority')
                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <p class="text-sm font-medium text-gray-900 mb-1">แนบไฟล์</p>
                <p class="text-xs text-gray-500 mb-2">
                    สูงสุด {{ $maxFiles }} ไฟล์ — รูปไม่เกิน {{ $maxImageMb }} MB (ย่ออัตโนมัติ) · PDF ไม่เกิน {{ $maxDocMb }} MB
                </p>
                <div id="feedback-create-dropzone"
                     data-max="{{ $maxFiles }}"
                     class="relative border-2 border-dashed border-gray-300 rounded-xl bg-gray-50/80 px-4 py-8 text-center transition-colors hover:border-primary-400 hover:bg-primary-50/30 cursor-pointer">
                    <input type="file" id="attachments" name="attachments[]" multiple class="sr-only"
                           accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,image/*,application/pdf">
                    <div class="pointer-events-none">
                        <span class="inline-flex h-12 w-12 items-center justify-center rounded-xl bg-primary-100 text-primary-600 mb-3">
                            <i class="fas fa-cloud-upload-alt text-xl"></i>
                        </span>
                        <p class="text-sm font-medium text-gray-900">ลากไฟล์มาวางที่นี่</p>
                        <p class="text-xs text-gray-500 mt-1">หรือคลิกเพื่อเลือกไฟล์</p>
                    </div>
                </div>
                <div id="feedback-create-pending-files" class="mt-3 flex flex-wrap gap-2 hidden"></div>
                @error('attachments')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @foreach($errors->keys() as $errKey)
                    @if(\Illuminate\Support\Str::startsWith($errKey, 'attachments.'))
                        @foreach($errors->get($errKey) as $message)
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @endforeach
                    @endif
                @endforeach
            </div>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-4 border-t border-gray-100">
                <a href="{{ route('dashboard') }}"
                   class="inline-flex justify-center px-5 py-2.5 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">
                    ยกเลิก
                </a>
                <button type="submit" id="feedback-create-submit"
                        class="inline-flex justify-center items-center px-6 py-2.5 bg-primary-600 text-white text-sm font-medium rounded-lg hover:bg-primary-700 disabled:opacity-60 disabled:cursor-not-allowed">
                    <i class="fas fa-paper-plane mr-2"></i>ส่งคำขอ
                </button>
            </div>
        </form>
    </div>
</div>

@include('feedback.partials.rich-body-styles')

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css" rel="stylesheet">
<style>#feedback-create-dropzone.is-dragover { border-color: #42a5f5; background: #eff6ff; }</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const textarea = document.getElementById('body');
    const editorEl = document.getElementById('body-editor');
    const form = document.getElementById('feedback-create-form');
    const submitBtn = document.getElementById('feedback-create-submit');
    const wrapper = document.getElementById('feedback-body-editor');
    let isSubmitting = false;

    const quill = new Quill(editorEl, {
        theme: 'snow',
        placeholder: 'ขั้นตอนที่ทำ, ผลที่คาดหวัง, สิ่งที่เกิดขึ้นจริง (ถ้าเป็น bug)',
        modules: {
            toolbar: [
                ['bold', 'italic', 'underline'],
                [{ list: 'ordered' }, { list: 'bullet' }],
                ['link'],
                ['clean'],
            ],
        },
    });

    const Delta = Quill.import('delta');
    const pendingFiles = [];

    function dataUrlToFile(dataUrl, index) {
        const parts = dataUrl.split(',');
        const mime = (parts[0].match(/:(.*?);/) || [])[1] || 'image/png';
        const bin = atob(parts[1]);
        const arr = new Uint8Array(bin.length);
        for (let i = 0; i < bin.length; i++) arr[i] = bin.charCodeAt(i);
        const ext = mime.split('/')[1] || 'png';
        return new File([arr], 'paste-' + Date.now() + '-' + index + '.' + ext, { type: mime });
    }

    function showPasteHint(message) {
        const el = document.getElementById('feedback-paste-hint');
        if (!el) return;
        el.textContent = message;
        el.classList.remove('hidden');
        clearTimeout(showPasteHint._t);
        showPasteHint._t = setTimeout(function () { el.classList.add('hidden'); }, 5000);
    }

    const zone = document.getElementById('feedback-create-dropzone');
    const input = document.getElementById('attachments');
    const preview = document.getElementById('feedback-create-pending-files');
    const max = parseInt(zone?.dataset.max || '5', 10);

    function syncInput() {
        if (!input) return;
        const dt = new DataTransfer();
        pendingFiles.forEach(function (f) { dt.items.add(f); });
        input.files = dt.files;
    }

    function renderPreviews() {
        if (!preview) return;
        preview.innerHTML = '';
        if (!pendingFiles.length) {
            preview.classList.add('hidden');
            return;
        }
        preview.classList.remove('hidden');
        pendingFiles.forEach(function (file, index) {
            const chip = document.createElement('div');
            if (file.type.startsWith('image/')) {
                chip.className = 'feedback-pending-thumb relative';
                const img = document.createElement('img');
                img.src = URL.createObjectURL(file);
                chip.appendChild(img);
            } else {
                chip.className = 'flex items-center gap-2 px-3 py-2 rounded-lg border border-gray-200 bg-white text-xs';
                chip.textContent = file.name;
            }
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = file.type.startsWith('image/')
                ? 'absolute top-1 right-1 w-5 h-5 rounded-full bg-black/60 text-white text-xs'
                : 'ml-2 text-red-600 text-xs';
            btn.textContent = '×';
            btn.addEventListener('click', function () {
                pendingFiles.splice(index, 1);
                syncInput();
                renderPreviews();
            });
            chip.appendChild(btn);
            preview.appendChild(chip);
        });
    }

    function addFiles(list) {
        let skipped = 0;
        Array.from(list).forEach(function (file) {
            if (pendingFiles.length >= max) {
                skipped++;
                return;
            }
            if (!file.type.startsWith('image/') && file.type !== 'application/pdf') {
                return;
            }
            pendingFiles.push(file);
        });
        syncInput();
        renderPreviews();
        if (skipped > 0) {
            showPasteHint('แนบได้สูงสุด ' + max + ' ไฟล์ — บางรูปไม่ได้เพิ่มเพราะเต็มโควต้าแล้ว');
        }
    }

    function extractImagesFromEditor() {
        const imgs = quill.root.querySelectorAll('img');
        const files = [];
        imgs.forEach(function (img, index) {
            const src = img.getAttribute('src') || '';
            if (src.indexOf('data:image/') === 0) {
                try {
                    files.push(dataUrlToFile(src, index));
                } catch (e) { /* ignore */ }
            }
            img.remove();
        });
        if (files.length) {
            addFiles(files);
            showPasteHint('นำรูปจาก editor ไปเป็นไฟล์แนบแล้ว — ดู thumbnail ด้านล่าง');
        }
    }

    if (textarea.value.trim()) {
        quill.root.innerHTML = textarea.value;
        extractImagesFromEditor();
    }

    quill.clipboard.addMatcher('IMG', function () {
        return new Delta();
    });

    function handleEditorPaste(e) {
        const items = e.clipboardData?.items;
        if (!items) return;
        const files = [];
        for (let i = 0; i < items.length; i++) {
            if (items[i].type.indexOf('image') !== -1) {
                const f = items[i].getAsFile();
                if (f) files.push(f);
            }
        }
        if (!files.length) return;
        e.preventDefault();
        e.stopPropagation();
        addFiles(files);
        showPasteHint('เพิ่มรูปจากคลิปบอร์ดเป็นไฟล์แนบแล้ว');
    }

    quill.root.addEventListener('paste', handleEditorPaste, true);
    editorEl.addEventListener('paste', handleEditorPaste, true);

    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        extractImagesFromEditor();
        syncInput();
        textarea.value = quill.root.innerHTML;
        if (!quill.getText().trim()) {
            wrapper.classList.add('ql-error');
            return;
        }
        if (isSubmitting) {
            return;
        }
        isSubmitting = true;
        if (submitBtn) {
            submitBtn.dataset.originalHtml = submitBtn.dataset.originalHtml || submitBtn.innerHTML;
            submitBtn.disabled = true;
            submitBtn.setAttribute('aria-busy', 'true');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>กำลังส่ง...';
        }

        const formData = new FormData(form);
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        const postUrl = (form.dataset.storeUrl || form.getAttribute('action') || '/feedback/store').trim();

        function showError(message) {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'ส่งไม่สำเร็จ', text: message });
            } else {
                alert(message);
            }
        }

        function resetSubmitButton() {
            isSubmitting = false;
            if (!submitBtn) return;
            if (submitBtn.dataset.originalHtml) {
                submitBtn.innerHTML = submitBtn.dataset.originalHtml;
            }
            submitBtn.disabled = false;
            submitBtn.removeAttribute('aria-busy');
        }

        async function verifyStoreSaved(subject) {
            const checkUrl = (form.dataset.storeCheckUrl || '/feedback/store-check').trim();
            const params = new URLSearchParams({ subject: subject || '' });
            const checkResponse = await fetch(checkUrl + '?' + params.toString(), {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            const checkData = await checkResponse.json().catch(function () {
                return {};
            });
            return checkData.saved ? checkData : null;
        }

        try {
            const response = await fetch(postUrl, {
                method: 'POST',
                body: formData,
                redirect: 'manual',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                credentials: 'same-origin',
            });

            if (response.type === 'opaqueredirect' || (response.status >= 300 && response.status < 400)) {
                const location = response.headers.get('Location');
                if (location) {
                    window.location.href = location;
                    return;
                }
                showError('เซิร์ฟเวอร์เปลี่ยนเส้นทางคำขอ — กรุณารีเฟรชหน้า (Ctrl+F5) แล้วลองใหม่');
                resetSubmitButton();
                return;
            }

            const data = await response.json().catch(function () {
                return {};
            });

            if (!response.ok || !data.success) {
                const gatewayError = response.status === 502 || response.status === 503 || response.status === 504;
                const maybeSaved = gatewayError || response.status === 404 || response.status === 0;
                if (maybeSaved) {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>กำลังตรวจสอบ...';
                    const verified = await verifyStoreSaved(formData.get('subject'));
                    if (verified && verified.redirect) {
                        window.location.href = verified.redirect;
                        return;
                    }
                }

                const errMsg = data.message
                    || (data.errors && Object.values(data.errors).flat()[0])
                    || (response.status === 404 ? 'ไม่พบ endpoint ส่งคำขอ (404) — กำลังตรวจสอบว่าบันทึกแล้วหรือยัง' : null)
                    || (response.status === 405 ? 'คำขอถูกส่งผิดวิธี (405) — กรุณารีเฟรชหน้า (Ctrl+F5) แล้วลองใหม่' : null)
                    || (response.status === 419 ? 'เซสชันหมดอายุ — กรุณารีเฟรชหน้าแล้วลองใหม่' : null)
                    || (gatewayError ? 'เซิร์ฟเวอร์ตอบช้าเกินไป — ลองรีเฟรชหน้าเพื่อดูว่าบันทึกแล้วหรือยัง' : null)
                    || 'ไม่สามารถส่งคำขอได้';
                showError(errMsg);
                resetSubmitButton();
                return;
            }

            if (data.redirect) {
                window.location.href = data.redirect;
                return;
            }

            showError('ส่งสำเร็จแต่ไม่พบหน้าปลายทาง — ไปที่เมนู “คำขอของฉัน”');
            resetSubmitButton();
        } catch (err) {
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>กำลังตรวจสอบ...';
            const verified = await verifyStoreSaved(formData.get('subject'));
            if (verified && verified.redirect) {
                window.location.href = verified.redirect;
                return;
            }
            showError('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ — กรุณาลองใหม่');
            resetSubmitButton();
        }
    });

    window.addEventListener('pageshow', function () {
        isSubmitting = false;
        if (!submitBtn) return;
        if (submitBtn.dataset.originalHtml) {
            submitBtn.innerHTML = submitBtn.dataset.originalHtml;
        }
        submitBtn.disabled = false;
        submitBtn.removeAttribute('aria-busy');
    });

    quill.on('text-change', function () {
        wrapper.classList.remove('ql-error');
        if (quill.root.querySelector('img')) {
            extractImagesFromEditor();
        }
    });

    if (zone && input) {
        zone.addEventListener('click', function () { input.click(); });
        input.addEventListener('change', function () { addFiles(input.files); });
        ['dragenter', 'dragover'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) {
                e.preventDefault();
                zone.classList.add('is-dragover');
            });
        });
        ['dragleave', 'drop'].forEach(function (ev) {
            zone.addEventListener(ev, function (e) {
                e.preventDefault();
                zone.classList.remove('is-dragover');
            });
        });
        zone.addEventListener('drop', function (e) {
            if (e.dataTransfer?.files?.length) addFiles(e.dataTransfer.files);
        });
    }
});
</script>
@endpush
@endsection
