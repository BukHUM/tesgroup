(function () {
    'use strict';

    var global = typeof window !== 'undefined' ? window : this;
    var NAV_OFFSET = 88;

    function $(selector, root) {
        return (root || document).querySelector(selector);
    }

    function $$(selector, root) {
        return Array.prototype.slice.call((root || document).querySelectorAll(selector));
    }

    function initSmoothScroll() {
        $$('a[href^="#"]').forEach(function (link) {
            link.addEventListener('click', function (event) {
                var id = link.getAttribute('href');
                if (!id || id === '#') {
                    return;
                }

                var target = $(id);
                if (!target) {
                    return;
                }

                event.preventDefault();
                var top = target.getBoundingClientRect().top + window.scrollY - NAV_OFFSET;
                window.scrollTo({ top: top, behavior: 'smooth' });
                closeMobileMenu();
            });
        });
    }

    var mobileMenu;
    var mobileToggle;
    var mobileClose;

    function openMobileMenu() {
        if (!mobileMenu || !mobileToggle) {
            return;
        }
        mobileMenu.setAttribute('aria-hidden', 'false');
        mobileToggle.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
        var firstLink = $('.mobile-menu-panel a', mobileMenu);
        if (firstLink) {
            firstLink.focus();
        }
    }

    function closeMobileMenu() {
        if (!mobileMenu || !mobileToggle) {
            return;
        }
        mobileMenu.setAttribute('aria-hidden', 'true');
        mobileToggle.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
    }

    function initMobileMenu() {
        mobileMenu = $('#mobile-menu');
        mobileToggle = $('#mobile-menu-toggle');
        mobileClose = $('#mobile-menu-close');

        if (!mobileMenu || !mobileToggle) {
            return;
        }

        mobileToggle.addEventListener('click', function () {
            var isOpen = mobileMenu.getAttribute('aria-hidden') === 'false';
            if (isOpen) {
                closeMobileMenu();
            } else {
                openMobileMenu();
            }
        });

        if (mobileClose) {
            mobileClose.addEventListener('click', closeMobileMenu);
        }

        $('.mobile-menu-overlay', mobileMenu)?.addEventListener('click', closeMobileMenu);
    }

    function initGlobalShortcuts() {
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') {
                closeSearchModal();
                closeMobileMenu();
                closeVideoModal();
            }
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                openSearchModal();
            }
        });
    }

    function initNavSpy() {
        var links = $$('[data-nav-link]');
        var sections = links
            .map(function (link) {
                var id = link.getAttribute('href');
                return id ? $(id) : null;
            })
            .filter(Boolean);

        if (!sections.length) {
            return;
        }

        var observer = new IntersectionObserver(
            function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) {
                        return;
                    }
                    var id = '#' + entry.target.id;
                    links.forEach(function (link) {
                        var active = link.getAttribute('href') === id;
                        link.classList.toggle('nav-link--active', active);
                        if (active) {
                            link.setAttribute('aria-current', 'page');
                        } else {
                            link.removeAttribute('aria-current');
                        }
                    });
                });
            },
            { rootMargin: '-45% 0px -45% 0px', threshold: 0 }
        );

        sections.forEach(function (section) {
            observer.observe(section);
        });
    }

    function initFaq() {
        $$('.faq-item').forEach(function (item) {
            var trigger = $('.faq-trigger', item);
            var panel = $('.faq-panel', item);
            if (!trigger || !panel) {
                return;
            }

            trigger.addEventListener('click', function () {
                var isOpen = item.classList.contains('is-open');

                $$('.faq-item.is-open').forEach(function (openItem) {
                    openItem.classList.remove('is-open');
                    $('.faq-trigger', openItem)?.setAttribute('aria-expanded', 'false');
                });

                if (!isOpen) {
                    item.classList.add('is-open');
                    trigger.setAttribute('aria-expanded', 'true');
                }
            });
        });
    }

    var videoModal;

    function openVideoModal() {
        videoModal = $('#video-modal');
        if (!videoModal) {
            return;
        }
        videoModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        var modalVideo = $('#intro-video-modal');
        if (modalVideo) {
            modalVideo.play();
        }
        $('#video-modal-close', videoModal)?.focus();
    }

    function closeVideoModal() {
        if (!videoModal) {
            videoModal = $('#video-modal');
        }
        if (!videoModal) {
            return;
        }
        var modalVideo = $('#intro-video-modal');
        if (modalVideo) {
            modalVideo.pause();
        }
        videoModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    function initVideoModal() {
        var openBtn = $('#video-open-btn');
        videoModal = $('#video-modal');
        var closeBtn = $('#video-modal-close');

        if (openBtn) {
            openBtn.addEventListener('click', openVideoModal);
        }
        if (closeBtn) {
            closeBtn.addEventListener('click', closeVideoModal);
        }
        if (videoModal) {
            $('.video-modal-overlay', videoModal)?.addEventListener('click', closeVideoModal);
        }
    }

    function initContactForm() {
        var form = $('#contact-form');
        if (!form) {
            return;
        }
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var status = $('#contact-form-status');
            if (status) {
                status.textContent = 'ส่งคำขอเรียบร้อย (mockup — ยังไม่เชื่อมระบบจริง)';
                status.classList.remove('hidden');
            }
            form.reset();
        });
    }

    function initNewsPagination() {
        var wrap = $('#news-slider-wrap');
        var grid = $('#news-grid');
        var prev = $('#news-prev');
        var next = $('#news-next');
        var hint = $('#news-page-hint');

        if (!wrap || !grid || !prev || !next) {
            return;
        }

        var items = $$('[data-news-item]', grid);
        var currentPage = 0;

        function getPageSize() {
            return window.innerWidth < 768 ? 1 : 3;
        }

        function getTotalPages() {
            return Math.ceil(items.length / getPageSize());
        }

        function updateControls() {
            var totalPages = getTotalPages();
            var needsPagination = totalPages > 1;

            wrap.classList.toggle('news-slider-wrap--static', !needsPagination);
            prev.disabled = currentPage === 0;
            next.disabled = currentPage >= totalPages - 1;

            if (hint) {
                if (needsPagination) {
                    hint.hidden = false;
                    hint.textContent = 'หน้า ' + (currentPage + 1) + ' / ' + totalPages;
                } else {
                    hint.hidden = true;
                }
            }
        }

        function showPage(page) {
            var pageSize = getPageSize();
            var totalPages = getTotalPages();
            currentPage = Math.max(0, Math.min(page, totalPages - 1));

            items.forEach(function (item, index) {
                item.hidden = Math.floor(index / pageSize) !== currentPage;
            });

            updateControls();
        }

        prev.addEventListener('click', function () {
            showPage(currentPage - 1);
        });
        next.addEventListener('click', function () {
            showPage(currentPage + 1);
        });
        window.addEventListener('resize', function () {
            showPage(currentPage);
        });

        showPage(0);
    }

    function initTrustSlider() {
        var track = $('#trust-logo-track');
        var prev = $('#trust-slider-prev');
        var next = $('#trust-slider-next');

        if (!track || !prev || !next) {
            return;
        }

        function updateButtons() {
            var maxScroll = Math.max(0, track.scrollWidth - track.clientWidth);
            prev.disabled = track.scrollLeft <= 4;
            next.disabled = track.scrollLeft >= maxScroll - 4;
        }

        function scrollTrack(direction) {
            var step = track.clientWidth * (window.innerWidth < 768 ? 0.92 : 0.72);
            track.scrollBy({
                left: direction * step,
                behavior: 'smooth'
            });
        }

        prev.addEventListener('click', function () {
            scrollTrack(-1);
        });
        next.addEventListener('click', function () {
            scrollTrack(1);
        });
        track.addEventListener('scroll', updateButtons, { passive: true });
        window.addEventListener('resize', updateButtons);
        updateButtons();
    }

    function formatStatNumber(value) {
        return Number(value).toLocaleString('th-TH');
    }

    function prefersReducedMotion() {
        return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    }

    function animateCountUp(el, delayMs) {
        if (!el) {
            return;
        }
        var target = parseInt(el.getAttribute('data-target'), 10);
        if (!target || target < 1 || prefersReducedMotion()) {
            if (target) {
                el.textContent = formatStatNumber(target);
            }
            return;
        }

        var duration = 900;
        el.textContent = formatStatNumber(0);

        window.setTimeout(function () {
            var startTime = null;
            function step(timestamp) {
                if (!startTime) {
                    startTime = timestamp;
                }
                var progress = Math.min((timestamp - startTime) / duration, 1);
                var eased = 1 - Math.pow(1 - progress, 3);
                el.textContent = formatStatNumber(Math.round(target * eased));
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                }
            }
            window.requestAnimationFrame(step);
        }, delayMs || 0);
    }

    function revealWithStagger(elements, options) {
        var stagger = (options && options.stagger) || 90;
        var baseDelay = (options && options.baseDelay) || 0;
        var onReveal = options && options.onReveal;

        elements.forEach(function (el, index) {
            var delay = baseDelay + index * stagger;
            el.style.setProperty('--motion-delay', delay + 'ms');

            if (prefersReducedMotion()) {
                el.classList.add('is-revealed');
                if (onReveal) {
                    onReveal(el, index, 0);
                }
                return;
            }

            window.setTimeout(function () {
                el.classList.add('is-revealed');
                if (onReveal) {
                    onReveal(el, index, delay);
                }
            }, delay);
        });
    }

    function animateStatNumber(el) {
        animateCountUp(el, 0);
    }

    function initCorporateStats() {
        var root = $('#corporate-stats-root');
        if (!root || !global.TES_SITE_DATA || !global.TES_SITE_DATA.publicStatsSummary) {
            return;
        }

        var stats = global.TES_SITE_DATA.publicStatsSummary;
        root.innerHTML = stats.map(function (item) {
            var suffix = item.suffix || '';
            var icon = item.icon || 'insights';
            var hint = item.hint ? '<p class="stat-card__hint">' + item.hint + '</p>' : '';
            return (
                '<article class="stat-card" role="listitem" data-stat-key="' + item.key + '">' +
                    '<span class="stat-card__icon" aria-hidden="true">' +
                        '<span class="material-symbols-outlined">' + icon + '</span>' +
                    '</span>' +
                    '<p class="stat-card__value">' +
                        '<span class="stat-card__number" data-target="' + item.value + '">' + formatStatNumber(item.value) + '</span>' +
                        (suffix ? '<span class="stat-card__suffix">' + suffix + '</span>' : '') +
                    '</p>' +
                    '<p class="stat-card__label">' + item.label + '</p>' +
                    hint +
                '</article>'
            );
        }).join('');

        var section = root.closest('#stats') || root.parentElement;
        if (section && !prefersReducedMotion()) {
            section.classList.add('stats-motion-pending');
        }

        function playStatsMotion() {
            if (section) {
                section.classList.remove('stats-motion-pending');
            }
            revealWithStagger($$('.stat-card', root), {
                stagger: 100,
                baseDelay: 80,
                onReveal: function (card) {
                    animateCountUp($('.stat-card__number', card), 160);
                }
            });
        }

        if (prefersReducedMotion()) {
            if (section) {
                section.classList.remove('stats-motion-pending');
            }
            return;
        }

        if (!('IntersectionObserver' in window)) {
            playStatsMotion();
            return;
        }

        var animated = false;
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting || animated) {
                    return;
                }
                animated = true;
                playStatsMotion();
                observer.disconnect();
            });
        }, { threshold: 0.2 });

        observer.observe(root);
    }

    function opsChartColors() {
        return {
            primary: '#00658e',
            primarySoft: 'rgba(0, 101, 142, 0.15)',
            secondary: '#2d6c00',
            palette: ['#00658e', '#38a1d8', '#2d6c00', '#5c9ead', '#7eb8da', '#a6c48a', '#c5d9e6']
        };
    }

    function renderOperationsLiveCards(live) {
        var root = $('#ops-live-grid');
        if (!root || !live) {
            return;
        }
        root.innerHTML = live.map(function (item) {
            var suffix = item.suffix || '';
            return (
                '<article class="ops-metric-card" data-ops-key="' + item.key + '">' +
                    '<div class="ops-metric-card__head">' +
                        '<span class="ops-metric-card__icon" aria-hidden="true">' +
                            '<span class="material-symbols-outlined">' + item.icon + '</span>' +
                        '</span>' +
                    '</div>' +
                    '<p class="ops-metric-card__value">' +
                        '<span class="ops-metric-card__number" data-target="' + item.value + '">' + formatStatNumber(item.value) + '</span>' +
                        (suffix ? '<span class="ops-metric-card__suffix">' + suffix + '</span>' : '') +
                    '</p>' +
                    '<p class="ops-metric-card__label">' + item.label + '</p>' +
                    '<p class="ops-metric-card__hint">' + item.hint + '</p>' +
                '</article>'
            );
        }).join('');
    }

    function renderOperationsAnnual(items) {
        var root = $('#ops-annual-strip');
        if (!root || !items) {
            return;
        }
        root.innerHTML = items.map(function (item) {
            return (
                '<div class="ops-annual-item" data-stat-key="' + item.key + '">' +
                    '<p class="ops-annual-item__value">' +
                        '<span class="ops-annual-item__number" data-target="' + item.value + '">' + formatStatNumber(item.value) + '</span>' +
                        (item.suffix || '') +
                    '</p>' +
                    '<p class="ops-annual-item__label">' + item.label + '</p>' +
                '</div>'
            );
        }).join('');
    }

    function buildOpsChart(canvasId, type, chartData, options) {
        var canvas = document.getElementById(canvasId);
        if (!canvas || !global.Chart || !chartData) {
            return null;
        }
        var colors = opsChartColors();
        var datasetColors = type === 'line'
            ? colors.primarySoft
            : type === 'doughnut'
                ? colors.palette.slice(0, chartData.values.length)
                : colors.primary;
        var config = {
            type: type,
            data: {
                labels: chartData.labels,
                datasets: [{
                    label: chartData.title,
                    data: chartData.values,
                    backgroundColor: type === 'bar'
                        ? colors.primary
                        : datasetColors,
                    borderColor: type === 'line' ? colors.primary : '#ffffff',
                    borderWidth: type === 'doughnut' ? 2 : (type === 'line' ? 2.5 : 0),
                    fill: type === 'line',
                    tension: 0.35,
                    pointRadius: type === 'line' ? 4 : 0,
                    pointBackgroundColor: colors.primary,
                    borderRadius: type === 'bar' ? 8 : 0
                }]
            },
            options: Object.assign({
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: type === 'doughnut' }
                },
                scales: type === 'doughnut' ? {} : {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#6f7880', font: { family: 'Prompt, sans-serif', size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(0, 101, 142, 0.08)' },
                        ticks: { color: '#6f7880', font: { family: 'Prompt, sans-serif', size: 11 } }
                    }
                }
            }, options || {})
        };
        return new global.Chart(canvas, config);
    }

    function initOpsPageMotion(dash) {
        if (!prefersReducedMotion()) {
            document.body.classList.add('ops-motion-pending');
        }

        var hero = $('.ops-hero');
        if (hero) {
            if (prefersReducedMotion()) {
                hero.classList.add('is-revealed');
            } else {
                hero.style.setProperty('--motion-delay', '0ms');
                window.setTimeout(function () {
                    hero.classList.add('is-revealed');
                }, 60);
            }
        }

        revealWithStagger($$('.ops-metric-card', $('#ops-live-grid')), {
            stagger: 95,
            baseDelay: 180,
            onReveal: function (card) {
                animateCountUp($('.ops-metric-card__number', card), 140);
            }
        });

        revealWithStagger($$('.ops-annual-item', $('#ops-annual-strip')), {
            stagger: 85,
            baseDelay: 720,
            onReveal: function (item) {
                animateCountUp($('.ops-annual-item__number', item), 120);
            }
        });

        window.setTimeout(function () {
            document.body.classList.remove('ops-motion-pending');
        }, prefersReducedMotion() ? 0 : 1600);

        var chartsGrid = $('.ops-charts-grid');
        if (!chartsGrid || !dash.charts) {
            return;
        }

        var chartCards = $$('.ops-chart-card', chartsGrid);
        var chartsBuilt = false;

        function buildOperationsCharts() {
            if (chartsBuilt || !global.Chart) {
                return;
            }
            chartsBuilt = true;
            buildOpsChart('ops-chart-trips', 'bar', dash.charts.monthlyTrips);
            buildOpsChart('ops-chart-waste', 'line', dash.charts.monthlyWaste);
            buildOpsChart('ops-chart-regions', 'doughnut', dash.charts.regionShare, {
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: {
                            boxWidth: 10,
                            padding: 12,
                            color: '#3f484f',
                            font: { family: 'Prompt, sans-serif', size: 11 }
                        }
                    }
                }
            });
            buildOpsChart('ops-chart-mix', 'doughnut', dash.charts.serviceMix, {
                plugins: {
                    legend: {
                        display: true,
                        position: 'bottom',
                        labels: {
                            boxWidth: 10,
                            padding: 12,
                            color: '#3f484f',
                            font: { family: 'Prompt, sans-serif', size: 11 }
                        }
                    }
                }
            });
        }

        function revealCharts() {
            revealWithStagger(chartCards, {
                stagger: 110,
                baseDelay: 0,
                onReveal: function () {
                    if (!chartsBuilt) {
                        buildOperationsCharts();
                    }
                }
            });
        }

        if (prefersReducedMotion()) {
            chartCards.forEach(function (card) {
                card.classList.add('is-revealed');
            });
            buildOperationsCharts();
            return;
        }

        if (!('IntersectionObserver' in window)) {
            revealCharts();
            return;
        }

        var chartObserver = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) {
                    return;
                }
                revealCharts();
                chartObserver.disconnect();
            });
        }, { threshold: 0.12 });

        chartObserver.observe(chartsGrid);
    }

    function initOperationsPage() {
        if (document.body.getAttribute('data-page') !== 'operations') {
            return;
        }
        var dash = global.TES_SITE_DATA && global.TES_SITE_DATA.operationsDashboard;
        if (!dash) {
            return;
        }

        var updatedEl = $('#ops-updated-at');
        if (updatedEl) {
            updatedEl.textContent = dash.updatedAtLabel || '';
        }

        var privacyEl = $('#ops-privacy-text');
        if (privacyEl && dash.privacyNote) {
            privacyEl.textContent = dash.privacyNote;
        }

        renderOperationsLiveCards(dash.live);
        renderOperationsAnnual(dash.annualHighlights);
        initOpsPageMotion(dash);
    }

    function initBackToTop() {
        var btn = $('#back-to-top');
        if (!btn) {
            return;
        }

        function toggleVisibility() {
            var show = window.scrollY > 320;
            btn.classList.toggle('is-visible', show);
            btn.setAttribute('aria-hidden', show ? 'false' : 'true');
        }

        btn.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        window.addEventListener('scroll', toggleVisibility, { passive: true });
        toggleVisibility();
    }

    var searchModal;
    var searchInput;
    var searchLastFocus;

    function openSearchModal() {
        searchModal = $('#search-modal');
        if (!searchModal) {
            return;
        }
        closeMobileMenu();
        closeVideoModal();
        searchLastFocus = document.activeElement;
        searchModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        searchInput = $('#search-input');
        if (searchInput) {
            searchInput.value = '';
            renderSearchResults('');
            searchInput.focus();
        }
    }

    function closeSearchModal() {
        if (!searchModal) {
            searchModal = $('#search-modal');
        }
        if (!searchModal || searchModal.getAttribute('aria-hidden') === 'true') {
            return;
        }
        searchModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
        if (searchLastFocus && typeof searchLastFocus.focus === 'function') {
            searchLastFocus.focus();
        }
    }

    function escapeHtml(text) {
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function renderSearchResults(query) {
        var resultsEl = $('#search-results');
        var emptyEl = $('#search-empty');
        if (!resultsEl || !window.TES_SITE_DATA) {
            return;
        }

        var q = query.trim().toLowerCase();
        if (!q) {
            resultsEl.innerHTML = '';
            if (emptyEl) {
                emptyEl.hidden = true;
            }
            return;
        }

        var matches = TES_SITE_DATA.searchIndex.filter(function (item) {
            var haystack = (item.title + ' ' + item.excerpt + ' ' + (item.keywords || '')).toLowerCase();
            return haystack.indexOf(q) !== -1;
        }).slice(0, 8);

        if (!matches.length) {
            resultsEl.innerHTML = '';
            if (emptyEl) {
                emptyEl.hidden = false;
            }
            return;
        }

        if (emptyEl) {
            emptyEl.hidden = true;
        }

        resultsEl.innerHTML = matches
            .map(function (item) {
                return (
                    '<a class="search-result" href="' +
                    escapeHtml(item.url) +
                    '" role="option">' +
                    '<span class="search-result__type">' +
                    escapeHtml(item.type) +
                    '</span>' +
                    '<span class="search-result__title font-label-md text-label-md">' +
                    escapeHtml(item.title) +
                    '</span>' +
                    '<span class="search-result__excerpt font-body-md text-body-md">' +
                    escapeHtml(item.excerpt) +
                    '</span>' +
                    '</a>'
                );
            })
            .join('');
    }

    function initSearchModal() {
        searchModal = $('#search-modal');
        if (!searchModal) {
            return;
        }

        ['#search-open-btn', '#search-open-btn-mobile', '#search-open-btn-menu'].forEach(function (selector) {
            var btn = $(selector);
            if (btn) {
                btn.addEventListener('click', function () {
                    openSearchModal();
                });
            }
        });

        var closeBtn = $('#search-modal-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', closeSearchModal);
        }

        $$('[data-search-close]', searchModal).forEach(function (overlay) {
            overlay.addEventListener('click', closeSearchModal);
        });

        searchInput = $('#search-input');
        if (searchInput) {
            searchInput.addEventListener('input', function () {
                renderSearchResults(searchInput.value);
            });
        }
    }

    function initNewsListPage() {
        var container = $('#news-list');
        if (!container || !window.TES_SITE_DATA) {
            return;
        }

        container.innerHTML = TES_SITE_DATA.news
            .map(function (item) {
                return (
                    '<article class="news-card bento-card rounded-2xl overflow-hidden flex flex-col" role="listitem">' +
                    '<a class="news-card__link flex flex-col flex-1" href="news-detail.html?slug=' +
                    encodeURIComponent(item.slug) +
                    '">' +
                    '<img alt="' +
                    escapeHtml(item.imageAlt) +
                    '" class="news-card-image" src="' +
                    escapeHtml(item.image) +
                    '" loading="lazy"/>' +
                    '<div class="p-6 flex flex-col flex-1">' +
                    '<p class="font-label-sm text-label-sm text-outline mb-2">' +
                    escapeHtml(item.date) +
                    '</p>' +
                    '<h2 class="font-headline-md text-headline-md text-on-surface mb-2">' +
                    escapeHtml(item.title) +
                    '</h2>' +
                    '<p class="font-body-md text-body-md text-on-surface-variant flex-1">' +
                    escapeHtml(item.excerpt) +
                    '</p>' +
                    '</div></a></article>'
                );
            })
            .join('');
    }

    function initNewsDetailPage() {
        var titleEl = $('#news-detail-title');
        if (!titleEl || !window.TES_SITE_DATA) {
            return;
        }

        var params = new URLSearchParams(window.location.search);
        var slug = params.get('slug');
        var article = TES_SITE_DATA.news.find(function (item) {
            return item.slug === slug;
        });

        if (!article) {
            titleEl.textContent = 'ไม่พบข่าวที่ต้องการ';
            $('#news-detail-body').textContent = 'กรุณากลับไปที่หน้ารายการข่าว';
            return;
        }

        document.title = article.title + ' | TES — Thai Environment System';
        $('#news-detail-date').textContent = article.date;
        titleEl.textContent = article.title;
        var breadcrumb = $('#news-detail-breadcrumb');
        if (breadcrumb) {
            breadcrumb.textContent = article.title;
        }
        var image = $('#news-detail-image');
        if (image) {
            image.src = article.image;
            image.alt = article.imageAlt;
        }
        $('#news-detail-body').innerHTML = '<p>' + escapeHtml(article.body) + '</p>';
    }

    document.addEventListener('DOMContentLoaded', function () {
        initSmoothScroll();
        initMobileMenu();
        initGlobalShortcuts();
        if ($('#home')) {
            initNavSpy();
        }
        initFaq();
        initVideoModal();
        initContactForm();
        initNewsPagination();
        initTrustSlider();
        initCorporateStats();
        initOperationsPage();
        initBackToTop();
        initSearchModal();
        initNewsListPage();
        initNewsDetailPage();
    });
})();
