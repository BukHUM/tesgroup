@once
    @push('scripts')
        <x-csp-script>
            if (typeof window.initTesImageLightbox !== 'function') {
                window.initTesImageLightbox = function (root) {
                    (root || document).querySelectorAll('.tes-image-lightbox').forEach(function (btn) {
                        if (btn.dataset.lbBound) {
                            return;
                        }
                        btn.dataset.lbBound = '1';
                        btn.addEventListener('click', function (e) {
                            e.preventDefault();
                            e.stopPropagation();
                            var src = btn.dataset.lightboxSrc;
                            var title = btn.dataset.lightboxTitle || '';
                            if (!src || typeof Swal === 'undefined') {
                                return;
                            }
                            Swal.fire({
                                imageUrl: src,
                                imageAlt: title,
                                title: title,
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
                window.initTesImageLightbox(document);
            });
        </x-csp-script>
    @endpush
@endonce
