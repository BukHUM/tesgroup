<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MobileSimpleApiResult;
use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Services\Mobile\MobileDamageService;
use Illuminate\Http\Request;

class MobileDamageController extends Controller
{
    use MobileSimpleApiResult;
    use RespondsWithMobileJson;

    public function __construct(
        private readonly MobileDamageService $damage,
    ) {}

    public function getBinDamageWaitApprove(Request $request)
    {
        try {
            return $this->mobileSimpleResult('true', $this->damage->listWaitApprove(), '');
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'โหลดรายการไม่สำเร็จ');
        }
    }

    public function deleteBinDamageWaitApprove(Request $request)
    {
        try {
            $result = $this->damage->delete(
                (int) $request->input('qrid', 0),
                (int) ($request->user()?->id ?? 1),
            );

            return $this->mobileSimpleResult('true', $result['data'], '');
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'ลบไม่สำเร็จ');
        }
    }

    public function saveBinDamageWaitApprove(Request $request)
    {
        try {
            $result = $this->damage->save(
                (string) $request->input('qrcode', ''),
                (string) $request->input('status', '1'),
                (int) ($request->user()?->id ?? 1),
            );
            if (! ($result['ok'] ?? false)) {
                return $this->mobileJsonResponse([
                    'fnsuccess' => 'false',
                    'qrid' => '',
                    'message' => $result['msg'] ?? 'บันทึกไม่สำเร็จ',
                    'data' => [],
                ]);
            }

            return $this->mobileJsonResponse([
                'fnsuccess' => 'true',
                'qrid' => $result['qrid'],
                'message' => '',
                'data' => $result['data'],
            ]);
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'บันทึกไม่สำเร็จ');
        }
    }

    public function saveImageBinDamageWaitApprove(Request $request)
    {
        try {
            $result = $this->damage->imageSave(
                (string) $request->input('qrcode', ''),
                (int) $request->input('no', 0),
                (string) $request->input('img', ''),
                (int) ($request->user()?->id ?? 1),
            );
            if (! ($result['ok'] ?? false)) {
                return $this->mobileJsonResponse([
                    'fnsuccess' => 'false',
                    'err' => $result['err'] ?? '1',
                    'message' => $result['msg'] ?? 'บันทึกรูปไม่สำเร็จ',
                ]);
            }

            return $this->mobileSimpleResult('true', [], '');
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'err' => '1',
                'message' => 'บันทึกรูปไม่สำเร็จ',
            ]);
        }
    }

    public function getImageBinDamageWaitApprove(Request $request)
    {
        try {
            $payload = $this->damage->imageGet((string) $request->input('qrcode', ''));

            return $this->mobileJsonResponse(array_merge([
                'fnsuccess' => 'true',
                'message' => '',
            ], $payload));
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'โหลดรูปไม่สำเร็จ');
        }
    }
}
