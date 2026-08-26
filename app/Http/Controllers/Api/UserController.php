<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Factory;
use App\Models\User;
use App\Services\Mobile\MobileAppVersionService;
use App\Services\Mobile\MobileAssetWorkRouteGuard;
use App\Services\Mobile\MobileAuthUserResolver;
use App\Services\Mobile\MobileCheckinCarGuard;
use App\Services\Mobile\MobileCheckinEmployeeGuard;
use App\Services\Mobile\MobileEndDayCheckoutService;
use App\Services\Mobile\MobileEquipmentQrResolver;
use App\Services\Mobile\MobileEquipmentScanGuard;
use App\Services\Mobile\MobileMutationGuard;
use App\Services\Mobile\MobilePrepareScanRemoveService;
use App\Services\Mobile\MobileRemoteConfigService;
use App\Services\Mobile\MobileStartWorkFactoryService;
use App\Services\Mobile\MobileTeamCheckoutService;
use App\Support\CheckinTimeColumns;
use App\Support\GeoDistance;
use App\Support\SchemaCache;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Get all users
     */
    public function index(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';

        try {
            $data = DB::select("
                select		
                a.id
               ,a.inactive
               ,a.uname
               ,a.full_name
               ,a.phone
               ,a.email
               ,a.note
               ,a.user_img
               ,a.user_level
               ,a.user_code
               ,a.qrcode
               ,a.buy_id
               ,a.update_by
               ,a.gen_lot
               ,a.seq
               ,a.old_uid
               ,IFNULL(b.dep_name,'') as dep_name
               ,updated_at
                from		tb_user a
                left join	tb_department b on a.user_level = b.dep_id and b.inactive = 0
                where		a.inactive = 0            
            ");
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
        ], 200);
    }

    /**
     * Get departments
     */
    public function getDepartment(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';

        try {
            $data = Department::select('dep_id', 'dep_name')
                ->where('inactive', '=', 0)
                ->orderBy('dep_id', 'asc')
                ->get();
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
        ], 200);
    }

    /**
     * Save user data
     */
    public function saveDataUser(Request $request)
    {
        $id = $request->id;
        $inactive = $request->inactive;
        $uname = $request->uname;
        $full_name = $request->full_name;
        $phone = $request->phone;
        $email = $request->email;
        $note = $request->note;
        $user_img = $request->user_img;
        $user_level = $request->user_level;
        $user_code = $request->user_code;
        $qrcode = $request->qrcode;
        $buy_id = $request->buy_id;
        $gen_lot = $request->gen_lot;
        $seq = $request->seq;
        $old_uid = $request->old_uid;
        $password = $request->password;

        $user = $request->user();
        $created_by = $user->id;

        $success = '';
        $msg = '';

        DB::beginTransaction();
        try {
            if ($id == '') {
                $id = DB::table('tb_user')->insertGetId([
                    'inactive' => $inactive,
                    'uname' => $uname,
                    'full_name' => $full_name,
                    'phone' => $phone,
                    'email' => $email,
                    'note' => $note,
                    'user_img' => $user_img,
                    'user_level' => $user_level,
                    'user_code' => $user_code,
                    'qrcode' => $qrcode,
                    'buy_id' => $buy_id,
                    'gen_lot' => $gen_lot,
                    'seq' => $seq,
                    'old_uid' => $old_uid,
                    'password' => Hash::make($password),
                    'update_by' => $created_by,
                ]);
            } else {
                $userModel = User::find($id);
                if ($userModel === null) {
                    throw new \RuntimeException('User not found');
                }

                $userData = [
                    'inactive' => $inactive,
                    'uname' => $uname,
                    'full_name' => $full_name,
                    'phone' => $phone,
                    'email' => $email,
                    'note' => $note,
                    'user_img' => $user_img,
                    'user_level' => $user_level,
                    'user_code' => $user_code,
                    'qrcode' => $qrcode,
                    'buy_id' => $buy_id,
                    'gen_lot' => $gen_lot,
                    'seq' => $seq,
                    'old_uid' => $old_uid,
                    'update_by' => $created_by,
                ];
                if ($password != '') {
                    $userData['password'] = Hash::make($password);
                }
                $userModel->update($userData);
            }
            DB::commit();
            $msg = 'update completed.';
            $success = 'true';
        } catch (\Throwable $e) {
            DB::rollback();
            $msg = 'error!!! '.$e;
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'msg' => $msg,
            'id' => $id,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Mobile: QR check-in (พนักงานจาก tb_user.qrcode / uname หรือรถจาก tb_car.qrcode).
     * คืนรายการ check-in วันนี้ให้หน้า prepare (keys: checkin[], tankcar[]).
     */
    public function checkInQrCode(Request $request)
    {
        try {
            $validated = $request->validate([
                'qrcode' => 'required|string|max:100',
                'factory_id' => 'nullable|integer|min:1',
                'latitude' => 'nullable|string|max:32',
                'longitude' => 'nullable|string|max:32',
                'chk_address' => 'nullable|string|max:2000',
                'shift_direction' => 'nullable|in:in,out',
                'checkin_mode' => 'nullable|in:emp,car,equip',
            ]);

            $shiftDirection = (string) ($validated['shift_direction'] ?? 'in');

            $qrcode = trim((string) $validated['qrcode']);
            $factoryId = isset($validated['factory_id']) ? (int) $validated['factory_id'] : 0;
            $lat = $validated['latitude'] ?? null;
            $lng = $validated['longitude'] ?? null;
            $chkAddress = (string) ($validated['chk_address'] ?? '');

            $auth = $request->user();
            $updateBy = $auth ? (int) $auth->id : 1;
            $gateUser = MobileAuthUserResolver::toUser($auth);

            $fieldAlert = null;

            if ($gateUser !== null && SchemaCache::hasColumn('tb_checkin', 'factory_id') && $shiftDirection === 'in') {
                if ($factoryId < 1) {
                    return response()->json([
                        'fnsuccess' => 'false',
                        'message' => 'โปรดเลือกโรงกำจัดก่อนเช็คอิน',
                        'checkin' => [],
                        'tankcar' => [],
                        'appver' => $this->getAppVersion(),
                    ], 200);
                }

                $factory = Factory::query()->where('inactive', 0)->find($factoryId);
                if ($factory === null) {
                    return response()->json([
                        'fnsuccess' => 'false',
                        'message' => 'ไม่พบโรงกำจัดที่เลือก',
                        'checkin' => [],
                        'tankcar' => [],
                        'appver' => $this->getAppVersion(),
                    ], 200);
                }

                $startWork = app(MobileStartWorkFactoryService::class);
                if (! $startWork->factoryAllowedForUser($gateUser, $factoryId)) {
                    return response()->json([
                        'fnsuccess' => 'false',
                        'message' => 'โรงกำจัดนี้ไม่อยู่ในสายงานหรือรายการงานของคุณวันนี้',
                        'checkin' => [],
                        'tankcar' => [],
                        'appver' => $this->getAppVersion(),
                    ], 200);
                }

                $parsedLat = GeoDistance::parseCoordinate($lat);
                $parsedLng = GeoDistance::parseCoordinate($lng);
                $guard = app(MobileMutationGuard::class);
                $mobileConfig = app(MobileRemoteConfigService::class);
                $proximityAlert = $guard->factoryStartCheckInProximityAlert($factory, $parsedLat, $parsedLng);
                $allowOutsideFactory = $mobileConfig->allowOutsideFactoryCheckinForUser($gateUser);

                if ($violation = $guard->validateFactoryStartCheckIn($gateUser, $factory, $parsedLat, $parsedLng)) {
                    // Soft-allow: นโยบายอนุญาตนอกโรงกำจัด — บันทึกได้พร้อมเตือน
                    if ($allowOutsideFactory && $proximityAlert !== null) {
                        $fieldAlert = $proximityAlert;
                        $guard->auditOutsideFactoryCheckIn($gateUser, $proximityAlert);
                    } else {
                        return response()->json(array_merge($violation, [
                            'checkin' => [],
                            'tankcar' => [],
                            'appver' => $this->getAppVersion(),
                        ]), 200);
                    }
                } elseif ($proximityAlert !== null && $allowOutsideFactory) {
                    $fieldAlert = $proximityAlert;
                    $guard->auditOutsideFactoryCheckIn($gateUser, $proximityAlert);
                }
            }

            $target = $this->resolveQrCheckinTarget($qrcode);
            $expectedMode = trim((string) ($validated['checkin_mode'] ?? ''));

            if ($target === null
                && $expectedMode === 'equip'
                && $gateUser !== null
                && app(MobileRemoteConfigService::class)->effectiveDemoForUser($gateUser)
            ) {
                $equipResolver = app(MobileEquipmentQrResolver::class);
                $demoEquip = $equipResolver->pickActiveAvailableForDemo(
                    $updateBy,
                    $equipResolver->equipmentTableFromQrPrefix($qrcode),
                );
                if ($demoEquip !== null) {
                    $table = (string) ($demoEquip['table'] ?? '');
                    $kind = MobileAssetWorkRouteGuard::kindFromEquipmentTable($table);
                    $target = [
                        'type' => 'other',
                        'user_id' => $demoEquip['id'],
                        'label' => $demoEquip['label'].' (demo)',
                        'equipment_table' => $table,
                        'demo_fallback' => true,
                    ];
                    if ($kind !== null) {
                        $target['asset_kind'] = $kind;
                    }
                }
            }

            if ($target === null) {
                $lookup = app(MobileEquipmentQrResolver::class)->lookup($qrcode);
                $message = ($lookup['found'] ?? false) && filled($lookup['block_message'] ?? null)
                    ? (string) $lookup['block_message']
                    : 'ไม่พบรหัส QR ในระบบ';

                if ($expectedMode === 'equip'
                    && $gateUser !== null
                    && app(MobileRemoteConfigService::class)->effectiveDemoForUser($gateUser)
                ) {
                    $message = 'โหมด Demo: ไม่พบอุปกรณ์ในระบบให้จำลอง — เพิ่ม UPS / เครื่องพิมพ์ / เครื่องชั่งก่อน';
                }

                return response()->json([
                    'fnsuccess' => 'false',
                    'message' => $message,
                    'checkin' => [],
                    'tankcar' => [],
                    'appver' => $this->getAppVersion(),
                ], 200);
            }

            if ($expectedMode !== '') {
                $modeErrors = [
                    'emp' => [
                        'car' => 'QR นี้เป็นรถเก็บขน — กดปุ่ม «สแกนรถ»',
                        'other' => 'QR นี้เป็นอุปกรณ์ — กดปุ่ม «สแกนอุปกรณ์»',
                    ],
                    'car' => [
                        'emp' => 'QR นี้เป็นบัตรพนักงาน — กดปุ่ม «สแกนพนักงาน»',
                        'other' => 'QR นี้เป็นอุปกรณ์ — กดปุ่ม «สแกนอุปกรณ์»',
                    ],
                    'equip' => [
                        'emp' => 'QR นี้เป็นบัตรพนักงาน — กดปุ่ม «สแกนพนักงาน»',
                        'car' => 'QR นี้เป็นรถเก็บขน — กดปุ่ม «สแกนรถ»',
                    ],
                ];
                $expectedType = $expectedMode === 'equip' ? 'other' : $expectedMode;
                if ($target['type'] !== $expectedType && empty($target['demo_fallback'])) {
                    $msg = $modeErrors[$expectedMode][$target['type']]
                        ?? 'QR ไม่ตรงประเภทที่เลือก — ใช้ปุ่มสแกนที่ถูกต้อง';

                    return response()->json([
                        'fnsuccess' => 'false',
                        'message' => $msg,
                        'checkin' => [],
                        'tankcar' => [],
                        'appver' => $this->getAppVersion(),
                    ], 200);
                }
            }

            if ($shiftDirection === 'in' && $target['type'] === 'emp' && $auth !== null) {
                // ตรวจทีมจากชนิด QR ที่ resolve ได้จริง ไม่พึ่ง checkin_mode:
                // ปุ่มสแกนรวดจงใจไม่ส่ง mode แต่ต้องใช้กฎทีมเดียวกับปุ่มสแกนพนักงาน
                $empViolation = app(MobileCheckinEmployeeGuard::class)->validateScan(
                    MobileAuthUserResolver::toUser($auth),
                    (int) $auth->id,
                    (int) $target['user_id'],
                    $target,
                );
                if ($empViolation !== null) {
                    return response()->json([
                        'fnsuccess' => 'false',
                        'message' => $empViolation,
                        'checkin' => [],
                        'tankcar' => [],
                        'appver' => $this->getAppVersion(),
                    ], 200);
                }
            }

            if ($shiftDirection === 'in' && $target['type'] === 'car' && $updateBy > 0) {
                $checkinMode = trim((string) ($validated['checkin_mode'] ?? ''));
                if ($checkinMode === 'car') {
                    $carPlanViolation = app(MobileCheckinCarGuard::class)->validateScan(
                        MobileAuthUserResolver::toUser($auth),
                        $updateBy,
                        (int) $target['user_id'],
                        $checkinMode,
                    );
                    if ($carPlanViolation !== null) {
                        return response()->json([
                            'fnsuccess' => 'false',
                            'message' => $carPlanViolation,
                            'checkin' => [],
                            'tankcar' => [],
                            'appver' => $this->getAppVersion(),
                        ], 200);
                    }

                    $carRouteViolation = app(MobileAssetWorkRouteGuard::class)->validateUserCanUse(
                        MobileAuthUserResolver::toUser($auth),
                        MobileAssetWorkRouteGuard::KIND_CAR,
                        (int) $target['user_id'],
                        $this->carLabelForRouteGuard((int) $target['user_id']),
                    );
                    if ($carRouteViolation !== null) {
                        return response()->json([
                            'fnsuccess' => 'false',
                            'message' => $carRouteViolation,
                            'checkin' => [],
                            'tankcar' => [],
                            'appver' => $this->getAppVersion(),
                        ], 200);
                    }
                }

                // เที่ยวใหม่วันเดียวกัน: รถของเที่ยวก่อนยังมีแถว shift-in ค้างอยู่
                // ปิดเฉพาะรถที่เช็คอินก่อนเวลาเช็คเอาท์ รพ. ล่าสุด แล้วค่อยตรวจรถคันเดียว
                app(MobileEndDayCheckoutService::class)->releasePreviousTripCars(
                    $updateBy,
                    GeoDistance::parseCoordinate($lat),
                    GeoDistance::parseCoordinate($lng),
                    $chkAddress,
                );

                $carBlock = $this->validateSingleActiveCarCheckin(
                    $updateBy,
                    (int) $target['user_id'],
                );
                if ($carBlock !== null) {
                    $payload = [
                        'fnsuccess' => 'false',
                        'message' => $carBlock,
                        'checkin' => [],
                        'tankcar' => [],
                        'appver' => $this->getAppVersion(),
                    ];

                    $activeCar = $this->activeCarCheckinForDriver($updateBy);
                    if ($activeCar !== null
                        && (int) ($target['user_id'] ?? 0) === (int) ($activeCar['car_id'] ?? 0)) {
                        foreach ($this->pendingShiftCheckinRowsForDriver($updateBy) as $row) {
                            if (($row['data_type'] ?? '') === 'car'
                                && (int) ($row['user_id'] ?? 0) === (int) $target['user_id']) {
                                $payload['checkin'] = [$row];
                                $payload['already_checked_in'] = true;
                                break;
                            }
                        }
                    }

                    return response()->json($payload, 200);
                }
            }

            if ($shiftDirection === 'in' && $target['type'] === 'other' && $updateBy > 0) {
                if (empty($target['demo_fallback'])) {
                    $assetKind = (string) ($target['asset_kind'] ?? '');
                    if ($assetKind === '' && ! empty($target['equipment_table'])) {
                        $assetKind = (string) (MobileAssetWorkRouteGuard::kindFromEquipmentTable(
                            (string) $target['equipment_table']
                        ) ?? '');
                    }
                    if ($assetKind !== '') {
                        $routeViolation = app(MobileAssetWorkRouteGuard::class)->validateUserCanUse(
                            MobileAuthUserResolver::toUser($auth),
                            $assetKind,
                            (int) $target['user_id'],
                            (string) ($target['label'] ?? ''),
                        );
                        if ($routeViolation !== null) {
                            return response()->json([
                                'fnsuccess' => 'false',
                                'message' => $routeViolation,
                                'checkin' => [],
                                'tankcar' => [],
                                'appver' => $this->getAppVersion(),
                            ], 200);
                        }
                    }
                }

                $guard = app(MobileEquipmentScanGuard::class);
                $equipmentId = (int) $target['user_id'];
                $equipmentTable = (string) ($target['equipment_table'] ?? $target['asset_kind'] ?? '');
                $equipBlock = $guard->assertAvailableForCheckIn(
                    $equipmentId,
                    (string) ($target['label'] ?? ''),
                    $updateBy,
                    $equipmentTable !== '' ? $equipmentTable : null,
                );
                if ($equipBlock !== null) {
                    $holder = $guard->activeHolderForEquipment(
                        $equipmentId,
                        null,
                        $equipmentTable !== '' ? $equipmentTable : null,
                    );
                    $holderIsSameDriver = $holder !== null
                        && (int) ($holder['driver_id'] ?? 0) === $updateBy;

                    if (! $holderIsSameDriver) {
                        return response()->json([
                            'fnsuccess' => 'false',
                            'message' => $equipBlock,
                            'equipment_conflict' => [
                                'holder_name' => (string) ($holder['driver_name'] ?? ''),
                            ],
                            'checkin' => [],
                            'tankcar' => [],
                            'appver' => $this->getAppVersion(),
                        ], 200);
                    }

                    // ทีมเดิม (คนที่ถืออยู่) สแกนซ้ำโดยไม่เช็คเอาท์ — ถือว่าสำเร็จแบบ idempotent
                    $existingRow = $this->findPendingEquipmentCheckinRow(
                        $updateBy,
                        $equipmentId,
                        $equipmentTable !== '' ? $equipmentTable : null,
                    );
                    if ($existingRow !== null) {
                        return response()->json([
                            'fnsuccess' => 'true',
                            'message' => 'อุปกรณ์นี้อยู่ในรายการของคุณแล้ว',
                            'already_checked_in' => true,
                            'checkin' => [$existingRow],
                            'tankcar' => [],
                            'appver' => $this->getAppVersion(),
                        ], 200);
                    }

                    // เที่ยวถัดไป: ถืออุปกรณ์ค้างจากเที่ยวก่อนแต่หาแถวค้างที่ตรงชนิดไม่ได้
                    // บันทึกเข้างานใหม่ต่อ ไม่ปิดกั้นการสแกนเริ่มงาน
                }
            }

            $timeCol = CheckinTimeColumns::primary();
            $now = now();

            $insert = CheckinTimeColumns::applyTimestamp([
                'inactive' => 0,
                'user_id' => $target['user_id'],
                'transaction_id' => null,
                'checkin_type' => $target['type'],
                'latitude' => is_numeric($lat) ? $lat : null,
                'longitude' => is_numeric($lng) ? $lng : null,
                'location' => mb_substr($chkAddress, 0, 255),
                'note' => null,
                'update_by' => $updateBy,
                'created_at' => $now,
                'updated_at' => $now,
            ], $now);
            if (SchemaCache::hasColumn('tb_checkin', 'chk_address')) {
                $insert['chk_address'] = $chkAddress;
            }
            if (SchemaCache::hasColumn('tb_checkin', 'data_type')) {
                $insert['data_type'] = $target['type'];
            }
            if ($factoryId > 0 && SchemaCache::hasColumn('tb_checkin', 'factory_id')) {
                $insert['factory_id'] = $factoryId;
            }
            if (SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
                $insert['shift_direction'] = $shiftDirection;
            }
            if ($target['type'] === 'other'
                && SchemaCache::hasColumn('tb_checkin', 'equipment_kind')) {
                $kind = (string) ($target['asset_kind'] ?? '');
                if ($kind === '' && ! empty($target['equipment_table'])) {
                    $kind = (string) (MobileAssetWorkRouteGuard::kindFromEquipmentTable(
                        (string) $target['equipment_table']
                    ) ?? '');
                }
                if ($kind !== '') {
                    $insert['equipment_kind'] = $kind;
                }
            }
            if ($target['type'] === 'other' && ! empty($target['label'])) {
                $insert['note'] = mb_substr((string) $target['label'], 0, 255);
            }

            $insertId = (int) DB::table('tb_checkin')->insertGetId($insert);

            if ($shiftDirection === 'in' && in_array($target['type'], ['car', 'other'], true)) {
                app(MobileEndDayCheckoutService::class)->recordCheckinScanLocation(
                    $target['type'],
                    (int) $target['user_id'],
                    GeoDistance::parseCoordinate($lat),
                    GeoDistance::parseCoordinate($lng),
                    $chkAddress,
                    (string) ($target['equipment_table'] ?? '') ?: null,
                    (string) ($target['label'] ?? '') ?: null,
                );
            }

            if ($shiftDirection === 'out' && in_array($target['type'], ['car', 'other'], true)) {
                app(MobileEndDayCheckoutService::class)->recordManualCheckoutLocation(
                    $target['type'],
                    (int) $target['user_id'],
                    GeoDistance::parseCoordinate($lat),
                    GeoDistance::parseCoordinate($lng),
                    $chkAddress,
                    (string) ($target['equipment_table'] ?? '') ?: null,
                    (string) ($target['label'] ?? '') ?: null,
                );
            }

            // การอ่านแถวกลับต้องไม่ทำให้การสแกนที่บันทึกแล้วกลายเป็น error
            // และห้ามตอบสำเร็จมือเปล่า — แอปจะเงียบทั้งจอจนหาสาเหตุไม่ได้
            $inserted = null;
            $readBackError = null;
            try {
                $inserted = $this->fetchCheckinRowById($insertId, $timeCol);
            } catch (\Throwable $readEx) {
                $readBackError = $readEx->getMessage();
            }
            if ($inserted === null) {
                \Log::warning('mobile checkin row not readable after insert', [
                    'checkin_id' => $insertId,
                    'checkin_type' => $target['type'],
                    'entity_id' => (int) $target['user_id'],
                    'update_by' => $updateBy,
                    'error' => $readBackError,
                ]);
                $inserted = $this->fallbackInsertedCheckinRow($insertId, $target, $now, $lat, $lng);
            }
            $checkin = [$inserted];

            $payload = [
                'fnsuccess' => 'true',
                'checkin' => $checkin,
                'tankcar' => [],
                'message' => '',
                'field_alert' => $fieldAlert,
                'appver' => $this->getAppVersion(),
            ];

            if ($shiftDirection === 'out' && $auth !== null) {
                $teamStatus = app(MobileTeamCheckoutService::class)
                    ->statusForDriver((int) $auth->id);
                $payload['team_checkout_complete'] = $teamStatus['complete'];
                $payload['pending_checkout_count'] = $teamStatus['pending_count'];
                $payload['team_checked_in_count'] = $teamStatus['checked_in_count'];
            }

            return response()->json($payload, 200);
        } catch (\Throwable $e) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => $e->getMessage(),
                'checkin' => [],
                'tankcar' => [],
                'appver' => $this->getAppVersion(),
            ], 200);
        }
    }

    /**
     * Mobile: รายการ check-in ที่ยังไม่เช็คเอาท์วันนี้ (ทุกโรงกำจัด) — สำหรับ sync หน้าเตรียมงาน
     */
    public function listPendingShiftCheckins(Request $request)
    {
        try {
            $updateBy = (int) ($request->user()?->id ?? 0);
            if ($updateBy < 1) {
                return response()->json([
                    'fnsuccess' => 'false',
                    'message' => 'ไม่พบผู้ใช้',
                    'checkin' => [],
                    'tankcar' => [],
                    'appver' => $this->getAppVersion(),
                ], 401);
            }

            $checkin = $this->pendingShiftCheckinRowsForDriver($updateBy);

            return response()->json([
                'fnsuccess' => 'true',
                'checkin' => $checkin,
                'tankcar' => [],
                'collection_locked' => app(MobilePrepareScanRemoveService::class)
                    ->driverHasStartedCollection($updateBy),
                'message' => '',
                'appver' => $this->getAppVersion(),
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => $e->getMessage(),
                'checkin' => [],
                'tankcar' => [],
                'appver' => $this->getAppVersion(),
            ], 200);
        }
    }

    /**
     * Mobile: โหลดรายการ check-in วันนี้ของคนขับที่โรงกำจัดที่เลือก (ไม่บันทึกใหม่).
     */
    public function listTodayCheckins(Request $request)
    {
        try {
            $validated = $request->validate([
                'factory_id' => 'required|integer|min:1',
                'shift_direction' => 'nullable|in:in,out',
            ]);

            $factoryId = (int) $validated['factory_id'];
            $shiftDirection = (string) ($validated['shift_direction'] ?? 'in');
            $updateBy = (int) ($request->user()?->id ?? 0);
            $timeCol = CheckinTimeColumns::primary();

            $checkin = $this->fetchTodayCheckinRowsForMobile(
                $timeCol,
                $shiftDirection,
                $factoryId,
                $updateBy > 0 ? $updateBy : null,
                latestPerEntity: true,
            );

            return response()->json([
                'fnsuccess' => 'true',
                'checkin' => $checkin,
                'tankcar' => [],
                'message' => '',
                'appver' => $this->getAppVersion(),
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => $e->getMessage(),
                'checkin' => [],
                'tankcar' => [],
                'appver' => $this->getAppVersion(),
            ], 200);
        }
    }

    /**
     * @return array{type: string, user_id: int, label?: string}|null
     */
    private function resolveQrCheckinTarget(string $qrcode): ?array
    {
        $user = DB::table('tb_user')
            ->where('inactive', 0)
            ->where(function ($q) use ($qrcode) {
                $q->where('qrcode', $qrcode)->orWhere('uname', $qrcode);
            })
            ->first();
        if ($user) {
            return [
                'type' => 'emp',
                'user_id' => (int) $user->id,
                'full_name' => trim((string) ($user->full_name ?? '')),
                'user_code' => trim((string) ($user->user_code ?? $user->uname ?? '')),
            ];
        }

        $car = DB::table('tb_car')
            ->where('inactive', 0)
            ->where('qrcode', $qrcode)
            ->first();
        if ($car) {
            return ['type' => 'car', 'user_id' => (int) $car->id];
        }

        return $this->resolveEquipmentQrTarget($qrcode);
    }

    /**
     * @return array{type: string, user_id: int, label: string, asset_kind?: string, equipment_table?: string}|null
     */
    private function resolveEquipmentQrTarget(string $qrcode): ?array
    {
        $lookup = app(MobileEquipmentQrResolver::class)->lookup($qrcode);
        if (! ($lookup['found'] ?? false)) {
            return null;
        }

        if (($lookup['block_message'] ?? null) !== null) {
            return null;
        }

        $table = (string) ($lookup['table'] ?? '');
        $kind = MobileAssetWorkRouteGuard::kindFromEquipmentTable($table);

        $target = [
            'type' => 'other',
            'user_id' => (int) $lookup['id'],
            'label' => (string) $lookup['label'],
            'equipment_table' => $table,
        ];
        if ($kind !== null) {
            $target['asset_kind'] = $kind;
        }

        return $target;
    }

    private function carLabelForRouteGuard(int $carId): string
    {
        if ($carId < 1 || ! SchemaCache::hasTable('tb_car')) {
            return '';
        }

        return trim((string) (DB::table('tb_car')->where('id', $carId)->value('car_no') ?? ''));
    }

    /**
     * Mobile: ลบรายการสแกนหน้าเช็คอินเตรียมงาน (ได้ก่อนเริ่มเก็บขนเท่านั้น)
     */
    public function removePrepareScan(Request $request)
    {
        try {
            $validated = $request->validate([
                'kind' => 'required|in:checkin,tank,tank_clear',
                'data_type' => 'nullable|in:emp,car,other,scale,printer,inverter',
                'user_id' => 'nullable|integer|min:1',
                'id' => 'nullable|integer|min:1',
                'qr' => 'nullable|string|max:100',
                'car_id' => 'nullable|integer|min:1',
            ]);

            $driverId = (int) ($request->user()?->id ?? 0);
            $result = app(MobilePrepareScanRemoveService::class)->remove(
                $driverId,
                (string) $validated['kind'],
                $validated,
            );

            return response()->json([
                'fnsuccess' => $result['ok'] ? 'true' : 'false',
                'message' => $result['message'],
                'collection_locked' => (bool) ($result['collection_locked'] ?? false),
                'cleared_tanks' => (int) ($result['cleared_tanks'] ?? 0),
                'appver' => $this->getAppVersion(),
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => $e->getMessage(),
                'collection_locked' => false,
                'appver' => $this->getAppVersion(),
            ], 200);
        }
    }

    /**
     * Mobile: สแกนบัตรออกงาน (mirror checkin with shift_direction=out).
     */
    public function checkOutQrCode(Request $request)
    {
        $request->merge(['shift_direction' => 'out']);

        return $this->checkInQrCode($request);
    }

    /**
     * Mobile: สถานะปิดวัน — อุปกรณ์/พนักงานที่ยังไม่เช็คเอาท์
     */
    public function endDayStatus(Request $request)
    {
        $driverId = (int) ($request->user()?->id ?? 0);
        if ($driverId < 1) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'ไม่พบผู้ใช้',
            ], 401);
        }

        $status = app(MobileEndDayCheckoutService::class)->statusForDriver($driverId);

        return response()->json(array_merge([
            'fnsuccess' => 'true',
            'appver' => $this->getAppVersion(),
        ], $status), 200);
    }

    /**
     * Mobile: จบวัน — เช็คเอาท์อัตโนมัติทุกรายการที่เช็คอินตอนเริ่มงาน พร้อมพิกัด
     */
    public function endDayCheckout(Request $request)
    {
        try {
            $validated = $request->validate([
                'latitude' => 'nullable|string|max:50',
                'longitude' => 'nullable|string|max:50',
                'chk_address' => 'nullable|string|max:500',
            ]);

            $driverId = (int) ($request->user()?->id ?? 0);
            if ($driverId < 1) {
                return response()->json([
                    'fnsuccess' => 'false',
                    'message' => 'ไม่พบผู้ใช้',
                ], 401);
            }

            $lat = GeoDistance::parseCoordinate($validated['latitude'] ?? null);
            $lng = GeoDistance::parseCoordinate($validated['longitude'] ?? null);
            $address = (string) ($validated['chk_address'] ?? '');

            $result = app(MobileEndDayCheckoutService::class)->executeEndDay(
                $driverId,
                $lat,
                $lng,
                $address,
            );

            return response()->json(array_merge([
                'fnsuccess' => 'true',
                'message' => $result['checked_out_count'] > 0
                    ? 'บันทึกเช็คเอาท์ '.$result['checked_out_count'].' รายการแล้ว'
                    : 'ไม่มีรายการค้าง — เช็คเอาท์ครบแล้ว',
                'appver' => $this->getAppVersion(),
            ], $result), 200);
        } catch (\RuntimeException $e) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => $e->getMessage(),
                'appver' => $this->getAppVersion(),
            ], 200);
        } catch (\Throwable $e) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => $e->getMessage(),
                'appver' => $this->getAppVersion(),
            ], 200);
        }
    }

    /**
     * คนขับสแกนรถได้คันเดียวต่อรอบงาน — ห้ามมีรถคันที่สองที่ยังไม่เช็คเอาท์
     */
    private function validateSingleActiveCarCheckin(int $driverUserId, int $newCarId): ?string
    {
        if ($newCarId < 1) {
            return null;
        }

        $activeCar = $this->activeCarCheckinForDriver($driverUserId);
        if ($activeCar === null) {
            return null;
        }

        $activeId = (int) ($activeCar['car_id'] ?? 0);
        $plate = trim((string) ($activeCar['name'] ?? ''));

        if ($newCarId === $activeId) {
            return $plate !== ''
                ? "รถทะเบียน {$plate} เช็คอินในงานนี้แล้ว"
                : 'รถคันนี้เช็คอินในงานนี้แล้ว';
        }

        return $plate !== ''
            ? "มีรถทะเบียน {$plate} ในงานแล้ว — ไม่สามารถสแกนรถคันที่สองได้"
            : 'มีรถในงานแล้ว — ไม่สามารถสแกนรถคันที่สองได้';
    }

    /**
     * @return array{car_id: int, name: string}|null
     */
    private function activeCarCheckinForDriver(int $driverUserId): ?array
    {
        if ($driverUserId < 1) {
            return null;
        }

        $pending = app(MobileEndDayCheckoutService::class)
            ->pendingShiftEntities($driverUserId)
            ->firstWhere('checkin_type', 'car');

        if ($pending === null) {
            return null;
        }

        return [
            'car_id' => (int) ($pending['user_id'] ?? 0),
            'name' => trim((string) ($pending['name'] ?? '')),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findPendingEquipmentCheckinRow(
        int $driverUserId,
        int $equipmentId,
        ?string $equipmentTableOrKind = null,
    ): ?array {
        if ($driverUserId < 1 || $equipmentId < 1) {
            return null;
        }

        $guard = app(MobileEquipmentScanGuard::class);

        try {
            foreach ($this->pendingShiftCheckinRowsForDriver($driverUserId) as $row) {
                $rowType = (string) ($row['data_type'] ?? '');
                if (! $guard->isEquipmentMobileDataType($rowType)
                    || (int) ($row['user_id'] ?? 0) !== $equipmentId) {
                    continue;
                }
                if ($equipmentTableOrKind !== null
                    && $equipmentTableOrKind !== ''
                    && ! $guard->rowMatchesKind(
                        null,
                        isset($row['full_name']) ? (string) $row['full_name'] : null,
                        $equipmentTableOrKind,
                    )
                    && $guard->normalizeKind($rowType) !== $guard->normalizeKind($equipmentTableOrKind)
                ) {
                    continue;
                }

                return $row;
            }
        } catch (\Throwable) {
            // Fall through to portable query builder lookup.
        }

        return $this->fallbackEquipmentCheckinRow($driverUserId, $equipmentId, $equipmentTableOrKind);
    }

    /**
     * Portable fallback when legacy MySQL-specific pending list query is unavailable.
     *
     * @return array<string, mixed>|null
     */
    private function fallbackEquipmentCheckinRow(
        int $driverUserId,
        int $equipmentId,
        ?string $equipmentTableOrKind = null,
    ): ?array {
        $timeCol = CheckinTimeColumns::primary();
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $timeCol)) {
            return null;
        }

        $query = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->where('checkin_type', 'other')
            ->where('user_id', $equipmentId)
            ->where('update_by', $driverUserId)
            ->whereDate($timeCol, now()->toDateString());

        if (SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            $query->where('shift_direction', 'in');
        }

        $guard = app(MobileEquipmentScanGuard::class);
        $raw = null;
        foreach ($query->orderByDesc('id')->get() as $candidate) {
            if ($guard->rowMatchesKind(
                isset($candidate->equipment_kind) ? (string) $candidate->equipment_kind : null,
                isset($candidate->note) ? (string) $candidate->note : null,
                $equipmentTableOrKind,
            )) {
                $raw = $candidate;
                break;
            }
        }
        if ($raw === null) {
            return null;
        }

        $timestamp = $raw->{$timeCol} ?? $raw->created_at ?? null;
        $label = trim((string) ($raw->note ?? ''));
        if ($label === '') {
            $label = 'อุปกรณ์ #'.$equipmentId;
        }

        $dataType = $guard->mobileDataTypeForEquipment(
            isset($raw->equipment_kind) ? (string) $raw->equipment_kind : null,
            $label,
        );

        return [
            'full_name' => $label,
            'position' => '',
            'checkin' => $timestamp !== null
                ? Carbon::parse($timestamp)->format('Y-m-d H:i:s')
                : '',
            'data_type' => $dataType,
            'user_id' => (string) $equipmentId,
            'latitude' => GeoDistance::parseCoordinate($raw->latitude ?? null) !== null
                ? (string) GeoDistance::parseCoordinate($raw->latitude ?? null)
                : '',
            'longitude' => GeoDistance::parseCoordinate($raw->longitude ?? null) !== null
                ? (string) GeoDistance::parseCoordinate($raw->longitude ?? null)
                : '',
            'distance_km_from_factory' => null,
            'outside_factory' => false,
            'maps_url' => '',
        ];
    }

    /**
     * @return array{full_name: string, checkin: string, data_type: string, user_id: string}|null
     */
    private function fetchCheckinRowById(int $id, string $timeCol): ?array
    {
        if ($id < 1 || ! preg_match('/^[a-zA-Z0-9_]+$/', $timeCol)) {
            return null;
        }

        $nameExpr = "IF(c.checkin_type = 'car', IFNULL(car.car_no, ''),
                IF(c.checkin_type = 'emp', IFNULL(u.full_name, ''),
                    IFNULL(NULLIF(c.note, ''), CONCAT('อุปกรณ์ #', c.user_id))))";
        $positionExpr = "IF(c.checkin_type = 'emp', IFNULL(dep.dep_name, ''), '')";
        $deptJoin = 'LEFT JOIN tb_department dep ON c.checkin_type = \'emp\' AND dep.dep_id = u.user_level AND dep.inactive = 0';

        $equipKindSelect = SchemaCache::hasColumn('tb_checkin', 'equipment_kind')
            ? 'c.equipment_kind as equipment_kind,'
            : 'NULL as equipment_kind,';

        $rows = DB::select("
            SELECT
                {$nameExpr} as full_name,
                {$positionExpr} as position,
                DATE_FORMAT(c.`{$timeCol}`, '%Y-%m-%d %H:%i:%s') as `checkin`,
                c.checkin_type as data_type,
                c.user_id as user_id,
                c.note as note,
                {$equipKindSelect}
                c.latitude as latitude,
                c.longitude as longitude,
                c.factory_id as factory_id,
                f.latitude as factory_latitude,
                f.longitude as factory_longitude
            FROM tb_checkin c
            LEFT JOIN tb_user u ON c.checkin_type = 'emp' AND c.user_id = u.id AND u.inactive = 0
            {$deptJoin}
            LEFT JOIN tb_car car ON c.checkin_type = 'car' AND c.user_id = car.id AND car.inactive = 0
            LEFT JOIN tb_factory f ON c.factory_id = f.id AND f.inactive = 0
            WHERE c.inactive = 0 AND c.id = ?
            LIMIT 1
        ", [$id]);

        if ($rows === []) {
            return null;
        }

        return $this->mapMobileCheckinRow($rows[0]);
    }

    /**
     * Minimal row built from what we just inserted — keeps the mobile list in sync
     * even when the read-back query cannot run (legacy schema / SQL dialect).
     *
     * @param  array<string, mixed>  $target
     * @return array<string, mixed>
     */
    private function fallbackInsertedCheckinRow(
        int $insertId,
        array $target,
        \DateTimeInterface $now,
        mixed $lat,
        mixed $lng,
    ): array {
        $type = (string) ($target['type'] ?? 'other');
        $entityId = (int) ($target['user_id'] ?? 0);
        $label = trim((string) ($target['label'] ?? ''));

        if ($label === '') {
            $label = match ($type) {
                'emp' => trim((string) ($target['full_name'] ?? '')),
                'car' => trim((string) (DB::table('tb_car')->where('id', $entityId)->value('car_no') ?? '')),
                default => '',
            };
        }
        if ($label === '') {
            $label = 'รายการ #'.$entityId;
        }

        $dataType = $type;
        if ($type === 'other') {
            $dataType = app(MobileEquipmentScanGuard::class)->mobileDataTypeForEquipment(
                (string) ($target['asset_kind'] ?? '') ?: null,
                $label,
            );
        }

        $parsedLat = GeoDistance::parseCoordinate($lat);
        $parsedLng = GeoDistance::parseCoordinate($lng);

        return [
            'id' => $insertId,
            'full_name' => $label,
            'position' => '',
            'checkin' => $now->format('Y-m-d H:i:s'),
            'data_type' => $dataType,
            'user_id' => (string) $entityId,
            'latitude' => $parsedLat !== null ? (string) $parsedLat : '',
            'longitude' => $parsedLng !== null ? (string) $parsedLng : '',
            'distance_km_from_factory' => null,
            'outside_factory' => false,
            'maps_url' => '',
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function pendingShiftCheckinRowsForDriver(int $driverUserId): array
    {
        if ($driverUserId < 1) {
            return [];
        }

        return $this->fetchTodayCheckinRowsForMobile(
            CheckinTimeColumns::primary(),
            'in',
            null,
            $driverUserId,
            latestPerEntity: true,
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchTodayCheckinRowsForMobile(
        string $timeCol,
        string $shiftDirection = 'in',
        ?int $factoryId = null,
        ?int $updateBy = null,
        bool $latestPerEntity = false,
    ): array {
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $timeCol)) {
            $timeCol = 'checkin_time';
        }

        $shiftFilter = '';
        if (SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            $dir = $shiftDirection === 'out' ? 'out' : 'in';
            $shiftFilter = " AND c.shift_direction = '{$dir}' ";
        }

        $factoryFilter = '';
        if ($factoryId !== null && $factoryId > 0 && SchemaCache::hasColumn('tb_checkin', 'factory_id')) {
            $factoryFilter = ' AND c.factory_id = '.(int) $factoryId.' ';
        }

        $updateByFilter = '';
        if ($updateBy !== null && $updateBy > 0 && SchemaCache::hasColumn('tb_checkin', 'update_by')) {
            $updateByFilter = ' AND c.update_by = '.(int) $updateBy.' ';
        }

        $nameExpr = "IF(c.checkin_type = 'car', IFNULL(car.car_no, ''),
                IF(c.checkin_type = 'emp', IFNULL(u.full_name, ''),
                    IFNULL(NULLIF(c.note, ''), CONCAT('อุปกรณ์ #', c.user_id))))";
        $positionExpr = "IF(c.checkin_type = 'emp', IFNULL(dep.dep_name, ''), '')";
        $deptJoin = 'LEFT JOIN tb_department dep ON c.checkin_type = \'emp\' AND dep.dep_id = u.user_level AND dep.inactive = 0';

        $equipKindSelect = SchemaCache::hasColumn('tb_checkin', 'equipment_kind')
            ? 'c.equipment_kind as equipment_kind,'
            : 'NULL as equipment_kind,';

        $rows = DB::select("
            SELECT
                {$nameExpr} as full_name,
                {$positionExpr} as position,
                DATE_FORMAT(c.`{$timeCol}`, '%Y-%m-%d %H:%i:%s') as `checkin`,
                c.checkin_type as data_type,
                c.user_id as user_id,
                c.note as note,
                {$equipKindSelect}
                c.latitude as latitude,
                c.longitude as longitude,
                c.factory_id as factory_id,
                f.latitude as factory_latitude,
                f.longitude as factory_longitude
            FROM tb_checkin c
            LEFT JOIN tb_user u ON c.checkin_type = 'emp' AND c.user_id = u.id AND u.inactive = 0
            {$deptJoin}
            LEFT JOIN tb_car car ON c.checkin_type = 'car' AND c.user_id = car.id AND car.inactive = 0
            LEFT JOIN tb_factory f ON c.factory_id = f.id AND f.inactive = 0
            WHERE c.inactive = 0
            AND DATE(c.`{$timeCol}`) = CURDATE()
            {$shiftFilter}
            {$factoryFilter}
            {$updateByFilter}
            ORDER BY c.id ASC
        ");

        $out = [];
        foreach ($rows as $r) {
            $row = $this->mapMobileCheckinRow($r);
            if ($latestPerEntity) {
                $out[$this->mobileCheckinEntityKey($row)] = $row;
            } else {
                $out[] = $row;
            }
        }

        $result = $latestPerEntity ? array_values($out) : $out;

        if ($shiftDirection === 'in') {
            $result = $this->excludeCheckedOutEntitiesToday($result);
        }

        return $result;
    }

    /**
     * Drop shift "in" rows that already have a matching "out" today (same type + entity).
     *
     * @param  list<array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private function excludeCheckedOutEntitiesToday(array $rows): array
    {
        if ($rows === [] || ! SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            return $rows;
        }

        $outKeys = $this->checkedOutEntityKeysToday();
        if ($outKeys === []) {
            return $rows;
        }

        return array_values(array_filter(
            $rows,
            function (array $row) use ($outKeys): bool {
                $type = (string) ($row['data_type'] ?? '');
                $uid = (string) ($row['user_id'] ?? '');
                if ($type === '' || $uid === '') {
                    return true;
                }

                return ! isset($outKeys[$this->mobileCheckinEntityKey($row)]);
            }
        ));
    }

    /**
     * @return array<string, true>
     */
    private function checkedOutEntityKeysToday(): array
    {
        if (! SchemaCache::hasColumn('tb_checkin', 'shift_direction')) {
            return [];
        }

        $timeCol = CheckinTimeColumns::primary();
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $timeCol)) {
            $timeCol = 'checkin_time';
        }

        $select = ['checkin_type', 'user_id', 'note'];
        if (SchemaCache::hasColumn('tb_checkin', 'equipment_kind')) {
            $select[] = 'equipment_kind';
        }

        $keys = [];
        $guard = app(MobileEquipmentScanGuard::class);
        foreach (DB::table('tb_checkin')
            ->where('inactive', 0)
            ->whereDate($timeCol, now()->toDateString())
            ->where('shift_direction', 'out')
            ->get($select) as $row) {
            $type = (string) ($row->checkin_type ?? '');
            $uid = (int) ($row->user_id ?? 0);
            if ($uid < 1 || $type === '') {
                continue;
            }

            $mobileType = $type === 'other'
                ? $guard->mobileDataTypeForEquipment(
                    isset($row->equipment_kind) ? (string) $row->equipment_kind : null,
                    isset($row->note) ? (string) $row->note : null,
                )
                : $type;

            $keys[$mobileType.'_'.$uid] = true;
        }

        return $keys;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function mobileCheckinEntityKey(array $row): string
    {
        return (string) ($row['data_type'] ?? '').'_'.(string) ($row['user_id'] ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    private function mapMobileCheckinRow(object $r): array
    {
        $lat = GeoDistance::parseCoordinate($r->latitude ?? null);
        $lng = GeoDistance::parseCoordinate($r->longitude ?? null);
        $facLat = GeoDistance::parseCoordinate($r->factory_latitude ?? null);
        $facLng = GeoDistance::parseCoordinate($r->factory_longitude ?? null);

        $distanceKm = null;
        $outside = false;
        if ($lat !== null && $lng !== null && $facLat !== null && $facLng !== null) {
            $distanceKm = GeoDistance::haversineKm($lat, $lng, $facLat, $facLng);
            $maxKm = app(MobileRemoteConfigService::class)->factoryCheckinRadiusKm();
            $outside = $distanceKm > $maxKm;
        }

        $dataType = (string) ($r->data_type ?? '');
        if ($dataType === 'other') {
            $dataType = app(MobileEquipmentScanGuard::class)->mobileDataTypeForEquipment(
                isset($r->equipment_kind) ? (string) $r->equipment_kind : null,
                isset($r->note) ? (string) $r->note : (isset($r->full_name) ? (string) $r->full_name : null),
            );
        }

        return [
            'full_name' => (string) ($r->full_name ?? ''),
            'position' => (string) ($r->position ?? ''),
            'checkin' => (string) ($r->checkin ?? ''),
            'data_type' => $dataType,
            'user_id' => (string) ($r->user_id ?? ''),
            'latitude' => $lat !== null ? (string) $lat : '',
            'longitude' => $lng !== null ? (string) $lng : '',
            'distance_km_from_factory' => $distanceKm !== null ? round($distanceKm, 2) : null,
            'outside_factory' => $outside,
            'maps_url' => ($lat !== null && $lng !== null)
                ? 'https://www.google.com/maps?q='.rawurlencode($lat.','.$lng)
                : '',
        ];
    }

    /**
     * Get app version
     */
    public function getAppVersion(): string
    {
        return app(MobileAppVersionService::class)->current();
    }
}
