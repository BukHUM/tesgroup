@component('hospitals.partials.form-section', [
    'id' => 'section-avatar',
    'title' => 'รูปพนักงาน',
    'icon' => 'fas fa-image',
    'iconClass' => 'text-primary-600',
    'tone' => 'line',
    'class' => 'xl:sticky xl:top-4',
])
    <div class="flex flex-col items-center gap-4">
        <div class="flex w-full flex-col items-center rounded-lg border border-dashed border-gray-300 bg-white px-4 py-5 text-center">
            <x-user-avatar :user="$user" :size="128" shape="rounded-xl" class="shadow-md ring-4 ring-white" />
            <p class="mt-3 text-xs leading-relaxed text-gray-500">รูปที่บันทึกในระบบ</p>
        </div>
        <div class="w-full">
            @include('users.partials.avatar-drop-upload', ['tallZone' => false])
            @if($user->webAvatarUrl())
                <label class="mt-3 flex cursor-pointer items-start gap-2 rounded-md border border-red-100 bg-red-50/60 px-3 py-2.5 text-left transition hover:bg-red-50">
                    <input type="checkbox" name="remove_avatar" value="1"
                           class="mt-0.5 rounded border-gray-300 text-red-600 shadow-sm focus:border-red-300 focus:ring focus:ring-red-200 focus:ring-opacity-50">
                    <span class="text-sm text-gray-800">
                        <span class="font-medium text-red-800">ลบรูปพนักงาน</span><br>
                        <span class="text-xs text-gray-600">กลับเป็น avatar เริ่มต้นเมื่อบันทึก</span>
                    </span>
                </label>
            @endif
        </div>
    </div>
@endcomponent

@component('hospitals.partials.form-section', [
    'id' => 'section-status',
    'title' => 'สถานะบัญชี',
    'icon' => 'fas fa-toggle-on',
    'iconClass' => 'text-gray-600',
    'tone' => 'note',
])
    @php $canChangeAccountStatus = $canChangeAccountStatus ?? true; @endphp
    <label class="flex items-start gap-3 rounded-md border border-gray-200 bg-white px-3 py-3 transition {{ $canChangeAccountStatus ? 'cursor-pointer hover:border-gray-300' : 'cursor-not-allowed opacity-75 bg-gray-50' }}">
        <input type="checkbox" name="inactive" value="1"
               {{ old('inactive', $user->inactive) ? 'checked' : '' }}
               class="mt-0.5 rounded border-gray-300 text-red-600 shadow-sm focus:border-red-300 focus:ring focus:ring-red-200 focus:ring-opacity-50"
               @if(! $canChangeAccountStatus) disabled @endif>
        @if(! $canChangeAccountStatus && old('inactive', $user->inactive))
            <input type="hidden" name="inactive" value="1">
        @endif
        <span>
            <span class="block text-sm font-medium text-gray-900">ระงับการใช้งาน</span>
            <span class="mt-0.5 block text-xs text-gray-500">ผู้ใช้จะเข้าระบบไม่ได้จนกว่าจะเปิดใช้งานอีกครั้ง</span>
        </span>
    </label>
    @if(! $canChangeAccountStatus)
        <p class="mt-2 text-[11px] leading-relaxed text-gray-500">บัญชีของคุณไม่มีสิทธิ์เปลี่ยนสถานะการใช้งาน</p>
    @endif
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
@endcomponent

@component('hospitals.partials.form-section', [
    'id' => 'section-mobile',
    'title' => 'แอปมือถือ',
    'icon' => 'fas fa-mobile-screen',
    'iconClass' => 'text-primary-600',
    'tone' => 'note',
])
    @php $canChangeMobileTrainingMode = $canChangeMobileTrainingMode ?? true; @endphp
    <label class="flex items-start gap-3 rounded-md border border-amber-100 bg-amber-50/60 px-3 py-3 transition {{ $canChangeMobileTrainingMode ? 'cursor-pointer hover:bg-amber-50' : 'cursor-not-allowed opacity-75' }}">
        <input type="hidden" name="mobile_training_mode" value="0">
        <input type="checkbox" name="mobile_training_mode" value="1"
               {{ old('mobile_training_mode', $user->mobile_training_mode) ? 'checked' : '' }}
               class="mt-0.5 rounded border-gray-300 text-amber-600 shadow-sm focus:border-amber-300 focus:ring focus:ring-amber-200 focus:ring-opacity-50"
               @if(! $canChangeMobileTrainingMode) disabled @endif>
        @if(! $canChangeMobileTrainingMode)
            <input type="hidden" name="mobile_training_mode" value="{{ old('mobile_training_mode', $user->mobile_training_mode) ? '1' : '0' }}">
        @endif
        <span>
            <span class="block text-sm font-medium text-gray-900">โหมดฝึกอบรม (มือถือ)</span>
            <span class="mt-0.5 block text-xs text-gray-600">ข้าม GPS / ระยะห่าง / ล็อกเช็คอิน / สแกน QR (ใช้ข้อมูลจำลอง) / กรอกน้ำหนักแทนเครื่องชั่ง — ยังเห็นเฉพาะงานหรือสายงานของพนักงานคนนี้ (ไม่ขยายทุกสายงาน)</span>
        </span>
    </label>
@endcomponent

@component('hospitals.partials.form-section', [
    'id' => 'section-meta',
    'title' => 'ข้อมูลระบบ',
    'icon' => 'fas fa-clock',
    'iconClass' => 'text-gray-500',
    'tone' => 'note',
])
    <dl class="space-y-3 text-sm">
        <div>
            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">สร้างเมื่อ</dt>
            <dd class="mt-0.5 text-gray-900">@datetime($user->created_at)</dd>
        </div>
        <div>
            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">อัปเดตล่าสุด</dt>
            <dd class="mt-0.5 text-gray-900">@datetime($user->updated_at)</dd>
        </div>
        <div>
            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">ชื่อแสดงในระบบ</dt>
            <dd class="mt-0.5 font-medium text-gray-900">{{ $user->display_name }}</dd>
        </div>
    </dl>
@endcomponent
