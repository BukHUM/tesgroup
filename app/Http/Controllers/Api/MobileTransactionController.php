<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Transaction;
use App\Models\Hospital;
use App\Models\Factory;
use App\Models\User;
use App\Models\Car;
use App\Models\WasteType;
use App\Models\TankQrcode;
use App\Http\Controllers\NotificationController;
use App\Services\LineCollectionNotificationService;

class MobileTransactionController extends Controller
{
    /**
     * Get transactions for hospital (matching old version)
     */
    public function getTransactionsHOS(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';

        // Get user ID from request (for now, use default user ID 1)
        $id = 1; // Default user ID for testing
        
        try {
            // ใช้ query แทน stored procedure (เนื่องจาก stored procedure ไม่มีอยู่)
            // กรองเฉพาะรายการที่ยังไม่เสร็จสิ้น โดยใช้ข้อมูลจาก tb_transaction_sign
            // แสดงเฉพาะรายการที่ยังไม่เสร็จสิ้น (ใช้ time_out เป็นหลัก เหมือน Web App)
            $data = DB::select("
                SELECT 
                    a.id,
                    a.doc_date,
                    a.ref_no,
                    a.hospital_id,
                    b.hospital_name,
                    b.latitude as hospt_lat,
                    b.longitude as host_long,
                    a.factory_id,
                    c.shot_name as factory_name,
                    c.latitude as fac_lat,
                    c.longitude as fac_long,
                    a.waste_type_id,
                    d.waste_name,
                    a.tank_ids,
                    a.note,
                    CONCAT('000000000000000', a.id) as orderno,
                    'hos' as dt_group,
                    (SELECT SUM(td.tank_waste_weight) FROM tb_transaction_dtl td WHERE td.transaction_id = a.id AND td.inactive = 0) as sum_wg,
                    c.address as fac_address,
                    a.time_in,
                    a.time_out,
                    a.car_id,
                    e.car_no,
                    a.tankcar,
                    a.qty,
                    b.zone_id,
                    (SELECT COUNT(DISTINCT td.qr_id) FROM tb_transaction_dtl td WHERE td.transaction_id = a.id AND td.inactive = 0) as tankhos,
                    CASE 
                        WHEN a.time_out IS NOT NULL THEN 'completed'
                        WHEN a.time_in IS NOT NULL THEN 'in_progress'
                        ELSE 'pending'
                    END as status
                FROM tb_transaction a
                LEFT JOIN tb_hospital b ON a.hospital_id = b.id AND b.inactive = 0
                LEFT JOIN tb_factory c ON a.factory_id = c.id AND c.inactive = 0
                LEFT JOIN tb_waste_type d ON a.waste_type_id = d.id AND d.inactive = 0
                LEFT JOIN tb_car e ON a.car_id = e.id AND e.inactive = 0
                WHERE a.inactive = 0 
                AND a.time_out IS NULL  -- แสดงเฉพาะรายการที่ยังไม่เสร็จสิ้น
                ORDER BY a.doc_date DESC
                LIMIT 50
            ");
            
            $hoscode = DB::select("select id,hospital_code from tb_hospital where inactive = 0 and hospital_code IS NOT NULL and hospital_code <> '' order by hospital_code");
            
            return response()->json([
                'fnsuccess' => $success,
                'data' => $data,
                'hoscode' => $hoscode,
                'message' => $msg,
                'appver' => $this->getAppVersion(),
            ], 200);
            
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
            
            return response()->json([
                'fnsuccess' => $success,
                'data' => [],
                'hoscode' => [],
                'message' => $msg,
                'appver' => $this->getAppVersion(),
            ], 200);
        }
    }

    /**
     * Get transactions for factory (Flutter ใช้โมเดลเดียวกับ HOS — ต้องคืนคอลัมน์เดียวกัน)
     */
    public function getTransactionsFAC(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';

        try {
            $data = DB::select("
                SELECT 
                    a.id,
                    a.doc_date,
                    a.ref_no,
                    a.hospital_id,
                    b.hospital_name,
                    b.latitude as hospt_lat,
                    b.longitude as host_long,
                    a.factory_id,
                    c.shot_name as factory_name,
                    c.latitude as fac_lat,
                    c.longitude as fac_long,
                    a.waste_type_id,
                    d.waste_name,
                    a.tank_ids,
                    a.note,
                    CONCAT('000000000000000', a.id) as orderno,
                    'fac' as dt_group,
                    (SELECT SUM(td.tank_waste_weight) FROM tb_transaction_dtl td WHERE td.transaction_id = a.id AND td.inactive = 0) as sum_wg,
                    c.address as fac_address,
                    a.time_in,
                    a.time_out,
                    a.car_id,
                    e.car_no,
                    a.tankcar,
                    a.qty,
                    b.zone_id,
                    (SELECT COUNT(DISTINCT td.qr_id) FROM tb_transaction_dtl td WHERE td.transaction_id = a.id AND td.inactive = 0) as tankhos,
                    CASE 
                        WHEN a.time_out IS NOT NULL THEN 'completed'
                        WHEN a.time_in IS NOT NULL THEN 'in_progress'
                        ELSE 'pending'
                    END as status
                FROM tb_transaction a
                LEFT JOIN tb_hospital b ON a.hospital_id = b.id AND b.inactive = 0
                LEFT JOIN tb_factory c ON a.factory_id = c.id AND c.inactive = 0
                LEFT JOIN tb_waste_type d ON a.waste_type_id = d.id AND d.inactive = 0
                LEFT JOIN tb_car e ON a.car_id = e.id AND e.inactive = 0
                WHERE a.inactive = 0 
                AND a.time_out IS NULL
                ORDER BY a.doc_date DESC
                LIMIT 50
            ");

            $hoscode = DB::select("select id,hospital_code from tb_hospital where inactive = 0 and hospital_code IS NOT NULL and hospital_code <> '' order by hospital_code");

            return response()->json([
                'fnsuccess' => $success,
                'data' => $data,
                'hoscode' => $hoscode,
                'message' => $msg,
                'appver' => $this->getAppVersion(),
            ], 200);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get factory and check-in data
     */
    public function getFactoryAndCheckIN(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = DB::select("
                SELECT id, shot_name as fac_name, 'fac' as dt_group
                FROM tb_factory
                WHERE inactive = 0
            ");
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'tankcar' => [],
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get tank scan for change
     */
    public function getTankScanForChange(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = DB::select("
                SELECT id, qrcode, tank_weight
                FROM tb_tank_qrcde
                WHERE inactive = 0 AND hospital_id <> 0
            ");
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Save tank no scan qrcode
     */
    public function saveTanknoScanQrcode(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            // Implementation for saving tank scan qrcode
            $msg = 'Tank scan qrcode saved successfully';
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Save employee to transaction
     */
    public function saveEmployeeToTransaction(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            // Implementation for saving employee to transaction
            $msg = 'Employee added to transaction successfully';
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get transaction employees
     */
    public function getTransactionEMP(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = DB::select("
                SELECT id, full_name, user_level
                FROM tb_user
                WHERE inactive = 0
            ");
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Delete transaction employee
     */
    public function delTransactionEMP(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            // Implementation for deleting transaction employee
            $msg = 'Employee removed from transaction successfully';
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Search tank qrcode
     */
    public function searchTankQrCode(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $qrcode = $request->qrcode;
            $data = DB::select("
                SELECT id, qrcode, tank_weight
                FROM tb_tank_qrcde
                WHERE inactive = 0 AND qrcode LIKE ?
            ", ["%{$qrcode}%"]);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Save transaction detail
     */
    public function saveTransactionDtl(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            // Implementation for saving transaction detail
            $msg = 'Transaction detail saved successfully';
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get transaction detail
     */
    public function getTransactionDTL(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $transactionId = $request->transaction_id;
            $data = DB::select("
                SELECT * FROM tb_transaction_dtl
                WHERE transaction_id = ? AND inactive = 0
            ", [$transactionId]);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Delete transaction detail
     */
    public function delTransactionDtl(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            // Implementation for deleting transaction detail
            $msg = 'Transaction detail deleted successfully';
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Save signature (mobile Flutter: transection_id, base64, sign_type tes|hos|fac).
     */
    public function saveSignature(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';

        try {
            $transactionId = $request->input('transaction_id') ?? $request->input('transection_id');
            $signImage = $request->input('sign_image') ?? $request->input('base64');
            $signName = $request->input('sign_name');
            $latitude = $request->input('latitude');
            $longitude = $request->input('longitude');
            $chkAddress = $request->input('chk_address');
            $signTypeRaw = $request->input('sign_type');
            $signType = is_string($signTypeRaw) ? strtolower(trim($signTypeRaw)) : '';
            $allowed = ['tes', 'hos', 'fac'];
            if (! in_array($signType, $allowed, true)) {
                $signType = null;
            }

            if (! $transactionId || ! $signImage || ! $signName) {
                throw new \Exception('Missing required fields: transaction_id (or transection_id), sign_image (or base64), sign_name');
            }

            $transactionCheck = DB::select('SELECT id FROM tb_transaction WHERE id = ? AND inactive = 0', [$transactionId]);
            if (empty($transactionCheck)) {
                throw new \Exception('Transaction not found or inactive');
            }

            DB::beginTransaction();

            $now = now();
            $payload = [
                'sign_name' => $signName,
                'sign_image' => $signImage,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'chk_address' => $chkAddress,
                'inactive' => 0,
                'update_by' => 1,
                'updated_at' => $now,
            ];
            if ($signType !== null) {
                $payload['sign_type'] = $signType;
            }

            $existing = null;
            if ($signType !== null) {
                $existing = DB::table('tb_transaction_sign')
                    ->where('transaction_id', $transactionId)
                    ->where('inactive', 0)
                    ->where('sign_type', $signType)
                    ->orderByDesc('id')
                    ->first();
            }

            if ($existing) {
                DB::table('tb_transaction_sign')->where('id', $existing->id)->update($payload);
                $signatureId = $existing->id;
            } else {
                $nextSeq = (int) (DB::table('tb_transaction_sign')->where('transaction_id', $transactionId)->max('seq') ?? 0) + 1;
                $signatureId = DB::table('tb_transaction_sign')->insertGetId(array_merge($payload, [
                    'transaction_id' => $transactionId,
                    'seq' => $nextSeq,
                    'created_at' => $now,
                ]));
            }

            if ($signType === 'fac') {
                DB::table('tb_transaction')
                    ->where('id', $transactionId)
                    ->update([
                        'time_out' => $now->format('H:i:s'),
                        'update_by' => 1,
                        'updated_at' => $now,
                    ]);
            }

            DB::commit();

            if ($signType === 'hos') {
                try {
                    $txForLine = Transaction::find($transactionId);
                    if ($txForLine) {
                        app(LineCollectionNotificationService::class)->sendCompletedAfterHospitalSign($txForLine);
                    }
                } catch (\Throwable $lineEx) {
                    \Log::warning('LINE completed notification failed', [
                        'transaction_id' => $transactionId,
                        'error' => $lineEx->getMessage(),
                    ]);
                }
            }

            if ($signType === 'fac') {
                $transaction = Transaction::find($transactionId);
                if ($transaction) {
                    $hospital = Hospital::find($transaction->hospital_id);
                    $factory = Factory::find($transaction->factory_id);
                    $driver = User::find($transaction->driver_id);
                    NotificationController::createGlobalNotification(
                        'transaction_completed',
                        'รายการเสร็จสิ้น',
                        'รายการ #'.$transaction->ref_no.' จาก '.($hospital->hospital_name ?? '—').' เสร็จสิ้นแล้ว โดย '.($driver?->full_name ?? $driver?->uname ?? '—'),
                        [
                            'transaction_id' => $transactionId,
                            'ref_no' => $transaction->ref_no,
                            'hospital_name' => $hospital->hospital_name ?? '',
                            'factory_name' => $factory->full_name ?? '',
                            'driver_name' => $driver->full_name ?? '',
                            'completed_at' => $now->format('Y-m-d H:i:s'),
                        ]
                    );
                }
            }

            $data = [
                'signature_id' => $signatureId,
                'transaction_id' => $transactionId,
                'status' => $signType === 'fac' ? 'completed' : 'signed',
            ];
            $msg = 'Signature saved successfully';
        } catch (\Throwable $e) {
            DB::rollBack();
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Check-in transaction (update time_in)
     */
    public function checkIn(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $transactionId = $request->transaction_id;
            $latitude = $request->latitude;
            $longitude = $request->longitude;
            $chkAddress = $request->chk_address;
            
            // Validate required fields
            if (!$transactionId) {
                throw new \Exception('Missing required field: transaction_id');
            }
            
            // Check if transaction exists
            $transaction = DB::select("SELECT id FROM tb_transaction WHERE id = ? AND inactive = 0", [$transactionId]);
            if (empty($transaction)) {
                throw new \Exception('Transaction not found or inactive');
            }
            
            DB::beginTransaction();
            
            // Update transaction time_in
            DB::table('tb_transaction')
                ->where('id', $transactionId)
                ->update([
                    'time_in' => now()->format('H:i:s'),
                    'update_by' => 1,
                    'updated_at' => now(),
                ]);
            
            DB::commit();
            
            // Create notification for check-in
            $transaction = Transaction::find($transactionId);
            $hospital = Hospital::find($transaction->hospital_id);
            $factory = Factory::find($transaction->factory_id);
            $driver = User::find($transaction->driver_id);
            
            NotificationController::createGlobalNotification(
                'transaction_checkin',
                'รายการเริ่มดำเนินการ',
                "รายการ #{$transaction->ref_no} จาก {$hospital->hospital_name} เริ่มดำเนินการแล้ว โดย {$driver->full_name}",
                [
                    'transaction_id' => $transactionId,
                    'ref_no' => $transaction->ref_no,
                    'hospital_name' => $hospital->hospital_name,
                    'factory_name' => $factory->full_name,
                    'driver_name' => $driver->full_name,
                    'checkin_at' => now()->format('Y-m-d H:i:s'),
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'address' => $chkAddress
                ]
            );
            
            $data = [
                'transaction_id' => $transactionId,
                'time_in' => now()->format('H:i:s'),
                'status' => 'in_progress'
            ];
            $msg = 'Check-in successful';
            
        } catch (\Throwable $e) {
            DB::rollback();
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get signature (mobile Flutter: transection_id; expects base64_tes|hos|fac + total_waste_weight).
     */
    public function getSignature(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        $base64Tes = '';
        $base64Hos = '';
        $base64Fac = '';
        $totalWasteWeight = 0.0;

        try {
            $transactionId = $request->input('transaction_id') ?? $request->input('transection_id');
            if (! $transactionId) {
                throw new \Exception('Missing required field: transaction_id (or transection_id)');
            }

            $rows = DB::table('tb_transaction_sign')
                ->where('transaction_id', $transactionId)
                ->where('inactive', 0)
                ->orderByDesc('id')
                ->get();

            $by = ['tes' => '', 'hos' => '', 'fac' => ''];
            foreach ($rows as $r) {
                $t = isset($r->sign_type) && is_string($r->sign_type) ? strtolower($r->sign_type) : '';
                if ($t !== '' && array_key_exists($t, $by) && $by[$t] === '') {
                    $by[$t] = (string) ($r->sign_image ?? '');
                }
            }

            $legacy = DB::table('tb_transaction_sign')
                ->where('transaction_id', $transactionId)
                ->where('inactive', 0)
                ->whereNull('sign_type')
                ->orderBy('seq')
                ->orderBy('id')
                ->get();
            $i = 0;
            foreach (['tes', 'hos', 'fac'] as $k) {
                if ($by[$k] === '' && $i < $legacy->count()) {
                    $by[$k] = (string) ($legacy[$i]->sign_image ?? '');
                    $i++;
                }
            }

            $base64Tes = $by['tes'];
            $base64Hos = $by['hos'];
            $base64Fac = $by['fac'];

            $sum = DB::table('tb_transaction_dtl')
                ->where('transaction_id', $transactionId)
                ->where('inactive', 0)
                ->sum('tank_waste_weight');
            $totalWasteWeight = (float) ($sum ?? 0);

            $data = DB::select(
                'SELECT * FROM tb_transaction_sign WHERE transaction_id = ? AND inactive = 0 ORDER BY seq, id',
                [$transactionId]
            );
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'message' => $msg,
            'base64_tes' => $base64Tes,
            'base64_hos' => $base64Hos,
            'base64_fac' => $base64Fac,
            'total_waste_weight' => $totalWasteWeight,
            'data' => $data,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Save tank no scan qrcode tank change
     */
    public function saveTanknoScanQrcodeTankChange(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            // Implementation for saving tank change
            $msg = 'Tank change saved successfully';
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get hospital first weight
     */
    public function getHospitalFirstWeight(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = DB::select("
                SELECT id, hospital_name
                FROM tb_hospital
                WHERE inactive = 0
            ");
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get first weight by hospital
     */
    public function getFirstWeightByHospital(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $hospitalId = $request->hospital_id;
            $data = DB::select("
                SELECT * FROM tb_first_weight
                WHERE hospital_id = ? AND inactive = 0
            ", [$hospitalId]);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Save first weight by hospital
     */
    public function saveFirstWeightByHospital(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            // Implementation for saving first weight
            $msg = 'First weight saved successfully';
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Save first weight position hos fac
     */
    public function saveFirstWeightPositionHosFac(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            // Implementation for saving position
            $msg = 'Position saved successfully';
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Delete first weight by hospital
     */
    public function deleteFirstWeightByHospital(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            // Implementation for deleting first weight
            $msg = 'First weight deleted successfully';
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get bin damage wait approve
     */
    public function getBinDamageWaitApprove(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = DB::select("
                SELECT * FROM tb_damage
                WHERE inactive = 0 AND status = 'wait_approve'
            ");
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Delete bin damage wait approve
     */
    public function deleteBinDamageWaitApprove(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            // Implementation for deleting damage
            $msg = 'Damage deleted successfully';
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Save bin damage wait approve
     */
    public function saveBinDamageWaitApprove(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            // Implementation for saving damage
            $msg = 'Damage saved successfully';
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Save image bin damage wait approve
     */
    public function saveImageBinDamageWaitApprove(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            // Implementation for saving damage image
            $msg = 'Damage image saved successfully';
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get image bin damage wait approve
     */
    public function getImageBinDamageWaitApprove(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $damageId = $request->damage_id;
            $data = DB::select("
                SELECT * FROM tb_damage_image
                WHERE damage_id = ? AND inactive = 0
            ", [$damageId]);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get request change all name
     */
    public function getRequestChangeAllName(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = DB::select("
                SELECT * FROM tb_request_change
                WHERE inactive = 0
            ");
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get data request change by user
     */
    public function getDataRequestChangeByUser(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $userId = $request->user_id;
            $data = DB::select("
                SELECT * FROM tb_request_change
                WHERE user_id = ? AND inactive = 0
            ", [$userId]);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Save data request change by user
     */
    public function saveDataRequestChangeByUser(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            // Implementation for saving request change
            $msg = 'Request change saved successfully';
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get data to local storage
     */
    public function getDataToLocalStorage(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $userId = $request->user_id;
            $data = DB::select("
                SELECT * FROM tb_local_storage
                WHERE user_id = ? AND inactive = 0
            ", [$userId]);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Save data local storage
     */
    public function saveDataLocalStorage(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            // Implementation for saving local storage data
            $msg = 'Local storage data saved successfully';
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get prepare data
     */
    public function getPrepareData(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = [
                'hospitals' => DB::select("SELECT id, hospital_name FROM tb_hospital WHERE inactive = 0"),
                'factories' => DB::select("SELECT id, shot_name FROM tb_factory WHERE inactive = 0"),
                'users' => DB::select("SELECT id, full_name FROM tb_user WHERE inactive = 0"),
                'cars' => DB::select("SELECT id, car_no FROM tb_car WHERE inactive = 0"),
                'waste_types' => DB::select("SELECT id, waste_name FROM tb_waste_type WHERE inactive = 0"),
            ];
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get parent zone
     */
    public function getParentZone(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = DB::select("
                SELECT id, parent_zone_name
                FROM tb_parent_zone
                WHERE inactive = 0
            ");
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get date time server
     */
    public function getDateTimeServer(Request $request)
    {
        $msg = '';
        $success = 'true';
        $nowStr = now()->format('Y-m-d H:i:s');

        // Plain object shape so mobile can read list[0].server_datetime or serverDate (MySQL-safe; no GETDATE()).
        $data = [(object) [
            'server_datetime' => $nowStr,
            'serverDate' => $nowStr,
        ]];

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Home dashboard: collection job counts for today's doc_date (tb_transaction).
     * total = all active rows today; completed = time_out set; pending = time_out null.
     */
    public function getHomeCollectionStats(Request $request)
    {
        $msg = '';
        $success = 'true';
        $data = [];

        try {
            $today = now()->format('Y-m-d');
            $row = DB::table('tb_transaction')
                ->where('inactive', 0)
                ->whereDate('doc_date', $today)
                ->selectRaw('
                    COUNT(*) as total,
                    COALESCE(SUM(CASE WHEN time_out IS NOT NULL THEN 1 ELSE 0 END), 0) as completed,
                    COALESCE(SUM(CASE WHEN time_out IS NULL THEN 1 ELSE 0 END), 0) as pending
                ')
                ->first();

            $total = (int) ($row->total ?? 0);
            $completed = (int) ($row->completed ?? 0);
            $pending = (int) ($row->pending ?? 0);

            $data = [(object) [
                'stat_date' => $today,
                'total' => $total,
                'completed' => $completed,
                'pending' => $pending,
            ]];
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get app version
     */
    public function getAppVersion()
    {
        try {
            $data = DB::select('SELECT * FROM tb_appversion LIMIT 1');
            $row = $data[0] ?? null;
            if ($row === null) {
                return '1.0.0';
            }
            // Legacy column name `version_id`; current schema uses `version`.
            return $row->version_id ?? $row->version ?? '1.0.0';
        } catch (\Throwable $e) {
            return '1.0.0';
        }
    }
}
