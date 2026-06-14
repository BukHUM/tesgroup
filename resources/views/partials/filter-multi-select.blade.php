@php
    $name = $name ?? 'work_route_ids';
    $fieldId = $fieldId ?? str_replace(['[', ']'], '_', $name);
    $label = $label ?? 'สายงาน';
    $placeholder = $placeholder ?? 'ทุกสายงาน';
    $selectedIds = array_map('intval', (array) ($selected ?? request()->input($name, [])));
    $options = $options ?? [];
    $count = count(array_intersect(
        $selectedIds,
        collect($options)->pluck('id')->map(fn ($id) => (int) $id)->all()
    ));
    $summary = $count > 0 ? "เลือก {$count} สายงาน" : $placeholder;
@endphp

<div class="relative w-full sm:min-w-[11rem] sm:max-w-[15rem]" data-filter-multi-select data-field-id="{{ $fieldId }}">
    <label for="{{ $fieldId }}_toggle" class="block text-sm font-medium text-gray-700 mb-1">{{ $label }}</label>
    <button type="button"
            id="{{ $fieldId }}_toggle"
            class="w-full px-3 py-2 border border-gray-300 rounded-lg text-left text-sm bg-white flex items-center justify-between gap-2 focus:outline-none focus:ring-1 focus:ring-blue-500 focus:border-blue-500"
            data-filter-multi-select-toggle
            aria-expanded="false"
            aria-haspopup="listbox">
        <span class="truncate text-gray-900" data-filter-multi-select-label>{{ $summary }}</span>
        <i class="fas fa-chevron-down text-gray-400 text-xs shrink-0" data-filter-multi-select-chevron></i>
    </button>
    <div
        class="hidden absolute left-0 right-0 z-50 mt-1 max-h-64 overflow-y-auto rounded-lg border border-gray-200 bg-white shadow-lg p-2"
        data-filter-multi-select-panel
        role="listbox">
        @forelse($options as $opt)
            @php
                $optId = (int) ($opt['id'] ?? 0);
                $optLabel = (string) ($opt['label'] ?? '');
            @endphp
            <label class="flex items-start gap-2 rounded-md px-2 py-1.5 text-sm text-gray-800 hover:bg-gray-50 cursor-pointer">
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
                var placeholder = @json($placeholder);
                if (!label) return;
                label.textContent = checked > 0 ? 'เลือก ' + checked + ' สายงาน' : placeholder;
            }

            function closeMultiSelect(root) {
                var panel = root.querySelector('[data-filter-multi-select-panel]');
                var toggle = root.querySelector('[data-filter-multi-select-toggle]');
                var chevron = root.querySelector('[data-filter-multi-select-chevron]');
                if (panel) panel.classList.add('hidden');
                if (toggle) toggle.setAttribute('aria-expanded', 'false');
                if (chevron) chevron.classList.remove('rotate-180');
            }

            function openMultiSelect(root) {
                var panel = root.querySelector('[data-filter-multi-select-panel]');
                var toggle = root.querySelector('[data-filter-multi-select-toggle]');
                var chevron = root.querySelector('[data-filter-multi-select-chevron]');
                if (panel) panel.classList.remove('hidden');
                if (toggle) toggle.setAttribute('aria-expanded', 'true');
                if (chevron) chevron.classList.add('rotate-180');
            }

            document.querySelectorAll('[data-filter-multi-select]').forEach(function (root) {
                updateMultiSelectLabel(root);

                var toggle = root.querySelector('[data-filter-multi-select-toggle]');
                if (toggle) {
                    toggle.addEventListener('click', function (e) {
                        e.preventDefault();
                        var panel = root.querySelector('[data-filter-multi-select-panel]');
                        if (panel && panel.classList.contains('hidden')) {
                            document.querySelectorAll('[data-filter-multi-select-panel]').forEach(function (p) {
                                if (!root.contains(p)) p.classList.add('hidden');
                            });
                            openMultiSelect(root);
                        } else {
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
