<?php

declare(strict_types=1);

namespace App\Support;

use App\Enums\DeliveryMode;
use App\Models\Factory;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Services\TransactionFactorySelectionService;
use App\Services\TransactionWriteGuard;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class TransactionDeliveryRules
{
    /**
     * @return array<string, mixed>
     */
    public static function rules(): array
    {
        if (! SchemaCache::hasColumn('tb_transaction', 'delivery_mode')) {
            return [];
        }

        return [
            'delivery_mode' => ['nullable', Rule::in(DeliveryMode::values())],
            'transfer_factory_id' => [
                'nullable',
                'integer',
                'exists:tb_factory,id',
                'required_if:delivery_mode,via_transfer',
            ],
            'factory_id' => [
                'nullable',
                'integer',
                'exists:tb_factory,id',
                'required_if:delivery_mode,direct',
                'required_unless:delivery_mode,via_transfer',
            ],
        ];
    }

    /**
     * Merge onto existing rules — replaces factory_id key when delivery columns exist.
     *
     * @param  array<string, mixed>  $base
     * @return array<string, mixed>
     */
    public static function merge(array $base): array
    {
        $extra = self::rules();
        if ($extra === []) {
            return $base;
        }

        unset($base['factory_id']);

        return array_merge($base, $extra);
    }

    public static function afterValidation(Validator $validator): void
    {
        if (! SchemaCache::hasColumn('tb_transaction', 'delivery_mode')) {
            return;
        }

        $data = $validator->getData();
        $mode = (string) ($data['delivery_mode'] ?? DeliveryMode::Direct->value);
        if ($mode !== DeliveryMode::ViaTransfer->value) {
            return;
        }

        $hubId = (int) ($data['transfer_factory_id'] ?? 0);
        if ($hubId < 1) {
            return;
        }

        // ศูนย์พักใช้ลิสต์เดียวกับโรงกำจัดมูลฝอย และตรรกะอนุญาตเดียวกัน
        // (สัญญาโรงพยาบาล → สายงาน → ภูมิภาค → ทั้งหมด) — ไม่แยก master/ธงเฉพาะศูนย์พัก
        $hub = Factory::query()->active()->find($hubId);
        if (! $hub) {
            $validator->errors()->add(
                'transfer_factory_id',
                'ศูนย์พักที่เลือกไม่อยู่ในรายการโรงกำจัดที่ใช้งานได้'
            );

            return;
        }

        $routeId = (int) ($data['route_parent_zone_id'] ?? 0);
        $hospitalId = (int) ($data['hospital_id'] ?? 0);
        if ($routeId > 0 && $hospitalId > 0) {
            $route = ParentZone::query()->active()->find($routeId);
            $hospital = Hospital::query()->active()->find($hospitalId);
            if ($route && $hospital) {
                $linkedIds = app(TransactionWriteGuard::class)->linkedFactoryIdsForHospital($hospitalId);
                $allowed = app(TransactionFactorySelectionService::class)
                    ->factoryIsAllowed($route, $hospital, $linkedIds, $hubId);
                if (! $allowed) {
                    $validator->errors()->add(
                        'transfer_factory_id',
                        'ศูนย์พักที่เลือกไม่อยู่ในสายงานหรือภูมิภาคของโรงพยาบาลนี้'
                    );
                }
            }
        }

        $destId = (int) ($data['factory_id'] ?? 0);
        if ($destId > 0) {
            $dest = Factory::query()->find($destId);
            if ($dest && $dest->can_dispose === false) {
                $validator->errors()->add('factory_id', 'โรงกำจัดปลายทางนี้ปิดการรับกำจัด');
            }
        }
    }
}
