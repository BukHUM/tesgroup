@if(($pendingDeviceRequests ?? collect())->isNotEmpty())
    <div class="bg-cyan-50 border border-cyan-200 rounded-lg p-4 mb-6">
        <div class="flex items-start gap-3">
            <i class="fas fa-mobile-screen-button text-cyan-700 mt-0.5"></i>
            <div class="flex-1 min-w-0">
                <h3 class="text-sm font-semibold text-cyan-900 mb-2">
                    คำขอลงทะเบียนเครื่องรอดำเนินการ ({{ $pendingDeviceRequests->count() }})
                </h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left text-cyan-800">
                                <th class="py-1 pr-4 font-medium">รหัสพนักงาน</th>
                                <th class="py-1 pr-4 font-medium">ชื่อ</th>
                                <th class="py-1 pr-4 font-medium">รหัสเครื่อง</th>
                                <th class="py-1 pr-4 font-medium">แพลตฟอร์ม</th>
                                <th class="py-1 pr-4 font-medium">เมื่อ</th>
                                <th class="py-1 font-medium"></th>
                            </tr>
                        </thead>
                        <tbody class="text-cyan-900">
                            @foreach($pendingDeviceRequests as $requestRow)
                                <tr class="border-t border-cyan-100">
                                    <td class="py-2 pr-4 font-mono">{{ $requestRow->user_code }}</td>
                                    <td class="py-2 pr-4">{{ $requestRow->user?->full_name ?? '—' }}</td>
                                    <td class="py-2 pr-4 font-mono text-xs">{{ $requestRow->device_id }}</td>
                                    <td class="py-2 pr-4">{{ $requestRow->device_platform }}</td>
                                    <td class="py-2 pr-4 whitespace-nowrap">{{ $requestRow->created_at?->format('d/m/Y H:i') }}</td>
                                    <td class="py-2">
                                        @if($requestRow->user_id)
                                            <a href="{{ route('users.edit', $requestRow->user_id) }}"
                                               class="text-primary-700 hover:text-primary-900 font-medium">
                                                เปิดแก้ไข
                                            </a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p class="mt-2 text-xs text-cyan-800">
                    เปิดแก้ไขพนักงาน → วางรหัสเครื่องในช่อง IMEI / รหัสเครื่อง แล้วบันทึก
                </p>
            </div>
        </div>
    </div>
@endif
