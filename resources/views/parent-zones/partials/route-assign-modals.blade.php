@php
    $staffSelected = array_map('intval', (array) old('user_ids', $selectedStaffIds ?? []));
    $hospitalSelected = array_map('intval', (array) old('hospital_ids', $selectedHospitalIds ?? []));
    $factorySelected = array_map('intval', (array) old('factory_ids', $selectedFactoryIds ?? []));
    $regionLabel = $parentZone->routeRegionLabel();
    $hospitalAssignScopeLabel = app(\App\Services\RouteEntityAssignmentService::class)->hospitalAssignScopeLabel($parentZone);
@endphp

{{-- Modal เลือกเจ้าหน้าที่ --}}
<div id="assignStaffModal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
    <div class="absolute inset-0 bg-black/50" data-assign-modal-backdrop></div>
    <div class="relative mx-auto mt-8 mb-8 w-full max-w-xl px-4 max-h-[90vh] overflow-y-auto">
        <div class="rounded-xl border border-gray-200 bg-white shadow-xl overflow-hidden">
            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-gray-200 bg-slate-50 px-5 py-4">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">เลือกเจ้าหน้าที่ในสายงาน</h3>
                    <p class="mt-0.5 text-xs text-gray-500">เลือกได้หลายคน — พนักงานหนึ่งคนสามารถอยู่หลายสายงานได้</p>
                </div>
                <button type="button" class="text-gray-500 hover:text-gray-700" data-assign-modal-close>
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="{{ route('parent-zones.assign-staff', $parentZone) }}" method="POST" class="p-5">
                @csrf
                @method('PUT')
                <input type="search" id="assign-staff-search" autocomplete="off"
                       class="mb-3 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500"
                       placeholder="ค้นหาชื่อหรือรหัสผู้ใช้…">
                <div id="assign-staff-list" class="max-h-72 overflow-y-auto rounded-lg border border-gray-200 p-2">
                    @forelse($assignableUsers as $user)
                        @php
                            $uid = (int) $user->id;
                            $label = trim((string) ($user->full_name ?: $user->uname));
                            $deptLabel = $user->departments->isNotEmpty()
                                ? $user->departments->pluck('dep_name')->filter()->implode(', ')
                                : trim((string) ($user->department?->dep_name ?? ''));
                            $searchHay = strtolower(trim($label.' '.$user->uname.' '.($user->user_code ?? '').' '.$deptLabel));
                        @endphp
                        <label class="assign-staff-item flex cursor-pointer items-start gap-2 rounded-md px-2 py-1.5 text-sm hover:bg-gray-50"
                               data-search="{{ $searchHay }}">
                            <input type="checkbox" name="user_ids[]" value="{{ $uid }}"
                                   class="assign-staff-checkbox mt-0.5 rounded border-gray-300 text-primary-600"
                                   {{ in_array($uid, $staffSelected, true) ? 'checked' : '' }}>
                            <span class="min-w-0">
                                <span class="font-medium text-gray-900">{{ $label }}</span>
                                @if(filled($user->uname) && $user->uname !== $label)
                                    <span class="text-gray-500"> · {{ $user->uname }}</span>
                                @endif
                                @if($deptLabel !== '')
                                    <span class="mt-0.5 block text-xs text-gray-500">{{ $deptLabel }}</span>
                                @endif
                            </span>
                        </label>
                    @empty
                        <p class="rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">ไม่มีผู้ใช้ที่ใช้งานในระบบ</p>
                    @endforelse
                </div>
                @error('user_ids')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('user_ids.*')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" class="rounded-lg border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50" data-assign-modal-close>ยกเลิก</button>
                    <button type="submit" class="rounded-lg bg-primary-600 px-4 py-2 text-white hover:bg-primary-700">
                        <i class="fas fa-save mr-1.5"></i>บันทึก
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal เลือกโรงพยาบาล --}}
<div id="assignHospitalsModal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
    <div class="absolute inset-0 bg-black/50" data-assign-modal-backdrop></div>
    <div class="relative mx-auto mt-8 mb-8 w-full max-w-xl px-4 max-h-[90vh] overflow-y-auto">
        <div class="rounded-xl border border-gray-200 bg-white shadow-xl overflow-hidden">
            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-gray-200 bg-slate-50 px-5 py-4">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">เลือกโรงพยาบาลในสายงาน</h3>
                    <p class="mt-0.5 text-xs text-gray-500">{{ $hospitalAssignScopeLabel }}</p>
                </div>
                <button type="button" class="text-gray-500 hover:text-gray-700" data-assign-modal-close>
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="{{ route('parent-zones.assign-hospitals', $parentZone) }}" method="POST" class="p-5">
                @csrf
                @method('PUT')
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <input type="search" id="assign-hospitals-search" autocomplete="off"
                           class="min-w-[12rem] flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500"
                           placeholder="ค้นหาชื่อหรือรหัสโรงพยาบาล…">
                    <button type="button" id="assign-hospitals-select-all" class="rounded-md border border-gray-300 px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">เลือกทั้งหมด</button>
                    <button type="button" id="assign-hospitals-clear-all" class="rounded-md border border-gray-300 px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">ยกเลิกทั้งหมด</button>
                </div>
                <div id="assign-hospitals-list" class="max-h-72 overflow-y-auto rounded-lg border border-gray-200 p-2">
                    @forelse($assignableHospitals as $hospital)
                        @php
                            $hid = (int) $hospital->id;
                            $searchHay = strtolower(trim($hospital->hospital_name.' '.($hospital->hospital_code ?? '')));
                        @endphp
                        <label class="assign-hospitals-item flex cursor-pointer items-start gap-2 rounded-md px-2 py-1.5 text-sm hover:bg-gray-50"
                               data-search="{{ $searchHay }}">
                            <input type="checkbox" name="hospital_ids[]" value="{{ $hid }}"
                                   class="assign-hospitals-checkbox mt-0.5 rounded border-gray-300 text-primary-600"
                                   {{ in_array($hid, $hospitalSelected, true) ? 'checked' : '' }}>
                            <span class="min-w-0">
                                <span class="font-medium text-gray-900">{{ $hospital->hospital_name }}</span>
                                @if(filled($hospital->hospital_code))
                                    <span class="font-mono text-xs text-gray-500"> · {{ $hospital->hospital_code }}</span>
                                @endif
                            </span>
                        </label>
                    @empty
                        <p class="rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                            @if($parentZone->thailandProvinces->isNotEmpty())
                                ไม่มีโรงพยาบาลในจังหวัดที่สายงานกำหนดที่ยังไม่มีสายงาน
                            @else
                                ไม่มีโรงพยาบาลในภูมิภาคนี้ที่ยังไม่มีสายงาน
                            @endif
                        </p>
                    @endforelse
                </div>
                @error('hospital_ids')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('hospital_ids.*')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" class="rounded-lg border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50" data-assign-modal-close>ยกเลิก</button>
                    <button type="submit" class="rounded-lg bg-primary-600 px-4 py-2 text-white hover:bg-primary-700">
                        <i class="fas fa-save mr-1.5"></i>บันทึก
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Modal เลือกโรงกำจัด --}}
<div id="assignFactoriesModal" class="fixed inset-0 z-50 hidden" aria-hidden="true">
    <div class="absolute inset-0 bg-black/50" data-assign-modal-backdrop></div>
    <div class="relative mx-auto mt-8 mb-8 w-full max-w-xl px-4 max-h-[90vh] overflow-y-auto">
        <div class="rounded-xl border border-gray-200 bg-white shadow-xl overflow-hidden">
            <div class="sticky top-0 z-10 flex items-center justify-between border-b border-gray-200 bg-slate-50 px-5 py-4">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">เลือกโรงกำจัดในสายงาน</h3>
                    <p class="mt-0.5 text-xs text-gray-500">เฉพาะโรงกำจัดใน{{ $regionLabel }}ที่ยังไม่มีสายงาน</p>
                </div>
                <button type="button" class="text-gray-500 hover:text-gray-700" data-assign-modal-close>
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form action="{{ route('parent-zones.assign-factories', $parentZone) }}" method="POST" class="p-5">
                @csrf
                @method('PUT')
                <div class="mb-3 flex flex-wrap items-center gap-2">
                    <input type="search" id="assign-factories-search" autocomplete="off"
                           class="min-w-[12rem] flex-1 rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-primary-500"
                           placeholder="ค้นหาชื่อหรือรหัสโรงกำจัด…">
                    <button type="button" id="assign-factories-select-all" class="rounded-md border border-gray-300 px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">เลือกทั้งหมด</button>
                    <button type="button" id="assign-factories-clear-all" class="rounded-md border border-gray-300 px-2.5 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">ยกเลิกทั้งหมด</button>
                </div>
                <div id="assign-factories-list" class="max-h-72 overflow-y-auto rounded-lg border border-gray-200 p-2">
                    @forelse($assignableFactories as $factory)
                        @php
                            $fid = (int) $factory->id;
                            $searchHay = strtolower(trim($factory->shot_name.' '.($factory->factory_code ?? '')));
                        @endphp
                        <label class="assign-factories-item flex cursor-pointer items-start gap-2 rounded-md px-2 py-1.5 text-sm hover:bg-gray-50"
                               data-search="{{ $searchHay }}">
                            <input type="checkbox" name="factory_ids[]" value="{{ $fid }}"
                                   class="assign-factories-checkbox mt-0.5 rounded border-gray-300 text-primary-600"
                                   {{ in_array($fid, $factorySelected, true) ? 'checked' : '' }}>
                            <span class="min-w-0">
                                <span class="font-medium text-gray-900">{{ $factory->shot_name }}</span>
                                @if(filled($factory->factory_code))
                                    <span class="font-mono text-xs text-gray-500"> · {{ $factory->factory_code }}</span>
                                @endif
                            </span>
                        </label>
                    @empty
                        <p class="rounded-md border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">ไม่มีโรงกำจัดในภูมิภาคนี้ที่ยังไม่มีสายงาน</p>
                    @endforelse
                </div>
                @error('factory_ids')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
                @error('factory_ids.*')
                    <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                @enderror
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" class="rounded-lg border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50" data-assign-modal-close>ยกเลิก</button>
                    <button type="submit" class="rounded-lg bg-primary-600 px-4 py-2 text-white hover:bg-primary-700">
                        <i class="fas fa-save mr-1.5"></i>บันทึก
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
