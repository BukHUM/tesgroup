@extends('corporate.layouts.app')

@php use App\Support\CorporateSite; @endphp

@section('title', $post->title.' — '.($brand['short_name'] ?? 'TES'))
@section('meta_description', $post->excerpt ?? $post->title)

@section('content')
<article class="mx-auto max-w-3xl px-4 py-12 md:px-6">
    <nav class="text-sm text-[var(--color-outline)]" aria-label="breadcrumb">
        <a href="{{ CorporateSite::route('home') }}">หน้าแรก</a>
        <span class="mx-2">/</span>
        <a href="{{ CorporateSite::route('news.index') }}">ข่าวสาร</a>
        <span class="mx-2">/</span>
        <span class="text-[var(--color-on-surface)]">{{ $post->title }}</span>
    </nav>
    <p class="mt-6 text-sm text-[var(--color-outline)]">{{ optional($post->published_at)->translatedFormat('d M Y') }}</p>
    <h1 class="mt-2 text-3xl font-bold leading-tight md:text-4xl">{{ $post->title }}</h1>
    @if($post->excerpt)
        <p class="mt-4 text-lg text-[var(--color-corp-muted)]">{{ $post->excerpt }}</p>
    @endif
    @if($post->cover_path)
        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($post->cover_path) }}" alt="" class="mt-8 w-full rounded-xl">
    @endif
    <div class="prose prose-slate mt-8 max-w-none">
        {!! $post->body !!}
    </div>
    @if($related->isNotEmpty())
        <div class="mt-12 border-t border-[var(--border-ui)] pt-8">
            <h2 class="text-xl font-semibold">ข่าวที่เกี่ยวข้อง</h2>
            <ul class="mt-4 space-y-2">
                @foreach($related as $item)
                    <li>
                        <a class="text-[var(--color-primary)] hover:underline" href="{{ CorporateSite::route('news.show', $item->slug) }}">{{ $item->title }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
</article>
@endsection
