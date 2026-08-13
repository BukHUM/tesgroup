<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MyUser;
use App\Models\User;
use App\Services\Mobile\MobileAuthService;
use App\Services\Mobile\MobileDeviceRegistrationRequestService;
use App\Services\Mobile\MobileRemoteConfigService;
use App\Support\MobileTokenDeviceMeta;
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
        private readonly MobileAuthService $mobileAuth,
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
     * Login user with username and password.
     */
    public function login(Request $request)
    {
        $result = $this->mobileAuth->authenticatePassword(
            (string) $request->input('uname'),
            (string) $request->input('password'),
        );

        if (! $result['fnsuccess'] || ! $result['userModel'] || ! $result['gateUser']) {
            return $this->addCorsHeaders(response()->json([
                'fnsuccess' => false,
                'message' => $result['message'],
                'user' => [],
                'work_route_ids' => [],
                'tes_token' => '',
                'original_token' => '',
                'secret' => '',
                'allpos' => [],
                'qr' => [],
                'master_data_deferred' => true,
                'appver' => $this->mobileAuth->getAppVersion(),
            ], 401));
        }

        [$lat, $lng] = MobileAuthService::parseLoginCoordinates(
            $request->input('latitude'),
            $request->input('longitude'),
        );
        $payload = $this->mobileAuth->buildLoginPayload(
            $result['userModel'],
            $result['gateUser'],
            'password',
            $lat,
            $lng,
            MobileTokenDeviceMeta::fromLoginInput($request->all()),
        );
        $payload['fnsuccess'] = true;

        return $this->addCorsHeaders(response()->json($payload, 200));
    }

    /**
     * Login user with registered device id (IMEI / device code).
     */
    public function loginImei(Request $request)
    {
        $result = $this->mobileAuth->authenticateImei(
            (string) $request->input('device_id'),
            $request->input('device_platform'),
        );

        if (! $result['fnsuccess'] || ! $result['userModel'] || ! $result['gateUser']) {
            return $this->addCorsHeaders(response()->json([
                'fnsuccess' => false,
                'message' => $result['message'],
                'user' => [],
                'work_route_ids' => [],
                'tes_token' => '',
                'original_token' => '',
                'secret' => '',
                'allpos' => [],
                'qr' => [],
                'master_data_deferred' => true,
                'appver' => $this->mobileAuth->getAppVersion(),
            ], 401));
        }

        [$lat, $lng] = MobileAuthService::parseLoginCoordinates(
            $request->input('latitude'),
            $request->input('longitude'),
        );
        $payload = $this->mobileAuth->buildLoginPayload(
            $result['userModel'],
            $result['gateUser'],
            'imei',
            $lat,
            $lng,
            MobileTokenDeviceMeta::fromLoginInput($request->all()),
        );
        $payload['fnsuccess'] = true;

        return $this->addCorsHeaders(response()->json($payload, 200));
    }

    /**
     * Mobile (no auth): ส่งคำขอลงทะเบียนรหัสเครื่องสำหรับพนักงาน
     */
    public function submitDeviceRegistrationRequest(Request $request)
    {
        $validated = $request->validate([
            'user_code' => 'required|string|max:32',
            'device_id' => 'required|string|max:64',
            'device_platform' => 'nullable|in:android,ios',
            'device_note' => 'nullable|string|max:255',
        ]);

        $result = app(MobileDeviceRegistrationRequestService::class)->submit(
            (string) $validated['user_code'],
            (string) $validated['device_id'],
            (string) ($validated['device_platform'] ?? 'android'),
            $validated['device_note'] ?? null,
        );

        return $this->addCorsHeaders(response()->json([
            'fnsuccess' => $result['fnsuccess'],
            'message' => $result['message'],
            'appver' => $this->mobileAuth->getAppVersion(),
        ], 200));
    }

    /**
     * Mobile (no auth): ตรวจสถานะการลงทะเบียนรหัสเครื่อง (หน้า login)
     */
    public function deviceRegistrationStatus(Request $request)
    {
        $validated = $request->validate([
            'device_id' => 'required|string|max:64',
        ]);

        $result = app(MobileDeviceRegistrationRequestService::class)
            ->resolveDeviceStatus((string) $validated['device_id']);

        return $this->addCorsHeaders(response()->json([
            'fnsuccess' => true,
            'status' => $result['status'],
            'message' => $result['message'],
            'appver' => $this->mobileAuth->getAppVersion(),
        ], 200));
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
            'appver' => $this->mobileAuth->getAppVersion(),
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
                    ? $this->mobileAuth->mobileLoginProfileRows($id, $gateUser)
                    : [];
                $this->mobileAuth->rememberDeviceFromRequest($request);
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
                'appver' => $this->mobileAuth->getAppVersion(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'fnsuccess' => false,
                'user' => [],
                'allpos' => [],
                'qr' => [],
                'master_data_deferred' => true,
                'msg' => $e->getMessage(),
                'appver' => $this->mobileAuth->getAppVersion(),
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
            'appver' => $this->mobileAuth->getAppVersion(),
        ], 200);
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

    /**
     * Get app version
     */
    public function getAppVersion()
    {
        return $this->mobileAuth->getAppVersion();
    }
}
