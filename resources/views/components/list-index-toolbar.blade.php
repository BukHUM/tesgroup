@props([
    'indexRoute',
    'exportRoute' => null,
    'filterKeys' => [],
    'perPageOptions' => null,
    'defaultPerPage' => null,
    'title' => null,
])

@php
    $perPageOptions = $perPageOptions ?? \App\Support\PerPage::options();
    $defaultPerPage = $defaultPerPage ?? \App\Support\PerPage::default();
@endphp

<div class="p-6 border-b border-gray-200">
    <div class="flex justify-between items-center flex-wrap gap-3">
        @if($title)
            <h3 class="text-lg font-semibold text-gray-900">{{ $title }}</h3>
        @else
            <div></div>
        @endif
        <div class="flex flex-wrap items-center gap-2 sm:gap-3">
            <form method="GET" action="{{ $indexRoute }}" class="inline-flex items-center gap-2" x-data="autoSubmit">
                @foreach($filterKeys as $key)
                    @if(request()->filled($key))
                        <input type="hidden" name="{{ $key }}" value="{{ request($key) }}">
                    @endif
                @endforeach
                <span class="text-sm text-gray-600 whitespace-nowrap">แสดง</span>
                <select name="per_page"
                        x-on:change="submit"
                        class="px-2 py-1 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary-500/40 bg-white">
                    @foreach($perPageOptions as $size)
                        <option value="{{ $size }}" {{ (int) request('per_page', $defaultPerPage) === (int) $size ? 'selected' : '' }}>
                            {{ $size }}
                        </option>
                    @endforeach
                </select>
                <span class="text-sm text-gray-600 whitespace-nowrap">รายการ</span>
                <noscript><button type="submit" class="text-sm underline">ตกลง</button></noscript>
            </form>
            @if($exportRoute)
                <a href="{{ $exportRoute }}"
                   class="px-3 py-1 text-sm border border-gray-300 rounded-lg hover:bg-gray-50 inline-flex items-center"
                   title="ส่งออกเป็น Excel ตามตัวกรองปัจจุบัน">
                    <i class="fas fa-download mr-1"></i>
                    ส่งออก
                </a>
            @endif
            {{ $slot }}
        </div>
    </div>
</div>
