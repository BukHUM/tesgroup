<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MyUser;
use App\Models\User;
use App\Support\OnlineUserStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Add CORS headers to response
     */
    private function addCorsHeaders($response)
    {
        return $response
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin')
            ->header('Access-Control-Allow-Credentials', 'true');
    }

    /**
     * Login user
     */
    public function login(Request $request)
    {
        $uname = $request->input('uname');
        $password = $request->input('password');
        $message = '';
        $token = '';
        $user = [];
        $encode = '';
        $fnsuccess = true;

        try {
            // Find user by uname from tb_user table
            $userModel = MyUser::where('uname', $uname)->first();

            if (! $userModel) {
                $message = 'User not found: '.$uname;
                $fnsuccess = false;
            } elseif ($userModel->inactive == 1) {
                $message = 'User account is inactive';
                $fnsuccess = false;
            } elseif (! Hash::check($password, $userModel->password)) {
                $message = 'Invalid password for user: '.$uname;
                $fnsuccess = false;
            } else {
                $message = '';
                $fnsuccess = true;
            }
        } catch (\Throwable $e) {
            $message = 'Login error: '.$e->getMessage();
            $fnsuccess = false;
        }

        $gateUser = null;
        if ($message == '' && $userModel) {
            $gateUser = User::query()->with('workRoutes')->find($userModel->id);
            if (! $gateUser || ! $gateUser->canLoginMobile()) {
                $message = 'บัญชีนี้ไม่ได้รับอนุญาตให้เข้าสู่ระบบผ่านแอปมือถือตามบทบาทที่กำหนด';
                $fnsuccess = false;
            }
        }

        $workRouteIds = [];
        if ($message == '' && $userModel && $gateUser) {
            $id = $userModel->id;
            $user = $userModel;
            $token = $user->createToken(OnlineUserStats::MOBILE_TOKEN_NAME)->plainTextToken;
            $workRouteIds = $gateUser->workRouteIds();

            $user = DB::select("
                SELECT 
                    TIMESTAMPDIFF(HOUR, MAX(checkin_datetime), NOW()) as checkin_diff_hh,
                    a.uname,
                    a.full_name,
                    a.user_level,
                    CONCAT('img', a.id, '/', a.user_img) as user_img,
                    b.inactive as permission  
                FROM tb_user a 
                LEFT JOIN tb_department b ON a.user_level = b.dep_id AND b.inactive IN (0,99)
                LEFT JOIN tb_checkin c ON c.user_id = a.id AND c.inactive = 0
                WHERE a.id = ? AND a.inactive = 0
                GROUP BY a.id, a.uname, a.full_name, a.user_level, a.user_img, b.inactive",
                [$id]);
        }

        $newToken = '';
        $secret = '';
        if ($token != '') {
            $secret_start1 = rand(65, 99);
            $secret_start2 = rand(15, 30);
            $secret_start3 = rand(10, 20);
            $randomString1 = $this->randomString($secret_start2);
            $randomString2 = $this->randomString($secret_start2);
            $randomString3 = $this->randomString($secret_start3);
            $token1 = substr($token, 0, $secret_start1);
            $token2 = substr($token, $secret_start1, $secret_start2);
            $token3 = substr($token, $secret_start1 + $secret_start2, strlen($token) - ($secret_start1 + $secret_start2));
            $newToken = $token1.''.$randomString1.''.$token3;
            $encode = $randomString2.''.$token2.''.$randomString3.''.(($secret_start1) - 10).'0'.(($secret_start1 + $secret_start2) * 2);
        }

        $allPOS = [];
        $qr = [];
        try {
            $allPOS = DB::select("
                SELECT id,hospital_name as name,'hos' as dt_group
                FROM tb_hospital
                where inactive = 0 and IFNULL(zone_id,'') not in ('TES','') and IFNULL(hospital_name,'') <> ''
                union all  
                SELECT id,shot_name,'fac' as dt_group
                FROM tb_factory
                where inactive = 0
                union all  
                SELECT id,CONCAT('ทะเบียนรถ ', IFNULL(car_no, '')) as name,'car' as dt_group
                FROM tb_car
                where inactive = 0
            ");

            $qr = DB::select('
                SELECT id,qrcode,tank_weight
                FROM tb_tank_qrcde
                where inactive = 0 and hospital_id <> 0
            ');
        } catch (\Throwable $th) {
            $allPOS = [];
            $qr = [];
        }

        $statusCode = $fnsuccess ? 200 : 401;

        return $this->addCorsHeaders(response()->json([
            'fnsuccess' => $fnsuccess,
            'message' => $message,
            'user' => $user,
            'work_route_ids' => $workRouteIds,
            'tes_token' => $newToken,
            'original_token' => $token, // เพิ่ม token เดิมสำหรับ API calls
            'secret' => $encode,
            'allpos' => $allPOS,
            'qr' => $qr,
            'appver' => $this->getAppVersion(),
        ], $statusCode));
    }

    /**
     * Revoke current Sanctum token (mobile sign-out).
     */
    public function logout(Request $request)
    {
        try {
            $user = $request->user();
            if ($user !== null) {
                $token = $user->currentAccessToken();
                if ($token !== null) {
                    $token->delete();
                }
            }
        } catch (\Throwable $e) {
            // Best-effort: client will clear local session regardless.
        }

        return $this->addCorsHeaders(response()->json([
            'fnsuccess' => true,
            'message' => '',
            'appver' => $this->getAppVersion(),
        ], 200));
    }

    /**
     * Token authentication
     */
    public function tokenAuthentication(Request $request)
    {
        $fnsuccess = true;
        $allPOS = [];
        $qr = [];

        try {
            $user = $request->user();
            $id = $user->id;
            $inactive = $user->inactive;

            if ($inactive == 0) {
                // Same MySQL-friendly profile query as login(); avoid T-SQL (declare/getdate/DATEDIFF).
                $user = DB::select("
                    SELECT 
                        TIMESTAMPDIFF(HOUR, MAX(checkin_datetime), NOW()) as checkin_diff_hh,
                        a.uname,
                        a.full_name,
                        a.user_level,
                        CONCAT('img', a.id, '/', a.user_img) as user_img,
                        b.inactive as permission  
                    FROM tb_user a 
                    LEFT JOIN tb_department b ON a.user_level = b.dep_id AND b.inactive IN (0,99)
                    LEFT JOIN tb_checkin c ON c.user_id = a.id AND c.inactive = 0
                    WHERE a.id = ? AND a.inactive = 0
                    GROUP BY a.id, a.uname, a.full_name, a.user_level, a.user_img, b.inactive",
                    [$id]);

                $allPOS = DB::select("
                    SELECT id,hospital_name as name,'hos' as dt_group
                    FROM tb_hospital
                    where inactive = 0 and IFNULL(zone_id,'') not in ('TES','') and IFNULL(hospital_name,'') <> ''
                    union all  
                    SELECT id,shot_name,'fac' as dt_group
                    FROM tb_factory
                    where inactive = 0
                    union all  
                    SELECT id,CONCAT('ทะเบียนรถ ', IFNULL(car_no, '')) as name,'car' as dt_group
                    FROM tb_car
                    where inactive = 0
                ");

                $qr = DB::select('
                    SELECT id,qrcode,tank_weight
                    FROM tb_tank_qrcde
                    where inactive = 0 and hospital_id <> 0
                ');
            } else {
                $fnsuccess = false;
                $user = [];
                $allPOS = [];
                $qr = [];
            }

            return response()->json([
                'fnsuccess' => $fnsuccess,
                'user' => $user,
                'allpos' => $allPOS,
                'qr' => $qr,
                'appver' => $this->getAppVersion(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'fnsuccess' => false,
                'user' => [],
                'allpos' => [],
                'qr' => [],
                'msg' => $e->getMessage(),
                'appver' => $this->getAppVersion(),
            ]);
        }
    }

    /**
     * Save new password
     */
    public function saveNewPassword(Request $request)
    {
        $token = '';
        $user = '';
        $fnsuccess = true;

        $uname = $request->uname;
        $newpass = $request->newpassword;

        DB::beginTransaction();
        try {
            $id = Auth::id();
            $user = MyUser::find($id);
            $user->password = Hash::make($newpass).'';
            $user->save();
            $fnsuccess = true;
            $user = 'Save new password completed.';
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollback();
            $fnsuccess = false;
            $token = '';
            $user = $e->getMessage();
        }

        return response()->json([
            'fnsuccess' => $fnsuccess,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Generate random string
     */
    private function randomString($length_)
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length_; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }

        return $randomString;
    }

    /**
     * Get app version
     */
    public function getAppVersion()
    {
        $data = DB::select('select * from tb_appversion');
        if (empty($data)) {
            return '1.0.0'; // Default version
        }
        $appver = $data[0]->version_id;

        return $appver;
    }
}
