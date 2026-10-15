@props([
    'heading' => null,
    'showCameraIcon' => false,
    'optionalLine' => null,
    /** ใช้ในหน้าแก้ไขให้สูงพอๆ กับคอลัมน์รูปปัจจุบัน */
    'tallZone' => false,
    /** sidebar = แสดง preview ที่กรอบ 1:1 ด้านบน โซนอัปโหลดกระชับด้านล่าง */
    'variant' => 'default',
])

@php
    $isSidebar = ($variant ?? 'default') === 'sidebar';
@endphp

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
             'relative border-2 border-dashed rounded-xl text-center transition-colors',
             'border-gray-300 bg-gray-50/90 px-4 py-6 md:py-8 hover:border-blue-400 hover:bg-blue-50/50' => ! $isSidebar,
             'border-sky-200/80 bg-sky-50/40 px-3 py-4 hover:border-sky-400 hover:bg-sky-50/70' => $isSidebar,
             'min-h-[9.5rem]' => ! $tallZone && ! $isSidebar,
             'min-h-[220px] md:min-h-[240px] py-8' => $tallZone && ! $isSidebar,
             'min-h-[5.5rem]' => $isSidebar,
         ])>
        <input type="file"
               id="user-avatar-input"
               name="avatar"
               accept="image/jpeg,image/png,image/gif,image/webp"
               class="absolute inset-0 z-20 h-full w-full cursor-pointer rounded-xl opacity-0" />
        <div class="pointer-events-none relative z-10 flex flex-col items-center justify-center">
            <div id="user-avatar-hint" class="flex flex-col items-center">
                <span @class([
                    'mb-2 inline-flex items-center justify-center rounded-full',
                    'h-12 w-12 bg-blue-100 text-blue-600' => ! $isSidebar,
                    'h-9 w-9 bg-sky-100 text-sky-600' => $isSidebar,
                ])>
                    <i class="fas fa-cloud-upload-alt @if($isSidebar) text-base @else text-xl @endif"></i>
                </span>
                <p @class([
                    'font-medium text-gray-800',
                    'text-sm' => ! $isSidebar,
                    'text-xs' => $isSidebar,
                ])>ลากรูปมาวางที่นี่ หรือคลิกเพื่อเลือกไฟล์</p>
                <p class="mt-1 text-xs text-gray-500">ระบบย่อความละเอียดและบีบอัดอัตโนมัติ (สูงสุด ~800px · ไม่เกิน 1MB) · JPEG, PNG, GIF, WebP</p>
                @if($optionalLine)
                    <p class="mt-2 text-xs text-gray-600">{{ $optionalLine }}</p>
                @endif
            </div>
            @unless($isSidebar)
                <img id="user-avatar-preview" alt="ตัวอย่างรูปที่เลือก" width="320" height="320"
                     @class([
                         'mt-2 hidden max-w-full rounded-lg border border-gray-200 bg-white object-contain shadow-sm',
                         'max-h-44' => ! $tallZone,
                         'max-h-52 md:max-h-56' => $tallZone,
                     ]) />
            @endunless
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
        <x-csp-script>
            (function () {
                var zone = document.getElementById('user-avatar-drop-zone');
                var input = document.getElementById('user-avatar-input');
                var nameEl = document.getElementById('user-avatar-selected-name');
                var hintBlock = document.getElementById('user-avatar-hint');
                var previewImg = document.getElementById('user-avatar-preview');
                var changeHint = document.getElementById('user-avatar-preview-hint');
                var displayImg = document.getElementById('user-avatar-display-img');
                var displayEmpty = document.getElementById('user-avatar-display-empty');
                var lightboxBtn = document.getElementById('user-avatar-lightbox-btn');
                var displayOverlay = document.getElementById('user-avatar-display-overlay');
                var displayWrap = document.getElementById('user-avatar-display-wrap');
                var sidebarMode = !!displayImg && !previewImg;

                if (!zone || !input) {
                    return;
                }

                var activeClass = sidebarMode
                    ? ['border-sky-500', 'bg-sky-50', 'ring-2', 'ring-sky-200']
                    : ['border-blue-500', 'bg-blue-50', 'ring-2', 'ring-blue-200'];
                var previewUrl = null;
                var savedDisplaySrc = displayImg ? (displayImg.getAttribute('src') || '') : '';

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

                function enableSidebarLightbox(url) {
                    if (!lightboxBtn || !url) {
                        return;
                    }
                    lightboxBtn.dataset.lightboxSrc = url;
                    delete lightboxBtn.dataset.lbBound;
                    lightboxBtn.classList.remove('hidden');
                    lightboxBtn.removeAttribute('tabindex');
                    lightboxBtn.removeAttribute('aria-hidden');
                    if (displayOverlay) {
                        displayOverlay.classList.remove('hidden');
                        displayOverlay.classList.add('flex');
                    }
                    if (displayWrap) {
                        displayWrap.classList.add('group');
                    }
                    window.initTesImageLightbox(lightboxBtn.parentElement || document);
                }

                function disableSidebarLightbox() {
                    if (!lightboxBtn) {
                        return;
                    }
                    lightboxBtn.classList.add('hidden');
                    lightboxBtn.dataset.lightboxSrc = '';
                    lightboxBtn.setAttribute('tabindex', '-1');
                    lightboxBtn.setAttribute('aria-hidden', 'true');
                    if (displayOverlay) {
                        displayOverlay.classList.add('hidden');
                        displayOverlay.classList.remove('flex');
                    }
                }

                function syncSidebarDisplay(url) {
                    if (!sidebarMode || !displayImg) {
                        return;
                    }
                    if (url) {
                        displayImg.src = url;
                        displayImg.classList.remove('hidden');
                        if (displayEmpty) {
                            displayEmpty.classList.add('hidden');
                        }
                        enableSidebarLightbox(url);
                    } else if (savedDisplaySrc) {
                        displayImg.src = savedDisplaySrc;
                        displayImg.classList.remove('hidden');
                        if (displayEmpty) {
                            displayEmpty.classList.add('hidden');
                        }
                        enableSidebarLightbox(savedDisplaySrc);
                    } else {
                        displayImg.removeAttribute('src');
                        displayImg.classList.add('hidden');
                        if (displayEmpty) {
                            displayEmpty.classList.remove('hidden');
                        }
                        disableSidebarLightbox();
                    }
                }

                function updatePreviewAndName() {
                    var file = input.files && input.files[0] ? input.files[0] : null;
                    if (nameEl) {
                        nameEl.textContent = file ? file.name : '';
                    }
                    clearPreviewUrl();
                    if (file && isAcceptedImage(file)) {
                        previewUrl = URL.createObjectURL(file);
                        if (previewImg) {
                            previewImg.src = previewUrl;
                            previewImg.classList.remove('hidden');
                        }
                        if (hintBlock) {
                            hintBlock.classList.add('hidden');
                        }
                        if (changeHint) {
                            changeHint.classList.remove('hidden');
                        }
                        syncSidebarDisplay(previewUrl);
                    } else {
                        if (previewImg) {
                            previewImg.removeAttribute('src');
                            previewImg.classList.add('hidden');
                        }
                        if (hintBlock) {
                            hintBlock.classList.remove('hidden');
                        }
                        if (changeHint) {
                            changeHint.classList.add('hidden');
                        }
                        syncSidebarDisplay(null);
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
                window.initTesImageLightbox(document);

                window.addEventListener('beforeunload', clearPreviewUrl);
            })();
        </x-csp-script>
    @endpush
@endonce

@include('users.partials.image-lightbox-init')
