@extends('corporate.layouts.app')

@php use App\Support\CorporateSite; @endphp

@section('title', ($brand['short_name'] ?? 'TES').' — '.($hero['title_line1'] ?? 'พันธมิตรด้านการจัดการมูลฝอยอย่างยั่งยืน'))

@section('content')
<section id="home" class="tes-corp-hero">
    <div class="tes-corp-hero__bg" aria-hidden="true">
        <div class="tes-corp-hero__bg-image" style="background-image: url('{{ $hero['background_image_url'] }}')"></div>
        <div class="tes-corp-hero__bg-fade"></div>
    </div>
    <div class="tes-corp-hero__inner">
        <div class="tes-corp-hero__grid">
            <div class="tes-corp-hero__copy">
                @if(!empty($hero['eyebrow']))
                    <div class="tes-corp-hero__eyebrow">
                        <span class="material-symbols-outlined text-sm" aria-hidden="true">eco</span>
                        <span>{{ $hero['eyebrow'] }}</span>
                    </div>
                @endif
                <h1 class="tes-corp-hero__title">
                    {{ $hero['title_line1'] ?? '' }}
                    @if(!empty($hero['title_line2']))
                        <br><span class="tes-corp-hero__title-accent">{{ $hero['title_line2'] }}</span>
                    @endif
                </h1>
                @if(!empty($hero['body']))
                    <p class="tes-corp-hero__body">{{ $hero['body'] }}</p>
                @endif
                <div class="tes-corp-hero__actions">
                    @if(!empty($hero['primary_cta_label']))
                        <a href="{{ $hero['primary_cta_href'] }}" class="tes-corp-btn tes-corp-btn--primary">
                            <span>{{ $hero['primary_cta_label'] }}</span>
                            <span class="material-symbols-outlined" aria-hidden="true">arrow_forward</span>
                        </a>
                    @endif
                    @if(!empty($hero['secondary_cta_label']))
                        @if(!empty($hero['video_url']) && ($hero['show_video'] ?? true))
                            <button type="button" class="tes-corp-btn tes-corp-btn--outline" @click="$refs.heroVideo?.play(); $refs.heroVideo?.scrollIntoView({behavior:'smooth', block:'center'})">
                                <span class="material-symbols-outlined" aria-hidden="true">play_circle</span>
                                <span>{{ $hero['secondary_cta_label'] }}</span>
                            </button>
                        @else
                            <a href="{{ $hero['secondary_cta_href'] }}" class="tes-corp-btn tes-corp-btn--outline">
                                <span class="material-symbols-outlined" aria-hidden="true">play_circle</span>
                                <span>{{ $hero['secondary_cta_label'] }}</span>
                            </a>
                        @endif
                    @endif
                </div>
            </div>

            <div class="tes-corp-hero__media">
                @if(($hero['show_video'] ?? true) && !empty($hero['video_url']))
                    <div class="tes-corp-hero__video-card">
                        <video
                            x-ref="heroVideo"
                            class="tes-corp-hero__video"
                            src="{{ $hero['video_url'] }}"
                            poster="{{ $hero['video_poster_url'] }}"
                            controls
                            playsinline
                            preload="metadata"
                            aria-label="วิดีโอแนะนำ"
                        ></video>
                    </div>
                @elseif(($hero['show_video'] ?? true))
                    <div class="tes-corp-hero__video-card tes-corp-hero__video-card--poster">
                        <img src="{{ $hero['video_poster_url'] }}" alt="" class="tes-corp-hero__poster" width="640" height="360" loading="eager">
                    </div>
                @endif

                @if($hero['show_cert_card'] ?? true)
                    <div class="tes-corp-hero__cert">
                        <div class="tes-corp-hero__cert-head">
                            <div class="tes-corp-hero__cert-icon" aria-hidden="true">
                                <span class="material-symbols-outlined">verified</span>
                            </div>
                            <div>
                                <p class="tes-corp-hero__cert-kicker">{{ $hero['cert_kicker'] ?? 'รับรองมาตรฐาน' }}</p>
                                <p class="tes-corp-hero__cert-title">{{ $hero['cert_title'] ?? 'ISO 9001 / 14001' }}</p>
                            </div>
                        </div>
                        @if(!empty($hero['cert_body']))
                            <p class="tes-corp-hero__cert-body">{{ $hero['cert_body'] }}</p>
                        @endif
                        @if(!empty($hero['cert_chips']) && is_array($hero['cert_chips']))
                            <div class="tes-corp-hero__cert-chips">
                                @foreach($hero['cert_chips'] as $chip)
                                    <span class="tes-corp-hero__cert-chip">{{ $chip }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</section>

<section id="stats" class="mx-auto max-w-6xl px-4 py-12 md:px-6">
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach($statsSummary as $stat)
            <div class="tes-corp-stat">
                <p class="text-3xl font-bold text-[var(--color-primary)]">
                    {{ number_format($stat['value']) }}{{ $stat['suffix'] ?? '' }}
                </p>
                <p class="mt-1 font-semibold">{{ $stat['label'] }}</p>
                <p class="text-sm text-[var(--color-outline)]">{{ $stat['hint'] ?? '' }}</p>
            </div>
        @endforeach
    </div>
</section>

<section id="about" class="bg-[var(--color-surface)]">
    <div class="mx-auto max-w-6xl px-4 py-16 md:px-6">
        <h2 class="text-3xl font-bold">เกี่ยวกับเรา</h2>
        <p class="mt-4 max-w-3xl text-[var(--color-corp-muted)] leading-relaxed">
            TES ให้บริการเก็บขนและกำจัดมูลฝอยติดเชื้อตามมาตรฐานสากล พร้อมระบบติดตามอิเล็กทรอนิกส์ WTMS
            เพื่อความโปร่งใส ความปลอดภัย และความยั่งยืนต่อสิ่งแวดล้อม
        </p>
    </div>
</section>

<section id="services" class="mx-auto max-w-6xl px-4 py-16 md:px-6">
    <h2 class="text-3xl font-bold">บริการหลัก</h2>
    <div class="mt-8 grid gap-4 md:grid-cols-3">
        @foreach([
            ['title' => 'เก็บขนมูลฝอยติดเชื้อ', 'desc' => 'รถมาตรฐาน BIO-HAZARD และบุคลากรผ่านการอบรม'],
            ['title' => 'ระบบ WTMS / E-Manifest', 'desc' => 'ติดตามเส้นทางและเอกสารอิเล็กทรอนิกส์'],
            ['title' => 'กำจัดอย่างปลอดภัย', 'desc' => 'กระบวนการที่ได้มาตรฐาน สธ. และ ISO'],
        ] as $svc)
            <div class="rounded-xl border border-[var(--border-ui)] bg-white p-5">
                <h3 class="text-lg font-semibold text-[var(--color-primary)]">{{ $svc['title'] }}</h3>
                <p class="mt-2 text-sm text-[var(--color-corp-muted)]">{{ $svc['desc'] }}</p>
            </div>
        @endforeach
    </div>
</section>

<section id="process" class="bg-[var(--color-surface)]">
    <div class="mx-auto max-w-6xl px-4 py-16 md:px-6">
        <h2 class="text-3xl font-bold">กระบวนการ</h2>
        <p class="mt-4 max-w-3xl text-[var(--color-corp-muted)] leading-relaxed">
            เก็บขน → ขนส่งด้วยรถมาตรฐาน → กำจัดด้วยเทคโนโลยีที่ได้มาตรฐาน → รายงานผ่าน WTMS ตรวจสอบย้อนหลังได้ทุกขั้นตอน
        </p>
    </div>
</section>

@if($latestNews->isNotEmpty())
<section id="news" class="mx-auto max-w-6xl px-4 py-16 md:px-6">
    <div class="flex items-end justify-between gap-4">
        <h2 class="text-3xl font-bold">ข่าวสาร</h2>
        <a href="{{ CorporateSite::route('news.index') }}" class="text-sm font-semibold text-[var(--color-primary)]">ดูทั้งหมด</a>
    </div>
    <div class="mt-8 grid gap-5 md:grid-cols-3">
        @foreach($latestNews as $post)
            <a href="{{ CorporateSite::route('news.show', $post->slug) }}" class="rounded-xl border border-[var(--border-ui)] bg-white p-5 hover:shadow-md transition">
                <p class="text-xs text-[var(--color-outline)]">{{ optional($post->published_at)->translatedFormat('d M Y') }}</p>
                <h3 class="mt-2 font-semibold">{{ $post->title }}</h3>
                <p class="mt-2 line-clamp-3 text-sm text-[var(--color-corp-muted)]">{{ $post->excerpt }}</p>
            </a>
        @endforeach
    </div>
</section>
@endif

@if($faqs->isNotEmpty())
<section class="bg-[var(--color-surface)]">
    <div class="mx-auto max-w-6xl px-4 py-16 md:px-6">
        <h2 class="text-3xl font-bold">คำถามที่พบบ่อย</h2>
        <div class="mt-6 divide-y divide-[var(--border-ui)] rounded-xl border border-[var(--border-ui)] bg-white">
            @foreach($faqs as $faq)
                <div class="p-4">
                    <button type="button" class="flex w-full items-center justify-between gap-3 text-left font-semibold" @click="toggleFaq({{ $faq->id }})">
                        <span>{{ $faq->question }}</span>
                        <span class="text-[var(--color-primary)]" x-text="openFaq === {{ $faq->id }} ? '−' : '+'"></span>
                    </button>
                    <div class="mt-2 text-sm text-[var(--color-corp-muted)]" x-show="openFaq === {{ $faq->id }}" x-cloak>
                        {!! nl2br(e($faq->answer)) !!}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($partners->isNotEmpty())
<section class="mx-auto max-w-6xl px-4 py-12 md:px-6">
    <h2 class="text-center text-xl font-semibold text-[var(--color-corp-muted)]">พันธมิตรที่ไว้วางใจ</h2>
    <div class="mt-6 flex flex-wrap items-center justify-center gap-6">
        @foreach($partners as $partner)
            <div class="rounded-lg bg-white px-4 py-3 text-sm font-medium shadow-sm border border-[var(--border-ui)]">
                {{ $partner->name }}
            </div>
        @endforeach
    </div>
</section>
@endif

<section id="contact" class="mx-auto max-w-6xl px-4 py-16 md:px-6">
    <h2 class="text-3xl font-bold">ติดต่อเรา / ขอใบเสนอราคา</h2>
    @if(session('corporate_contact_ok'))
        <p class="mt-4 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800">ส่งข้อความเรียบร้อยแล้ว ทีมงานจะติดต่อกลับโดยเร็ว</p>
    @endif
    <form method="post" action="{{ CorporateSite::route('contact.store') }}" class="mt-6 grid max-w-2xl gap-4">
        @csrf
        <input type="text" name="website" value="" class="hidden" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div>
            <label class="block text-sm font-medium" for="name">ชื่อ *</label>
            <input id="name" name="name" value="{{ old('name') }}" required class="mt-1 w-full rounded-lg border border-[var(--border-ui)] px-3 py-2">
            @error('name')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="block text-sm font-medium" for="organization">องค์กร</label>
            <input id="organization" name="organization" value="{{ old('organization') }}" class="mt-1 w-full rounded-lg border border-[var(--border-ui)] px-3 py-2">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-sm font-medium" for="email">อีเมล *</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required class="mt-1 w-full rounded-lg border border-[var(--border-ui)] px-3 py-2">
                @error('email')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium" for="phone">โทรศัพท์</label>
                <input id="phone" name="phone" value="{{ old('phone') }}" class="mt-1 w-full rounded-lg border border-[var(--border-ui)] px-3 py-2">
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium" for="message">ข้อความ *</label>
            <textarea id="message" name="message" rows="5" required class="mt-1 w-full rounded-lg border border-[var(--border-ui)] px-3 py-2">{{ old('message') }}</textarea>
            @error('message')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="w-fit rounded-lg bg-[var(--color-primary)] px-5 py-2.5 text-sm font-semibold text-white">ส่งข้อความ</button>
    </form>
</section>
@endsection
