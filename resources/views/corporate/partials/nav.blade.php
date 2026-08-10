@php
    use App\Support\CorporateSite;
    $brand = $brand ?? config('corporate.brand');
    $siteLogoUrl = $siteLogoUrl ?? asset('logo-removebg-preview.png');
    $navItems = $navItems ?? [];
    $searchEnabled = $searchEnabled ?? true;
    $homeUrl = CorporateSite::route('home');
@endphp
<header class="tes-corp-nav" aria-label="เมนูหลัก">
    <div class="tes-corp-nav__inner">
        <a href="{{ $homeUrl }}" class="tes-corp-nav__brand">
            <img src="{{ $siteLogoUrl }}" alt="{{ $brand['short_name'] ?? 'TES' }} — {{ $brand['legal_name'] ?? '' }}" class="tes-corp-nav__logo" width="120" height="40">
        </a>

        <nav id="desktop-nav" class="tes-corp-nav__links" aria-label="เมนูเดสก์ท็อป">
            @foreach($navItems as $item)
                <a class="tes-corp-nav__link" href="{{ $item['href'] }}" data-nav-link>{{ $item['label'] }}</a>
            @endforeach
        </nav>

        <div class="tes-corp-nav__actions">
            @if($searchEnabled)
                <button type="button" class="tes-corp-nav__icon-btn" @click="openSearch()" aria-label="ค้นหา" aria-haspopup="dialog" aria-controls="search-modal">
                    <span class="material-symbols-outlined" aria-hidden="true">search</span>
                </button>
            @endif
            <button type="button" class="tes-corp-nav__icon-btn md:hidden" @click="mobileOpen = !mobileOpen" :aria-expanded="mobileOpen.toString()" aria-controls="mobile-menu" aria-label="เปิดเมนู">
                <span class="material-symbols-outlined" aria-hidden="true" x-text="mobileOpen ? 'close' : 'menu'"></span>
            </button>
        </div>
    </div>

    <div id="mobile-menu" class="tes-corp-nav__mobile" x-show="mobileOpen" x-cloak @click.outside="mobileOpen = false">
        <nav class="tes-corp-nav__mobile-links" aria-label="เมนูมือถือ">
            @foreach($navItems as $item)
                <a class="tes-corp-nav__mobile-link" href="{{ $item['href'] }}" @click="mobileOpen = false">{{ $item['label'] }}</a>
            @endforeach
            @if($searchEnabled)
                <button type="button" class="tes-corp-nav__mobile-link w-full text-left" @click="mobileOpen = false; openSearch()">
                    ค้นหา
                </button>
            @endif
        </nav>
    </div>
</header>

@if($searchEnabled)
<div id="search-modal"
     class="search-modal"
     role="dialog"
     aria-modal="true"
     aria-labelledby="search-modal-title"
     :aria-hidden="(!searchOpen).toString()"
     x-show="searchOpen"
     x-cloak
     @keydown.escape.window="closeSearch()">
    <div class="search-modal__overlay" @click="closeSearch()" aria-hidden="true"></div>
    <div class="search-modal__panel" role="document" @click.stop>
        <div class="search-modal__header">
            <h2 id="search-modal-title" class="search-modal__title">ค้นหา</h2>
            <button type="button" class="search-modal__close" @click="closeSearch()" aria-label="ปิดการค้นหา">
                <span class="material-symbols-outlined" aria-hidden="true">close</span>
            </button>
        </div>
        <div class="search-modal__field-wrap">
            <span class="material-symbols-outlined search-modal__field-icon" aria-hidden="true">search</span>
            <input type="search"
                   class="search-modal__input"
                   placeholder="ใส่คีย์เวิร์ดเพื่อค้นหา"
                   autocomplete="off"
                   x-model="searchQ"
                   @input="onSearchInput()"
                   x-ref="searchInput">
        </div>
        <p class="search-modal__hint">พิมพ์คำค้นหาเพื่อดูผลลัพธ์ทันที</p>
        <div class="search-modal__results" role="listbox" aria-label="ผลการค้นหา">
            <template x-for="item in searchResults" :key="item.url">
                <a class="search-result" :href="item.url" role="option" @click="closeSearch()">
                    <span class="search-result__type" x-text="item.type"></span>
                    <span class="search-result__title" x-text="item.title"></span>
                    <span class="search-result__excerpt" x-text="item.excerpt"></span>
                </a>
            </template>
        </div>
        <p class="search-modal__empty" x-show="searchTried && searchResults.length === 0" x-cloak>ไม่พบผลลัพธ์ที่ตรงกับคำค้นหา</p>
    </div>
</div>
@endif
