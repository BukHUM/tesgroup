@php
    $isCreate = $isCreate ?? false;
    $selectedDeptIds = old('department_ids', $isCreate ? [] : ($user->departments->pluck('dep_id')->all() ?: ($user->user_level ? [$user->user_level] : [])));
    $currentRoleId = old('role_id', $isCreate ? null : optional($user->roles->first())->id);
    $selectedDeptIdSet = collect($selectedDeptIds)->map(fn ($id) => (string) $id)->all();
    $canAssignDepartments = $canAssignDepartments ?? true;
    $canChangeUserCode = $canChangeUserCode ?? true;
    $canChangeWorkRoutes = $canChangeWorkRoutes ?? true;
    $requiresFieldOps = \App\Support\UserWorkRoutePolicy::departmentIdsRequireRoutes($selectedDeptIds);
    $otherPositions = $isCreate ? collect() : \App\Models\User::where('uname', $user->uname)
        ->where('id', '!=', $user->id)
        ->with('department')
        ->get();
    $storageKey = $isCreate ? 'user-form-tab-create' : 'user-form-tab-edit-'.($user->id ?? 'new');
@endphp

<div data-user-form-tabs data-storage-key="{{ $storageKey }}">
    <nav class="user-form-tabs__nav flex flex-wrap gap-1" role="tablist" aria-label="ส่วนของฟอร์มพนักงาน">
        <button type="button" role="tab" class="user-form-tabs__btn is-active" data-user-form-tab="basic" aria-selected="true">
            <i class="fas fa-user tab-icon"></i>ข้อมูลพื้นฐาน
        </button>
        <button type="button" role="tab" class="user-form-tabs__btn" data-user-form-tab="role" aria-selected="false">
            <i class="fas fa-briefcase tab-icon"></i>ตำแหน่ง & ปฏิบัติงาน
        </button>
        <button type="button" role="tab" class="user-form-tabs__btn" data-user-form-tab="access" aria-selected="false">
            <i class="fas fa-shield-halved tab-icon"></i>การเข้าใช้ & แอป
        </button>
    </nav>

    {{-- Tab: Basic --}}
    <div data-user-form-panel="basic" class="user-form-tabs__panel">
        @component('users.partials.form-section', [
            'id' => 'section-account',
            'title' => 'บัญชีและข้อมูลติดต่อ',
            'icon' => 'fas fa-id-card',
            'accent' => 'emerald',
        ])
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="uname" class="{{ $fl }}">
                        ชื่อผู้ใช้ <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="uname" name="uname" value="{{ old('uname', $isCreate ? '' : $user->uname) }}"
                           class="{{ $fc }} uppercase @error('uname') border-red-500 @enderror"
                           placeholder="กรอกชื่อผู้ใช้" required>
                    <p class="{{ $fh }}">ใช้ล็อกอินระบบ</p>
                    @error('uname')<p class="{{ $fe }}">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="user_code" class="{{ $fl }}">
                        รหัสพนักงาน <span class="text-red-500">*</span>
                    </label>
                    <input type="text" id="user_code" name="user_code" value="{{ old('user_code', $isCreate ? '' : $user->user_code) }}"
                           class="{{ $fc }} uppercase @error('user_code') border-red-500 @enderror {{ ! $canChangeUserCode ? 'bg-gray-50 cursor-not-allowed' : '' }}"
                           placeholder="เช่น TESD003" required
                           @if(! $canChangeUserCode) readonly @endif>
                    <p class="{{ $fh }}">สร้าง QR รูปแบบ EMP-รหัสพนักงาน</p>
                    @error('user_code')<p class="{{ $fe }}">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="full_name" class="{{ $fl }}">ชื่อ-นามสกุล</label>
                    <input type="text" id="full_name" name="full_name" value="{{ old('full_name', $isCreate ? '' : $user->full_name) }}"
                           class="{{ $fc }} @error('full_name') border-red-500 @enderror"
                           placeholder="กรอกชื่อ-นามสกุล">
                    @error('full_name')<p class="{{ $fe }}">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="email" class="{{ $fl }}">อีเมล</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $isCreate ? '' : $user->email) }}"
                           class="{{ $fc }} @error('email') border-red-500 @enderror"
                           placeholder="name@example.com">
                    @error('email')<p class="{{ $fe }}">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="phone" class="{{ $fl }}">เบอร์โทรศัพท์</label>
                    <input type="tel" id="phone" name="phone" value="{{ old('phone', $isCreate ? '' : $user->phone) }}"
                           data-phone-format inputmode="numeric" autocomplete="tel" maxlength="12"
                           class="{{ $fc }} @error('phone') border-red-500 @enderror"
                           placeholder="08x-xxx-xxxx">
                    @error('phone')<p class="{{ $fe }}">{{ $message }}</p>@enderror
                </div>

                <div class="sm:col-span-2">
                    <label for="note" class="{{ $fl }}">หมายเหตุ</label>
                    <textarea id="note" name="note" rows="2"
                              class="{{ $fc }} @error('note') border-red-500 @enderror"
                              placeholder="หมายเหตุเพิ่มเติม (ถ้ามี)">{{ old('note', $isCreate ? '' : $user->note) }}</textarea>
                    @error('note')<p class="{{ $fe }}">{{ $message }}</p>@enderror
                </div>
            </div>
        @endcomponent

        @component('users.partials.form-section', [
            'id' => 'section-employee-qr',
            'title' => 'บัตร QR พนักงาน',
            'icon' => 'fas fa-qrcode',
            'accent' => 'indigo',
        ])
            @include('users.partials.form-qr-fields', ['user' => $isCreate ? null : $user, 'fc' => $fc, 'fl' => $fl, 'fe' => $fe, 'fh' => $fh])
        @endcomponent
    </div>

    {{-- Tab: Role & field ops --}}
    <div data-user-form-panel="role" class="user-form-tabs__panel" hidden>
        @component('users.partials.form-section', [
            'id' => 'section-role',
            'title' => 'บทบาทและแผนก',
            'icon' => 'fas fa-user-tag',
            'accent' => 'violet',
        ])
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <div>
                    <label for="role_id" class="{{ $fl }}">
                        บทบาท/สิทธิ์
                        @if($canAssignRoles ?? true)<span class="text-red-500">*</span>@endif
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
                        @php $lockedRole = $isCreate ? null : $user->roles->first(); @endphp
                        <input type="hidden" name="role_id" value="{{ $currentRoleId }}">
                        <div class="{{ $fc }} flex cursor-not-allowed items-center gap-2 bg-gray-50 text-gray-700">
                            <i class="fas fa-lock text-xs text-gray-400"></i>
                            <span>{{ $lockedRole?->name ?? 'ผู้ใช้งาน' }}</span>
                        </div>
                    @endif
                    @error('role_id')<p class="{{ $fe }}">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="department-search" class="{{ $fl }}">
                        แผนก/ตำแหน่ง <span class="text-red-500">*</span>
                    </label>
                    <input type="search" id="department-search" autocomplete="off"
                           class="{{ $fc }} mb-2 py-2 text-sm {{ ! $canAssignDepartments ? 'bg-gray-50 cursor-not-allowed' : '' }}"
                           placeholder="ค้นหาแผนก…"
                           @if(! $canAssignDepartments) disabled @endif>
                    <div id="department-list"
                         class="max-h-44 overflow-y-auto rounded-md border border-gray-300 bg-white p-1.5 shadow-sm @error('department_ids') border-red-500 @enderror">
                        @foreach($departments as $department)
                            @php
                                $deptRestricted = ($department->note ?? '') !== '' && str_contains((string) $department->note, 'ไม่ให้ผู้ใช้เลือก');
                                $deptReadonly = ! $canAssignDepartments
                                    || ($deptRestricted && in_array((string) $department->dep_id, $selectedDeptIdSet, true) && ! ($canAssignRoles ?? true));
                            @endphp
                            <label class="department-item flex items-start gap-2 rounded px-1.5 py-1 text-sm {{ $deptReadonly ? 'cursor-not-allowed bg-gray-50 opacity-75' : 'cursor-pointer hover:bg-gray-50' }}"
                                   data-search="{{ strtolower($department->dep_id.' '.$department->dep_name.' '.($department->note ?? '')) }}">
                                <input type="checkbox" name="department_ids[]" value="{{ $department->dep_id }}"
                                       data-work-route-required="{{ in_array((string) $department->dep_id, array_map('strval', config('user_work_routes.required_department_ids', ['101', '501'])), true) ? '1' : '0' }}"
                                       class="mt-0.5 rounded border-gray-300 text-primary-600"
                                       {{ in_array((string) $department->dep_id, $selectedDeptIdSet, true) ? 'checked' : '' }}
                                       @if($deptReadonly) disabled @endif>
                                @if($deptReadonly)
                                    <input type="hidden" name="department_ids[]" value="{{ $department->dep_id }}">
                                @endif
                                <span>
                                    <span class="font-medium">{{ $department->dep_id }}</span>
                                    <span class="text-gray-600">— {{ $department->dep_name }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('department_ids')<p class="{{ $fe }}">{{ $message }}</p>@enderror
                    @error('department_ids.*')<p class="{{ $fe }}">{{ $message }}</p>@enderror
                </div>
            </div>
        @endcomponent

        @include('users.partials.field-operations', [
            'routeZones' => $routeZones,
            'selectedRouteZoneIds' => old('route_zone_ids', $isCreate ? [] : $user->workRoutes->pluck('id')->all()),
            'selectedFactoryIds' => old('factory_ids', $isCreate ? [] : $user->assignedFactoryIds()),
            'requiresWorkRoutes' => $requiresFieldOps,
            'canChangeWorkRoutes' => $canChangeWorkRoutes,
            'fc' => $fc,
            'fe' => $fe,
        ])
    </div>

    {{-- Tab: Access --}}
    <div data-user-form-panel="access" class="user-form-tabs__panel" hidden>
        @component('users.partials.form-section', [
            'id' => 'section-password',
            'title' => $isCreate ? 'รหัสผ่าน' : 'เปลี่ยนรหัสผ่าน',
            'icon' => 'fas fa-lock',
            'accent' => 'rose',
        ])
            @if(! $isCreate)
                <p class="mb-3 text-xs text-gray-600">เว้นว่างหากไม่ต้องการเปลี่ยนรหัสผ่าน</p>
            @endif
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="password" class="{{ $fl }}">
                        {{ $isCreate ? 'รหัสผ่าน' : 'รหัสผ่านใหม่' }}
                        @if($isCreate)<span class="text-red-500">*</span>@endif
                    </label>
                    <input type="password" id="password" name="password"
                           class="{{ $fc }} @error('password') border-red-500 @enderror"
                           placeholder="อย่างน้อย 8 ตัวอักษร"
                           autocomplete="new-password"
                           @if($isCreate) required @endif>
                    @error('password')<p class="{{ $fe }}">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password_confirmation" class="{{ $fl }}">
                        ยืนยันรหัสผ่าน @if($isCreate)<span class="text-red-500">*</span>@endif
                    </label>
                    <input type="password" id="password_confirmation" name="password_confirmation"
                           class="{{ $fc }} @error('password_confirmation') border-red-500 @enderror"
                           placeholder="กรอกอีกครั้ง"
                           autocomplete="new-password"
                           @if($isCreate) required @endif>
                    @error('password_confirmation')<p class="{{ $fe }}">{{ $message }}</p>@enderror
                </div>
            </div>
        @endcomponent

        @include('users.partials.form-mobile-login', compact('user', 'fc', 'fl', 'fe', 'fh', 'fg'))
    </div>
</div>

@if($otherPositions->count() > 0)
    @component('users.partials.form-section', [
        'id' => 'section-other-positions',
        'title' => 'ตำแหน่งอื่นของพนักงานคนเดียวกัน',
        'icon' => 'fas fa-users',
        'accent' => 'sky',
        'class' => 'mt-5',
    ])
        <ul class="divide-y divide-gray-100 rounded-lg border border-gray-200 bg-white text-sm">
            @foreach($otherPositions as $position)
                <li class="flex flex-col gap-1 px-3 py-2 sm:flex-row sm:items-center sm:justify-between">
                    <span class="text-gray-800">
                        @if($position->department)
                            <span class="font-medium">{{ $position->department->dep_id }}</span> — {{ $position->department->dep_name }}
                        @endif
                        <span class="text-gray-500">· {{ $position->user_code ?: '—' }}</span>
                    </span>
                    <a href="{{ route('users.show', $position) }}" class="text-sm font-medium text-primary-600 hover:text-primary-800">
                        ดูรายละเอียด <i class="fas fa-arrow-right ml-1 text-xs"></i>
                    </a>
                </li>
            @endforeach
        </ul>
    @endcomponent
@endif

@include('users.partials.form-tabs-script')
