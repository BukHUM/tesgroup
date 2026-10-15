@props([
    'heading' => 'รูปอุปกรณ์',
    'uid' => 'eq',
    'currentPhotoPath' => null,
    'currentPhotoAlt' => 'รูปปัจจุบัน',
    'optionalLine' => 'JPEG, PNG, WebP · ไม่เกิน 4MB',
    'tallZone' => false,
    /** ใช้เมื่อหัวข้ออยู่ใน form-section แล้ว */
    'hideHeading' => false,
    'fh' => 'mt-2 text-[11px] leading-relaxed text-gray-500',
])

@php
    $inputId = 'equipment-photo-input-' . $uid;
    $zoneId = 'equipment-photo-drop-zone-' . $uid;
    $previewId = 'equipment-photo-preview-' . $uid;
    $hintId = 'equipment-photo-hint-' . $uid;
    $nameId = 'equipment-photo-selected-name-' . $uid;
    $changeHintId = 'equipment-photo-preview-hint-' . $uid;
@endphp

@if(!$hideHeading)
<label for="{{ $inputId }}" class="block text-sm font-semibold text-gray-700 mb-3">
    <i class="fas fa-camera mr-2 text-primary-600"></i>
    {{ $heading }}
</label>
@endif

@if($currentPhotoPath)
    <div class="mb-4 flex flex-wrap items-center gap-4 rounded-xl border border-gray-200 bg-gray-50/80 p-4">
        <img src="{{ asset('storage/' . $currentPhotoPath) }}" alt="{{ $currentPhotoAlt }}"
             class="h-28 w-28 shrink-0 rounded-xl border border-gray-200 object-cover shadow-sm">
        <label class="inline-flex cursor-pointer items-center text-sm text-gray-700">
            <input type="checkbox" name="remove_equipment_photo" value="1"
                   class="mr-2 rounded border-gray-300 text-primary-600 focus:ring-primary-500">
            ลบรูปออกจากระบบ
        </label>
    </div>
@endif

<div class="@error('photo') ring-2 ring-red-500 ring-offset-2 rounded-xl @enderror">
    <div id="{{ $zoneId }}"
         @class([
             'relative border-2 border-dashed border-gray-300 rounded-xl px-4 py-6 md:py-8 text-center bg-gray-50/90 transition-colors hover:border-primary-400 hover:bg-primary-50/40',
             'min-h-[9.5rem]' => ! $tallZone,
             'min-h-[220px] md:min-h-[240px] py-8' => $tallZone,
         ])>
        <input type="file"
               id="{{ $inputId }}"
               name="photo"
               accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp"
               class="absolute inset-0 z-20 h-full w-full cursor-pointer rounded-xl opacity-0" />
        <div class="pointer-events-none relative z-10 flex flex-col items-center justify-center">
            <div id="{{ $hintId }}" class="flex flex-col items-center">
                <span class="mb-2 inline-flex h-12 w-12 items-center justify-center rounded-full bg-primary-100 text-primary-600">
                    <i class="fas fa-cloud-upload-alt text-xl"></i>
                </span>
                <p class="text-sm font-medium text-gray-800">ลากรูปมาวางที่นี่ หรือคลิกเพื่อเลือกไฟล์</p>
                <p class="{{ $fh }}">{{ $optionalLine }}</p>
            </div>
            <img id="{{ $previewId }}" alt="ตัวอย่างรูปที่เลือก" width="320" height="320"
                 @class([
                     'mt-2 hidden max-w-full rounded-lg border border-gray-200 bg-white object-contain shadow-sm',
                     'max-h-44' => ! $tallZone,
                     'max-h-52 md:max-h-56' => $tallZone,
                 ]) />
            <p id="{{ $nameId }}" class="mt-2 min-h-[1.25rem] max-w-full break-all text-sm font-medium text-primary-700"></p>
            <p id="{{ $changeHintId }}" class="mt-1 hidden text-xs text-gray-500">คลิกหรือลากรูปใหม่เพื่อเปลี่ยน</p>
        </div>
    </div>
</div>
@error('photo')
    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
@enderror

@once
    @push('scripts')
        <x-csp-script>
            window.initEquipmentPhotoUpload = window.initEquipmentPhotoUpload || function (cfg) {
                var zone = document.getElementById(cfg.zoneId);
                var input = document.getElementById(cfg.inputId);
                var nameEl = document.getElementById(cfg.nameId);
                var hintBlock = document.getElementById(cfg.hintId);
                var previewImg = document.getElementById(cfg.previewId);
                var changeHint = document.getElementById(cfg.changeHintId);
                if (!zone || !input) {
                    return;
                }

                var activeClass = ['border-primary-500', 'bg-primary-50', 'ring-2', 'ring-primary-200'];
                var previewUrl = null;

                function setDropActive(on) {
                    activeClass.forEach(function (c) {
                        zone.classList.toggle(c, on);
                    });
                }

                function isAcceptedImage(file) {
                    var okMime = /^image\/(jpeg|png|webp)$/i.test(file.type || '');
                    var ext = (file.name || '').split('.').pop().toLowerCase();
                    var okExt = ['jpg', 'jpeg', 'png', 'webp'].indexOf(ext) !== -1;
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
                            Swal.fire({ title: 'ไฟล์ไม่ถูกต้อง', text: 'กรุณาใช้รูป JPEG, PNG หรือ WebP', icon: 'warning' });
                        } else {
                            alert('กรุณาใช้รูป JPEG, PNG หรือ WebP');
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
            };
        </x-csp-script>
    @endpush
@endonce

@push('scripts')
    <x-csp-script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof window.initEquipmentPhotoUpload === 'function') {
                window.initEquipmentPhotoUpload({
                    zoneId: @json($zoneId),
                    inputId: @json($inputId),
                    nameId: @json($nameId),
                    hintId: @json($hintId),
                    previewId: @json($previewId),
                    changeHintId: @json($changeHintId),
                });
            }
        });
    </x-csp-script>
@endpush
