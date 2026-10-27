<?php

namespace App\Http\Middleware;

use App\Models\TransferShipment;
use App\Services\Mobile\MobileAuthUserResolver;
use App\Services\Mobile\MobileMenuGate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks mobile module APIs when the user's role layout disables the menu.
 *
 * @see config('mobile.menu_api_patterns')
 */
class EnsureMobileMenuAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()) {
            return $next($request);
        }

        $menuKey = $this->resolveMenuKey($request);
        if ($menuKey === null) {
            return $next($request);
        }

        $user = MobileAuthUserResolver::toUser($request->user());
        if ($user === null) {
            return $next($request);
        }

        $gate = app(MobileMenuGate::class);
        if ($gate->allows($user, $menuKey)) {
            return $next($request);
        }

        // ชั่งทั้งคันจากเมนู「ส่งโรงงาน」เรียก factory-visit/* — อนุญาตถ้ามีเมนู factory
        // (อนุมัติ/แก้ cargo ยังต้องมี factory_visit)
        if ($menuKey === 'factory_visit'
            && ! $this->isFactoryVisitPlantStaffOnlyPath($request)
            && $gate->allows($user, 'factory')
        ) {
            return $next($request);
        }

        // ขอยกเลิกเก็บขน: พนักงานภาคสนามส่ง/ถอนผ่านเมนู collection
        if ($menuKey === 'factory_visit'
            && $this->isCollectionCancelFieldStaffPath($request)
            && $gate->allows($user, 'collection')
        ) {
            return $next($request);
        }

        // รายการเที่ยวส่งต่อ (GET shipments) ใช้ร่วมกันทั้งเมนูรายการหน้าลานและรายการส่งต่อโรงกำจัด
        if ($menuKey === 'transfer_hub'
            && $request->isMethod('GET')
            && $request->is('api/mobile/transfer-hub/shipments')
            && $gate->allows($user, 'transfer_haul')
        ) {
            return $next($request);
        }

        // ทีมลากชั่งรอบรับรถของเที่ยวตัวเองที่โรงกำจัดปลายทาง (ดู/ชั่งรถมีของ/ลงของ/ชั่งรถเปล่า)
        // — อนุมัติและแก้น้ำหนักรายการยังต้องมีเมนู「ที่โรงกำจัด」
        if ($menuKey === 'factory_visit'
            && $gate->allows($user, 'transfer_haul')
            && $this->isOwnTransferVisitWeighPath($request, (int) $user->id)
        ) {
            return $next($request);
        }

        return $gate->denyResponse($menuKey);
    }

    private function isOwnTransferVisitWeighPath(Request $request, int $userId): bool
    {
        if (! preg_match(
            '#^api/mobile/factory-visit/(\d+)(/(weigh-gross|mark-unloaded|weigh-tare))?$#',
            trim($request->path(), '/'),
            $m,
        )) {
            return false;
        }

        // ดูรอบ (GET) หรือชั่ง/ลงของ (POST) เท่านั้น
        if (! $request->isMethod('GET') && ! $request->isMethod('POST')) {
            return false;
        }
        if ($request->isMethod('GET') && ($m[2] ?? '') !== '') {
            return false;
        }

        return TransferShipment::query()
            ->where('factory_visit_id', (int) $m[1])
            ->where('driver_id', $userId)
            ->exists();
    }

    private function resolveMenuKey(Request $request): ?string
    {
        $patterns = (array) config('mobile.menu_api_patterns', []);

        foreach ($patterns as $menuKey => $pathPatterns) {
            if (! is_string($menuKey) || ! is_array($pathPatterns)) {
                continue;
            }
            foreach ($pathPatterns as $pattern) {
                if (is_string($pattern) && $request->is($pattern)) {
                    return $menuKey;
                }
            }
        }

        return null;
    }

    /**
     * Plant-staff-only factory-visit actions (approve / edit cargo / reopen).
     * Driver weigh flow (open / weigh / unload) may use either factory or factory_visit.
     */
    private function isFactoryVisitPlantStaffOnlyPath(Request $request): bool
    {
        $path = trim($request->path(), '/');

        return (bool) preg_match(
            '#^api/mobile/factory-visit/\d+/(approve|cargo-weights|request-weight-edit|reopen)(/|$)#',
            $path,
        );
    }

    /**
     * Field staff: POST submit / withdraw. List + approve/reject stay factory_visit.
     */
    private function isCollectionCancelFieldStaffPath(Request $request): bool
    {
        if (! $request->isMethod('POST')) {
            return false;
        }

        $path = trim($request->path(), '/');

        return $path === 'api/mobile/collection-cancel-requests'
            || (bool) preg_match('#^api/mobile/collection-cancel-requests/\d+/withdraw$#', $path);
    }
}
