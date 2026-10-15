<?php

namespace App\Services;

use App\Models\TankOption;
use App\Models\TankQrcode;
use App\Support\SchemaCache;

/**
 * Phase 5/7 — วัสดุ/สีถังผ่าน material_option_id / color_option_id.
 */
class TankOptionSyncService
{
    public function optionIdsFromNames(?string $material, ?string $color): array
    {
        $patch = [];

        if ($this->hasTankColumn('material_option_id')) {
            $patch['material_option_id'] = $this->resolveOptionId(TankOption::TYPE_MATERIAL, $material);
        }

        if ($this->hasTankColumn('color_option_id')) {
            $patch['color_option_id'] = $this->resolveOptionId(TankOption::TYPE_COLOR, $color);
        }

        return $patch;
    }

    public function resolveMaterial(TankQrcode $tank): ?string
    {
        return $this->resolveOptionName($tank, TankOption::TYPE_MATERIAL, 'materialOption');
    }

    public function resolveColor(TankQrcode $tank): ?string
    {
        return $this->resolveOptionName($tank, TankOption::TYPE_COLOR, 'colorOption');
    }

    private function resolveOptionName(TankQrcode $tank, string $optionType, string $relationName): ?string
    {
        if ($tank->relationLoaded($relationName)) {
            $fromFk = $tank->{$relationName}?->name;
            if (filled($fromFk)) {
                return (string) $fromFk;
            }
        }

        $fkColumn = $optionType === TankOption::TYPE_MATERIAL
            ? 'material_option_id'
            : 'color_option_id';

        if ($this->hasTankColumn($fkColumn)) {
            $optionId = (int) ($tank->{$fkColumn} ?? 0);
            if ($optionId > 0 && ! $tank->relationLoaded($relationName)) {
                $name = TankOption::query()->whereKey($optionId)->value('name');
                if (filled($name)) {
                    return (string) $name;
                }
            }
        }

        $stringColumn = $optionType === TankOption::TYPE_MATERIAL ? 'material' : 'color';
        // Legacy string columns may still exist in schema cache after migration to *_option_id;
        // only read when the attribute was actually loaded (strict models throw otherwise).
        if (
            $this->hasTankColumn($stringColumn)
            && array_key_exists($stringColumn, $tank->getAttributes())
        ) {
            $legacy = trim((string) ($tank->getAttributes()[$stringColumn] ?? ''));

            return $legacy !== '' ? $legacy : null;
        }

        return null;
    }

    private function hasTankColumn(string $column): bool
    {
        return SchemaCache::hasColumn('tb_tank_qrcde', $column);
    }

    private function resolveOptionId(string $optionType, mixed $name): ?int
    {
        $name = trim((string) ($name ?? ''));
        if ($name === '') {
            return null;
        }

        $id = TankOption::query()
            ->where('option_type', $optionType)
            ->where('name', $name)
            ->value('id');

        if ($id !== null) {
            return (int) $id;
        }

        $created = TankOption::create([
            'option_type' => $optionType,
            'name' => $name,
            'inactive' => 0,
            'update_by' => auth()->id() ?? 0,
        ]);

        return (int) $created->id;
    }
}
