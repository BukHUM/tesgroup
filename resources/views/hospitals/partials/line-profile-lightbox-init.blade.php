@once
    @push('scripts')
        <x-csp-script>
            if (typeof window.initLineProfileLightbox !== 'function') {
                window.initLineProfileLightbox = function (root) {
                    (root || document).querySelectorAll('.line-profile-lightbox').forEach(function (btn) {
                        if (btn.dataset.lbBound) {
                            return;
                        }
                        btn.dataset.lbBound = '1';
                        btn.addEventListener('click', function (e) {
                            e.preventDefault();
                            e.stopPropagation();
                            var src = btn.getAttribute('data-lightbox-src') || '';
                            var title = btn.getAttribute('data-lightbox-title') || '';
                            if (!src) {
                                return;
                            }
                            if (typeof Swal === 'undefined') {
                                window.open(src, '_blank', 'noopener,noreferrer');
                                return;
                            }
                            function escapeAttr(value) {
                                return String(value)
                                    .replace(/&/g, '&amp;')
                                    .replace(/"/g, '&quot;')
                                    .replace(/</g, '&lt;')
                                    .replace(/>/g, '&gt;');
                            }
                            // LINE CDN ปฏิเสธ hotlink ถ้ามี Referer — ต้องใส่ referrerpolicy ตั้งแต่สร้าง <img>
                            Swal.fire({
                                title: title,
                                html: '<img src="' + escapeAttr(src) + '" alt="' + escapeAttr(title) + '" referrerpolicy="no-referrer" class="max-h-[80vh] max-w-full rounded-lg mx-auto">',
                                showConfirmButton: false,
                                showCloseButton: true,
                                width: 'auto',
                                padding: '1rem',
                                background: '#fff',
                            });
                        });
                    });
                };
            }
            document.addEventListener('DOMContentLoaded', function () {
                window.initLineProfileLightbox(document);
            });
        </x-csp-script>
    @endpush
@endonce
