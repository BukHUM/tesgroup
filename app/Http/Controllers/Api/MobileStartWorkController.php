<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Services\Mobile\MobileAuthUserResolver;
use App\Services\Mobile\MobileStartWorkFactoryService;
use Illuminate\Http\Request;

class MobileStartWorkController extends Controller
{
    use RespondsWithMobileJson;

    public function factoryOptions(Request $request, MobileStartWorkFactoryService $service)
    {
        $gateUser = MobileAuthUserResolver::toUser($request->user());
        if ($gateUser === null) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'message' => 'ไม่พบข้อมูลผู้ใช้',
                'data' => null,
            ]);
        }

        $date = $request->input('date');
        $date = is_string($date) && trim($date) !== '' ? trim($date) : null;

        $options = $service->optionsForUser($gateUser, $date);

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => '',
            'data' => $options,
        ]);
    }
}
