import { attachDropdownKeyboardNav } from './dropdown-keyboard-nav';
import { jsonHeaders } from './csrf';

function getTypeLabel(type) {
    const labels = {
        user: 'พนักงาน',
        hospital: 'โรงพยาบาล',
        factory: 'โรงกำจัดมูลฝอย',
        supplier: 'ตัวแทนจำหน่าย',
        vehicle: 'รถเก็บขน',
        transaction: 'รายการ',
        waste_type: 'ประเภทมูลฝอย',
    };
    return labels[type] || type;
}

function bindGlobalSearch({ input, results, loading, content, footer, viewAll, onEscape }) {
    if (!input || !results || !loading || !content || !footer || !viewAll) {
        return { hideSearchResults() {}, performGlobalSearch() {} };
    }

    let searchTimeout;

    async function performGlobalSearch(query) {
        if (query.length < 2) {
            hideSearchResults();
            return;
        }

        showSearchLoading();

        try {
            const response = await fetch(`/api/global-search?q=${encodeURIComponent(query)}&limit=10`, {
                method: 'GET',
                headers: jsonHeaders(),
                credentials: 'same-origin',
            });

            if (response.ok) {
                const data = await response.json();
                displaySearchResults(data.data, query);
            } else {
                showSearchError('เกิดข้อผิดพลาดในการค้นหา');
            }
        } catch (error) {
            console.error('Search error:', error);
            showSearchError('ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้');
        }
    }

    function displaySearchResults(searchData, query) {
        loading.classList.add('hidden');

        if (!searchData || searchData.length === 0) {
            content.innerHTML = `
                <div class="p-4 text-center text-gray-500">
                    <div class="w-12 h-12 rounded-full bg-gray-100 flex items-center justify-center mx-auto mb-2">
                        <i class="fas fa-search text-gray-400"></i>
                    </div>
                    <p class="text-gray-600 font-medium">ไม่พบผลการค้นหา</p>
                    <p class="text-sm text-gray-400 mt-1">ลองใช้คำค้นหาอื่น</p>
                </div>`;
            footer.classList.add('hidden');
        } else {
            content.innerHTML = searchData.map((result) => `
                <a href="${result.url}" class="search-result-item block px-4 py-3 cursor-pointer border-b border-gray-100 last:border-b-0 hover:bg-gray-50">
                    <div class="flex items-start space-x-3">
                        <div class="flex-shrink-0 mt-1">
                            <div class="w-8 h-8 rounded-full bg-gray-100 flex items-center justify-center">
                                <i class="${result.icon} ${result.icon_color} text-sm"></i>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-medium text-gray-900">${result.title}</p>
                            <p class="text-sm text-gray-600 mt-1">${result.subtitle}</p>
                            <div class="flex items-center mt-1">
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                    ${getTypeLabel(result.type)}
                                </span>
                            </div>
                        </div>
                    </div>
                </a>`).join('');

            footer.classList.remove('hidden');
            viewAll.href = `/search?q=${encodeURIComponent(query)}`;
        }

        results.classList.remove('hidden');
        kbNav?.reset();
    }

    function showSearchLoading() {
        loading.classList.remove('hidden');
        content.innerHTML = '';
        footer.classList.add('hidden');
        results.classList.remove('hidden');
    }

    function showSearchError(message) {
        loading.classList.add('hidden');
        content.innerHTML = `
            <div class="p-4 text-center text-red-500">
                <div class="w-12 h-12 rounded-full bg-red-100 flex items-center justify-center mx-auto mb-2">
                    <i class="fas fa-exclamation-triangle text-red-600"></i>
                </div>
                <p class="text-red-600 font-medium">${message}</p>
            </div>`;
        footer.classList.add('hidden');
        results.classList.remove('hidden');
        kbNav?.reset();
    }

    function hideSearchResults() {
        results.classList.add('hidden');
        kbNav?.reset();
    }

    const kbNav = attachDropdownKeyboardNav({
        searchInput: input,
        dropdown: results,
        getOptions: () => Array.from(content.querySelectorAll('a.search-result-item')),
        isOpen: () => !results.classList.contains('hidden'),
        onOpen: () => {
            const q = input.value.trim();
            if (q.length >= 2) performGlobalSearch(q);
        },
        onClose: hideSearchResults,
        activeClass: 'tes-dd-active bg-primary-50 ring-1 ring-inset ring-primary-200',
    });

    input.addEventListener('input', (e) => {
        const query = e.target.value.trim();
        if (searchTimeout) clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => performGlobalSearch(query), 300);
    });

    // Escape is handled by kbNav; keep blur callback.
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            onEscape?.();
        }
    });

    return { hideSearchResults, performGlobalSearch };
}

export function initGlobalSearch({ onCloseMobile } = {}) {
    const mobileSearchMq = window.matchMedia('(max-width: 767px)');

    const desktopSearch = bindGlobalSearch({
        input: document.getElementById('globalSearchInput'),
        results: document.getElementById('searchResults'),
        loading: document.getElementById('searchLoading'),
        content: document.getElementById('searchContent'),
        footer: document.getElementById('searchFooter'),
        viewAll: document.getElementById('viewAllResults'),
        onEscape: () => document.getElementById('globalSearchInput')?.blur(),
    });

    const mobileSearch = bindGlobalSearch({
        input: document.getElementById('globalSearchInputMobile'),
        results: document.getElementById('searchResultsMobile'),
        loading: document.getElementById('searchLoadingMobile'),
        content: document.getElementById('searchContentMobile'),
        footer: document.getElementById('searchFooterMobile'),
        viewAll: document.getElementById('viewAllResultsMobile'),
        onEscape: () => onCloseMobile?.(),
    });

    document.addEventListener('click', (e) => {
        const globalSearchInput = document.getElementById('globalSearchInput');
        const searchResults = document.getElementById('searchResults');
        if (globalSearchInput && searchResults
            && !globalSearchInput.contains(e.target)
            && !searchResults.contains(e.target)) {
            desktopSearch.hideSearchResults();
        }
    });

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            if (mobileSearchMq.matches) {
                onCloseMobile?.(); // caller opens via Alpine; dispatch event
                document.dispatchEvent(new CustomEvent('tes:open-mobile-search'));
            } else {
                document.getElementById('globalSearchInput')?.focus();
            }
        }
    });

    return { desktopSearch, mobileSearch, hideMobileResults: () => mobileSearch.hideSearchResults() };
}
