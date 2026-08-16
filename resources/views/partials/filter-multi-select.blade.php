@php
    $name = $name ?? 'work_route_ids';
    $fieldId = $fieldId ?? str_replace(['[', ']'], '_', $name);
    $label = $label ?? 'สายงาน';
    $placeholder = $placeholder ?? 'ทุกสายงาน';
    $searchPlaceholder = $searchPlaceholder ?? 'พิมพ์ค้นหาสายงาน…';
    $selectedIds = array_map('intval', (array) ($selected ?? request()->input($name, [])));
    $options = $options ?? [];
    $wrapperClass = $wrapperClass ?? 'relative w-full sm:min-w-[11rem] sm:max-w-[15rem]';
    $count = count(array_intersect(
        $selectedIds,
        collect($options)->pluck('id')->map(fn ($id) => (int) $id)->all()
    ));
    $summary = $count > 0 ? "เลือก {$count} สายงาน" : $placeholder;
@endphp

<div class="{{ $wrapperClass }}" data-filter-multi-select data-field-id="{{ $fieldId }}" data-filter-placeholder="{{ $placeholder }}">
    <label for="{{ $fieldId }}_toggle" class="block text-sm font-medium text-gray-700 mb-1">{{ $label }}</label>
    <button type="button"
            id="{{ $fieldId }}_toggle"
            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-left text-sm bg-white flex items-center justify-between gap-2 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
            data-filter-multi-select-toggle
            aria-expanded="false"
            aria-haspopup="listbox">
        <span class="truncate text-gray-900" data-filter-multi-select-label>{{ $summary }}</span>
        <i class="fas fa-chevron-down text-gray-400 text-xs shrink-0 transition-transform" data-filter-multi-select-chevron></i>
    </button>
    <div
        class="hidden absolute left-0 z-50 mt-1 w-full min-w-full rounded-lg border border-gray-200 bg-white shadow-lg"
        data-filter-multi-select-panel
        role="listbox">
        <div class="sticky top-0 z-10 border-b border-gray-100 bg-white p-2">
            <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                    <i class="fas fa-search text-xs"></i>
                </span>
                <input type="search"
                       data-filter-multi-select-search
                       class="w-full rounded-md border border-gray-300 py-1.5 pl-8 pr-3 text-sm text-gray-900 placeholder:text-gray-400 focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                       placeholder="{{ $searchPlaceholder }}"
                       autocomplete="off"
                       aria-label="{{ $searchPlaceholder }}">
            </div>
        </div>
        <div class="max-h-56 overflow-y-auto p-2" data-filter-multi-select-options>
            @forelse($options as $opt)
                @php
                    $optId = (int) ($opt['id'] ?? 0);
                    $optLabel = (string) ($opt['label'] ?? '');
                    $searchHay = strtolower($optLabel);
                @endphp
                <label
                    class="filter-multi-select-item flex items-start gap-2 rounded-md px-2 py-1.5 text-sm text-gray-800 hover:bg-gray-50 cursor-pointer"
                    data-filter-multi-select-item
                    data-search="{{ $searchHay }}">
                    <input type="checkbox"
                           name="{{ $name }}[]"
                           value="{{ $optId }}"
                           class="mt-0.5 rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                           data-filter-multi-select-checkbox
                           {{ in_array($optId, $selectedIds, true) ? 'checked' : '' }}>
                    <span class="leading-snug">{{ $optLabel }}</span>
                </label>
            @empty
                <p class="px-2 py-2 text-sm text-gray-500">ยังไม่มีสายงานในระบบ</p>
            @endforelse
            <p class="hidden px-2 py-3 text-sm text-gray-500 text-center" data-filter-multi-select-empty>
                ไม่พบสายงานที่ตรงกับคำค้นหา
            </p>
        </div>
    </div>
</div>

@once
    @push('scripts')
        <script>
        (function () {
            function updateMultiSelectLabel(root) {
                var boxes = root.querySelectorAll('[data-filter-multi-select-checkbox]');
                var checked = Array.from(boxes).filter(function (el) { return el.checked; }).length;
                var label = root.querySelector('[data-filter-multi-select-label]');
                var placeholder = root.getAttribute('data-filter-placeholder') || 'ทุกสายงาน';
                if (!label) return;
                label.textContent = checked > 0 ? 'เลือก ' + checked + ' สายงาน' : placeholder;
            }

            function filterMultiSelectOptions(root, query) {
                var q = (query || '').trim().toLowerCase();
                var items = root.querySelectorAll('[data-filter-multi-select-item]');
                var visible = 0;
                items.forEach(function (item) {
                    var hay = item.getAttribute('data-search') || '';
                    var show = q === '' || hay.indexOf(q) !== -1;
                    item.classList.toggle('hidden', !show);
                    if (show) visible++;
                });
                var empty = root.querySelector('[data-filter-multi-select-empty]');
                if (empty) {
                    empty.classList.toggle('hidden', visible > 0 || items.length === 0);
                }
            }

            function closeMultiSelect(root) {
                var panel = root.querySelector('[data-filter-multi-select-panel]');
                var toggle = root.querySelector('[data-filter-multi-select-toggle]');
                var chevron = root.querySelector('[data-filter-multi-select-chevron]');
                var search = root.querySelector('[data-filter-multi-select-search]');
                if (panel) panel.classList.add('hidden');
                if (toggle) toggle.setAttribute('aria-expanded', 'false');
                if (chevron) chevron.classList.remove('rotate-180');
                if (search) {
                    search.value = '';
                    filterMultiSelectOptions(root, '');
                }
            }

            function openMultiSelect(root) {
                var panel = root.querySelector('[data-filter-multi-select-panel]');
                var toggle = root.querySelector('[data-filter-multi-select-toggle]');
                var chevron = root.querySelector('[data-filter-multi-select-chevron]');
                var search = root.querySelector('[data-filter-multi-select-search]');
                if (panel) panel.classList.remove('hidden');
                if (toggle) toggle.setAttribute('aria-expanded', 'true');
                if (chevron) chevron.classList.add('rotate-180');
                if (search) {
                    setTimeout(function () {
                        search.focus();
                    }, 0);
                }
            }

            document.querySelectorAll('[data-filter-multi-select]').forEach(function (root) {
                updateMultiSelectLabel(root);

                var toggle = root.querySelector('[data-filter-multi-select-toggle]');
                if (toggle) {
                    toggle.addEventListener('click', function (e) {
                        e.preventDefault();
                        var panel = root.querySelector('[data-filter-multi-select-panel]');
                        if (panel && panel.classList.contains('hidden')) {
                            document.querySelectorAll('[data-filter-multi-select]').forEach(function (other) {
                                if (other !== root) closeMultiSelect(other);
                            });
                            openMultiSelect(root);
                        } else {
                            closeMultiSelect(root);
                        }
                    });
                }

                var search = root.querySelector('[data-filter-multi-select-search]');
                if (search) {
                    search.addEventListener('input', function () {
                        filterMultiSelectOptions(root, search.value);
                        if (multiKbNav) multiKbNav.reset();
                    });
                    var panel = root.querySelector('[data-filter-multi-select-panel]');
                    var multiKbNav = typeof window.tesAttachDropdownKeyboardNav === 'function' && panel
                        ? window.tesAttachDropdownKeyboardNav({
                            searchInput: search,
                            dropdown: panel,
                            getOptions: function () {
                        return Array.from(root.querySelectorAll('[data-filter-multi-select-item]:not(.hidden)'));
                    },
                    isOpen: function () { return panel && !panel.classList.contains('hidden'); },
                    onOpen: function () {
                        document.querySelectorAll('[data-filter-multi-select]').forEach(function (other) {
                            if (other !== root) closeMultiSelect(other);
                        });
                        openMultiSelect(root);
                    },
                    onClose: function () { closeMultiSelect(root); },
                    activeClass: 'tes-dd-active bg-primary-50 ring-1 ring-inset ring-primary-200',
                })
                : null;
                    search.addEventListener('keydown', function (e) {
                        if (e.key === 'Escape' && !multiKbNav) {
                            closeMultiSelect(root);
                        }
                    });
                }

                root.querySelectorAll('[data-filter-multi-select-checkbox]').forEach(function (box) {
                    box.addEventListener('change', function () {
                        updateMultiSelectLabel(root);
                    });
                });
            });

            document.addEventListener('click', function (e) {
                if (e.target.closest('[data-filter-multi-select]')) return;
                document.querySelectorAll('[data-filter-multi-select]').forEach(closeMultiSelect);
            });
        })();
        </script>
    @endpush
@endonce
