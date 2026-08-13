<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Mobile\MobileAuthUserResolver;
use App\Services\Mobile\MobileRemoteConfigService;
use Illuminate\Http\Request;

class MobileConfigController extends Controller
{
    public function __construct(
        private readonly MobileRemoteConfigService $config,
    ) {}

    public function show(Request $request)
    {
        $user = MobileAuthUserResolver::toUser($request->user());
        if ($user === null) {
            return response()->json([
                'fnsuccess' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        $profileSuper = $user->bypassesMobileEmployeeScope();

        return response()->json(
            $this->config->apiPayload($user, $profileSuper),
            200
        )->header('Cache-Control', 'private, max-age=15');
    }

    public function publicConfig()
    {
        return response()->json($this->config->publicApiPayload(), 200)
            ->header('Cache-Control', 'private, max-age=15');
    }
}
