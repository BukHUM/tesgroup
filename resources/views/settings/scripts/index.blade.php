@extends('layouts.app')

@section('title', 'เครื่องมือสคริปต์ - TES Group')

@section('content')
<div class="p-6">
    <div class="tes-page-header mb-8">
        <h2 class="text-2xl font-bold text-gray-900 mb-2">ตั้งค่าระบบ</h2>
        <p class="text-gray-600">เครื่องมือสคริปต์สำหรับผู้ดูแลระบบ — รัน dry-run ก่อนทุกครั้ง</p>
    </div>

    @include('settings.partials.subnav')

    <div class="mb-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <i class="fas fa-exclamation-triangle mr-2"></i>
        สคริปต์เหล่านี้มีผลต่อข้อมูลจริง ควรรัน <strong>Dry run</strong> ตรวจสอบก่อน แล้วจึงกดลบจริง
        สคริปต์ CLI อยู่ที่โฟลเดอร์ <code class="bg-amber-100 px-1 rounded">scripts/</code>
    </div>

    @foreach($grouped as $groupKey => $group)
        @if(count($group['scripts']) === 0)
            @continue
        @endif
        <section class="mb-8">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-lg bg-gray-100 flex items-center justify-center">
                    <i class="fas {{ $group['meta']['icon'] ?? 'fa-terminal' }} text-gray-600"></i>
                </div>
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">{{ $group['meta']['label'] ?? $groupKey }}</h3>
                    @if(!empty($group['meta']['description']))
                        <p class="text-sm text-gray-500">{{ $group['meta']['description'] }}</p>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($group['scripts'] as $script)
                    @php
                        $danger = $script['danger_level'] ?? 'low';
                        $badge = match ($danger) {
                            'high' => ['bg-red-100 text-red-800', 'อันตรายสูง'],
                            'medium' => ['bg-amber-100 text-amber-800', 'ระวัง'],
                            default => ['bg-gray-100 text-gray-700', 'ทั่วไป'],
                        };
                    @endphp
                    <article class="bg-white rounded-lg border border-gray-200 shadow-sm p-5 hover:shadow-md transition-shadow flex flex-col">
                        <div class="flex items-start justify-between gap-2 mb-3">
                            <span class="inline-flex px-2 py-0.5 rounded-full text-xs font-medium {{ $badge[0] }}">{{ $badge[1] }}</span>
                            <code class="text-xs text-gray-400 truncate max-w-[120px]" title="{{ $script['command'] ?? '' }}">{{ $script['command'] ?? '' }}</code>
                        </div>
                        <h4 class="text-base font-semibold text-gray-900 mb-2">{{ $script['title'] }}</h4>
                        <p class="text-sm text-gray-600 flex-1 mb-4">{{ $script['description'] }}</p>
                        @if(!empty($script['cli_hint']))
                            <p class="text-xs text-gray-400 font-mono mb-4 truncate" title="{{ $script['cli_hint'] }}">{{ $script['cli_hint'] }}</p>
                        @endif
                        <a href="{{ route('settings.scripts.show', $script['slug']) }}"
                           class="inline-flex items-center text-primary-600 hover:text-primary-800 text-sm font-medium mt-auto">
                            เปิดเครื่องมือ
                            <i class="fas fa-arrow-right ml-2"></i>
                        </a>
                    </article>
                @endforeach
            </div>
        </section>
    @endforeach

    @if(collect($grouped)->sum(fn ($g) => count($g['scripts'])) === 0)
        <div class="bg-white rounded-lg border border-gray-200 p-12 text-center text-gray-500">
            <i class="fas fa-terminal text-4xl text-gray-300 mb-3"></i>
            <p>ยังไม่มีสคริปต์ที่ลงทะเบียน — เพิ่มใน <code>config/console_scripts.php</code></p>
        </div>
    @endif
</div>
@endsection
