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

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => '',
            'status' => $status,
        ]);
    }
}
