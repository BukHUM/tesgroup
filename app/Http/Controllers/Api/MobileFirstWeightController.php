<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MobileSimpleApiResult;
use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Services\Mobile\MobileFirstWeightService;
use Illuminate\Http\Request;

class MobileFirstWeightController extends Controller
{
    use MobileSimpleApiResult;
    use RespondsWithMobileJson;

    public function __construct(
        private readonly MobileFirstWeightService $firstWeight,
    ) {}

    public function getHospitalFirstWeight(Request $request)
    {
        try {
            $datatype = strtolower((string) $request->input('datatype', ''));
            $routeId = (int) $request->input('route_id', $request->input('zoneid', 0));

            if (in_array($datatype, ['route', 'onsite'], true)) {
                return $this->mobileSimpleResult('true', $this->firstWeight->listRoutesForPicker(), '');
            }

            if ($datatype === 'hos' && $routeId > 0) {
                return $this->mobileSimpleResult('true', $this->firstWeight->listHospitalsForRoute($routeId), '');
            }

            return $this->mobileSimpleResult('true', $this->firstWeight->listAllHospitalsForPicker(), '');
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'โหลดรายการไม่สำเร็จ');
        }
    }

    public function lookupTankFirstWeight(Request $request)
    {
        try {
            $qrcode = trim((string) $request->input('qrcode', ''));
            $data = $this->firstWeight->lookupTank($qrcode);
            if ($data === null) {
                return $this->mobileJsonResponse([
                    'fnsuccess' => 'false',
                    'err' => '1',
                    'message' => 'ไม่พบถัง #'.$qrcode,
                    'data' => [],
                ]);
            }

            return $this->mobileSimpleResult('true', $data, '');
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'โหลดข้อมูลถังไม่สำเร็จ');
        }
    }

    public function getFirstWeightByHospital(Request $request)
    {
        try {
            $hospitalId = (int) $request->input('hosid', $request->input('hospital_id', 0));
            $onsite = (string) $request->input('onsiteid', $request->input('onsite', ''));
            $data = $this->firstWeight->listForHospital($hospitalId, $onsite);

            return $this->mobileSimpleResult('true', $data, '');
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'โหลดรายการไม่สำเร็จ');
        }
    }

    public function saveFirstWeightByHospital(Request $request)
    {
        try {
            $result = $this->firstWeight->save($request->all(), (int) ($request->user()?->id ?? 1));
            if (! ($result['ok'] ?? false)) {
                return $this->mobileJsonResponse([
                    'fnsuccess' => 'false',
                    'err' => $result['err'] ?? '1',
                    'message' => $result['msg'] ?? 'บันทึกไม่สำเร็จ',
                    'data' => [],
                ]);
            }

            return $this->mobileSimpleResult('true', $result['data'], '');
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'err' => '1',
                'message' => 'ไม่สามารถบันทึกน้ำหนักได้',
                'data' => [],
            ]);
        }
    }

    public function saveFirstWeightPositionHosFac(Request $request)
    {
        try {
            $result = $this->firstWeight->savePosition($request->all(), (int) ($request->user()?->id ?? 1));
            if (! ($result['ok'] ?? false)) {
                return $this->mobileJsonResponse([
                    'fnsuccess' => 'false',
                    'err' => $result['err'] ?? '1',
                    'message' => $result['msg'] ?? 'บันทึกไม่สำเร็จ',
                    'data' => [],
                ]);
            }

            return $this->mobileSimpleResult('true', $result['data'], '');
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'err' => '1',
                'message' => 'ไม่สามารถบันทึกตำแหน่งได้',
                'data' => [],
            ]);
        }
    }

    public function deleteFirstWeightByHospital(Request $request)
    {
        try {
            $result = $this->firstWeight->delete(
                (int) $request->input('qrid', 0),
                (int) $request->input('hosid', 0),
                (string) $request->input('onsite', ''),
                (int) ($request->user()?->id ?? 1),
            );

            return $this->mobileSimpleResult('true', $result['data'], '');
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'ลบไม่สำเร็จ');
        }
    }
}
