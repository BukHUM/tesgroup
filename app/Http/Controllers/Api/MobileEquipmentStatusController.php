<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Services\Mobile\EquipmentOperationalStatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileEquipmentStatusController extends Controller
{
    use RespondsWithMobileJson;

    public function show(Request $request, EquipmentOperationalStatusService $statusService): JsonResponse
    {
        $validated = $request->validate([
            'qr' => 'required|string|max:255',
        ]);

        $qr = trim((string) $validated['qr']);
        $status = $statusService->resolveByQr($qr);

        if ($status === null) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'message' => 'ไม่พบรหัส QR ในระบบ',
                'status' => null,
            ]);
        }

        // ทีมตัวเองถืออยู่แล้ว — ไม่ต้องเด้งคำเตือนตอนสแกนซ้ำ (flow ถัดไปเป็น already_checked_in)
        $viewerId = (int) ($request->user()?->id ?? 0);
        $holderId = (int) ($status['holder']['driver_id'] ?? 0);
        if ($viewerId > 0
            && $holderId === $viewerId
            && ($status['status'] ?? '') === EquipmentOperationalStatusService::STATUS_HELD_BY_TEAM
        ) {
            $status['status'] = EquipmentOperationalStatusService::STATUS_AVAILABLE;
            $status['status_label'] = 'พร้อมใช้งาน (อยู่ในรายการของคุณแล้ว)';
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => '',
            'status' => $status,
        ]);
    }
}
