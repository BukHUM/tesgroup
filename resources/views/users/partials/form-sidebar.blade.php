@component('users.partials.form-section', [
    'id' => 'section-avatar',
    'title' => 'รูปพนักงาน',
    'icon' => 'fas fa-image',
    'accent' => 'sky',
])
    @php
        $avatarUrl = (! ($isCreate ?? false) && $user) ? $user->webAvatarUrl() : null;
        $avatarTitle = $user?->display_name ?? 'รูปพนักงาน';
    @endphp

    <div class="space-y-3">
        <div id="user-avatar-display-wrap"
             class="group relative aspect-square w-full overflow-hidden rounded-xl border border-sky-200/80 bg-sky-50 shadow-sm ring-1 ring-sky-100">
            @if($avatarUrl)
                <button type="button"
                        id="user-avatar-lightbox-btn"
                        class="tes-image-lightbox relative h-full w-full cursor-zoom-in focus:outline-none focus:ring-2 focus:ring-sky-400 focus:ring-offset-2"
                        data-lightbox-src="{{ $avatarUrl }}"
                        data-lightbox-title="{{ $avatarTitle }}"
                        data-no-row-nav
                        title="คลิกดูรูปใหญ่"
                        aria-label="ดูรูปพนักงาน {{ $avatarTitle }}">
                    <img id="user-avatar-display-img"
                         src="{{ $avatarUrl }}"
                         alt="{{ $avatarTitle }}"
                         class="h-full w-full object-cover"
                         width="400"
                         height="400">
                    <span class="pointer-events-none absolute inset-x-0 bottom-0 flex justify-center bg-gradient-to-t from-black/50 to-transparent px-3 py-3 opacity-0 transition group-hover:opacity-100">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-black/40 px-2.5 py-1 text-xs font-medium text-white backdrop-blur-sm">
                            <i class="fas fa-magnifying-glass-plus text-[10px]"></i>ดูรูปใหญ่
                        </span>
                    </span>
                </button>
            @else
                <div id="user-avatar-display-empty"
                     class="flex h-full w-full flex-col items-center justify-center gap-2 text-sky-300/90">
                    <i class="fas fa-user text-6xl"></i>
                    <span class="text-xs text-sky-400/80">ยังไม่มีรูป</span>
                </div>
                <img id="user-avatar-display-img"
                     alt="ตัวอย่างรูปพนักงาน"
                     class="hidden h-full w-full object-cover"
                     width="400"
                     height="400">
                <button type="button"
                        id="user-avatar-lightbox-btn"
                        class="tes-image-lightbox hidden absolute inset-0 h-full w-full cursor-zoom-in focus:outline-none focus:ring-2 focus:ring-sky-400 focus:ring-offset-2"
                        data-lightbox-src=""
                        data-lightbox-title="{{ $avatarTitle }}"
                        data-no-row-nav
                        tabindex="-1"
                        aria-hidden="true"
                        title="คลิกดูรูปใหญ่"></button>
                <span id="user-avatar-display-overlay"
                      class="pointer-events-none absolute inset-x-0 bottom-0 hidden justify-center bg-gradient-to-t from-black/50 to-transparent px-3 py-3 opacity-0 transition group-hover:opacity-100">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-black/40 px-2.5 py-1 text-xs font-medium text-white backdrop-blur-sm">
                        <i class="fas fa-magnifying-glass-plus text-[10px]"></i>ดูรูปใหญ่
                    </span>
                </span>
            @endif
        </div>

        @include('users.partials.avatar-drop-upload', [
            'heading' => null,
            'variant' => 'sidebar',
            'optionalLine' => ($isCreate ?? false) ? 'ไม่บังคับ' : null,
        ])
    </div>
@endcomponent

@component('users.partials.form-section', [
    'id' => 'section-status',
    'title' => 'สถานะและแอป',
    'icon' => 'fas fa-toggle-on',
    'accent' => 'emerald',
])
    @php
        $canChangeAccountStatus = $canChangeAccountStatus ?? true;
        $canChangeMobileTrainingMode = $canChangeMobileTrainingMode ?? true;
        $inactiveChecked = old('inactive', ($isCreate ?? false) ? false : (bool) $user->inactive);
        $trainingChecked = old('mobile_training_mode', ($isCreate ?? false) ? false : (bool) $user->mobile_training_mode);
    @endphp

    <div class="space-y-2">
        <label @class([
            'flex items-start gap-2.5 rounded-lg border px-3 py-2.5 text-sm transition',
            'cursor-pointer border-gray-200 bg-white hover:border-gray-300' => $canChangeAccountStatus,
            'cursor-not-allowed border-gray-200 bg-gray-50 opacity-75' => ! $canChangeAccountStatus,
        ])>
            <input type="checkbox" name="inactive" value="1" {{ $inactiveChecked ? 'checked' : '' }}
                   class="mt-0.5 rounded border-gray-300 text-red-600 shadow-sm focus:border-red-300 focus:ring focus:ring-red-200 focus:ring-opacity-50"
                   @if(! $canChangeAccountStatus) disabled @endif>
            @if(! $canChangeAccountStatus && $inactiveChecked)
                <input type="hidden" name="inactive" value="1">
            @endif
            <span>
                <span class="font-medium text-gray-900">ระงับการใช้งาน</span>
                <span class="mt-0.5 block text-xs text-gray-500">ผู้ใช้จะเข้าระบบไม่ได้จนกว่าจะเปิดใช้งานอีกครั้ง</span>
            </span>
        </label>

        <label @class([
            'flex items-start gap-2.5 rounded-lg border px-3 py-2.5 text-sm transition',
            'cursor-pointer border-amber-200/80 bg-amber-50/50 hover:bg-amber-50' => $canChangeMobileTrainingMode,
            'cursor-not-allowed border-amber-100 bg-amber-50/30 opacity-75' => ! $canChangeMobileTrainingMode,
        ])>
            <input type="hidden" name="mobile_training_mode" value="0">
            <input type="checkbox" name="mobile_training_mode" value="1" {{ $trainingChecked ? 'checked' : '' }}
                   class="mt-0.5 rounded border-gray-300 text-amber-600 shadow-sm focus:border-amber-300 focus:ring focus:ring-amber-200 focus:ring-opacity-50"
                   @if(! $canChangeMobileTrainingMode) disabled @endif>
            @if(! $canChangeMobileTrainingMode)
                <input type="hidden" name="mobile_training_mode" value="{{ $trainingChecked ? '1' : '0' }}">
            @endif
            <span>
                <span class="font-medium text-gray-900">โหมดฝึกอบรม (มือถือ)</span>
                <span class="mt-0.5 block text-xs text-gray-600">ข้าม GPS / ระยะห่าง / ล็อกเช็คอิน / สแกน QR (ใช้ข้อมูลจำลอง) / กรอกน้ำหนักแทนเครื่องชั่ง — ยังเห็นเฉพาะงานหรือสายงานของพนักงานคนนี้ (ไม่ขยายทุกสายงาน)</span>
            </span>
        </label>
    </div>

    @if(! $canChangeAccountStatus)
        <p class="mt-2 text-[11px] leading-relaxed text-gray-500">บัญชีของคุณไม่มีสิทธิ์เปลี่ยนสถานะการใช้งาน</p>
    @endif

    @if(! ($isCreate ?? false))
        <div class="mt-3">
            @if($user->inactive)
                <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800">
                    <i class="fas fa-ban mr-1"></i>ระงับอยู่
                </span>
            @else
                <span class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">
                    <i class="fas fa-check-circle mr-1"></i>ใช้งานอยู่
                </span>
            @endif
        </div>
    @endif
@endcomponent

@if(! ($isCreate ?? false))
    <details class="user-form-card rounded-xl border border-gray-200/90 bg-white p-4 text-sm shadow-sm">
        <summary class="cursor-pointer font-medium text-gray-700 select-none">
            <i class="fas fa-chevron-right mr-1.5 text-xs text-gray-400 transition-transform [details[open]_&]:rotate-90"></i>
            ข้อมูลระบบ
        </summary>
        <dl class="mt-3 space-y-2.5 border-t border-slate-200/80 pt-3 text-xs text-gray-600">
            <div>
                <dt class="font-medium uppercase tracking-wide text-gray-500">สร้างเมื่อ</dt>
                <dd class="mt-0.5 text-gray-900">@datetime($user->created_at)</dd>
            </div>
            <div>
                <dt class="font-medium uppercase tracking-wide text-gray-500">อัปเดตล่าสุด</dt>
                <dd class="mt-0.5 text-gray-900">@datetime($user->updated_at)</dd>
            </div>
            <div>
                <dt class="font-medium uppercase tracking-wide text-gray-500">ชื่อแสดงในระบบ</dt>
                <dd class="mt-0.5 font-medium text-gray-900">{{ $user->display_name }}</dd>
            </div>
        </dl>
    </details>
@endif

@include('users.partials.image-lightbox-init')
