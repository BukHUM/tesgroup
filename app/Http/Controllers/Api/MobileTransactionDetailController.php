<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\MobileSimpleApiResult;
use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Services\Mobile\MobileTankForChangeService;
use App\Services\Mobile\MobileTankNoScanService;
use App\Services\Mobile\MobileTransactionDtlWriteService;
use App\Services\Mobile\MobileTransactionEmpService;
use Illuminate\Http\Request;

class MobileTransactionDetailController extends Controller
{
    use MobileSimpleApiResult;
    use RespondsWithMobileJson;

    public function __construct(
        private readonly MobileTankNoScanService $tankNoScan,
        private readonly MobileTankForChangeService $tankForChange,
        private readonly MobileTransactionDtlWriteService $dtlWrite,
        private readonly MobileTransactionEmpService $emp,
    ) {}

    public function getTankScanForChange(Request $request)
    {
        try {
            $payload = $this->tankForChange->build(
                $request->all(),
                (int) ($request->user()?->id ?? 0),
            );

            return $this->mobileJsonResponse([
                'fnsuccess' => 'true',
                'data' => [
                    'group1' => $payload['group1'],
                    'group2' => $payload['group2'],
                    'hospital_assigned_tanks' => $payload['hospital_assigned_tanks'] ?? [],
                ],
                'qty_scan' => $payload['qty_scan'],
                'message' => '',
            ]);
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'data' => ['group1' => [], 'group2' => []],
                'qty_scan' => 0,
                'message' => 'ไม่สามารถโหลดข้อมูลถังได้',
            ]);
        }
    }

    public function saveTanknoScanQrcode(Request $request)
    {
        try {
            $result = $this->tankNoScan->save($request->all(), (int) ($request->user()?->id ?? 1));
            if (! ($result['ok'] ?? false)) {
                return $this->mobileSimpleResult('false', [], (string) ($result['msg'] ?? 'บันทึกไม่สำเร็จ'));
            }

            return $this->mobileJsonResponse([
                'fnsuccess' => 'true',
                'data' => [],
                'message' => '',
                'id' => $result['id'],
                'tank_id' => $result['tank_id'],
                'tank_code' => $result['tank_code'] ?? '',
                'tank_weight' => $result['tank_weight'],
                'qty_scan' => $result['qty_scan'],
                'bin_fac' => $result['bin_fac'],
                'bin_car' => $result['bin_car'],
            ]);
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'ไม่สามารถบันทึกถังได้');
        }
    }

    public function saveEmployeeToTransaction(Request $request)
    {
        try {
            $result = $this->emp->save($request->all(), (int) ($request->user()?->id ?? 1));
            if (! ($result['ok'] ?? false)) {
                return $this->mobileSimpleResult('false', [], (string) ($result['msg'] ?? 'บันทึกไม่สำเร็จ'));
            }

            return $this->mobileJsonResponse([
                'fnsuccess' => 'true',
                'data' => [],
                'message' => '',
                'dt_group' => $result['dt_group'],
                'qr_id' => $result['qr_id'],
            ]);
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'ไม่สามารถบันทึกพนักงานได้');
        }
    }

    public function getTransactionEMP(Request $request)
    {
        try {
            $transactionId = (int) ($request->input('transaction_id') ?? $request->input('transection_id') ?? 0);
            $actorId = (int) ($request->user()?->id ?? 1);
            $envelope = $this->emp->envelope($transactionId, $actorId);

            return $this->mobileJsonResponse(array_merge([
                'fnsuccess' => 'true',
                'message' => '',
            ], $envelope));
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'ไม่สามารถโหลดพนักงานได้');
        }
    }

    public function delTransactionEMP(Request $request)
    {
        try {
            $rowId = (int) ($request->input('row_id') ?? 0);
            $result = $this->emp->delete($rowId, (int) ($request->user()?->id ?? 1));
            if (! ($result['ok'] ?? false)) {
                return $this->mobileSimpleResult('false', [], (string) ($result['msg'] ?? 'ลบไม่สำเร็จ'));
            }

            return $this->mobileJsonResponse(array_merge([
                'fnsuccess' => 'true',
                'message' => '',
            ], $result['envelope']));
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'ไม่สามารถลบพนักงานได้');
        }
    }

    public function saveTransactionDtl(Request $request)
    {
        try {
            $result = $this->dtlWrite->save($request->all(), (int) ($request->user()?->id ?? 1));
            if (! ($result['ok'] ?? false)) {
                return $this->mobileJsonResponse([
                    'fnsuccess' => 'false',
                    'msg' => (string) ($result['msg'] ?? 'บันทึกไม่สำเร็จ'),
                    'message' => (string) ($result['msg'] ?? 'บันทึกไม่สำเร็จ'),
                    'data' => [],
                ]);
            }

            return $this->mobileJsonResponse([
                'fnsuccess' => 'true',
                'message' => '',
                'msg' => '',
                'id' => $result['id'],
                'transection_id' => $result['transaction_id'],
                'transaction_id' => $result['transaction_id'],
                'seq' => $result['seq'],
                'waste_type_id' => $result['waste_type_id'],
                'qr_id' => $result['qr_id'],
                'tank_weight' => $result['tank_weight'],
                'waste_weight' => $result['waste_weight'],
                'tank_waste_weight' => $result['tank_waste_weight'],
                'qrcode' => $result['qrcode'],
                'id_tank_no_scan' => $result['id_tank_no_scan'],
                'data' => $result['data'],
            ]);
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'msg' => 'ไม่สามารถบันทึกรายการถังได้',
                'message' => 'ไม่สามารถบันทึกรายการถังได้',
                'data' => [],
            ]);
        }
    }

    public function getTransactionDTL(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        $extra = [
            'tn_tankcar' => 'Y',
            'sign' => 0,
            'tank_hos' => [],
            'tank_car' => [],
            'qrcode_can_over' => null,
        ];

        try {
            $transactionId = (int) ($request->input('transaction_id') ?? $request->input('transection_id') ?? 0);
            $data = $this->dtlWrite->listRows($transactionId);
            $extra = array_merge($extra, $this->dtlWrite->listMeta(
                $transactionId,
                $this->tankNoScan,
            ));
        } catch (\Throwable $e) {
            $msg = 'โหลดรายการไม่สำเร็จ';
            $success = 'false';
            report($e);
        }

        return $this->mobileSimpleResult($success, $data, $msg, $extra);
    }

    public function delTransactionDtl(Request $request)
    {
        try {
            $result = $this->dtlWrite->delete($request->all(), (int) ($request->user()?->id ?? 1));
            if (! ($result['ok'] ?? false)) {
                return $this->mobileSimpleResult('false', [], (string) ($result['msg'] ?? 'ลบไม่สำเร็จ'));
            }

            return $this->mobileSimpleResult('true', $result['data'], '');
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'ไม่สามารถลบรายการได้');
        }
    }

    public function deleteTanknoScanQrcode(Request $request)
    {
        try {
            $rowId = (int) ($request->input('id') ?? 0);
            $result = $this->tankNoScan->removeHospitalDrop($rowId, (int) ($request->user()?->id ?? 1));
            if (! ($result['ok'] ?? false)) {
                return $this->mobileSimpleResult('false', [], (string) ($result['msg'] ?? 'ลบไม่สำเร็จ'));
            }

            return $this->mobileJsonResponse([
                'fnsuccess' => 'true',
                'data' => [],
                'message' => (string) ($result['msg'] ?? 'ลบถังออกแล้ว'),
            ]);
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'ไม่สามารถลบถังได้');
        }
    }

    public function saveTanknoScanQrcodeTankChange(Request $request)
    {
        try {
            $result = $this->tankNoScan->changeGroup($request->all(), (int) ($request->user()?->id ?? 1));
            if (! ($result['ok'] ?? false)) {
                return $this->mobileSimpleResult('false', [], (string) ($result['msg'] ?? 'บันทึกไม่สำเร็จ'));
            }

            return $this->mobileSimpleResult('true', $result['data'], '');
        } catch (\Throwable $e) {
            report($e);

            return $this->mobileSimpleResult('false', [], 'ไม่สามารถย้ายถังได้');
        }
    }
}
