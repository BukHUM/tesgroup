@extends('corporate.layouts.app')

@php use App\Support\CorporateSite; @endphp

@section('title', 'ค้นหา — '.($brand['short_name'] ?? 'TES'))

@section('content')
<div class="mx-auto max-w-3xl px-4 py-12 md:px-6">
    <h1 class="text-3xl font-bold">ค้นหา</h1>
    <form method="get" action="{{ CorporateSite::route('search') }}" class="mt-6 flex gap-2">
        <input type="search" name="q" value="{{ $q }}" placeholder="ค้นหาข่าว..." class="flex-1 rounded-lg border border-[var(--border-ui)] px-3 py-2">
        <button class="rounded-lg bg-[var(--color-primary)] px-4 py-2 text-sm font-semibold text-white">ค้นหา</button>
    </form>
    <ul class="mt-8 space-y-4">
        @forelse($posts as $post)
            <li>
                <a href="{{ CorporateSite::route('news.show', $post->slug) }}" class="font-semibold text-[var(--color-primary)] hover:underline">{{ $post->title }}</a>
                <p class="text-sm text-[var(--color-corp-muted)]">{{ $post->excerpt }}</p>
            </li>
        @empty
            @if(mb_strlen($q) >= 2)
                <li class="text-[var(--color-corp-muted)]">ไม่พบผลลัพธ์</li>
            @endif
        @endforelse
    </ul>
</div>
@endsection
