<?php

namespace App\Services;

use App\Support\SchemaCache;

use Illuminate\Support\Facades\DB;

class UserAddDepartmentService
{
    /**
     * @return array{
     *   planned: list<array<string, mixed>>,
     *   skipped_already_has: int,
     *   skipped_no_match: int
     * }
     */
    public function buildPlan(
        string $departmentId,
        ?string $codePrefix = null,
        ?string $exactUserCode = null,
        bool $includeInactive = false,
    ): array {
        $departmentId = trim($departmentId);
        if ($departmentId === '' || ! $this->departmentExists($departmentId)) {
            throw new \InvalidArgumentException("ไม่พบแผนก/ตำแหน่ง {$departmentId} ในระบบ");
        }

        $users = $this->matchingUsers($codePrefix, $exactUserCode, $includeInactive);
        $planned = [];
        $skippedAlreadyHas = 0;

        foreach ($users as $user) {
            $userId = (int) $user->id;
            $current = $this->currentDepartmentIds($userId, $user->user_level ?? null);

            if (in_array($departmentId, $current, true)) {
                $skippedAlreadyHas++;

                continue;
            }

            $planned[] = [
                'user_id' => $userId,
                'uname' => (string) ($user->uname ?? ''),
                'user_code' => (string) ($user->user_code ?? ''),
                'full_name' => (string) ($user->full_name ?? ''),
                'current_departments' => $current,
                'to_departments' => $this->mergeDepartmentIds($current, $departmentId),
            ];
        }

        return [
            'planned' => $planned,
            'skipped_already_has' => $skippedAlreadyHas,
            'skipped_no_match' => 0,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $planned
     */
    public function applyPlan(array $planned): int
    {
        if ($planned === [] || ! SchemaCache::hasTable('tb_user_department')) {
            return 0;
        }

        $now = now();
        $applied = 0;

        DB::transaction(function () use ($planned, $now, &$applied) {
            foreach ($planned as $item) {
                $userId = (int) $item['user_id'];
                $targetIds = array_values($item['to_departments'] ?? []);

                foreach ($targetIds as $depId) {
                    $depId = (string) $depId;
                    $exists = DB::table('tb_user_department')
                        ->where('user_id', $userId)
                        ->where('dep_id', $depId)
                        ->exists();

                    if ($exists) {
                        continue;
                    }

                    DB::table('tb_user_department')->insert([
                        'user_id' => $userId,
                        'dep_id' => $depId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $applied++;
            }
        });

        return $applied;
    }

    private function departmentExists(string $departmentId): bool
    {
        if (! SchemaCache::hasTable('tb_department')) {
            return false;
        }

        return DB::table('tb_department')
            ->where('dep_id', $departmentId)
            ->exists();
    }

    /**
     * @return list<object>
     */
    private function matchingUsers(?string $codePrefix, ?string $exactUserCode, bool $includeInactive): array
    {
        $query = DB::table('tb_user')->orderBy('uname');

        if (! $includeInactive) {
            $query->where('inactive', 0);
        }

        if ($exactUserCode !== null && trim($exactUserCode) !== '') {
            $code = strtoupper(trim($exactUserCode));
            $query->where(function ($q) use ($code) {
                $q->where('user_code', $code)
                    ->orWhereRaw('UPPER(uname) = ?', [$code]);
            });
        } elseif ($codePrefix !== null && trim($codePrefix) !== '') {
            $prefix = strtoupper(trim($codePrefix));
            $like = $prefix.'%';
            $query->where(function ($q) use ($like) {
                $q->whereRaw('UPPER(user_code) LIKE ?', [$like])
                    ->orWhereRaw('UPPER(uname) LIKE ?', [$like]);
            });
        } else {
            return [];
        }

        return $query->get(['id', 'uname', 'user_code', 'full_name', 'user_level'])->all();
    }

    /**
     * @return list<string>
     */
    private function currentDepartmentIds(int $userId, ?string $fallbackLevel): array
    {
        $ids = [];

        if (SchemaCache::hasTable('tb_user_department')) {
            $ids = DB::table('tb_user_department')
                ->where('user_id', $userId)
                ->pluck('dep_id')
                ->map(fn ($id) => (string) $id)
                ->filter(fn ($id) => $id !== '')
                ->values()
                ->all();
        }

        if ($ids === [] && $fallbackLevel !== null && trim((string) $fallbackLevel) !== '') {
            $ids = [(string) trim((string) $fallbackLevel)];
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  list<string>  $current
     * @return list<string>
     */
    private function mergeDepartmentIds(array $current, string $departmentId): array
    {
        $merged = $current;
        $merged[] = $departmentId;

        return array_values(array_unique($merged));
    }
}
