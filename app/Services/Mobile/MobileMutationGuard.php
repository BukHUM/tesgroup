<?php

namespace App\Services\Mobile;

use App\Models\AuditLog;
use App\Models\Factory;
use App\Models\Transaction;
use App\Models\User;
use App\Support\GeoDistance;

/**
 * Server-side enforcement for mobile mutations (Phase 2 remote config).
 */
class MobileMutationGuard
{
    public function __construct(
        private readonly MobileRemoteConfigService $config,
        private readonly MobileFactoryOpsUserPolicy $factoryOpsPolicy,
    ) {}

    /**
     * พนักงานโรงกำจัด — ห้ามกระทำขั้นตอนเก็บขนภาคสนาม (ยกเว้น API จัดการงานค้าง)
     *
     * @return array{fnsuccess: string, message: string}|null  null = OK
     */
    public function validateCollectionFieldAction(User $user): ?array
    {
        if ($this->factoryOpsPolicy->isCollectionMonitorReadOnly($user)) {
            return $this->fail($this->factoryOpsPolicy->collectionFieldActionDeniedMessage());
        }

        return null;
    }

    /**
     * @return array{fnsuccess: string, message: string}|null  null = OK
     */
    public function validateHospitalCheckIn(
        User $user,
        Transaction $transaction,
        ?float $latitude,
        ?float $longitude,
    ): ?array {
        if (! $this->config->shouldBypassGpsForUser($user)) {
            if ($latitude === null || $longitude === null) {
                return $this->fail('ต้องส่งพิกัด GPS ก่อนเช็คอินหน้างาน');
            }
        }

        if ($this->config->shouldBypassProximityForUser($user)
            || $this->config->allowOutsideHospitalCheckin()) {
            return null;
        }

        $transaction->loadMissing('hospital');
        $hospital = $transaction->hospital;
        if ($hospital === null) {
            return $this->fail('ไม่พบข้อมูลโรงพยาบาลในรายการ');
        }

        $hosLat = GeoDistance::parseCoordinate($hospital->latitude);
        $hosLng = GeoDistance::parseCoordinate($hospital->longitude);
        if ($hosLat === null || $hosLng === null || ($hosLat == 0.0 && $hosLng == 0.0)) {
            return $this->fail('ไม่มีพิกัดโรงพยาบาลในระบบ');
        }

        if ($latitude === null || $longitude === null) {
            return $this->fail('ต้องส่งพิกัด GPS เพื่อตรวจระยะจากโรงพยาบาล');
        }

        $maxKm = $this->config->hospitalCheckinRadiusKm();
        $distanceKm = GeoDistance::haversineKm($latitude, $longitude, $hosLat, $hosLng);
        if ($distanceKm > $maxKm) {
            $kmText = $distanceKm >= 10
                ? number_format($distanceKm, 1, '.', '')
                : number_format($distanceKm, 2, '.', '');

            return $this->fail(
                'ต้องอยู่ในระยะไม่เกิน '.number_format($maxKm, $maxKm >= 10 ? 0 : 1, '.', '')
                .' กม. จากโรงพยาบาล (ปัจจุบันอยู่ห่างประมาณ '.$kmText.' กม.)'
            );
        }

        return null;
    }

    public function validateFactoryStartCheckIn(
        User $user,
        Factory $factory,
        ?float $latitude,
        ?float $longitude,
    ): ?array {
        if (! $this->config->shouldBypassGpsForUser($user)) {
            if ($latitude === null || $longitude === null) {
                return $this->fail('ต้องส่งพิกัด GPS ก่อนเช็คอินเริ่มงาน');
            }
        }

        if ($this->config->shouldBypassProximityForUser($user)) {
            return null;
        }

        $facLat = GeoDistance::parseCoordinate($factory->latitude);
        $facLng = GeoDistance::parseCoordinate($factory->longitude);
        if ($facLat === null || $facLng === null || ($facLat == 0.0 && $facLng == 0.0)) {
            return $this->fail('ไม่มีพิกัดโรงกำจัดในระบบ');
        }

        if ($latitude === null || $longitude === null) {
            return $this->fail('ต้องส่งพิกัด GPS เพื่อตรวจระยะจากโรงกำจัด');
        }

        $maxKm = $this->config->factoryCheckinRadiusKm();
        $distanceKm = GeoDistance::haversineKm($latitude, $longitude, $facLat, $facLng);
        if ($distanceKm > $maxKm) {
            $kmText = $distanceKm >= 10
                ? number_format($distanceKm, 1, '.', '')
                : number_format($distanceKm, 2, '.', '');

            return $this->fail(
                'ต้องอยู่ในระยะไม่เกิน '.number_format($maxKm, $maxKm >= 10 ? 0 : 1, '.', '')
                .' กม. จากโรงกำจัด (ปัจจุบันอยู่ห่างประมาณ '.$kmText.' กม.)'
            );
        }

        return null;
    }

    /**
     * ตรวจระยะจากโรงกำจัด — คืนข้อมูลเตือนเมื่ออยู่นอกรัศมี (ไม่บล็อก)
     *
     * @return array{
     *   outside_factory_area: bool,
     *   distance_km: float,
     *   max_radius_km: float,
     *   message: string
     * }|null
     */
    public function factoryStartCheckInProximityAlert(
        Factory $factory,
        ?float $latitude,
        ?float $longitude,
    ): ?array {
        $facLat = GeoDistance::parseCoordinate($factory->latitude);
        $facLng = GeoDistance::parseCoordinate($factory->longitude);
        if ($facLat === null || $facLng === null || ($facLat == 0.0 && $facLng == 0.0)) {
            return null;
        }

        if ($latitude === null || $longitude === null) {
            return null;
        }

        $maxKm = $this->config->factoryCheckinRadiusKm();
        $distanceKm = GeoDistance::haversineKm($latitude, $longitude, $facLat, $facLng);
        if ($distanceKm <= $maxKm) {
            return null;
        }

        $kmText = $distanceKm >= 10
            ? number_format($distanceKm, 1, '.', '')
            : number_format($distanceKm, 2, '.', '');

        return [
            'outside_factory_area' => true,
            'distance_km' => $distanceKm,
            'max_radius_km' => $maxKm,
            'message' => 'เช็คอินนอกพื้นที่โรงกำจัด — ห่างประมาณ '.$kmText.' กม. (เกิน '
                .number_format($maxKm, $maxKm >= 10 ? 0 : 1, '.', '').' กม.)',
        ];
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function auditOutsideFactoryCheckIn(User $user, array $meta): void
    {
        try {
            AuditLog::logActivity(
                'mobile_factory_checkin_outside',
                'เช็คอินเริ่มงานนอกพื้นที่โรงกำจัด',
                $meta,
                null,
                (int) $user->id,
            );
        } catch (\Throwable) {
            // Best-effort audit.
        }
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function auditDemoMutation(User $user, string $action, array $meta = []): void
    {
        if (! $this->config->effectiveDemoForUser($user)) {
            return;
        }

        try {
            AuditLog::logActivity(
                'mobile_demo_mutation',
                'Mobile demo/training: '.$action,
                array_merge($meta, [
                    'demo_global' => $this->config->isDemoModeEnabled(),
                    'training_mode' => $this->config->userInTrainingMode($user),
                    'mobile_super_user' => $user->bypassesMobileEmployeeScope(),
                ]),
                null,
                (int) $user->id,
            );
        } catch (\Throwable) {
            // Best-effort audit — mutation already succeeded.
        }
    }

    /** @return array{fnsuccess: string, message: string} */
    private function fail(string $message): array
    {
        return [
            'fnsuccess' => 'false',
            'message' => $message,
        ];
    }
}
