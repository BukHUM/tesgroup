@php
    $title = \App\Support\CmsPageTitle::current();
@endphp

@if ($title !== '')
    <div class="fi-cms-topbar-title" data-cms-topbar-title="1">
        <h1 class="fi-cms-topbar-title-text truncate" title="{{ $title }}">
            {{ $title }}
        </h1>
    </div>
@endif
