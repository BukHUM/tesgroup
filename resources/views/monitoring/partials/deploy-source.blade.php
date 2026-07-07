@php
    $deploy = $deployInfo ?? ($systemInfo['deploy'] ?? []);
    $available = ! empty($deploy['available']);
@endphp
<div id="deploy-source" class="scroll-mt-6">
    <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-4">
            <h4 class="text-sm font-semibold text-gray-900 uppercase tracking-wide">
                <i class="fab fa-git-alt mr-2 text-orange-600"></i>Source code (Git)
            </h4>
            @if($available)
                <span class="text-xs font-medium px-2 py-0.5 rounded-full {{ $deploy['env_badge_class'] ?? 'bg-gray-100 text-gray-800' }}">
                    {{ $deploy['env_label'] ?? $deploy['env'] }}
                </span>
            @endif
        </div>

        @if($available)
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">Branch</dt>
                    <dd class="font-mono font-medium text-gray-900">{{ $deploy['branch'] }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">Commit</dt>
                    <dd class="font-mono font-medium text-right break-all">{{ $deploy['commit_short'] }}</dd>
                </div>
                @if(! empty($deploy['commit_full']))
                    <div class="flex justify-between gap-4">
                        <dt class="text-gray-600">Commit (เต็ม)</dt>
                        <dd class="font-mono text-xs text-gray-700 text-right break-all max-w-[60%]">{{ $deploy['commit_full'] }}</dd>
                    </div>
                @endif
                @if(! empty($deploy['commit_message']))
                    <div>
                        <dt class="text-gray-600 mb-1">ข้อความ commit</dt>
                        <dd class="text-gray-800 bg-gray-50 rounded-lg px-3 py-2 text-sm">{{ $deploy['commit_message'] }}</dd>
                    </div>
                @endif
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">Commit เมื่อ</dt>
                    <dd class="font-medium">{{ $deploy['committed_at_label'] }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">Deploy เมื่อ</dt>
                    <dd class="font-medium text-primary-700">{{ $deploy['deployed_at_label'] }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">เซิร์ฟเวอร์</dt>
                    <dd class="font-medium text-right">{{ $deploy['hostname'] ?? '—' }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-gray-600">แหล่งข้อมูล</dt>
                    <dd class="font-medium">
                        @if(($deploy['source'] ?? '') === 'manifest')
                            <span class="text-emerald-700">deploy.json</span>
                        @elseif(($deploy['source'] ?? '') === 'git')
                            <span class="text-amber-700">อ่านจาก .git โดยตรง</span>
                        @else
                            —
                        @endif
                    </dd>
                </div>
            </dl>
            <p class="mt-4 text-xs text-gray-500 border-t border-gray-100 pt-3">
                หลัง <code class="bg-gray-100 px-1 rounded">git pull</code> บนเซิร์ฟเวอร์ รัน
                <code class="bg-gray-100 px-1 rounded">php artisan deploy:write-manifest</code>
                เพื่อให้ทุก environment แสดง commit ตรงกัน
            </p>
        @else
            <p class="text-sm text-gray-600">
                ยังไม่มีข้อมูล deploy — รัน <code class="bg-gray-100 px-1 rounded text-xs">php artisan deploy:write-manifest</code>
                บนเซิร์ฟเวอร์หลังดึงโค้ดจาก Git
            </p>
        @endif
    </div>
</div>
