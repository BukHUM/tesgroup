@if(!empty($pending_device_registration_count) && $pending_device_registration_count > 0)
    <div class="mb-6">
        <a href="{{ route('users.device-registration-requests') }}"
           class="block rounded-lg border border-cyan-200 bg-cyan-50 px-4 py-3 hover:bg-cyan-100/80 transition-colors">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white text-cyan-700 shadow-sm">
                    <i class="fas fa-mobile-screen-button"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold text-cyan-900">
                        คำขอลงทะเบียนเครื่องรออนุมัติ
                        <span class="ml-1 inline-flex min-w-[1.25rem] items-center justify-center rounded-full bg-red-500 px-1.5 py-0.5 text-xs font-bold text-white">
                            {{ $pending_device_registration_count }}
                        </span>
                    </p>
                    <p class="text-sm text-cyan-800 mt-0.5">
                        พนักงานส่งคำขอจากแอป WTMS — กดเพื่อตรวจสอบและผูกรหัสเครื่อง
                    </p>
                </div>
                <i class="fas fa-chevron-right text-cyan-700 mt-1"></i>
            </div>
        </a>
    </div>
@endif
