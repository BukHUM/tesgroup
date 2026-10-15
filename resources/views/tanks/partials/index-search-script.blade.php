@push('scripts')
<x-csp-script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('tank-index-search');
    const wrap = document.getElementById('tank-index-search-wrap');
    const results = document.getElementById('tank-index-search-results');
    const loading = document.getElementById('tank-index-search-loading');
    const content = document.getElementById('tank-index-search-content');
    const footer = document.getElementById('tank-index-search-footer');
    const form = document.getElementById('tank-index-filter-form');
    const searchUrl = @json(route('tanks.search'));
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    if (!input || !results || !loading || !content || !footer) {
        return;
    }

    let searchTimeout = null;
    let activeController = null;

    function hideResults() {
        results.classList.add('hidden');
        input.setAttribute('aria-expanded', 'false');
        if (kbNav) kbNav.reset();
    }

    function showResults() {
        results.classList.remove('hidden');
        input.setAttribute('aria-expanded', 'true');
    }

    function showLoading() {
        loading.classList.remove('hidden');
        content.innerHTML = '';
        footer.classList.add('hidden');
        showResults();
    }

    function showError(message) {
        loading.classList.add('hidden');
        content.innerHTML =
            '<div class="p-4 text-center text-red-500">' +
            '<div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center mx-auto mb-2">' +
            '<i class="fas fa-exclamation-triangle text-red-600"></i></div>' +
            '<p class="text-red-600 font-medium">' + escapeHtml(message) + '</p></div>';
        footer.classList.add('hidden');
        showResults();
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function navigateTo(url) {
        if (url) {
            window.location.href = url;
        }
    }

    async function performSearch(query) {
        if (query.length < 2) {
            hideResults();
            return;
        }

        if (activeController) {
            activeController.abort();
        }
        activeController = new AbortController();
        showLoading();

        try {
            const response = await fetch(
                searchUrl + '?q=' + encodeURIComponent(query) + '&limit=10',
                {
                    method: 'GET',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                    signal: activeController.signal,
                }
            );

            if (!response.ok) {
                showError('เกิดข้อผิดพลาดในการค้นหา');
                return;
            }

            const payload = await response.json();
            displayResults(payload.data || [], query);
        } catch (err) {
            if (err.name === 'AbortError') {
                return;
            }
            showError('ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้');
        } finally {
            activeController = null;
        }
    }

    function displayResults(items, query) {
        loading.classList.add('hidden');

        if (!items.length) {
            content.innerHTML =
                '<div class="p-4 text-center text-gray-500">' +
                '<div class="w-12 h-12 rounded-full bg-gray-100 flex items-center justify-center mx-auto mb-2">' +
                '<i class="fas fa-search text-gray-400"></i></div>' +
                '<p class="text-gray-600 font-medium">ไม่พบถังขยะ</p>' +
                '<p class="text-sm text-gray-400 mt-1">ลองคำอื่น หรือกดค้นหาเพื่อกรองตาราง</p></div>';
            footer.classList.remove('hidden');
            showResults();
            return;
        }

        content.innerHTML = items.map(function (item) {
            return (
                '<button type="button" class="tank-search-suggestion w-full text-left px-4 py-3 border-b border-gray-100 last:border-b-0 hover:bg-gray-50 focus:bg-gray-50 focus:outline-none" data-url="' + escapeHtml(item.url) + '">' +
                '<div class="flex items-start gap-3">' +
                '<div class="flex-shrink-0 mt-1"><div class="w-8 h-8 rounded-full bg-blue-50 flex items-center justify-center">' +
                '<i class="' + escapeHtml(item.icon) + ' ' + escapeHtml(item.icon_color) + ' text-sm"></i></div></div>' +
                '<div class="flex-1 min-w-0">' +
                '<p class="text-sm font-medium text-gray-900">' + item.title + '</p>' +
                '<p class="text-sm text-gray-600 mt-1 line-clamp-2">' + (item.subtitle || '') + '</p>' +
                '<span class="inline-flex items-center mt-1 px-2 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">' +
                escapeHtml(item.status_label || 'ถังขยะ') + '</span></div></div></button>'
            );
        }).join('');

        content.querySelectorAll('.tank-search-suggestion').forEach(function (btn) {
            btn.addEventListener('click', function () {
                navigateTo(btn.getAttribute('data-url'));
            });
        });

        footer.classList.remove('hidden');
        showResults();
        if (kbNav) kbNav.reset();
    }

    input.addEventListener('input', function (e) {
        const query = e.target.value.trim();
        if (searchTimeout) {
            clearTimeout(searchTimeout);
        }
        searchTimeout = setTimeout(function () {
            performSearch(query);
        }, 300);
    });

    input.addEventListener('focus', function () {
        const query = input.value.trim();
        if (query.length >= 2) {
            performSearch(query);
        }
    });

    const kbNav = typeof window.tesAttachDropdownKeyboardNav === 'function'
        ? window.tesAttachDropdownKeyboardNav({
            searchInput: input,
            dropdown: results,
            getOptions: function () {
                return Array.from(content.querySelectorAll('.tank-search-suggestion'));
            },
            isOpen: function () { return !results.classList.contains('hidden'); },
            onOpen: function () {
                const q = input.value.trim();
                if (q.length >= 2) performSearch(q);
            },
            onClose: hideResults,
            activeClass: 'tes-dd-active bg-primary-50 ring-1 ring-inset ring-primary-200',
        })
        : null;

    input.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            hideResults();
            input.blur();
        }
    });

    document.addEventListener('click', function (e) {
        if (wrap && !wrap.contains(e.target)) {
            hideResults();
        }
    });

    if (input.value.trim().length >= 2) {
        performSearch(input.value.trim());
    }
});
</x-csp-script>
@endpush
