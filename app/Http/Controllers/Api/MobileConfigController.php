<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Mobile\MobileRemoteConfigService;
use Illuminate\Http\Request;

class MobileConfigController extends Controller
{
    public function __construct(
        private readonly MobileRemoteConfigService $config,
    ) {}

    public function show(Request $request)
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return response()->json([
                'fnsuccess' => false,
                'message' => 'Unauthorized',
            ], 401);
        }

        $profileSuper = $user->bypassesMobileEmployeeScope();

        return response()->json(
            $this->config->apiPayload($user, $profileSuper),
            200
        );
    }

    public function publicConfig()
    {
        return response()->json($this->config->publicApiPayload(), 200);
    }
}
