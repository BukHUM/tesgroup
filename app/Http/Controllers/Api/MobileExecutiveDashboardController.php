<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Services\Mobile\MobileAuthUserResolver;
use App\Services\Mobile\MobileExecutiveOverviewService;
use App\Services\Mobile\MobileMenuGate;
use Illuminate\Http\Request;

class MobileExecutiveDashboardController extends Controller
{
    use RespondsWithMobileJson;

    /**
     * Executive BI summary for mobile home (scoped by role layout).
     */
    public function overview(Request $request)
    {
        $msg = '';
        $success = 'true';
        $data = [];

        try {
            $gateUser = MobileAuthUserResolver::toUser($request->user());
            if ($gateUser === null) {
                return response()->json([
                    'fnsuccess' => 'false',
                    'data' => [],
                    'message' => 'ไม่พบข้อมูลผู้ใช้',
                    'appver' => $this->mobileApiAppVersion(),
                ], 200);
            }

            $menuGate = app(MobileMenuGate::class);
            if (! $menuGate->allowsWidget($gateUser, 'executive_overview')) {
                return $menuGate->denyWidgetResponse('executive_overview');
            }

            $payload = app(MobileExecutiveOverviewService::class)
                ->overviewForUser(
                    (int) $gateUser->id,
                    (string) $request->input('period', MobileExecutiveOverviewService::PERIOD_TODAY),
                    $request->input('start_date'),
                    $request->input('end_date'),
                );
            $data = [(object) $payload];
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return $this->mobileJsonResponse([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
        ]);
    }
}
