<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MyUser;
use App\Models\ParentZone;
use App\Models\User;
use App\Services\Mobile\MobileRemoteConfigService;
use App\Support\OnlineUserStats;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class AuthController extends Controller
{
    public function __construct(
        private readonly MobileRemoteConfigService $mobileConfig,
    ) {}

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
            if ($this->mobileConfig->isMaintenanceMode()) {
                $message = $this->mobileConfig->maintenanceMessage();
                $fnsuccess = false;
            }
        }

        if ($message == '' && $userModel) {
            $gateUser = User::query()->with(['workRoutes', 'roles'])->find($userModel->id);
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

            $user = $this->mobileLoginProfileRows($id, $gateUser);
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

        $statusCode = $fnsuccess ? 200 : 401;

        return $this->addCorsHeaders(response()->json([
            'fnsuccess' => $fnsuccess,
            'message' => $message,
            'user' => $user,
            'work_route_ids' => $workRouteIds,
            'tes_token' => $newToken,
            'original_token' => $token, // เพิ่ม token เดิมสำหรับ API calls
            'secret' => $encode,
            'allpos' => [],
            'qr' => [],
            'master_data_deferred' => true,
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

        try {
            $authUser = $request->user();
            $id = $authUser->id;
            $inactive = $authUser->inactive;

            if ($inactive == 0) {
                $gateUser = User::query()->with(['workRoutes', 'roles'])->find($id);
                $user = $gateUser
                    ? $this->mobileLoginProfileRows($id, $gateUser)
                    : [];
            } else {
                $fnsuccess = false;
                $user = [];
            }

            return response()->json([
                'fnsuccess' => $fnsuccess,
                'user' => $user,
                'allpos' => [],
                'qr' => [],
                'master_data_deferred' => true,
                'appver' => $this->getAppVersion(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'fnsuccess' => false,
                'user' => [],
                'allpos' => [],
                'qr' => [],
                'master_data_deferred' => true,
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
    /**
     * @return array<int, object>
     */
    private function mobileLoginProfileRows(int $userId, User $gateUser): array
    {
        $rows = DB::select("
                SELECT
                    a.id,
                    TIMESTAMPDIFF(HOUR, MAX(checkin_datetime), NOW()) as checkin_diff_hh,
                    a.uname,
                    a.full_name,
                    a.user_code,
                    a.user_level,
                    a.user_img as user_img,
                    b.inactive as permission,
                    b.dep_name as position_name
                FROM tb_user a
                LEFT JOIN tb_department b ON a.user_level = b.dep_id AND b.inactive IN (0,99)
                LEFT JOIN tb_checkin c ON c.user_id = a.id AND c.inactive = 0
                WHERE a.id = ? AND a.inactive = 0
                GROUP BY a.id, a.uname, a.full_name, a.user_code, a.user_level, a.user_img, b.inactive, b.dep_name",
            [$userId]);

        return $this->attachMobileProfileFields($rows, $gateUser);
    }

    /**
     * @param  array<int, object>  $rows
     * @return array<int, object>
     */
    private function attachMobileProfileFields(array $rows, User $gateUser): array
    {
        $super = $gateUser->bypassesMobileEmployeeScope();
        $gateUser->loadMissing(['workRoutes', 'department', 'departments']);

        $deptNames = $gateUser->departments
            ->pluck('dep_name')
            ->map(fn ($n) => trim((string) $n))
            ->filter()
            ->unique()
            ->values();
        if ($deptNames->isEmpty() && $gateUser->department !== null) {
            $main = trim((string) $gateUser->department->dep_name);
            if ($main !== '') {
                $deptNames = collect([$main]);
            }
        }
        $positionName = $deptNames->implode(', ');

        $workRouteList = $gateUser->workRoutes
            ->map(fn (ParentZone $z) => $z->routeHospitalDisplayLabel())
            ->map(fn ($s) => trim((string) $s))
            ->filter(fn ($s) => $s !== '' && $s !== '—')
            ->unique()
            ->values();
        $workRouteLabels = $workRouteList->implode(', ');

        foreach ($rows as $row) {
            $row->mobile_super_user = $super ? 1 : 0;
            $full = trim((string) ($row->full_name ?? ''));
            $parts = $full !== '' ? preg_split('/\s+/u', $full, 2) : [];
            $row->first_name = is_array($parts) && isset($parts[0]) ? trim((string) $parts[0]) : '';
            $row->last_name = is_array($parts) && isset($parts[1]) ? trim((string) $parts[1]) : '';
            if ($positionName !== '') {
                $row->position_name = $positionName;
            }
            $row->work_route_labels = $workRouteLabels;
            $row->work_route_list = $workRouteList->all();
            $avatar = $gateUser->avatarStorageMeta();
            $row->avatar_url = null;
            $row->avatar_auth = 0;
            $row->avatar_cache_bust = null;
            if ($avatar !== null && ! empty($avatar['storage_path'])) {
                $disk = Storage::disk('public');
                if ($disk->exists($avatar['storage_path'])) {
                    $row->avatar_cache_bust = $disk->lastModified($avatar['storage_path']);
                    // Signed URL — แอปโหลดได้โดยไม่พึ่ง Bearer (ลดปัญหา host/token บนมือถือ)
                    $row->avatar_url = URL::temporarySignedRoute(
                        'api.user.avatar',
                        now()->addHours(48),
                        ['user' => $gateUser->id],
                        absolute: true,
                    );
                }
            }
            $row->mobile_training_mode = $gateUser->mobile_training_mode ? 1 : 0;
        }

        return $rows;
    }

    /**
     * Serve user avatar via signed URL (mobile profile card).
     */
    public function signedUserAvatar(Request $request, User $user): Response
    {
        return $this->respondUserAvatarFile($user);
    }

    /**
     * Serve authenticated user's avatar for mobile (Sanctum fallback).
     */
    public function avatarImage(Request $request): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            abort(404);
        }

        return $this->respondUserAvatarFile($user);
    }

    private function respondUserAvatarFile(User $user): Response
    {
        $meta = $user->avatarStorageMeta();
        if ($meta === null) {
            abort(404);
        }

        /** @var \Illuminate\Filesystem\FilesystemAdapter $disk */
        $disk = Storage::disk('public');
        $rel = $meta['storage_path'];
        if (! $disk->exists($rel)) {
            abort(404);
        }

        return $disk->response($rel, 'avatar.jpg', [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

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
