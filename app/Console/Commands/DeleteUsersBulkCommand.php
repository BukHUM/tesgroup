<?php

namespace App\Console\Commands;

use App\Support\SchemaCache;

use App\Models\Department;
use App\Models\User;
use App\Services\UserAvatarProcessor;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class DeleteUsersBulkCommand extends Command
{
    protected $signature = 'users:delete-bulk
                            {--execute : ลบจริง (ค่าเริ่มต้นคือ dry-run เท่านั้น)}
                            {--status=* : สถานะที่ลบ: active, inactive (ว่าง = โหมดโต้ตอบ)}
                            {--department=* : dep_id ตำแหน่ง/แผนก (ว่าง = โหมดโต้ตอบ)}
                            {--interactive : บังคับเลือกเงื่อนไขแบบโต้ตอบ}
                            {--limit= : จำกัดจำนวนที่ลบต่อครั้ง}
                            {--include-admin : อนุญาตลบบัญชีที่มีบทบาท Admin/System Admin (ค่าเริ่มต้นข้าม)}';

    protected $description = 'ลบพนักงานตามสถานะและตำแหน่ง/แผนก — รัน dry-run ก่อนเสมอจนกว่าจะใส่ --execute';

    public function handle(): int
    {
        if (! SchemaCache::hasTable('tb_user')) {
            $this->error('ไม่พบตาราง tb_user');

            return self::FAILURE;
        }

        $dryRun = ! $this->option('execute');
        $statuses = $this->normalizeStatuses($this->option('status'));
        $departments = $this->normalizeDepartments($this->option('department'));

        $needsInteractive = ! $this->option('no-interaction')
            && ($this->option('interactive') || ($statuses === null && $departments === null));

        if ($statuses === null || $departments === null) {
            if ($needsInteractive) {
                try {
                    [$statuses, $departments] = $this->promptFilters($statuses, $departments);
                } catch (\InvalidArgumentException $e) {
                    $this->error($e->getMessage());

                    return self::FAILURE;
                }
            } else {
                $this->error('ต้องระบุ --status และ --department (เลือกในฟอร์มหน้าเว็บหรือใส่ใน CLI)');

                return self::FAILURE;
            }
        }

        $users = $this->buildQuery($statuses, $departments)
            ->orderBy('uname')
            ->get();

        $limit = $this->option('limit');
        if ($limit !== null && $limit !== '') {
            $limit = max(1, (int) $limit);
            $users = $users->take($limit);
        }

        $this->printHeader($dryRun, $statuses, $departments);

        if ($users->isEmpty()) {
            $this->warn('ไม่พบพนักงานที่ตรงเงื่อนไข');

            return self::SUCCESS;
        }

        [$toDelete, $skipped] = $this->partitionDeletable($users);

        $this->displayUsersTable($toDelete, 'รายการที่จะลบ');
        if ($skipped->isNotEmpty()) {
            $this->newLine();
            $this->displayUsersTable($skipped, 'ข้าม (ไม่ลบ)', true);
        }

        $this->newLine();
        $this->line(sprintf(
            'สรุป: จะลบ <info>%d</info> รายการ · ข้าม <comment>%d</comment> รายการ',
            $toDelete->count(),
            $skipped->count()
        ));

        if ($dryRun) {
            $this->newLine();
            $this->info('โหมด DRY RUN — ยังไม่มีการลบข้อมูล');
            $this->line('เมื่อตรวจสอบแล้ว รันคำสั่งเดิมพร้อม <comment>--execute</comment> เพื่อลบจริง');

            return self::SUCCESS;
        }

        if ($toDelete->isEmpty()) {
            $this->warn('ไม่มีรายการที่ลบได้');

            return self::SUCCESS;
        }

        if ($this->input->isInteractive()) {
            if (! $this->confirm('ยืนยันลบ '.$toDelete->count().' รายการ? การกระทำนี้ย้อนกลับไม่ได้', false)) {
                $this->warn('ยกเลิกการลบ');

                return self::SUCCESS;
            }
        }

        $avatarProcessor = app(UserAvatarProcessor::class);
        $deleted = 0;
        $failed = 0;

        foreach ($toDelete as $user) {
            try {
                DB::transaction(function () use ($user, $avatarProcessor) {
                    $avatarProcessor->deleteForUserId((int) $user->id);
                    $user->roles()->detach();
                    if (SchemaCache::hasTable('tb_user_department')) {
                        DB::table('tb_user_department')->where('user_id', $user->id)->delete();
                    }
                    if (SchemaCache::hasTable('personal_access_tokens')) {
                        DB::table('personal_access_tokens')
                            ->where('tokenable_type', User::class)
                            ->where('tokenable_id', $user->id)
                            ->delete();
                    }
                    if (SchemaCache::hasTable('sessions')) {
                        DB::table('sessions')->where('user_id', $user->id)->delete();
                    }
                    $user->delete();
                });
                $deleted++;
                $this->line("  <fg=green>ลบแล้ว</> #{$user->id} {$user->uname}");
            } catch (\Throwable $e) {
                $failed++;
                $this->line("  <fg=red>ล้มเหลว</> #{$user->id} {$user->uname}: {$e->getMessage()}");
            }
        }

        $this->newLine();
        $this->info("ลบสำเร็จ {$deleted} รายการ".($failed > 0 ? " · ล้มเหลว {$failed} รายการ" : ''));

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @param  list<string>|null  $statuses
     * @param  list<string>|null  $departments
     * @return array{0: list<string>, 1: list<string>}
     */
    private function promptFilters(?array $statuses, ?array $departments): array
    {
        $this->newLine();
        $this->info('=== เลือกเงื่อนไขการลบพนักงาน ===');

        if ($statuses === null) {
            $statusPick = $this->choice(
                'สถานะที่จะลบ',
                [
                    'active' => 'ใช้งาน (inactive = 0)',
                    'inactive' => 'ระงับ (inactive = 1)',
                    'both' => 'ทั้งสองสถานะ',
                ],
                'both'
            );
            $statuses = $statusPick === 'both' ? ['active', 'inactive'] : [$statusPick];
        }

        if ($departments === null) {
            $depRows = Department::query()
                ->where('inactive', 0)
                ->orderBy('dep_name')
                ->get(['dep_id', 'dep_name']);

            $choices = ['*' => 'ทุกตำแหน่ง/แผนก'];
            foreach ($depRows as $dep) {
                $choices[(string) $dep->dep_id] = "{$dep->dep_id} - {$dep->dep_name}";
            }

            $depPick = $this->choice('ตำแหน่ง/แผนก', $choices, '*');
            $departments = $depPick === '*' ? ['*'] : [$depPick];

            if ($this->confirm('ต้องการเลือกหลายแผนกเพิ่มเติมหรือไม่?', false)) {
                $more = $this->ask('ใส่ dep_id คั่นด้วย comma (เช่น 01,02,03)');
                if (is_string($more) && trim($more) !== '') {
                    $departments = array_values(array_unique(array_merge(
                        $departments,
                        array_map('trim', explode(',', $more))
                    )));
                }
            }
        }

        return [$statuses, $departments];
    }

    /**
     * @param  array<int, string>|null  $raw
     * @return list<string>|null
     */
    private function normalizeStatuses(?array $raw): ?array
    {
        if ($raw === null || $raw === []) {
            return null;
        }

        $items = collect($raw)
            ->flatMap(fn ($v) => explode(',', (string) $v))
            ->map(fn ($v) => strtolower(trim($v)))
            ->filter()
            ->unique()
            ->values();

        if ($items->isEmpty()) {
            return null;
        }

        $allowed = ['active', 'inactive', 'both', 'all', '*'];
        foreach ($items as $item) {
            if (! in_array($item, $allowed, true)) {
                throw new \InvalidArgumentException("สถานะไม่รองรับ: {$item} (ใช้ active, inactive, both)");
            }
        }

        if ($items->contains(fn ($v) => in_array($v, ['both', 'all', '*'], true))) {
            return ['active', 'inactive'];
        }

        return $items->all();
    }

    /**
     * @param  array<int, string>|null  $raw
     * @return list<string>|null
     */
    private function normalizeDepartments(?array $raw): ?array
    {
        if ($raw === null || $raw === []) {
            return null;
        }

        $items = collect($raw)
            ->flatMap(fn ($v) => explode(',', (string) $v))
            ->map(fn ($v) => trim((string) $v))
            ->filter()
            ->unique()
            ->values();

        if ($items->isEmpty()) {
            return null;
        }

        if ($items->contains(fn ($v) => in_array($v, ['*', 'all'], true))) {
            return ['*'];
        }

        return $items->all();
    }

    /**
     * @param  list<string>  $statuses
     * @param  list<string>  $departments
     */
    private function buildQuery(array $statuses, array $departments): Builder
    {
        $query = User::query()->with(['department', 'departments', 'roles']);

        $inactiveValues = [];
        if (in_array('active', $statuses, true)) {
            $inactiveValues[] = 0;
        }
        if (in_array('inactive', $statuses, true)) {
            $inactiveValues[] = 1;
        }
        $inactiveValues = array_values(array_unique($inactiveValues));
        if ($inactiveValues !== []) {
            $query->whereIn('inactive', $inactiveValues);
        }

        if (! in_array('*', $departments, true)) {
            $query->where(function (Builder $q) use ($departments) {
                $q->whereIn('user_level', $departments);
                if (SchemaCache::hasTable('tb_user_department')) {
                    $q->orWhereExists(function ($sub) use ($departments) {
                        $sub->select(DB::raw(1))
                            ->from('tb_user_department')
                            ->whereColumn('tb_user_department.user_id', 'tb_user.id')
                            ->whereIn('tb_user_department.dep_id', $departments);
                    });
                }
            });
        }

        return $query;
    }

    /**
     * @param  list<string>  $statuses
     * @param  list<string>  $departments
     */
    private function printHeader(bool $dryRun, array $statuses, array $departments): void
    {
        $this->newLine();
        $this->line($dryRun
            ? '<fg=yellow>โหมด DRY RUN</> — แสดงรายการที่จะลบเท่านั้น'
            : '<fg=red>โหมดลบจริง</> — ข้อมูลจะถูกลบถาวร');
        $this->line('สถานะ: <info>'.implode(', ', $statuses).'</info>');
        $this->line('ตำแหน่ง/แผนก: <info>'.(in_array('*', $departments, true) ? 'ทั้งหมด' : implode(', ', $departments)).'</info>');
    }

    /**
     * @return array{0: Collection<int, User>, 1: Collection<int, User>}
     */
    private function partitionDeletable(Collection $users): array
    {
        $includeAdmin = (bool) $this->option('include-admin');
        $adminCount = User::countWebAdmins();

        $toDelete = collect();
        $skipped = collect();

        foreach ($users as $user) {
            $reason = $this->skipReason($user, $includeAdmin, $adminCount);
            if ($reason !== null) {
                $user->setAttribute('_skip_reason', $reason);
                $skipped->push($user);

                continue;
            }
            $toDelete->push($user);
        }

        return [$toDelete, $skipped];
    }

    private function skipReason(User $user, bool $includeAdmin, int $adminCount): ?string
    {
        if ($includeAdmin) {
            return null;
        }

        // user_level ใน tb_user = รหัสแผนก (dep_id) ไม่ใช่ระดับสิทธิ์ — ใช้บทบาท (roles) เท่านั้น
        if ($user->isAdmin()) {
            if ($adminCount <= 1) {
                return 'ผู้ดูแลระบบคนสุดท้าย';
            }

            return 'มีบทบาท Admin (ติ๊ก "รวมบัญชี Admin" หากต้องการลบ)';
        }

        return null;
    }

    /**
     * @param  Collection<int, User>  $users
     */
    private function displayUsersTable(Collection $users, string $title, bool $showReason = false): void
    {
        $this->newLine();
        $this->line("<comment>{$title}</comment> ({$users->count()} รายการ)");

        $rows = $users->map(function (User $user) use ($showReason) {
            $dept = $user->department?->dep_name
                ?? $user->departments->pluck('dep_name')->filter()->implode(', ');
            $row = [
                $user->id,
                $user->uname,
                $user->display_name,
                (int) $user->inactive === 0 ? 'ใช้งาน' : 'ระงับ',
                $user->user_level ?: '—',
                $dept ?: '—',
            ];
            if ($showReason) {
                $row[] = $user->getAttribute('_skip_reason') ?? '—';
            }

            return $row;
        })->all();

        $headers = ['ID', 'ยูสเซอร์', 'ชื่อ', 'สถานะ', 'แผนกหลัก', 'ชื่อแผนก'];
        if ($showReason) {
            $headers[] = 'เหตุผลที่ข้าม';
        }

        $this->table($headers, $rows);
    }
}
