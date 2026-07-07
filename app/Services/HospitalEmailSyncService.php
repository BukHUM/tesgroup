<?php

namespace App\Services;

use App\Support\SchemaCache;

use App\Models\Hospital;
use App\Models\HospitalEmail;
use App\Support\HospitalEmailPayload;
use Illuminate\Support\Facades\DB;

/**
 * Phase 5.3 / 7 — อีเมล รพ. ใน tb_hospital_email เท่านั้น.
 */
class HospitalEmailSyncService
{
    /** @var array<string, array{label: string, is_primary: bool}> */
    private const LEGACY_MAP = [
        'email011' => ['label' => HospitalEmail::LABEL_PRIMARY, 'is_primary' => true],
        'email012' => ['label' => HospitalEmail::LABEL_BACKUP, 'is_primary' => false],
        'email02' => ['label' => 'extra_1', 'is_primary' => false],
        'email03' => ['label' => 'extra_2', 'is_primary' => false],
        'email04' => ['label' => 'extra_3', 'is_primary' => false],
        'email05' => ['label' => 'extra_4', 'is_primary' => false],
    ];

    /**
     * @param  array<string, ?string>|null  $legacyEmails
     */
    public function afterSave(Hospital $hospital, ?array $legacyEmails = null): void
    {
        if (! SchemaCache::hasTable('tb_hospital_email')) {
            return;
        }

        $legacyEmails ??= HospitalEmailPayload::fromHospitalAttributes($hospital->getAttributes());
        $this->syncJunctionFromLegacy($hospital->id, $legacyEmails);
    }

    public function afterSaveFromRequest(Hospital $hospital, array $legacyEmails): void
    {
        $this->afterSave($hospital, $legacyEmails);
    }

    public function resolvePrimaryEmail(Hospital $hospital): ?string
    {
        return $this->resolveLegacyColumn($hospital, 'email011');
    }

    public function resolveLegacyColumn(Hospital $hospital, string $column): ?string
    {
        if (! isset(self::LEGACY_MAP[$column])) {
            return null;
        }

        $meta = self::LEGACY_MAP[$column];

        if ($hospital->relationLoaded('emails')) {
            $row = $hospital->emails->first(
                fn (HospitalEmail $e) => (int) $e->inactive === 0 && $e->label === $meta['label']
            );
            if ($row !== null && filled($row->email)) {
                return (string) $row->email;
            }
        }

        if (SchemaCache::hasTable('tb_hospital_email') && (int) $hospital->id > 0) {
            $fromDb = HospitalEmail::query()
                ->where('hospital_id', $hospital->id)
                ->where('inactive', 0)
                ->where('label', $meta['label'])
                ->value('email');
            if (filled($fromDb)) {
                return (string) $fromDb;
            }
        }

        return null;
    }

    /**
     * @param  array<string, ?string>  $legacyEmails
     */
    private function syncJunctionFromLegacy(int $hospitalId, array $legacyEmails): void
    {
        if ($hospitalId <= 0) {
            return;
        }

        $now = now();

        DB::table('tb_hospital_email')->where('hospital_id', $hospitalId)->delete();

        $rows = [];
        foreach (self::LEGACY_MAP as $column => $meta) {
            $email = trim((string) ($legacyEmails[$column] ?? ''));
            if ($email === '') {
                continue;
            }
            $rows[] = [
                'hospital_id' => $hospitalId,
                'email' => $email,
                'label' => $meta['label'],
                'is_primary' => $meta['is_primary'] ? 1 : 0,
                'inactive' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($rows !== []) {
            DB::table('tb_hospital_email')->insert($rows);
        }
    }
}
