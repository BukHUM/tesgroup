<?php

namespace App\Services;

use App\Support\SchemaCache;

use App\Models\Hospital;
use App\Models\HospitalType;

/**
 * Phase 5/7 — ประเภท รพ. ผ่าน hospital_type_id เท่านั้น.
 */
class HospitalTypeSyncService
{
    public function resolveTypeId(?string $typeName): ?int
    {
        $typeName = trim((string) $typeName);
        if ($typeName === '' || ! SchemaCache::hasTable('tb_hospital_type')) {
            return null;
        }

        return $this->findOrCreateTypeId($typeName);
    }

    /**
     * ตั้ง hospital_type_id จากชื่อประเภท (ฟอร์มส่ง type_name).
     */
    public function applyTypeNameToHospital(Hospital $hospital, ?string $typeName): void
    {
        if (! SchemaCache::hasColumn('tb_hospital', 'hospital_type_id')) {
            return;
        }

        $typeId = $this->resolveTypeId($typeName);
        $hospital->hospital_type_id = $typeId;
    }

    public function afterSave(Hospital $hospital, ?string $typeNameFromRequest = null): void
    {
        if ($typeNameFromRequest !== null) {
            $this->applyTypeNameToHospital($hospital, $typeNameFromRequest);
            if ($hospital->isDirty('hospital_type_id')) {
                $hospital->saveQuietly();
            }

            return;
        }

        if (! SchemaCache::hasColumn('tb_hospital', 'hospital_type_id')) {
            return;
        }

        if (SchemaCache::hasColumn('tb_hospital', 'hospital_type')) {
            $typeName = trim((string) ($hospital->hospital_type ?? ''));
            $this->applyTypeNameToHospital($hospital, $typeName);
            if ($hospital->isDirty('hospital_type_id')) {
                $hospital->saveQuietly();
            }
        }
    }

    public function resolveTypeName(Hospital $hospital): ?string
    {
        if ($hospital->relationLoaded('hospitalType')) {
            $fromFk = $hospital->hospitalType?->type_name;

            if (filled($fromFk)) {
                return (string) $fromFk;
            }
        }

        if (SchemaCache::hasColumn('tb_hospital', 'hospital_type_id') && SchemaCache::hasTable('tb_hospital_type')) {
            $typeId = (int) ($hospital->hospital_type_id ?? 0);
            if ($typeId > 0) {
                $name = HospitalType::query()->whereKey($typeId)->value('type_name');
                if (filled($name)) {
                    return (string) $name;
                }
            }
        }

        if (SchemaCache::hasColumn('tb_hospital', 'hospital_type')) {
            $legacy = trim((string) ($hospital->hospital_type ?? ''));

            return $legacy !== '' ? $legacy : null;
        }

        return null;
    }

    private function findOrCreateTypeId(string $typeName): ?int
    {
        $existing = HospitalType::query()->where('type_name', $typeName)->value('id');
        if ($existing !== null) {
            return (int) $existing;
        }

        $created = HospitalType::create([
            'type_name' => $typeName,
            'inactive' => 0,
            'update_by' => auth()->id() ?? 0,
        ]);

        return (int) $created->id;
    }
}
