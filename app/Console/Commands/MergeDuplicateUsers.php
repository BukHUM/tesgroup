<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MergeDuplicateUsers extends Command
{
    protected $signature = 'users:merge-duplicates
                            {--dry-run : แสดงผลลัพธ์โดยไม่บันทึก}
                            {--uname=* : จำกัดเฉพาะชื่อผู้ใช้ (ไม่สนตัวพิมพ์) ที่ระบุ}
                            {--aggressive : รวมทุกกลุ่มตาม uname แม้กลุ่มใหญ่หรือชื่อทั่วไป — ใช้เมื่อมั่นใจเท่านั้น}
                            {--max=10 : โหมดปกติไม่รวมกลุ่มที่มีมากกว่าจำนวนนี้ (กัน seed ชื่อ user ซ้ำเป็นร้อย)}';

    protected $description = 'รวม tb_user ที่ uname เดียวกัน (หลาย record) เป็น record เดียว — รวมแผนก/บทบาท และอัปเดต FK ที่อ้าง user id';

    /**
     * คอลัมน์ที่อาจเก็บ tb_user.id — ข้ามตาราง/คอลัมน์ที่ไม่มีใน DB จริง
     *
     * @var list<array{0: string, 1: string}>
     */
    private static function remapTargets(): array
    {
        return [
            ['tb_user', 'update_by'],
            ['tb_checkin', 'user_id'],
            ['tb_transaction', 'driver_id'],
            ['tb_transaction', 'worker_id1'],
            ['tb_transaction', 'worker_id2'],
            ['tb_transaction', 'worker_id3'],
            ['tb_transaction', 'worker_id4'],
            ['tb_transaction', 'worker_id5'],
            ['tb_transaction', 'created_by'],
            ['tb_transaction', 'update_by'],
            ['tb_transaction_archive', 'driver_id'],
            ['tb_transaction_archive', 'worker_id1'],
            ['tb_transaction_archive', 'worker_id2'],
            ['tb_transaction_archive', 'worker_id3'],
            ['tb_transaction_archive', 'worker_id4'],
            ['tb_transaction_archive', 'worker_id5'],
            ['tb_transaction_archive', 'created_by'],
            ['tb_transaction_archive', 'update_by'],
            ['tb_transaction_sign', 'update_by'],
            ['tb_transaction_sign_archive', 'update_by'],
            ['tb_transaction_emp', 'user_id'],
            ['tb_transaction_emp', 'update_by'],
            ['tb_transaction_emp_archive', 'user_id'],
            ['tb_transaction_emp_archive', 'update_by'],
            ['tb_hospital_contract', 'driver_id'],
            ['tb_hospital_contract', 'worker_id1'],
            ['tb_hospital_contract', 'worker_id2'],
            ['tb_hospital_contract', 'worker_id3'],
            ['tb_hospital_contract', 'worker_id4'],
            ['tb_hospital_contract', 'worker_id5'],
            ['tb_notifications', 'user_id'],
            ['notifications', 'user_id'],
            ['tb_feedback_tickets', 'user_id'],
            ['tb_feedback_tickets', 'updated_by'],
            ['audit_logs', 'user_id'],
            ['sessions', 'user_id'],
            ['tb_supplier', 'update_by'],
            ['tb_waste_type', 'update_by'],
        ];
    }

    public function handle(): int
    {
        if (! Schema::hasTable('tb_user')) {
            $this->error('ไม่พบตาราง tb_user');

            return self::FAILURE;
        }

        $unameFilter = collect($this->option('uname') ?? [])
            ->map(fn (string $u) => strtolower(trim($u)))
            ->filter()
            ->unique()
            ->values();

        $groups = $this->duplicateGroups($unameFilter);
        $aggressive = (bool) $this->option('aggressive');
        $maxCluster = max(2, (int) $this->option('max'));
        $skipped = 0;

        if (! $aggressive) {
            [$groups, $skipped] = $this->applySafeFilters($groups, $maxCluster);
        }

        if ($groups->isEmpty()) {
            if ($skipped > 0) {
                $this->warn('กลุ่มที่ซ้ำถูกข้ามโดยตัวกรองความปลอดภัย '.$skipped.' กลุ่ม (ใช้ --aggressive เมื่อต้องการรวมทั้งหมด)');
            }
            $this->info('ไม่พบกลุ่ม uname ที่ซ้ำที่พร้อมรวม (มากกว่า 1 record)');

            return self::SUCCESS;
        }

        if ($skipped > 0) {
            $this->warn('ข้ามกลุ่มที่เสี่ยง/ใหญ่เกินไป '.$skipped.' กลุ่ม (ใช้ --aggressive หรือปรับ --max)');
        }

        $this->info('พบ '.$groups->count().' กลุ่มที่ต้องรวม');

        if ($this->option('dry-run')) {
            foreach ($groups as $key => $rows) {
                $ids = $rows->pluck('id')->sort()->values()->all();
                $this->line(sprintf(
                    '[dry-run] uname=%s ids=[%s] -> master=%s (ลบ %d แถว)',
                    $key,
                    implode(',', $ids),
                    $this->pickMasterId($rows),
                    count($ids) - 1
                ));
            }
            $this->warn('รันซ้ำโดยไม่ใส่ --dry-run เพื่อบันทึกจริง');

            return self::SUCCESS;
        }

        $merged = 0;
        DB::transaction(function () use ($groups, &$merged): void {
            foreach ($groups as $key => $rows) {
                $this->mergeOneGroup($rows);
                $merged++;
                $this->info('รวมแล้ว: '.$key.' ('.$rows->count().' -> 1)');
            }
        });

        $this->info('เสร็จสิ้น รวม '.$merged.' กลุ่ม');

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, string>  $unameFilter
     * @return Collection<string, Collection<int, object>>
     */
    private function duplicateGroups(Collection $unameFilter): Collection
    {
        $query = DB::table('tb_user')->select([
            'id', 'uname', 'inactive', 'full_name', 'phone', 'email', 'note', 'password',
            'user_img', 'user_level', 'user_code', 'qrcode', 'remember_token',
            'buy_id', 'update_by', 'gen_lot', 'seq', 'old_uid',
        ])->orderBy('id');

        /** @var Collection<string, Collection<int, object>> $groups */
        $groups = collect();
        foreach ($query->cursor() as $row) {
            $k = strtolower(trim((string) $row->uname));
            if ($k === '') {
                continue;
            }
            if ($unameFilter->isNotEmpty() && ! $unameFilter->contains($k)) {
                continue;
            }
            if (! $groups->has($k)) {
                $groups->put($k, collect());
            }
            $groups->get($k)->push($row);
        }

        return $groups->filter(fn (Collection $rows) => $rows->count() > 1);
    }

    /**
     * กันการรวมกลุ่ม seed ที่ใช้ชื่อทั่วไปซ้ำกันหลายร้อยแถว หรือกลุ่มใหญ่ผิดปกติ
     *
     * @param  Collection<string, Collection<int, object>>  $groups
     * @return array{0: Collection<string, Collection<int, object>>, 1: int}
     */
    private function applySafeFilters(Collection $groups, int $maxCluster): array
    {
        $blocked = ['user', 'admin', 'administrator', 'guest', 'demo', 'test', 'root'];
        $out = collect();
        $skipped = 0;

        foreach ($groups as $key => $rows) {
            $n = $rows->count();
            if (in_array($key, $blocked, true)) {
                $skipped++;

                continue;
            }
            if ($n > $maxCluster) {
                $skipped++;

                continue;
            }
            $out->put($key, $rows);
        }

        return [$out, $skipped];
    }

    /**
     * @param  Collection<int, object>  $rows
     */
    private function mergeOneGroup(Collection $rows): void
    {
        $sorted = $rows->sortBy([
            ['inactive', 'asc'],
            ['id', 'asc'],
        ])->values();

        $masterId = (int) $sorted->first()->id;
        $dupIds = $sorted->pluck('id')->map(fn ($id) => (int) $id)->filter(fn (int $id) => $id !== $masterId)->values()->all();
        $allIds = $sorted->pluck('id')->map(fn ($id) => (int) $id)->values()->all();

        foreach ($dupIds as $fromId) {
            foreach (self::remapTargets() as [$table, $column]) {
                $this->remapColumn($table, $column, $fromId, $masterId);
            }
            $this->remapSanctumTokens($fromId, $masterId);
        }

        $this->mergeDepartments($masterId, $allIds);
        $this->mergeRoles($masterId, $allIds);
        $this->applyMergedUserScalars($masterId, $sorted);
        $this->syncPrimaryDepartment($masterId);

        DB::table('tb_user')->whereIn('id', $dupIds)->delete();
    }

    private function pickMasterId(Collection $rows): int
    {
        return (int) $rows->sortBy([
            ['inactive', 'asc'],
            ['id', 'asc'],
        ])->first()->id;
    }

    private function remapColumn(string $table, string $column, int $fromId, int $toId): void
    {
        if ($fromId === $toId) {
            return;
        }
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
            return;
        }
        DB::table($table)->where($column, $fromId)->update([$column => $toId]);
    }

    private function remapSanctumTokens(int $fromId, int $toId): void
    {
        if ($fromId === $toId || ! Schema::hasTable('personal_access_tokens')) {
            return;
        }
        $type = User::class;
        DB::table('personal_access_tokens')
            ->where('tokenable_type', $type)
            ->where('tokenable_id', $fromId)
            ->update(['tokenable_id' => $toId]);
    }

    /**
     * @param  list<int>  $allIds
     */
    private function mergeDepartments(int $masterId, array $allIds): void
    {
        if (! Schema::hasTable('tb_user_department')) {
            return;
        }

        $depIds = DB::table('tb_user_department')
            ->whereIn('user_id', $allIds)
            ->pluck('dep_id')
            ->map(fn ($d) => trim((string) $d))
            ->filter()
            ->unique()
            ->values();

        foreach ($allIds as $uid) {
            $lvl = DB::table('tb_user')->where('id', $uid)->value('user_level');
            $d = trim((string) $lvl);
            if ($d !== '') {
                $depIds->push($d);
            }
        }
        $depIds = $depIds->unique()->values();
        $dupIds = array_values(array_filter($allIds, fn (int $id) => $id !== $masterId));

        DB::table('tb_user_department')->whereIn('user_id', $dupIds)->delete();

        $now = now();
        foreach ($depIds as $depId) {
            DB::table('tb_user_department')->updateOrInsert(
                ['user_id' => $masterId, 'dep_id' => $depId],
                ['updated_at' => $now, 'created_at' => $now]
            );
        }
    }

    /**
     * @param  list<int>  $allIds
     */
    private function mergeRoles(int $masterId, array $allIds): void
    {
        if (! Schema::hasTable('tb_user_roles')) {
            return;
        }
        $dupIds = array_values(array_filter($allIds, fn (int $id) => $id !== $masterId));
        $roleIds = DB::table('tb_user_roles')->whereIn('user_id', $allIds)->pluck('role_id')->unique()->values();

        DB::table('tb_user_roles')->whereIn('user_id', $dupIds)->delete();

        $now = now();
        foreach ($roleIds as $roleId) {
            $exists = DB::table('tb_user_roles')
                ->where('user_id', $masterId)
                ->where('role_id', $roleId)
                ->exists();
            if (! $exists) {
                DB::table('tb_user_roles')->insert([
                    'user_id' => $masterId,
                    'role_id' => $roleId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    /**
     * @param  Collection<int, object>  $sortedRows  inactive asc, id asc
     */
    private function applyMergedUserScalars(int $masterId, Collection $sortedRows): void
    {
        $payload = [];

        $anyActive = $sortedRows->contains(fn ($r) => (int) $r->inactive === 0);
        $payload['inactive'] = $anyActive ? 0 : 1;

        foreach (['full_name', 'phone', 'email', 'note', 'user_img'] as $field) {
            $v = $sortedRows->pluck($field)->first(fn ($x) => $x !== null && $x !== '');
            if ($v !== null) {
                $payload[$field] = $v;
            }
        }

        $password = $sortedRows->pluck('password')->first(fn ($x) => $x !== null && $x !== '');
        if ($password !== null) {
            $payload['password'] = $password;
        }

        $remember = $sortedRows->pluck('remember_token')->first(fn ($x) => $x !== null && $x !== '');
        if ($remember !== null) {
            $payload['remember_token'] = $remember;
        }

        $masterRow = $sortedRows->firstWhere('id', $masterId);
        foreach (['user_code', 'qrcode'] as $field) {
            $m = $masterRow->{$field} ?? null;
            if ($m !== null && $m !== '') {
                $payload[$field] = $m;
            } else {
                $fallback = $sortedRows->pluck($field)->first(fn ($x) => $x !== null && $x !== '');
                if ($fallback !== null) {
                    $payload[$field] = $fallback;
                }
            }
        }

        foreach (['buy_id', 'gen_lot', 'seq', 'old_uid'] as $field) {
            $v = $sortedRows->pluck($field)->first(fn ($x) => $x !== null && $x !== '');
            if ($v !== null) {
                $payload[$field] = $v;
            }
        }

        if ($payload === []) {
            return;
        }
        $payload['updated_at'] = now();
        DB::table('tb_user')->where('id', $masterId)->update($payload);
    }

    private function syncPrimaryDepartment(int $masterId): void
    {
        if (! Schema::hasTable('tb_user_department')) {
            return;
        }
        $first = DB::table('tb_user_department')
            ->where('user_id', $masterId)
            ->orderBy('dep_id')
            ->value('dep_id');
        if ($first !== null && $first !== '') {
            DB::table('tb_user')->where('id', $masterId)->update([
                'user_level' => $first,
                'updated_at' => now(),
            ]);
        }
    }
}
