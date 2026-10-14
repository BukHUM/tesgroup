{{--
    <x-ui.per-page />  — page-size selector (20 / 40 / 50 / 100).
    Keeps every other query parameter (filters, sort) and resets to page 1.
    Works without JS (button in <noscript>); with Alpine it submits on change.
--}}
@php
    use App\Support\PerPage;
    use Illuminate\Support\Arr;

    $current = PerPage::fromRequest();
    $keep = Arr::dot(request()->except([PerPage::QUERY_KEY, 'page']));
@endphp

<form method="GET" action="{{ url()->current() }}" x-data="autoSubmit" class="flex items-center gap-2 text-sm text-ink-600">
    @foreach ($keep as $key => $value)
        @php($parts = explode('.', (string) $key))
        <input type="hidden" name="{{ array_shift($parts).collect($parts)->map(fn ($p) => "[{$p}]")->implode('') }}" value="{{ $value }}">
    @endforeach

    <label for="per_page" class="whitespace-nowrap">แสดงหน้าละ</label>
    <select id="per_page" name="{{ PerPage::QUERY_KEY }}" x-on:change="submit" class="form-control w-auto py-1.5 pr-8">
        @foreach (PerPage::options() as $option)
            <option value="{{ $option }}" @selected($option === $current)>{{ $option }}</option>
        @endforeach
    </select>
    <span class="whitespace-nowrap">รายการ</span>

    <noscript><button type="submit" class="btn btn-secondary btn-sm">ตกลง</button></noscript>
</form>
