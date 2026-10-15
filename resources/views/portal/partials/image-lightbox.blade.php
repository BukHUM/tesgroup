@once
    <div id="portal-lightbox" class="portal-lightbox" hidden aria-hidden="true" role="dialog" aria-modal="true" aria-label="ดูรูปขนาดใหญ่">
        <button type="button" class="portal-lightbox__close" aria-label="ปิด">
            <i class="fas fa-times" aria-hidden="true"></i>
        </button>
        <button type="button" class="portal-lightbox__nav portal-lightbox__nav--prev" aria-label="รูปก่อนหน้า" hidden>
            <i class="fas fa-chevron-left" aria-hidden="true"></i>
        </button>
        <div class="portal-lightbox__stage">
            <img class="portal-lightbox__img" src="" alt="">
            <p class="portal-lightbox__caption"></p>
        </div>
        <button type="button" class="portal-lightbox__nav portal-lightbox__nav--next" aria-label="รูปถัดไป" hidden>
            <i class="fas fa-chevron-right" aria-hidden="true"></i>
        </button>
    </div>

    @push('scripts')
        <x-csp-script>
        (function () {
            if (window.__portalLightboxInit) {
                return;
            }
            window.__portalLightboxInit = true;

            function initPortalLightbox(root) {
                var overlay = document.getElementById('portal-lightbox');
                if (!overlay) {
                    return;
                }

                var img = overlay.querySelector('.portal-lightbox__img');
                var caption = overlay.querySelector('.portal-lightbox__caption');
                var closeBtn = overlay.querySelector('.portal-lightbox__close');
                var prevBtn = overlay.querySelector('.portal-lightbox__nav--prev');
                var nextBtn = overlay.querySelector('.portal-lightbox__nav--next');
                var items = [];
                var index = 0;
                var lastFocus = null;

                function collectItems() {
                    items = Array.prototype.slice.call(
                        document.querySelectorAll('.portal-lightbox-trigger[data-lightbox-src]')
                    ).map(function (btn) {
                        return {
                            src: btn.dataset.lightboxSrc || '',
                            title: btn.dataset.lightboxTitle || 'รูปหลักฐาน',
                        };
                    }).filter(function (item) {
                        return item.src !== '';
                    });
                }

                function updateNav() {
                    var showNav = items.length > 1;
                    prevBtn.hidden = !showNav;
                    nextBtn.hidden = !showNav;
                }

                function render() {
                    var item = items[index];
                    if (!item) {
                        return;
                    }
                    img.src = item.src;
                    img.alt = item.title;
                    caption.textContent = items.length > 1
                        ? item.title + ' (' + (index + 1) + '/' + items.length + ')'
                        : item.title;
                    updateNav();
                }

                function openAt(nextIndex) {
                    if (!items.length) {
                        return;
                    }
                    index = (nextIndex + items.length) % items.length;
                    render();
                    overlay.hidden = false;
                    overlay.setAttribute('aria-hidden', 'false');
                    document.body.style.overflow = 'hidden';
                    closeBtn.focus();
                }

                function close() {
                    overlay.hidden = true;
                    overlay.setAttribute('aria-hidden', 'true');
                    img.removeAttribute('src');
                    document.body.style.overflow = '';
                    if (lastFocus && typeof lastFocus.focus === 'function') {
                        lastFocus.focus();
                    }
                }

                function step(delta) {
                    if (items.length < 2) {
                        return;
                    }
                    openAt(index + delta);
                }

                (root || document).querySelectorAll('.portal-lightbox-trigger').forEach(function (btn) {
                    if (btn.dataset.portalLbBound) {
                        return;
                    }
                    btn.dataset.portalLbBound = '1';
                    btn.addEventListener('click', function () {
                        collectItems();
                        var src = btn.dataset.lightboxSrc || '';
                        var found = items.findIndex(function (item) {
                            return item.src === src;
                        });
                        lastFocus = btn;
                        openAt(found >= 0 ? found : 0);
                    });
                });

                closeBtn.addEventListener('click', close);
                prevBtn.addEventListener('click', function () { step(-1); });
                nextBtn.addEventListener('click', function () { step(1); });

                overlay.addEventListener('click', function (event) {
                    if (event.target === overlay) {
                        close();
                    }
                });

                document.addEventListener('keydown', function (event) {
                    if (overlay.hidden) {
                        return;
                    }
                    if (event.key === 'Escape') {
                        close();
                    } else if (event.key === 'ArrowLeft') {
                        step(-1);
                    } else if (event.key === 'ArrowRight') {
                        step(1);
                    }
                });
            }

            window.initPortalLightbox = initPortalLightbox;

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', function () {
                    initPortalLightbox(document);
                });
            } else {
                initPortalLightbox(document);
            }
        })();
        </x-csp-script>
    @endpush
@endonce
