@extends('layouts.app')

@section('title', 'ดูรายละเอียด - TES Group')

@section('content')
<div class="p-6">
    @include('transactions.partials.show-header')

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-8 space-y-6">
            <x-transaction-show-section title="ข้อมูลพื้นฐาน" icon="fa-clipboard-list" tone="blue">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-transaction-show-field label="รหัสรายการ" icon="fa-hashtag">
                        <p class="font-semibold">{{ $transaction->display_ref_no }}</p>
                    </x-transaction-show-field>
                    <x-transaction-show-field label="วันที่เอกสาร" icon="fa-calendar-day">
                        <p>{{ $transaction->doc_date->format('d/m/Y') }}</p>
                    </x-transaction-show-field>
                    @if($transaction->wasteType)
                        <x-transaction-show-field label="ประเภทขยะ" icon="fa-trash-alt">
                            <p class="font-medium">{{ $transaction->wasteType->waste_name }}</p>
                        </x-transaction-show-field>
                    @endif
                    @if($transaction->note)
                        <x-transaction-show-field label="หมายเหตุ" icon="fa-sticky-note" :col-span="true">
                            <p class="whitespace-pre-wrap rounded-lg border border-blue-100 bg-blue-50/50 px-4 py-3 text-sm">{{ $transaction->note }}</p>
                        </x-transaction-show-field>
                    @endif
                </div>
            </x-transaction-show-section>

            @include('transactions.partials.backlog-resolution-history', ['resolutionEvents' => $resolutionEvents ?? []])
            @include('transactions.partials.transaction-edit-history', ['editHistoryEvents' => $editHistoryEvents ?? []])

            @php
                $routeZone = $transaction->routeParentZone;
                $transactionRegionLabel = $routeZone?->routeRegionLabel();
                if (! $transactionRegionLabel || $transactionRegionLabel === '—') {
                    $hospitalRoute = $transaction->hospital?->parentZone;
                    if ($hospitalRoute?->isRoute()) {
                        $transactionRegionLabel = $hospitalRoute->routeRegionLabel();
                    }
                }
                $transactionRouteLabel = $routeZone?->routeHospitalDisplayLabel();
                if (! $transactionRouteLabel || $transactionRouteLabel === '—') {
                    $hospitalRoute = $transaction->hospital?->parentZone;
                    if ($hospitalRoute?->isRoute()) {
                        $transactionRouteLabel = $hospitalRoute->routeHospitalDisplayLabel();
                    }
                }
            @endphp

            <x-transaction-show-section title="ข้อมูลสถานที่และเวลา" icon="fa-map-marker-alt" tone="emerald">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <x-transaction-show-field label="ภูมิภาค" icon="fa-globe-asia">
                        <p class="font-medium">{{ $transactionRegionLabel && $transactionRegionLabel !== '—' ? $transactionRegionLabel : 'ไม่ระบุ' }}</p>
                    </x-transaction-show-field>
                    <x-transaction-show-field label="โรงพยาบาล" icon="fa-hospital">
                        <p class="font-medium">{{ $transaction->hospital->hospital_name ?? 'ไม่ระบุ' }}</p>
                    </x-transaction-show-field>
                    <x-transaction-show-field label="โรงกำจัดมูลฝอย" icon="fa-industry">
                        <p class="font-medium">{{ $transaction->factory->full_name ?? 'ไม่ระบุ' }}</p>
                    </x-transaction-show-field>
                    <x-transaction-show-field label="ทะเบียนรถ" icon="fa-truck">
                        <p>{{ ($transaction->car && ! $transaction->car->isSentinel()) ? $transaction->car->car_no : 'ไม่ระบุ' }}</p>
                    </x-transaction-show-field>
                    <x-transaction-show-field label="เวลาตามแผน / เช็คอิน" icon="fa-clock">
                        <div class="space-y-2 text-sm">
                            @if($transaction->time_in || $transaction->time_out)
                                <p class="text-xs font-medium text-gray-500">ตามแผน (จากฟอร์มสร้างรายการ)</p>
                                @if($transaction->time_in)
                                    <p class="flex items-center gap-2">
                                        <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                            <i class="fas fa-sign-in-alt text-[10px]"></i>เข้า (แผน)
                                        </span>
                                        {{ $transaction->time_in }}
                                    </p>
                                @endif
                                @if($transaction->time_out)
                                    <p class="flex items-center gap-2">
                                        <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">
                                            <i class="fas fa-sign-out-alt text-[10px]"></i>ออก (แผน)
                                        </span>
                                        {{ $transaction->time_out }}
                                    </p>
                                @endif
                            @endif
                            @if(\App\Support\TransactionListStatus::hasCheckedIn($transaction))
                                <p class="text-xs font-medium text-gray-500 pt-1">เช็คอินจริง</p>
                                <p class="flex items-center gap-2">
                                    <span class="inline-flex items-center gap-1 rounded-md bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-800">
                                        <i class="fas fa-map-marker-alt text-[10px]"></i>เช็คอิน
                                    </span>
                                    {{ \Carbon\Carbon::parse($transaction->checked_in_at)->format('d/m/Y H:i') }}
                                </p>
                            @endif
                            @if($transaction->hospital_checked_out_at)
                                <p class="flex items-center gap-2">
                                    <span class="inline-flex items-center gap-1 rounded-md bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-900">
                                        <i class="fas fa-sign-out-alt text-[10px]"></i>เช็คเอาท์ รพ.
                                    </span>
                                    {{ $transaction->hospital_checked_out_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                                </p>
                            @endif
                            @if($transaction->completed_at)
                                <p class="flex items-center gap-2">
                                    <span class="inline-flex items-center gap-1 rounded-md bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-900">
                                        <i class="fas fa-industry text-[10px]"></i>รับที่ศูนย์กำจัด
                                    </span>
                                    {{ $transaction->completed_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}
                                </p>
                            @elseif(! $transaction->time_in && ! $transaction->time_out && ! \App\Support\TransactionListStatus::hasCheckedIn($transaction))
                                <p class="text-gray-500">ยังไม่กำหนดเวลาเข้า–ออกตามแผน</p>
                            @endif
                        </div>
                    </x-transaction-show-field>
                </div>
            </x-transaction-show-section>

            <x-transaction-show-section title="ข้อมูลบุคลากร" icon="fa-users" tone="violet">
                <div class="mb-6">
                    <x-transaction-show-field label="สายงาน" icon="fa-route">
                        <p class="font-medium">{{ $transactionRouteLabel && $transactionRouteLabel !== '—' ? $transactionRouteLabel : 'ไม่ระบุ' }}</p>
                    </x-transaction-show-field>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <p class="flex items-center gap-1.5 text-sm font-medium text-violet-700 mb-3">
                            <i class="fas fa-id-card text-xs"></i>คนขับรถ
                        </p>
                        @include('transactions.partials.show-person-card', ['user' => $transaction->driver, 'emptyText' => 'ไม่ระบุคนขับ', 'tone' => 'blue'])
                    </div>
                    <div>
                        <p class="flex items-center gap-1.5 text-sm font-medium text-violet-700 mb-3">
                            <i class="fas fa-hard-hat text-xs"></i>พนักงานเก็บขน
                        </p>
                        @php
                            $workers = collect([
                                $transaction->worker1,
                                $transaction->worker2,
                                $transaction->worker3,
                                $transaction->worker4,
                                $transaction->worker5,
                            ])->filter();
                        @endphp
                        @if($workers->isNotEmpty())
                            <div class="space-y-2">
                                @foreach($workers as $worker)
                                    @include('transactions.partials.show-person-card', ['user' => $worker, 'tone' => 'emerald'])
                                @endforeach
                            </div>
                        @else
                            @include('transactions.partials.show-person-card', ['user' => null, 'emptyText' => 'ไม่มีพนักงานเก็บขน', 'tone' => 'emerald'])
                        @endif
                    </div>
                </div>
            </x-transaction-show-section>
        </div>

        <div class="lg:col-span-4">
            <div class="lg:sticky lg:top-6 space-y-6">
                @include('transactions.partials.show-status-card')
                @include('transactions.partials.show-series-panel', ['seriesContext' => $seriesContext ?? null])
            </div>
        </div>
    </div>

    <div class="mt-6 space-y-6">

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <x-transaction-show-section title="ข้อมูลขยะและปริมาณ" icon="fa-biohazard" tone="rose">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <x-transaction-show-field label="ประเภทขยะ" icon="fa-trash-alt">
                        <p class="font-medium">{{ $transaction->wasteType->waste_name ?? 'ไม่ระบุ' }}</p>
                    </x-transaction-show-field>
                    <x-transaction-show-field label="จำนวนรายการ" icon="fa-list-ol">
                        <p class="font-medium">{{ $transaction->qty ?? 0 }} รายการ</p>
                    </x-transaction-show-field>
                </div>
            </x-transaction-show-section>

            <x-transaction-show-section title="การขนย้ายถังมูลฝอย" icon="fa-dumpster" tone="orange">
                <div class="space-y-4">
                    <x-transaction-show-field label="สถานะการขนย้ายถัง" icon="fa-truck-loading">
                        <p class="font-medium">
                            @if($transaction->tankcar == 'N')
                                ห้ามขนย้ายถัง
                            @elseif($transaction->tankcar == 'Y')
                                ต้องนำถังขึ้นรถ
                            @elseif($transaction->tankcar == 'X')
                                นำถังขึ้นรถ (บางถัง)
                            @else
                                ไม่ระบุ
                            @endif
                        </p>
                    </x-transaction-show-field>
                    @if($transaction->tankcar == 'N' && $transaction->qty > 0)
                        <x-transaction-show-field label="จำนวนถัง ขึ้น-ลง" icon="fa-arrows-alt-v">
                            <p class="font-medium">{{ $transaction->qty }} ถัง</p>
                        </x-transaction-show-field>
                    @endif
                </div>
            </x-transaction-show-section>
        </div>
        
    <!-- Plan and Contract Information -->
    @if($transaction->plan_id || $transaction->contract_id || $transaction->tn_contract_id || $transaction->plan_group || $transaction->hasTankInfo())
        <x-transaction-show-section title="ข้อมูลเพิ่มเติม" icon="fa-folder-open" tone="indigo">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @if($transaction->plan_id || $transaction->plan_group)
                    <div class="rounded-lg border border-indigo-100 bg-indigo-50/50 p-4">
                        <p class="flex items-center gap-1.5 text-sm font-semibold text-indigo-800 mb-3">
                            <i class="fas fa-calendar-check text-xs"></i>แผนงาน
                        </p>
                        <dl class="space-y-2 text-sm">
                            @if($transaction->plan_id)
                                <div class="flex justify-between gap-4">
                                    <dt class="text-gray-600">รหัสแผนงาน</dt>
                                    <dd class="font-medium text-gray-900">{{ $transaction->plan_id }}</dd>
                                </div>
                            @endif
                            @if($transaction->plan_group)
                                <div class="flex justify-between gap-4">
                                    <dt class="text-gray-600">กลุ่มแผนงาน</dt>
                                    <dd class="font-medium text-gray-900">{{ $transaction->plan_group }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>
                @endif
                @if($transaction->contract_id || $transaction->tn_contract_id)
                    <div class="rounded-lg border border-cyan-100 bg-cyan-50/50 p-4">
                        <p class="flex items-center gap-1.5 text-sm font-semibold text-cyan-800 mb-3">
                            <i class="fas fa-file-contract text-xs"></i>สัญญา
                        </p>
                        <dl class="space-y-2 text-sm">
                            @if($transaction->contract_id)
                                <div class="flex justify-between gap-4">
                                    <dt class="text-gray-600">รหัสสัญญา</dt>
                                    <dd class="font-medium text-gray-900">{{ $transaction->contract_id }}</dd>
                                </div>
                            @endif
                            @if($transaction->tn_contract_id)
                                <div class="flex justify-between gap-4">
                                    <dt class="text-gray-600">รหัสสัญญา TN</dt>
                                    <dd class="font-medium text-gray-900">{{ $transaction->tn_contract_id }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>
                @endif
                @if($transaction->hasTankInfo())
                    <div class="md:col-span-2">
                        <x-transaction-show-field label="รหัสถัง" icon="fa-qrcode">
                            <p class="rounded-lg border border-violet-100 bg-violet-50/50 px-4 py-3 text-sm font-mono break-all">{{ $transaction->display_tank_ids }}</p>
                            @if($transaction->details->where('inactive', 0)->whereNull('delete_at')->isNotEmpty())
                                <p class="mt-1 text-xs text-gray-500">จากรายละเอียดการขนส่ง {{ $transaction->details->where('inactive', 0)->whereNull('delete_at')->count() }} ถัง</p>
                            @endif
                        </x-transaction-show-field>
                    </div>
                @endif
            </div>
        </x-transaction-show-section>
    @endif

    <!-- Transaction Details -->
    @if($transaction->details->count() > 0)
        <x-transaction-show-section
            title="รายละเอียดการขนส่ง"
            icon="fa-list-alt"
            tone="cyan"
            :badge="$transaction->details->count() . ' รายการ'"
            :no-padding="true">
            <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-cyan-50/80">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ลำดับ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">QR Code</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">น้ำหนักถัง</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">น้ำหนักขยะ</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">น้ำหนักรวม</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">สถานะสแกน</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($transaction->details as $detail)
                    <tr class="hover:bg-cyan-50/60">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">{{ $detail->seq }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ $detail->displayQrcode() ?? '—' }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($detail->tank_weight, 2) }} กก.</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($detail->waste_weight, 2) }} กก.</td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">{{ number_format($detail->tank_waste_weight, 2) }} กก.</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                {{ $detail->is_scan == 'Y' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                {{ $detail->is_scan == 'Y' ? 'สแกนแล้ว' : 'ยังไม่สแกน' }}
                            </span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            </div>
        </x-transaction-show-section>
    @endif

    @if($transaction->signatures->count() > 0)
        <x-transaction-show-section title="ลายเซ็นต์" icon="fa-signature" tone="amber" :badge="$transaction->signatures->count() . ' รายการ'">
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($transaction->signatures as $signature)
                <div class="border border-amber-100 rounded-lg p-4 bg-amber-50/40">
                    <div class="flex items-center justify-between mb-3">
                        <h4 class="font-semibold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-pen-nib text-amber-600 text-sm"></i>
                            {{ $signature->sign_name }}
                        </h4>
                        <span class="text-xs font-medium text-amber-800 bg-amber-100 px-2 py-1 rounded-full">#{{ $signature->seq }}</span>
                    </div>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-600">ไฟล์:</span>
                            <span class="font-medium">{{ $signature->sign_image }}</span>
                        </div>
                        @if($signature->latitude && $signature->longitude)
                        <div class="flex justify-between">
                            <span class="text-gray-600">ตำแหน่ง:</span>
                            <span class="font-medium">{{ $signature->latitude }}, {{ $signature->longitude }}</span>
                        </div>
                        @endif
                        @if($signature->chk_address)
                        <div>
                            <span class="text-gray-600">ที่อยู่:</span>
                            <p class="text-sm mt-1 bg-white p-2 rounded border">{{ $signature->chk_address }}</p>
                        </div>
                        @endif
                        <div class="flex justify-between">
                            <span class="text-gray-600">วันที่:</span>
                            <span class="font-medium">@datetime($signature->created_at)</span>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </x-transaction-show-section>
    @endif
    </div>
</div>

<!-- Request Edit Modal -->
<div id="requestEditModal" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative min-h-screen flex items-center justify-center p-4">
        <div class="relative bg-white rounded-lg shadow-2xl border border-orange-200 max-w-md w-full mx-auto ring-1 ring-orange-100">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">ขออนุมัติแก้ไขข้อมูล</h3>
                    <button onclick="hideRequestEditModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                <form action="{{ route('transactions.request-edit', $transaction->id) }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label for="reason" class="block text-sm font-medium text-gray-700 mb-2">เหตุผลที่ขอแก้ไข</label>
                        <textarea id="reason" name="reason" rows="4" required
                                  class="tes-input w-full px-3 py-2 border border-gray-300 rounded-lg"
                                  placeholder="กรุณาระบุเหตุผลที่ต้องการแก้ไขข้อมูล..."></textarea>
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="hideRequestEditModal()" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                            ยกเลิก
                        </button>
                        <button type="submit" class="rounded-lg bg-amber-600 px-4 py-2 text-white hover:bg-amber-700 transition-colors">
                            ส่งคำขอ
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Approve Edit Modal -->
@if($transaction->request_edit_by && !$transaction->approve_edit_by)
<div id="approveEditModal" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative min-h-screen flex items-center justify-center p-4">
        <div class="relative bg-white rounded-lg shadow-2xl border border-green-200 max-w-md w-full mx-auto ring-1 ring-green-100">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">อนุมัติการแก้ไขข้อมูล</h3>
                    <button onclick="hideApproveEditModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                <form action="{{ route('transactions.approve-edit', $transaction->id) }}" method="POST">
                    @csrf
                    <div class="mb-4">
                        <label for="approve_note" class="block text-sm font-medium text-gray-700 mb-2">หมายเหตุการอนุมัติ (ไม่บังคับ)</label>
                        <textarea id="approve_note" name="approve_note" rows="3"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500 focus:border-green-500"
                                  placeholder="หมายเหตุเพิ่มเติม..."></textarea>
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="hideApproveEditModal()" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                            ยกเลิก
                        </button>
                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-white hover:bg-emerald-700 transition-colors">
                            อนุมัติ
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

<!-- Add Detail Modal -->
<div id="addDetailModal" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative min-h-screen flex items-center justify-center p-4">
        <div class="relative bg-white rounded-lg shadow-2xl border border-purple-200 max-w-md w-full mx-auto ring-1 ring-purple-100">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">เพิ่มรายละเอียดการขนส่ง</h3>
                    <button onclick="hideAddDetailModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                <form id="addDetailForm">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="detail_waste_type_id" class="block text-sm font-medium text-gray-700 mb-2">ประเภทขยะ</label>
                            <select id="detail_waste_type_id" name="waste_type_id" required
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                                <option value="">เลือกประเภทขยะ</option>
                                @foreach(\App\Models\WasteType::active()->get() as $wasteType)
                                    <option value="{{ $wasteType->id }}">{{ $wasteType->waste_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="detail_qr_id" class="block text-sm font-medium text-gray-700 mb-2">รหัส QR</label>
                            <input type="number" id="detail_qr_id" name="qr_id" required min="1"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="detail_tank_weight" class="block text-sm font-medium text-gray-700 mb-2">น้ำหนักถัง (กก.)</label>
                            <input type="number" id="detail_tank_weight" name="tank_weight" required min="0" step="0.01"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                        </div>
                        <div>
                            <label for="detail_waste_weight" class="block text-sm font-medium text-gray-700 mb-2">น้ำหนักขยะ (กก.)</label>
                            <input type="number" id="detail_waste_weight" name="waste_weight" required min="0" step="0.01"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="detail_qrcode" class="block text-sm font-medium text-gray-700 mb-2">รหัส QR Code</label>
                        <input type="text" id="detail_qrcode" name="qrcode" maxlength="50"
                               class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:border-purple-500">
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="hideAddDetailModal()" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                            ยกเลิก
                        </button>
                        <button type="submit" class="rounded-lg bg-primary-600 px-4 py-2 text-white hover:bg-primary-700 transition-colors">
                            เพิ่มรายละเอียด
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Signature Modal -->
<div id="signatureModal" class="fixed inset-0 bg-black bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
    <div class="relative min-h-screen flex items-center justify-center p-4">
        <div class="relative bg-white rounded-lg shadow-2xl border border-indigo-200 max-w-md w-full mx-auto ring-1 ring-indigo-100">
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-gray-900">เพิ่มลายเซ็นต์</h3>
                    <button onclick="hideSignatureModal()" class="text-gray-400 hover:text-gray-600 transition-colors">
                        <i class="fas fa-times text-xl"></i>
                    </button>
                </div>
                <form id="signatureForm">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="sign_name" class="block text-sm font-medium text-gray-700 mb-2">ชื่อผู้ลงลายเซ็นต์</label>
                            <input type="text" id="sign_name" name="sign_name" required maxlength="50"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label for="sign_image" class="block text-sm font-medium text-gray-700 mb-2">ชื่อไฟล์ลายเซ็นต์</label>
                            <input type="text" id="sign_image" name="sign_image" required maxlength="25"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label for="latitude" class="block text-sm font-medium text-gray-700 mb-2">ละติจูด</label>
                            <input type="text" id="latitude" name="latitude" maxlength="25"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label for="longitude" class="block text-sm font-medium text-gray-700 mb-2">ลองจิจูด</label>
                            <input type="text" id="longitude" name="longitude" maxlength="25"
                                   class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label for="chk_address" class="block text-sm font-medium text-gray-700 mb-2">ที่อยู่ที่ตรวจสอบ</label>
                        <textarea id="chk_address" name="chk_address" rows="3"
                                  class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500"></textarea>
                    </div>
                    <div class="flex justify-end space-x-3">
                        <button type="button" onclick="hideSignatureModal()" class="bg-gray-100 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-200 transition-colors">
                            ยกเลิก
                        </button>
                        <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition-colors">
                            เพิ่มลายเซ็นต์
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@php
    $showBacklogResolveOnShow = \App\Support\TransactionBacklogScope::canResolve($transaction);
@endphp
@if($showBacklogResolveOnShow)
    @include('transactions.partials.backlog-resolve-modal')
@endif

@push('scripts')
@if($showBacklogResolveOnShow)
    @include('transactions.partials.backlog-resolve-scripts')
@endif
<script>
function showRequestEditModal() {
    document.getElementById('requestEditModal').classList.remove('hidden');
}

function hideRequestEditModal() {
    document.getElementById('requestEditModal').classList.add('hidden');
}

function showApproveEditModal() {
    document.getElementById('approveEditModal').classList.remove('hidden');
}

function hideApproveEditModal() {
    document.getElementById('approveEditModal').classList.add('hidden');
}

function showAddDetailModal() {
    document.getElementById('addDetailModal').classList.remove('hidden');
}

function hideAddDetailModal() {
    document.getElementById('addDetailModal').classList.add('hidden');
    document.getElementById('addDetailForm').reset();
}

function showSignatureModal() {
    document.getElementById('signatureModal').classList.remove('hidden');
}

function hideSignatureModal() {
    document.getElementById('signatureModal').classList.add('hidden');
    document.getElementById('signatureForm').reset();
}

// Handle add detail form submission
document.getElementById('addDetailForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    fetch('{{ route("transactions.add-detail", $transaction->id) }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            hideAddDetailModal();
            location.reload(); // Reload to show new detail
        } else {
            alert('เกิดข้อผิดพลาด: ' + result.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('เกิดข้อผิดพลาดในการเพิ่มรายละเอียด');
    });
});

// Handle signature form submission
document.getElementById('signatureForm').addEventListener('submit', function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    const data = Object.fromEntries(formData);
    
    fetch('{{ route("transactions.add-signature", $transaction->id) }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            hideSignatureModal();
            location.reload(); // Reload to show new signature
        } else {
            alert('เกิดข้อผิดพลาด: ' + result.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('เกิดข้อผิดพลาดในการเพิ่มลายเซ็นต์');
    });
});

// Close modal when clicking outside
document.addEventListener('click', function(event) {
    const requestModal = document.getElementById('requestEditModal');
    const approveModal = document.getElementById('approveEditModal');
    const addDetailModal = document.getElementById('addDetailModal');
    const signatureModal = document.getElementById('signatureModal');
    
    if (event.target === requestModal) {
        hideRequestEditModal();
    }
    if (event.target === approveModal) {
        hideApproveEditModal();
    }
    if (event.target === addDetailModal) {
        hideAddDetailModal();
    }
    if (event.target === signatureModal) {
        hideSignatureModal();
    }
});
</script>
@endpush
@endsection
