@php
    $deploy = $deployInfo ?? ($systemInfo['deploy'] ?? []);
    $available = ! empty($deploy['available']);
    $deployAt = ($deploy['deployed_at_label'] ?? '—') !== '—'
        ? $deploy['deployed_at_label']
        : ($deploy['committed_at_label'] ?? '—');
    $sourceLabel = match ($deploy['source'] ?? '') {
        'manifest' => 'deploy.json',
        'git' => '.git',
        default => '—',
    };
@endphp
<div id="deploy-source" class="scroll-mt-6">
    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        {{-- Header --}}
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 bg-gradient-to-r from-orange-50 via-white to-white px-5 py-4">
            <div class="flex items-center gap-3 min-w-0">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-orange-100 text-orange-600">
                    <i class="fab fa-git-alt text-lg" aria-hidden="true"></i>
                </div>
                <div class="min-w-0">
                    <h4 class="text-sm font-semibold text-gray-900">Source Code</h4>
                    <p class="text-xs text-gray-500 mt-0.5">เวอร์ชันโค้ดที่รันบนเซิร์ฟเวอร์นี้</p>
                </div>
            </div>
            @if($available)
                <span class="text-xs font-medium px-2.5 py-1 rounded-full {{ $deploy['env_badge_class'] ?? 'bg-gray-100 text-gray-800' }}">
                    {{ $deploy['env_label'] ?? $deploy['env'] }}
                </span>
            @endif
        </div>

        @if($available)
            <div class="p-5 space-y-4">
                {{-- Hero: commit + datetime --}}
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 rounded-lg border border-gray-100 bg-gray-50/80 px-4 py-4">
                    <div class="min-w-0">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-gray-500 mb-1">Commit ล่าสุด</p>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-2xl font-bold text-gray-900 tracking-tight">{{ $deploy['commit_short'] }}</span>
                            @if(! empty($deploy['commit_full']))
                                <button type="button"
                                        class="inline-flex items-center gap-1 rounded-md border border-gray-200 bg-white px-2 py-1 text-xs text-gray-600 hover:bg-gray-50 hover:text-gray-900 transition-colors"
                                        title="คัดลอก commit เต็ม"
                                        onclick="navigator.clipboard.writeText(@js($deploy['commit_full'])).then(() => { this.querySelector('span').textContent = 'คัดลอกแล้ว'; setTimeout(() => { this.querySelector('span').textContent = 'คัดลอก'; }, 1500); })">
                                    <i class="far fa-copy" aria-hidden="true"></i>
                                    <span>คัดลอก</span>
                                </button>
                            @endif
                        </div>
                        @if(! empty($deploy['branch']) && $deploy['branch'] !== '—')
                            <p class="mt-1 text-xs text-gray-500 font-mono">{{ $deploy['branch'] }}</p>
                        @endif
                    </div>
                    <div class="sm:text-right shrink-0">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-gray-500 mb-1">อัปเดตเมื่อ</p>
                        <p class="text-lg font-semibold text-primary-700 tabular-nums">{{ $deployAt }}</p>
                        @if(($deploy['committed_at_label'] ?? '—') !== '—' && ($deploy['deployed_at_label'] ?? '—') !== ($deploy['committed_at_label'] ?? '—'))
                            <p class="text-xs text-gray-500 mt-0.5">commit {{ $deploy['committed_at_label'] }}</p>
                        @endif
                    </div>
                </div>

                @if(! empty($deploy['commit_message']))
                    <blockquote class="rounded-lg border-l-4 border-orange-300 bg-orange-50/50 px-4 py-3 text-sm text-gray-800 leading-relaxed">
                        {{ $deploy['commit_message'] }}
                    </blockquote>
                @endif

                {{-- Meta chips --}}
                <div class="flex flex-wrap gap-2 text-xs">
                    @if(! empty($deploy['hostname']))
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-gray-700">
                            <i class="fas fa-server text-gray-400" aria-hidden="true"></i>
                            {{ $deploy['hostname'] }}
                        </span>
                    @endif
                    @if($sourceLabel !== '—')
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-1 text-emerald-800">
                            <i class="fas fa-file-code text-emerald-500" aria-hidden="true"></i>
                            {{ $sourceLabel }}
                        </span>
                    @endif
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gray-100 px-2.5 py-1 text-gray-600 font-mono">
                        v{{ $deploy['app_version'] ?? config('app.version', '1.0.2') }} ({{ $deploy['app_build'] ?? config('app.build', '5') }})
                    </span>
                </div>

                <details class="group rounded-lg border border-gray-100 bg-white">
                    <summary class="cursor-pointer list-none px-4 py-2.5 text-xs font-medium text-gray-600 hover:text-gray-900 flex items-center justify-between">
                        <span>รายละเอียดเพิ่มเติม</span>
                        <i class="fas fa-chevron-down text-gray-400 group-open:rotate-180 transition-transform" aria-hidden="true"></i>
                    </summary>
                    <dl class="border-t border-gray-100 px-4 py-3 space-y-2 text-sm">
                        @if(! empty($deploy['commit_full']))
                            <div>
                                <dt class="text-gray-500 text-xs mb-0.5">Commit (เต็ม)</dt>
                                <dd class="font-mono text-xs text-gray-800 break-all">{{ $deploy['commit_full'] }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between gap-4">
                            <dt class="text-gray-500">Commit เมื่อ</dt>
                            <dd class="font-medium tabular-nums">{{ $deploy['committed_at_label'] }}</dd>
                        </div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-gray-500">Deploy เมื่อ</dt>
                            <dd class="font-medium tabular-nums">{{ $deploy['deployed_at_label'] }}</dd>
                        </div>
                    </dl>
                </details>

                <p class="flex items-start gap-2 rounded-lg bg-blue-50 px-3 py-2.5 text-xs text-blue-900 leading-relaxed">
                    <i class="fas fa-circle-info text-blue-500 mt-0.5 shrink-0" aria-hidden="true"></i>
                    <span>หลัง <code class="rounded bg-blue-100/80 px-1">git pull</code> รัน
                    <code class="rounded bg-blue-100/80 px-1">php artisan deploy:write-manifest</code>
                    เพื่อให้ทุกเซิร์ฟเวอร์แสดง commit ตรงกัน</span>
                </p>
            </div>
        @else
            <div class="p-5">
                <div class="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-4">
                    <i class="fas fa-triangle-exclamation text-amber-600 mt-0.5" aria-hidden="true"></i>
                    <div class="text-sm text-amber-950">
                        <p class="font-medium">ยังไม่มีข้อมูล Source Code</p>
                        <p class="mt-1 text-amber-900/80">รัน <code class="rounded bg-amber-100 px-1 text-xs">php artisan deploy:write-manifest</code> บนเซิร์ฟเวอร์หลังดึงโค้ดจาก Git</p>
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
