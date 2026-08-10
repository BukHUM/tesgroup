@extends('corporate.layouts.app')

@php use App\Support\CorporateSite; @endphp

@section('title', 'ข่าวสาร — '.($brand['short_name'] ?? 'TES'))

@section('content')
<div class="mx-auto max-w-6xl px-4 py-12 md:px-6">
    <nav class="text-sm text-[var(--color-outline)]" aria-label="breadcrumb">
        <a href="{{ CorporateSite::route('home') }}" class="hover:text-[var(--color-primary)]">หน้าแรก</a>
        <span class="mx-2">/</span>
        <span>ข่าวสาร</span>
    </nav>
    <h1 class="mt-4 text-3xl font-bold">ข่าวสาร</h1>
    <div class="mt-8 grid gap-5 md:grid-cols-3">
        @forelse($posts as $post)
            <a href="{{ CorporateSite::route('news.show', $post->slug) }}" class="rounded-xl border border-[var(--border-ui)] bg-white p-5 hover:shadow-md transition">
                <p class="text-xs text-[var(--color-outline)]">{{ optional($post->published_at)->translatedFormat('d M Y') }}</p>
                <h2 class="mt-2 font-semibold">{{ $post->title }}</h2>
                <p class="mt-2 line-clamp-3 text-sm text-[var(--color-corp-muted)]">{{ $post->excerpt }}</p>
            </a>
        @empty
            <p class="text-[var(--color-corp-muted)] md:col-span-3">ยังไม่มีข่าวเผยแพร่</p>
        @endforelse
    </div>
    <div class="mt-8">{{ $posts->links() }}</div>
</div>
@endsection
