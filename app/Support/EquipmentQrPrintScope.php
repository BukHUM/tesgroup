<?php

namespace App\Support;

use App\Models\Hospital;
use App\Models\ParentZone;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Parses optional route / hospital / unassigned scope for equipment QR PDF print.
 */
final class EquipmentQrPrintScope
{
    public const UNASSIGNED = 'unassigned';

    /**
     * @return array{route_id: ?int, hospital_id: ?int, unassigned_only: bool}
     */
    public static function parse(Request $request): array
    {
        $routeRaw = $request->input('route_id');
        $unassignedOnly = is_string($routeRaw) && strtolower(trim($routeRaw)) === self::UNASSIGNED;

        $routeId = null;
        if (! $unassignedOnly && $routeRaw !== null && $routeRaw !== '') {
            if (! ctype_digit((string) $routeRaw) && ! is_int($routeRaw)) {
                throw ValidationException::withMessages([
                    'route_id' => 'สายงานไม่ถูกต้อง',
                ]);
            }
            $routeId = (int) $routeRaw;
            if (! ParentZone::query()->active()->routes()->where('id', $routeId)->exists()) {
                throw ValidationException::withMessages([
                    'route_id' => 'ไม่พบสายงานที่เลือก',
                ]);
            }
        }

        $hospitalRaw = $request->input('hospital_id');
        $hospitalId = ($hospitalRaw !== null && $hospitalRaw !== '')
            ? (int) $hospitalRaw
            : null;

        if ($hospitalId !== null) {
            if (! Hospital::query()->where('id', $hospitalId)->exists()) {
                throw ValidationException::withMessages([
                    'hospital_id' => 'ไม่พบโรงพยาบาลที่เลือก',
                ]);
            }
        }

        if ($routeId !== null && $hospitalId !== null) {
            self::assertHospitalMatchesRoute($routeId, $hospitalId);
        }

        return [
            'route_id' => $routeId,
            'hospital_id' => $hospitalId,
            'unassigned_only' => $unassignedOnly,
        ];
    }

    /**
     * @param  array{route_id: ?int, hospital_id: ?int, unassigned_only: bool}  $scope
     * @return array{route_label: string, hospital_label: string}
     */
    public static function labels(array $scope): array
    {
        $routeLabel = 'ทุกสายงาน';
        if ($scope['unassigned_only']) {
            $routeLabel = 'ยังไม่ผูกสายงาน';
        } elseif ($scope['route_id'] !== null) {
            $route = ParentZone::query()
                ->active()
                ->routes()
                ->with('parentZone:id,parent_zone_name')
                ->find($scope['route_id']);
            $routeLabel = $route?->display_label ?? '—';
        }

        $hospitalLabel = 'ไม่ระบุโรงพยาบาล';
        if ($scope['hospital_id'] !== null) {
            $hospitalLabel = Hospital::query()->find($scope['hospital_id'])?->hospital_name ?? '—';
        } elseif ($scope['route_id'] !== null && ! $scope['unassigned_only']) {
            $hospitalLabel = 'ทุกโรงพยาบาลในสายงาน';
        } elseif ($scope['unassigned_only']) {
            $hospitalLabel = 'ทุกโรงพยาบาล (เฉพาะที่ยังไม่ผูกสาย)';
        } else {
            $hospitalLabel = 'ทั้งหมด';
        }

        return [
            'route_label' => $routeLabel,
            'hospital_label' => $hospitalLabel,
        ];
    }

    private static function assertHospitalMatchesRoute(int $routeId, int $hospitalId): void
    {
        $route = ParentZone::query()->active()->routes()->find($routeId);
        $hospital = Hospital::query()->find($hospitalId);
        if (! $route || ! $hospital) {
            return;
        }

        $pz = (int) ($hospital->parent_zone_id ?? 0);
        $regionId = (int) $route->parent_id;
        $ok = $pz === $routeId || ($regionId > 0 && $pz === $regionId);
        if (! $ok) {
            throw ValidationException::withMessages([
                'hospital_id' => 'โรงพยาบาลที่เลือกไม่อยู่ในสายงานนี้',
            ]);
        }
    }
}
