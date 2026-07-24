<?php

namespace App\Services\Mobile;

use App\Models\User;
use App\Support\MobileHomeLayoutDefinition;
use Illuminate\Http\JsonResponse;

/**
 * Enforces mobile home menu + widget visibility (global AND role layout).
 */
class MobileMenuGate
{
    public function __construct(
        private readonly MobileRemoteConfigService $config,
        private readonly MobileHomeLayoutResolver $layout,
    ) {}

    public function allows(User $user, string $menuKey): bool
    {
        if ($user->bypassesMobileEmployeeScope()) {
            return true;
        }

        if (! in_array($menuKey, MobileHomeLayoutDefinition::MENU_KEYS, true)) {
            return true;
        }

        $effective = $this->effectiveMenus($user);

        return (bool) ($effective[$menuKey] ?? false);
    }

    public function allowsWidget(User $user, string $widgetKey): bool
    {
        if ($user->bypassesMobileEmployeeScope()) {
            return true;
        }

        if (! in_array($widgetKey, MobileHomeLayoutDefinition::WIDGET_KEYS, true)) {
            return true;
        }

        $layout = $this->layout->resolveForUser($user);

        return in_array($widgetKey, $layout['widgets'], true);
    }

    /**
     * @return array<string, bool>
     */
    public function effectiveMenus(User $user): array
    {
        $layoutRaw = $this->layout->resolveForUser($user);

        return MobileHomeLayoutDefinition::toApiPayload(
            $layoutRaw['code'],
            $layoutRaw['name'],
            $layoutRaw,
            $this->config->featureFlags(),
        )['menus'];
    }

    public function denyResponse(string $menuKey, int $status = 403): JsonResponse
    {
        return response()->json([
            'fnsuccess' => 'false',
            'message' => $this->denyMessage($menuKey),
            'data' => [],
            'menu_key' => $menuKey,
        ], $status);
    }

    public function denyWidgetResponse(string $widgetKey, int $status = 403): JsonResponse
    {
        return response()->json([
            'fnsuccess' => 'false',
            'message' => $this->widgetDenyMessage($widgetKey),
            'data' => [],
            'widget_key' => $widgetKey,
        ], $status);
    }

    public function denyMessage(string $menuKey): string
    {
        return match ($menuKey) {
            'collection' => 'ไม่มีสิทธิ์ใช้งานรายการเก็บขน — ติดต่อผู้ดูแลระบบ',
            'factory' => 'ไม่มีสิทธิ์ใช้งานรายการส่งโรงงาน — ติดต่อผู้ดูแลระบบ',
            'factory_visit' => 'ไม่มีสิทธิ์ใช้งานรายการที่โรงกำจัด / เปิดรอบชั่ง — '
                .'เปิดเมนู「รายการส่งมูลฝอยโรงงานเผา」หรือ「รายการที่โรงกำจัด」ในสิทธิ์ role แล้วลองใหม่',
            'checkin_prepare' => 'ไม่มีสิทธิ์ใช้งานสแกนบัตรเข้างาน — ติดต่อผู้ดูแลระบบ',
            'tank_change' => 'ไม่มีสิทธิ์ใช้งานร้องขอเปลี่ยนข้อมูลถัง — ติดต่อผู้ดูแลระบบ',
            'first_weight' => 'ไม่มีสิทธิ์ใช้งานเก็บน้ำหนักถังครั้งแรก — ติดต่อผู้ดูแลระบบ',
            'end_of_day' => 'ไม่มีสิทธิ์ใช้งานปิดงาน / คืนอุปกรณ์ — ติดต่อผู้ดูแลระบบ',
            default => 'ไม่มีสิทธิ์ใช้งานฟังก์ชันนี้ — ติดต่อผู้ดูแลระบบ',
        };
    }

    public function widgetDenyMessage(string $widgetKey): string
    {
        return match ($widgetKey) {
            'collection_stats' => 'ไม่มีสิทธิ์ดูสถิติเก็บขนบนหน้า Home — ติดต่อผู้ดูแลระบบ',
            'factory_ops_stats' => 'ไม่มีสิทธิ์ดูสถิติรออนุมัติโรงบนหน้า Home — ติดต่อผู้ดูแลระบบ',
            'executive_overview' => 'ไม่มีสิทธิ์ดูภาพรวมผู้บริหารบนหน้า Home — ติดต่อผู้ดูแลระบบ',
            default => 'ไม่มีสิทธิ์แสดงส่วนนี้บนหน้า Home — ติดต่อผู้ดูแลระบบ',
        };
    }
}
