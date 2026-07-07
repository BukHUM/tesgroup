<?php

namespace App\Services;

use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\TankOption;
use App\Models\TankQrcode;
use App\Support\ParentZoneRouteLookup;
use App\Support\TankQr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TankBulkCreateService
{
    public function __construct(
        private readonly TankCodeGenerator $codeGenerator,
        private readonly TankOptionSyncService $optionSync,
    ) {}

    /**
     * @return array{
     *   count: int,
     *   route_id: ?int,
     *   route_label: ?string,
     *   hospital_id: ?int,
     *   hospital_name: ?string,
     *   next_code_sample: ?string,
     *   created_codes: list<string>,
     *   executed: bool
     * }
     */
    public function run(int $count, ?int $routeId, ?int $hospitalId, bool $execute, ?int $userId): array
    {
        if ($count < 1) {
            throw ValidationException::withMessages([
                'count' => 'จำนวนที่สร้างต้องอย่างน้อย 1',
            ]);
        }

        $this->validatePlacement($routeId, $hospitalId);

        $routeLabel = null;
        if ($routeId !== null && $routeId > 0) {
            $routeLabel = ParentZoneRouteLookup::activeRoutes()
                ->firstWhere('id', $routeId)
                ?->display_label;
        }

        $hospitalName = null;
        if ($hospitalId !== null && $hospitalId > 0) {
            $hospitalName = Hospital::query()->find($hospitalId)?->hospital_name;
        }

        $nextCodeSample = $this->codeGenerator->generateNext();
        $defaultColor = $this->defaultColor();
        $optionIds = $this->optionSync->optionIdsFromNames(null, $defaultColor);
        $createdCodes = [];

        if ($execute) {
            DB::transaction(function () use ($count, $hospitalId, $userId, $defaultColor, $optionIds, &$createdCodes): void {
                for ($i = 0; $i < $count; $i++) {
                    $tankCode = $this->codeGenerator->generateNext();

                    TankQrcode::create(array_merge([
                        'tank_code' => $tankCode,
                        'tank_name' => '',
                        'qrcode' => TankQr::fromTankCode($tankCode),
                        'capacity' => 0,
                        'tank_weight' => 0,
                        'note' => null,
                        'location_note' => null,
                        'latitude' => null,
                        'longitude' => null,
                        'photo_path' => null,
                        'hospital_id' => $hospitalId > 0 ? $hospitalId : null,
                        'inactive' => 0,
                        'update_by' => $userId > 0 ? $userId : 1,
                    ], $optionIds));

                    $createdCodes[] = $tankCode;
                }
            });
        }

        return [
            'count' => $count,
            'route_id' => $routeId > 0 ? $routeId : null,
            'route_label' => $routeLabel,
            'hospital_id' => $hospitalId > 0 ? $hospitalId : null,
            'hospital_name' => $hospitalName,
            'next_code_sample' => $nextCodeSample,
            'default_color' => $defaultColor,
            'created_codes' => $createdCodes,
            'executed' => $execute,
        ];
    }

    private function validatePlacement(?int $routeId, ?int $hospitalId): void
    {
        if ($hospitalId !== null && $hospitalId > 0 && ($routeId === null || $routeId <= 0)) {
            throw ValidationException::withMessages([
                'route_parent_zone_id' => 'กรุณาเลือกสายงานก่อนระบุโรงพยาบาล',
            ]);
        }

        if ($routeId !== null && $routeId > 0) {
            $zone = ParentZone::query()->active()->find($routeId);
            if (! $zone || ! $zone->isRoute()) {
                throw ValidationException::withMessages([
                    'route_parent_zone_id' => 'กรุณาเลือกสายงาน (ระดับสายภายใต้ภูมิภาค)',
                ]);
            }
        }

        if ($routeId !== null && $routeId > 0 && $hospitalId !== null && $hospitalId > 0) {
            $route = ParentZone::query()->active()->with('hospitalTypes')->find($routeId);
            $hospital = Hospital::query()->active()->find($hospitalId);
            if (! $hospital) {
                throw ValidationException::withMessages([
                    'hospital_id' => 'โรงพยาบาลที่เลือกไม่พร้อมใช้งาน',
                ]);
            }

            if ((int) $hospital->parent_zone_id !== (int) $routeId) {
                $regionId = (int) ($route->parent_id ?? 0);
                if ($regionId <= 0 || (int) $hospital->parent_zone_id !== $regionId) {
                    throw ValidationException::withMessages([
                        'hospital_id' => 'โรงพยาบาลไม่อยู่ในสายงานที่เลือก',
                    ]);
                }
            }
        }
    }

    private function defaultColor(): string
    {
        $name = TankOption::query()
            ->where('option_type', TankOption::TYPE_COLOR)
            ->where('inactive', 0)
            ->orderBy('name')
            ->value('name');

        return is_string($name) && $name !== '' ? $name : 'เหลือง';
    }
}
