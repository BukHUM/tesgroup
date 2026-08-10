@php
    use App\Support\CorporateSite;
    $brand = $brand ?? config('corporate.brand');
    $contact = $contact ?? config('corporate.contact');
    $siteLogoUrl = $siteLogoUrl ?? asset('logo-removebg-preview.png');
    $navItems = $navItems ?? [];
@endphp
<footer class="tes-corp-footer mt-16">
    <div class="mx-auto grid max-w-6xl gap-8 px-4 py-12 md:grid-cols-3 md:px-6">
        <div>
            <img src="{{ $siteLogoUrl }}" alt="{{ $brand['short_name'] ?? 'TES' }}" class="h-10 w-auto brightness-0 invert" width="120" height="40">
            <p class="mt-4 text-lg font-semibold">{{ $brand['legal_name'] ?? 'TES' }}</p>
            <p class="mt-2 text-sm text-white/70">{{ $brand['tagline'] ?? '' }}</p>
        </div>
        <div class="text-sm text-white/80">
            <p class="font-semibold text-white">เมนู</p>
            <ul class="mt-3 space-y-2">
                @foreach(array_slice($navItems, 0, 6) as $item)
                    <li><a class="hover:underline" href="{{ $item['href'] }}">{{ $item['label'] }}</a></li>
                @endforeach
            </ul>
        </div>
        <div class="text-sm text-white/80">
            <p class="font-semibold text-white">ติดต่อ</p>
            @if(!empty($contact['email']))
                <p class="mt-3">{{ $contact['email'] }}</p>
            @endif
            @if(!empty($contact['phone']))
                <p>{{ $contact['phone'] }}</p>
            @endif
            @if(!empty($contact['line']))
                <p>LINE: {{ $contact['line'] }}</p>
            @endif
        </div>
    </div>
    <div class="border-t border-white/10 py-4 text-center text-xs text-white/50">
        © {{ date('Y') }} {{ $brand['short_name'] ?? 'TES' }}. All rights reserved.
    </div>
</footer>
