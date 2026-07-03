<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Factory;
use App\Models\MyUser;
use App\Services\Mobile\MobileAuthUserResolver;
use App\Services\Mobile\MobileMutationGuard;
use App\Services\Mobile\MobileRemoteConfigService;
use App\Services\Mobile\MobileStartWorkFactoryService;
use App\Support\GeoDistance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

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
                $userModel = MyUser::find($id);
                $userModel->inactive = $inactive;
                $userModel->uname = $uname;
                $userModel->full_name = $full_name;
                $userModel->phone = $phone;
                $userModel->email = $email;
                $userModel->note = $note;
                $userModel->user_img = $user_img;
                $userModel->user_level = $user_level;
                $userModel->user_code = $user_code;
                $userModel->qrcode = $qrcode;
                $userModel->buy_id = $buy_id;
                $userModel->gen_lot = $gen_lot;
                $userModel->seq = $seq;
                $userModel->old_uid = $old_uid;
                if ($password != '') {
                    $userModel->password = Hash::make($password);
                }
                $userModel->update_by = $created_by;
                $userModel->save();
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

            if ($gateUser !== null && Schema::hasColumn('tb_checkin', 'factory_id')) {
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
                if ($violation = $guard->validateFactoryStartCheckIn($gateUser, $factory, $parsedLat, $parsedLng)) {
                    return response()->json(array_merge($violation, [
                        'checkin' => [],
                        'tankcar' => [],
                        'appver' => $this->getAppVersion(),
                    ]), 200);
                }

                if ($proximityAlert !== null && $mobileConfig->allowOutsideFactoryCheckinForUser($gateUser)) {
                    $fieldAlert = $proximityAlert;
                    $guard->auditOutsideFactoryCheckIn($gateUser, $proximityAlert);
                }
            }

            $target = $this->resolveQrCheckinTarget($qrcode);
            if ($target === null) {
                return response()->json([
                    'fnsuccess' => 'false',
                    'message' => 'ไม่พบรหัส QR ในระบบ',
                    'checkin' => [],
                    'tankcar' => [],
                    'appver' => $this->getAppVersion(),
                ], 200);
            }

            if ($shiftDirection === 'in' && $target['type'] === 'emp' && $auth !== null) {
                $authUserId = (int) $auth->id;
                if ((int) $target['user_id'] !== $authUserId) {
                    if (! $this->driverCheckedInToday($authUserId)) {
                        return response()->json([
                            'fnsuccess' => 'false',
                            'message' => 'กรุณาให้คนขับ (ผู้ล็อกอิน) สแกนบัตรเข้างานก่อน',
                            'checkin' => [],
                            'tankcar' => [],
                            'appver' => $this->getAppVersion(),
                        ], 200);
                    }
                }
            }

            $timeCol = Schema::hasColumn('tb_checkin', 'checkin_datetime') ? 'checkin_datetime' : 'checkin_time';
            $now = now();

            $insert = [
                'inactive' => 0,
                'user_id' => $target['user_id'],
                'transaction_id' => null,
                'checkin_type' => $target['type'],
                $timeCol => $now,
                'latitude' => is_numeric($lat) ? $lat : null,
                'longitude' => is_numeric($lng) ? $lng : null,
                'location' => mb_substr($chkAddress, 0, 255),
                'note' => null,
                'update_by' => $updateBy,
                'created_at' => $now,
                'updated_at' => $now,
            ];
            if (Schema::hasColumn('tb_checkin', 'chk_address')) {
                $insert['chk_address'] = $chkAddress;
            }
            if (Schema::hasColumn('tb_checkin', 'data_type')) {
                $insert['data_type'] = $target['type'];
            }
            if ($factoryId > 0 && Schema::hasColumn('tb_checkin', 'factory_id')) {
                $insert['factory_id'] = $factoryId;
            }
            if (Schema::hasColumn('tb_checkin', 'shift_direction')) {
                $insert['shift_direction'] = $shiftDirection;
            }

            DB::table('tb_checkin')->insert($insert);

            $checkin = $this->fetchTodayCheckinRowsForMobile($timeCol, $shiftDirection);

            return response()->json([
                'fnsuccess' => 'true',
                'checkin' => $checkin,
                'tankcar' => [],
                'message' => '',
                'field_alert' => $fieldAlert,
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
     * @return array{type: string, user_id: int}|null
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
            return ['type' => 'emp', 'user_id' => (int) $user->id];
        }

        $car = DB::table('tb_car')
            ->where('inactive', 0)
            ->where('qrcode', $qrcode)
            ->first();
        if ($car) {
            return ['type' => 'car', 'user_id' => (int) $car->id];
        }

        return null;
    }

    /**
     * Mobile: สแกนบัตรออกงาน (mirror checkin with shift_direction=out).
     */
    public function checkOutQrCode(Request $request)
    {
        $request->merge(['shift_direction' => 'out']);

        return $this->checkInQrCode($request);
    }

    private function driverCheckedInToday(int $userId): bool
    {
        if (! Schema::hasTable('tb_checkin')) {
            return false;
        }

        $timeCol = Schema::hasColumn('tb_checkin', 'checkin_datetime') ? 'checkin_datetime' : 'checkin_time';
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $timeCol)) {
            $timeCol = 'checkin_time';
        }

        $query = DB::table('tb_checkin')
            ->where('inactive', 0)
            ->where('user_id', $userId)
            ->where('checkin_type', 'emp')
            ->whereDate($timeCol, now()->toDateString());

        if (Schema::hasColumn('tb_checkin', 'shift_direction')) {
            $query->where('shift_direction', 'in');
        }

        return $query->exists();
    }

    /**
     * @return list<array{full_name: string, checkin: string, data_type: string, user_id: string}>
     */
    private function fetchTodayCheckinRowsForMobile(string $timeCol, string $shiftDirection = 'in'): array
    {
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $timeCol)) {
            $timeCol = 'checkin_time';
        }

        $shiftFilter = '';
        if (Schema::hasColumn('tb_checkin', 'shift_direction')) {
            $dir = $shiftDirection === 'out' ? 'out' : 'in';
            $shiftFilter = " AND c.shift_direction = '{$dir}' ";
        }

        $rows = DB::select("
            SELECT
                IF(c.checkin_type = 'car', IFNULL(car.car_no, ''), IFNULL(u.full_name, '')) as full_name,
                DATE_FORMAT(c.`{$timeCol}`, '%Y-%m-%d %H:%i:%s') as `checkin`,
                c.checkin_type as data_type,
                c.user_id as user_id
            FROM tb_checkin c
            LEFT JOIN tb_user u ON c.checkin_type = 'emp' AND c.user_id = u.id AND u.inactive = 0
            LEFT JOIN tb_car car ON c.checkin_type = 'car' AND c.user_id = car.id AND car.inactive = 0
            WHERE c.inactive = 0
            AND DATE(c.`{$timeCol}`) = CURDATE()
            {$shiftFilter}
            ORDER BY c.id ASC
        ");

        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'full_name' => (string) ($r->full_name ?? ''),
                'checkin' => (string) ($r->checkin ?? ''),
                'data_type' => (string) ($r->data_type ?? ''),
                'user_id' => (string) ($r->user_id ?? ''),
            ];
        }

        return $out;
    }

    /**
     * Get app version
     */
    public function getAppVersion()
    {
        $data = DB::select('select * from tb_appversion');
        $appver = $data[0]->version_id;

        return $appver;
    }
}
