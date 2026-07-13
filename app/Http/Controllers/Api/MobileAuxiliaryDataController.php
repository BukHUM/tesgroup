<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MobileSimpleApiResult;
use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Services\Mobile\MobileAuxiliaryWriteService;
use App\Services\Mobile\MobileRequestChangeService;
use App\Services\TankChangeRequestService;
use Illuminate\Http\Request;

class MobileAuxiliaryDataController extends Controller
{
    use MobileSimpleApiResult;
    use RespondsWithMobileJson;

    public function __construct(
        private readonly MobileAuxiliaryWriteService $writes,
        private readonly MobileRequestChangeService $requestChange,
        private readonly TankChangeRequestService $tankChangeRequests,
    ) {}

    public function getRequestChangeAllName(Request $request)
    {
        try {
            $data = $this->requestChange->listDestinationNames(
                (string) $request->input('name', ''),
            );

            return $this->mobileSimpleResult('true', $data, '');
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'โหลดไม่สำเร็จ');
        }
    }

    public function lookupRequestChangeTank(Request $request)
    {
        try {
            $qrcode = trim((string) ($request->input('qrcode') ?? $request->input('qr') ?? ''));
            $user = $request->user();
            $result = $this->tankChangeRequests->lookupTank(
                $qrcode,
                $user instanceof \App\Models\User ? $user : null,
            );

            if (! ($result['ok'] ?? false)) {
                return $this->mobileSimpleResult('false', [], (string) ($result['msg'] ?? 'ไม่พบถัง'));
            }

            $row = $result['tank'];
            if (! empty($result['demo_fallback'])) {
                $row['demo_fallback'] = true;
            }

            return $this->mobileSimpleResult('true', [$row], '');
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'ค้นหาถังไม่สำเร็จ');
        }
    }

    public function getDataRequestChangeByUser(Request $request)
    {
        try {
            $userId = (int) ($request->user_id ?? $request->user()?->id ?? 0);
            $data = $this->tankChangeRequests->listForUser($userId, true);

            return $this->mobileSimpleResult('true', $data, '');
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'โหลดไม่สำเร็จ');
        }
    }

    public function saveDataRequestChangeByUser(Request $request)
    {
        try {
            $userId = (int) ($request->user()?->id ?? 0);
            $result = $this->writes->saveRequestChange($request->all(), $userId, $userId ?: 1);

            if (! ($result['ok'] ?? false)) {
                return $this->mobileSimpleResult(
                    'false',
                    [],
                    (string) ($result['msg'] ?? 'บันทึกไม่สำเร็จ'),
                );
            }

            return $this->mobileJsonResponse([
                'fnsuccess' => 'true',
                'id' => $result['id'],
                'data' => [],
                'message' => '',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'บันทึกไม่สำเร็จ');
        }
    }

    public function saveDataLocalStorage(Request $request)
    {
        try {
            if (! config('mobile.offline_emergency.legacy_localstorage_save_enabled', false)) {
                return $this->mobileJsonResponse([
                    'fnsuccess' => 'false',
                    'data' => [],
                    'message' => 'endpoint deprecated — ใช้ api/mobile/offline-transactions แทน',
                    'deprecated' => true,
                ]);
            }

            $userId = (int) ($request->user()?->id ?? 0);
            if ($userId <= 0) {
                return $this->mobileSimpleResult('false', [], 'ไม่พบผู้ใช้');
            }
            $this->writes->saveLocalStorage($userId, (string) $request->input('data', ''));

            return $this->mobileSimpleResult('true', [], '');
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'บันทึกไม่สำเร็จ');
        }
    }
}
