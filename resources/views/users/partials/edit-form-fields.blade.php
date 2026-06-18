@php
    $selectedDeptIds = old('department_ids', $user->departments->pluck('dep_id')->all() ?: ($user->user_level ? [$user->user_level] : []));
    $currentRoleId = old('role_id', optional($user->roles->first())->id);
    $selectedDeptIdSet = collect($selectedDeptIds)->map(fn ($id) => (string) $id)->all();
    $canAssignDepartments = $canAssignDepartments ?? true;
    $canChangeUserCode = $canChangeUserCode ?? true;
    $canChangeWorkRoutes = $canChangeWorkRoutes ?? true;
    $otherPositions = \App\Models\User::where('uname', $user->uname)
        ->where('id', '!=', $user->id)
        ->with('department')
        ->get();
@endphp

@component('hospitals.partials.form-section', [
    'id' => 'section-account',
    'title' => 'บัญชีและรหัสพนักงาน',
    'icon' => 'fas fa-user-circle',
    'tone' => 'default',
])
    <div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
        <div>
            <label for="uname" class="{{ $fl }}">
                ชื่อผู้ใช้ <span class="text-red-500">*</span>
            </label>
            <input type="text" id="uname" name="uname" value="{{ old('uname', $user->uname) }}"
                   class="{{ $fc }} uppercase @error('uname') border-red-500 @enderror"
                   placeholder="กรอกชื่อผู้ใช้" required>
            <p class="{{ $fh }}">ชื่อสำหรับเข้าใช้งานระบบ (ล็อกอิน)</p>
            @error('uname')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="user_code" class="{{ $fl }}">
                รหัสพนักงาน <span class="text-red-500">*</span>
            </label>
            <input type="text" id="user_code" name="user_code" value="{{ old('user_code', $user->user_code) }}"
                   class="{{ $fc }} uppercase @error('user_code') border-red-500 @enderror {{ ! $canChangeUserCode ? 'bg-gray-50 cursor-not-allowed' : '' }}"
                   placeholder="เช่น EPM025" required
                   @if(! $canChangeUserCode) readonly @endif>
            @if(! $canChangeUserCode)
                <p class="{{ $fh }}">บัญชีของคุณไม่มีสิทธิ์เปลี่ยนรหัสพนักงาน — ติดต่อผู้ดูแลระบบ</p>
            @else
            <p class="{{ $fh }}">ใช้สร้างบัตร QR รูปแบบ EMP-รหัสพนักงาน</p>
            @endif
            @error('user_code')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>
    </div>
@endcomponent

@component('hospitals.partials.form-section', [
    'id' => 'section-employee-qr',
    'title' => 'บัตร QR พนักงาน',
    'icon' => 'fas fa-qrcode',
    'iconClass' => 'text-indigo-600',
    'tone' => 'line',
])
    @include('users.partials.form-qr-fields', ['user' => $user, 'fc' => $fc, 'fl' => $fl, 'fe' => $fe, 'fh' => $fh])
@endcomponent

@include('users.partials.form-mobile-login', compact('user', 'fc', 'fl', 'fe', 'fh', 'fg'))

@component('hospitals.partials.form-section', [
    'id' => 'section-personal',
    'title' => 'ข้อมูลส่วนตัวและติดต่อ',
    'icon' => 'fas fa-id-card',
    'iconClass' => 'text-emerald-600',
    'tone' => 'location',
])
    <div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
        <div class="sm:col-span-2">
            <label for="full_name" class="{{ $fl }}">ชื่อ-นามสกุล</label>
            <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $user->full_name) }}"
                   class="{{ $fc }} @error('full_name') border-red-500 @enderror"
                   placeholder="กรอกชื่อ-นามสกุล">
            @error('full_name')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="{{ $fl }}">อีเมล</label>
            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}"
                   class="{{ $fc }} @error('email') border-red-500 @enderror"
                   placeholder="name@example.com">
            @error('email')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="phone" class="{{ $fl }}">เบอร์โทรศัพท์</label>
            <input type="tel" id="phone" name="phone" value="{{ old('phone', $user->phone) }}"
                   data-phone-format
                   inputmode="numeric" autocomplete="tel" maxlength="12"
                   class="{{ $fc }} @error('phone') border-red-500 @enderror"
                   placeholder="08x-xxx-xxxx">
            @error('phone')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>

        <div class="sm:col-span-2">
            <label for="note" class="{{ $fl }}">หมายเหตุ</label>
            <textarea id="note" name="note" rows="3"
                      class="{{ $fc }} @error('note') border-red-500 @enderror"
                      placeholder="หมายเหตุเพิ่มเติม (ถ้ามี)">{{ old('note', $user->note) }}</textarea>
            @error('note')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>
    </div>
@endcomponent

@component('hospitals.partials.form-section', [
    'id' => 'section-role',
    'title' => 'บทบาทและแผนก',
    'icon' => 'fas fa-user-tag',
    'iconClass' => 'text-violet-600',
    'tone' => 'contract',
])
    <div class="grid grid-cols-1 {{ $fg }} lg:grid-cols-2">
        <div>
            <label for="role_id" class="{{ $fl }}">
                บทบาท/สิทธิ์
                @if($canAssignRoles ?? true)
                    <span class="text-red-500">*</span>
                @endif
            </label>
            @if($canAssignRoles ?? true)
                <select id="role_id" name="role_id"
                        class="{{ $fc }} @error('role_id') border-red-500 @enderror" required>
                    <option value="">เลือกบทบาท</option>
                    @foreach($roles as $role)
                        <option value="{{ $role->id }}" {{ (string) $currentRoleId === (string) $role->id ? 'selected' : '' }}>
                            {{ $role->name }}@if($role->description) — {{ $role->description }}@endif
                        </option>
                    @endforeach
                </select>
            @else
                @php $lockedRole = $user->roles->first(); @endphp
                <input type="hidden" name="role_id" value="{{ $currentRoleId }}">
                <div class="{{ $fc }} bg-gray-50 text-gray-700 cursor-not-allowed flex items-center gap-2">
                    <i class="fas fa-lock text-gray-400 text-xs"></i>
                    <span>
                        {{ $lockedRole?->name ?? '—' }}
                        @if($lockedRole?->description)
                            <span class="text-gray-500">— {{ $lockedRole->description }}</span>
                        @endif
                    </span>
                </div>
                <p class="{{ $fh }}">บัญชีของคุณไม่มีสิทธิ์เปลี่ยนบทบาท — แก้ไขได้เฉพาะข้อมูลอื่น</p>
            @endif
            @error('role_id')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="department-search" class="{{ $fl }}">
                แผนก/ตำแหน่ง <span class="text-red-500">*</span>
                <span class="font-normal text-gray-500">(เลือกได้หลายรายการ)</span>
            </label>
            <input type="search" id="department-search" autocomplete="off"
                   class="{{ $fc }} mb-2 {{ ! $canAssignDepartments ? 'bg-gray-50 cursor-not-allowed' : '' }}"
                   placeholder="ค้นหาแผนกหรือรหัส…"
                   @if(! $canAssignDepartments) disabled @endif>
            <div id="department-list"
                 class="max-h-56 overflow-y-auto rounded-md border border-gray-300 bg-white p-2 shadow-sm @error('department_ids') border-red-500 @enderror @error('department_ids.*') border-red-500 @enderror">
                        @foreach($departments as $department)
                            @php
                                $deptRestricted = ($department->note ?? '') !== '' && str_contains((string) $department->note, 'ไม่ให้ผู้ใช้เลือก');
                                $deptReadonly = ! $canAssignDepartments
                                    || ($deptRestricted && in_array((string) $department->dep_id, $selectedDeptIdSet, true) && ! ($canAssignRoles ?? true));
                            @endphp
                            <label class="department-item flex items-start gap-2 rounded-md px-2 py-1.5 text-sm {{ $deptReadonly ? 'cursor-not-allowed opacity-75 bg-gray-50' : 'cursor-pointer text-gray-800 hover:bg-gray-50' }}"
                                   data-search="{{ strtolower($department->dep_id.' '.$department->dep_name.' '.($department->note ?? '')) }}">
                                <input type="checkbox" name="department_ids[]" value="{{ $department->dep_id }}"
                                       data-work-route-required="{{ in_array((string) $department->dep_id, array_map('strval', config('user_work_routes.required_department_ids', ['101', '501'])), true) ? '1' : '0' }}"
                               class="mt-0.5 rounded border-gray-300 text-primary-600 shadow-sm focus:border-primary-300 focus:ring focus:ring-primary-200 focus:ring-opacity-50"
                               {{ in_array((string) $department->dep_id, $selectedDeptIdSet, true) ? 'checked' : '' }}
                               @if($deptReadonly) disabled @endif>
                                @if($deptReadonly)
                                    <input type="hidden" name="department_ids[]" value="{{ $department->dep_id }}">
                                @endif
                        <span>
                            <span class="font-medium text-gray-900">{{ $department->dep_id }}</span>
                            <span class="text-gray-600">— {{ $department->dep_name }}</span>
                            @if($department->note)
                                <span class="text-gray-500">({{ $department->note }})</span>
                            @endif
                        </span>
                    </label>
                @endforeach
            </div>
            @if(! $canAssignDepartments)
                <p class="{{ $fh }}">บัญชีของคุณไม่มีสิทธิ์เปลี่ยนแผนก/ตำแหน่ง — แก้ไขได้เฉพาะข้อมูลส่วนตัว</p>
            @else
            <p class="{{ $fh }}">แผนกหลักในระบบใช้รหัสแรกตามลำดับชื่อแผนกที่เลือก</p>
            @endif
            @error('department_ids')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
            @error('department_ids.*')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>
    </div>
@endcomponent

@include('users.partials.work-route-fields', [
    'routeZones' => $routeZones,
    'selectedRouteZoneIds' => old('route_zone_ids', $user->workRoutes->pluck('id')->all()),
    'requiresWorkRoutes' => \App\Support\UserWorkRoutePolicy::departmentIdsRequireRoutes($selectedDeptIds),
    'canChangeWorkRoutes' => $canChangeWorkRoutes,
    'fc' => $fc,
    'fe' => $fe,
])

@include('users.partials.factory-assignment-fields', [
    'factories' => $factories,
    'selectedFactoryIds' => old('factory_ids', $user->assignedFactoryIds()),
    'requiresWorkRoutes' => \App\Support\UserWorkRoutePolicy::departmentIdsRequireRoutes($selectedDeptIds),
    'canChangeWorkRoutes' => $canChangeWorkRoutes,
    'fc' => $fc,
    'fe' => $fe,
])

@component('hospitals.partials.form-section', [
    'id' => 'section-password',
    'title' => 'รหัสผ่าน',
    'icon' => 'fas fa-lock',
    'iconClass' => 'text-amber-600',
    'tone' => 'zone',
])
    <p class="mb-4 text-sm text-gray-600">เว้นว่างทั้งสองช่องหากไม่ต้องการเปลี่ยนรหัสผ่าน</p>
    <div class="grid grid-cols-1 {{ $fg }} sm:grid-cols-2">
        <div>
            <label for="password" class="{{ $fl }}">รหัสผ่านใหม่</label>
            <input type="password" id="password" name="password"
                   class="{{ $fc }} @error('password') border-red-500 @enderror"
                   placeholder="อย่างน้อย 8 ตัวอักษร" autocomplete="new-password">
            @error('password')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="{{ $fl }}">ยืนยันรหัสผ่านใหม่</label>
            <input type="password" id="password_confirmation" name="password_confirmation"
                   class="{{ $fc }} @error('password_confirmation') border-red-500 @enderror"
                   placeholder="กรอกอีกครั้ง" autocomplete="new-password">
            @error('password_confirmation')
                <p class="{{ $fe }}">{{ $message }}</p>
            @enderror
        </div>
    </div>
@endcomponent

@if($otherPositions->count() > 0)
    <div class="rounded-lg border border-sky-200/90 bg-sky-50/40 p-5 sm:p-6">
        <h4 class="mb-3 flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-gray-700">
            <i class="fas fa-users text-sky-600 text-sm"></i>
            ตำแหน่งอื่นของพนักงานคนเดียวกัน
        </h4>
        <ul class="divide-y divide-sky-100/80 rounded-md border border-sky-100 bg-white">
            @foreach($otherPositions as $position)
                <li class="flex flex-col gap-2 px-3 py-2.5 text-sm sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-gray-800">
                        @if($position->department)
                            <span class="font-medium">{{ $position->department->dep_id }}</span>
                            — {{ $position->department->dep_name }}
                        @else
                            ตำแหน่งที่ {{ $position->user_level }}
                        @endif
                        <span class="text-gray-500">· รหัส {{ $position->user_code ?: '—' }}</span>
                    </span>
                    <a href="{{ route('users.show', $position) }}"
                       class="inline-flex shrink-0 items-center text-sm font-medium text-primary-600 hover:text-primary-800">
                        ดูรายละเอียด <i class="fas fa-arrow-right ml-1 text-xs"></i>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endif
