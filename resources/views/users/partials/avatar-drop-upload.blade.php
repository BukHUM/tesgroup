@props([
    'heading' => null,
    'showCameraIcon' => false,
    'optionalLine' => null,
    /** ใช้ในหน้าแก้ไขให้สูงพอๆ กับคอลัมน์รูปปัจจุบัน */
    'tallZone' => false,
])

@if($heading)
    <label for="user-avatar-input" class="block text-sm font-medium text-gray-700 mb-3">
        @if($showCameraIcon)
            <i class="fas fa-camera mr-2 text-blue-600"></i>
        @endif
        {{ $heading }}
    </label>
@endif

<div class="@error('avatar') ring-2 ring-red-500 ring-offset-2 rounded-xl @enderror">
    <div id="user-avatar-drop-zone"
         @class([
             'relative border-2 border-dashed border-gray-300 rounded-xl px-4 py-6 md:py-8 text-center bg-gray-50/90 transition-colors hover:border-blue-400 hover:bg-blue-50/50',
             'min-h-[9.5rem]' => ! $tallZone,
             'min-h-[220px] md:min-h-[240px] py-8' => $tallZone,
         ])>
        <input type="file"
               id="user-avatar-input"
               name="avatar"
               accept="image/jpeg,image/png,image/gif,image/webp"
               class="absolute inset-0 z-20 h-full w-full cursor-pointer rounded-xl opacity-0" />
        <div class="pointer-events-none relative z-10 flex flex-col items-center justify-center">
            <div id="user-avatar-hint" class="flex flex-col items-center">
                <span class="mb-2 inline-flex h-12 w-12 items-center justify-center rounded-full bg-blue-100 text-blue-600">
                    <i class="fas fa-cloud-upload-alt text-xl"></i>
                </span>
                <p class="text-sm font-medium text-gray-800">ลากรูปมาวางที่นี่ หรือคลิกเพื่อเลือกไฟล์</p>
                <p class="mt-1 text-xs text-gray-500">ระบบย่อความละเอียดและบีบอัดอัตโนมัติ (สูงสุด ~800px · ไม่เกิน 1MB) · JPEG, PNG, GIF, WebP</p>
                @if($optionalLine)
                    <p class="mt-2 text-xs text-gray-600">{{ $optionalLine }}</p>
                @endif
            </div>
            <img id="user-avatar-preview" alt="ตัวอย่างรูปที่เลือก" width="320" height="320"
                 @class([
                     'mt-2 hidden max-w-full rounded-lg border border-gray-200 bg-white object-contain shadow-sm',
                     'max-h-44' => ! $tallZone,
                     'max-h-52 md:max-h-56' => $tallZone,
                 ]) />
            <p id="user-avatar-selected-name" class="mt-2 min-h-[1.25rem] max-w-full break-all text-sm font-medium text-blue-700"></p>
            <p id="user-avatar-preview-hint" class="mt-1 hidden text-xs text-gray-500">คลิกหรือลากรูปใหม่เพื่อเปลี่ยน</p>
        </div>
    </div>
</div>
@error('avatar')
    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
@enderror

@once
    @push('scripts')
        <script>
            (function () {
                var zone = document.getElementById('user-avatar-drop-zone');
                var input = document.getElementById('user-avatar-input');
                var nameEl = document.getElementById('user-avatar-selected-name');
                var hintBlock = document.getElementById('user-avatar-hint');
                var previewImg = document.getElementById('user-avatar-preview');
                var changeHint = document.getElementById('user-avatar-preview-hint');
                if (!zone || !input) {
                    return;
                }

                var activeClass = ['border-blue-500', 'bg-blue-50', 'ring-2', 'ring-blue-200'];
                var previewUrl = null;

                function setDropActive(on) {
                    activeClass.forEach(function (c) {
                        zone.classList.toggle(c, on);
                    });
                }

                function isAcceptedImage(file) {
                    var okMime = /^image\/(jpeg|png|gif|webp)$/i.test(file.type || '');
                    var ext = (file.name || '').split('.').pop().toLowerCase();
                    var okExt = ['jpg', 'jpeg', 'png', 'gif', 'webp'].indexOf(ext) !== -1;
                    return okMime || okExt;
                }

                function clearPreviewUrl() {
                    if (previewUrl) {
                        URL.revokeObjectURL(previewUrl);
                        previewUrl = null;
                    }
                }

                function updatePreviewAndName() {
                    var file = input.files && input.files[0] ? input.files[0] : null;
                    if (nameEl) {
                        nameEl.textContent = file ? file.name : '';
                    }
                    clearPreviewUrl();
                    if (file && previewImg && isAcceptedImage(file)) {
                        previewUrl = URL.createObjectURL(file);
                        previewImg.src = previewUrl;
                        previewImg.classList.remove('hidden');
                        if (hintBlock) {
                            hintBlock.classList.add('hidden');
                        }
                        if (changeHint) {
                            changeHint.classList.remove('hidden');
                        }
                    } else if (previewImg) {
                        previewImg.removeAttribute('src');
                        previewImg.classList.add('hidden');
                        if (hintBlock) {
                            hintBlock.classList.remove('hidden');
                        }
                        if (changeHint) {
                            changeHint.classList.add('hidden');
                        }
                    }
                }

                function assignFile(file) {
                    if (!isAcceptedImage(file)) {
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({ title: 'ไฟล์ไม่ถูกต้อง', text: 'กรุณาใช้รูป JPEG, PNG, GIF หรือ WebP', icon: 'warning' });
                        } else {
                            alert('กรุณาใช้รูป JPEG, PNG, GIF หรือ WebP');
                        }
                        return;
                    }
                    var dt = new DataTransfer();
                    dt.items.add(file);
                    input.files = dt.files;
                    input.dispatchEvent(new Event('change', { bubbles: true }));
                    updatePreviewAndName();
                }

                zone.addEventListener('dragenter', function (e) {
                    e.preventDefault();
                    setDropActive(true);
                });
                zone.addEventListener('dragover', function (e) {
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'copy';
                });
                zone.addEventListener('dragleave', function (e) {
                    e.preventDefault();
                    var rect = zone.getBoundingClientRect();
                    if (e.clientX <= rect.left || e.clientX >= rect.right || e.clientY <= rect.top || e.clientY >= rect.bottom) {
                        setDropActive(false);
                    }
                });
                zone.addEventListener('drop', function (e) {
                    e.preventDefault();
                    setDropActive(false);
                    var files = e.dataTransfer.files;
                    if (!files || !files.length) {
                        return;
                    }
                    assignFile(files[0]);
                });

                input.addEventListener('change', updatePreviewAndName);
                updatePreviewAndName();

                window.addEventListener('beforeunload', clearPreviewUrl);
            })();
        </script>
    @endpush
@endonce
