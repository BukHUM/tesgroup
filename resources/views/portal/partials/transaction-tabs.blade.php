@php
    /** @var array<string, string> $tabs */
    /** @var array<string, int> $tabCounts */
    /** @var string $tab */
    /** @var array<string, mixed> $filterParams */
@endphp
<div class="portal-tabs-bar" data-portal-tab-bar>
    <div class="portal-tabs__track" data-portal-tab-track role="tablist" aria-label="หมวดรายการ">
        @foreach($tabs as $key => $label)
            <a href="{{ route('portal.transactions.index', array_merge(['tab' => $key], $filterParams)) }}"
               class="portal-tab {{ $tab === $key ? 'portal-tab--active' : '' }}"
               data-tab-index="{{ $loop->index }}"
               role="tab"
               aria-selected="{{ $tab === $key ? 'true' : 'false' }}">
                {{ $label }}
                <span class="tabular-nums opacity-90">({{ number_format($tabCounts[$key] ?? 0) }})</span>
            </a>
        @endforeach
    </div>
    <div class="portal-tabs-more" data-portal-tab-more hidden>
        <button type="button"
                class="portal-tabs-more__btn"
                data-portal-tab-more-btn
                aria-label="แท็บเพิ่มเติม"
                aria-haspopup="true"
                aria-expanded="false">
            <i class="fas fa-ellipsis-v" aria-hidden="true"></i>
        </button>
        <div class="portal-tabs-more__menu" data-portal-tab-menu role="menu" hidden></div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const bar = document.querySelector('[data-portal-tab-bar]');
    if (!bar) return;

    const track = bar.querySelector('[data-portal-tab-track]');
    const moreWrap = bar.querySelector('[data-portal-tab-more]');
    const menu = bar.querySelector('[data-portal-tab-menu]');
    const btn = bar.querySelector('[data-portal-tab-more-btn]');

    function allTabs() {
        return Array.from(bar.querySelectorAll('.portal-tab'));
    }

    function restoreOrder() {
        allTabs()
            .sort(function (a, b) {
                return Number(a.dataset.tabIndex) - Number(b.dataset.tabIndex);
            })
            .forEach(function (el) {
                track.appendChild(el);
            });
    }

    function closeMenu() {
        menu.hidden = true;
        btn.setAttribute('aria-expanded', 'false');
    }

    function isCompact() {
        return window.matchMedia('(max-width: 767px)').matches;
    }

    function redistribute() {
        restoreOrder();
        moreWrap.hidden = true;
        closeMenu();
        btn.classList.remove('portal-tabs-more__btn--has-active');

        if (!isCompact()) {
            return;
        }

        var guard = 0;
        while (track.scrollWidth > track.clientWidth + 1 && track.children.length > 1 && guard++ < 24) {
            var movable = Array.from(track.children).filter(function (el) {
                return !el.classList.contains('portal-tab--active');
            });
            if (!movable.length) break;
            menu.appendChild(movable[movable.length - 1]);
            moreWrap.hidden = false;
        }

        if (menu.querySelector('.portal-tab--active')) {
            btn.classList.add('portal-tabs-more__btn--has-active');
        }
    }

    btn.addEventListener('click', function (e) {
        e.stopPropagation();
        var open = menu.hidden;
        menu.hidden = !open;
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });

    document.addEventListener('click', function (e) {
        if (!bar.contains(e.target)) closeMenu();
    });

    if (typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(function () { redistribute(); }).observe(bar);
    }
    window.addEventListener('resize', redistribute);
    redistribute();
})();
</script>
@endpush
