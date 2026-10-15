@push('scripts')
<x-csp-script>
(function () {
    var root = document.querySelector('[data-user-form-tabs]');
    if (!root) {
        return;
    }

    var buttons = Array.from(root.querySelectorAll('[data-user-form-tab]'));
    var panels = Array.from(root.querySelectorAll('[data-user-form-panel]'));
    var storageKey = root.getAttribute('data-storage-key') || 'user-form-tab';

    function activate(tabId, persist) {
        buttons.forEach(function (btn) {
            var active = btn.getAttribute('data-user-form-tab') === tabId;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        panels.forEach(function (panel) {
            var show = panel.getAttribute('data-user-form-panel') === tabId;
            panel.hidden = !show;
        });
        if (persist !== false) {
            try {
                sessionStorage.setItem(storageKey, tabId);
            } catch (e) {}
        }
    }

    window.userFormActivateTab = activate;

    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            activate(btn.getAttribute('data-user-form-tab'));
        });
    });

    var initial = null;
    try {
        initial = sessionStorage.getItem(storageKey);
    } catch (e) {}
    if (!initial || !buttons.some(function (b) { return b.getAttribute('data-user-form-tab') === initial; })) {
        initial = buttons[0] ? buttons[0].getAttribute('data-user-form-tab') : null;
    }
    if (initial) {
        activate(initial, false);
    }

    var form = root.closest('form');
    if (form) {
        form.addEventListener('submit', function () {
            var firstInvalid = form.querySelector(':invalid');
            if (!firstInvalid) {
                return;
            }
            var panel = firstInvalid.closest('[data-user-form-panel]');
            if (panel) {
                activate(panel.getAttribute('data-user-form-panel'), false);
            }
        });
    }

    @if($errors->any())
    (function () {
        var firstError = root.querySelector('.text-red-600, .border-red-500');
        if (!firstError) {
            return;
        }
        var panel = firstError.closest('[data-user-form-panel]');
        if (panel) {
            activate(panel.getAttribute('data-user-form-panel'), false);
        }
    })();
    @endif
})();
</x-csp-script>
@endpush
