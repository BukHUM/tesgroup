<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\UserEmployeeQrService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class BackfillEmployeeQrCommand extends Command
{
    protected $signature = 'users:backfill-employee-qr
                            {--execute : บันทึก qrcode จริง (ค่าเริ่มต้นคือ dry-run)}
                            {--mobile-only : เฉพาะบทบาทที่ allow_mobile_login}
                            {--limit= : จำกัดจำนวนต่อครั้ง}
                            {--inactive : รวมพนักงานที่ถูกระงับด้วย}';

    protected $description = 'สร้างรหัส QR (EMP-{รหัสพนักงาน}) ให้พนักงานที่ยังไม่มี qrcode — รัน dry-run ก่อนเสมอ';

    public function handle(UserEmployeeQrService $qrService): int
    {
        if (! Schema::hasTable('tb_user') || ! Schema::hasColumn('tb_user', 'qrcode')) {
            $this->error('ไม่พบคอลัมน์ tb_user.qrcode');

            return self::FAILURE;
        }

        $dryRun = ! $this->option('execute');
        $mobileOnly = (bool) $this->option('mobile-only');
        $includeInactive = (bool) $this->option('inactive');

        $query = User::query()
            ->where(function ($q) {
                $q->whereNull('qrcode')->orWhere('qrcode', '');
            })
            ->whereNotNull('user_code')
            ->where('user_code', '!=', '')
            ->orderBy('id');

        if (! $includeInactive) {
            $query->where('inactive', 0);
        }

        if ($mobileOnly) {
            $query->whereHas('roles', function ($q) {
                $q->where('inactive', 0)
                    ->where(function ($rq) {
                        $rq->where('allow_mobile_login', true)
                            ->orWhereNull('allow_mobile_login');
                    });
            });
        }

        $limit = $this->option('limit');
        if ($limit !== null && $limit !== '') {
            $query->limit(max(1, (int) $limit));
        }

        $users = $query->get();

        $this->info($dryRun ? '[DRY-RUN]' : '[EXECUTE]');
        $this->line('เงื่อนไข: '.($mobileOnly ? 'เฉพาะ mobile login' : 'ทุกบทบาท')
            .' · '.($includeInactive ? 'รวมระงับ' : 'เฉพาะใช้งาน'));

        if ($users->isEmpty()) {
            $this->warn('ไม่พบพนักงานที่ต้องสร้าง QR (ต้องมีรหัสพนักงานและยังไม่มี qrcode)');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'uname', 'ชื่อ', 'รหัสพนักงาน'],
            $users->map(fn (User $u) => [
                $u->id,
                $u->uname,
                $u->full_name ?: '—',
                $u->user_code ?: '—',
            ])->all()
        );

        if ($dryRun) {
            $this->newLine();
            $this->comment('จะสร้าง QR ให้ '.$users->count().' รายการ — ใส่ --execute เพื่อบันทึก');

            return self::SUCCESS;
        }

        $ok = 0;
        $fail = 0;

        foreach ($users as $user) {
            try {
                $code = $qrService->assignIfEmpty($user);
                $this->line("✓ #{$user->id} {$user->uname} → {$code}");
                $ok++;
            } catch (\Throwable $e) {
                $this->error("✗ #{$user->id} {$user->uname}: ".$e->getMessage());
                $fail++;
            }
        }

        $this->newLine();
        $this->info("สำเร็จ {$ok} · ล้มเหลว {$fail}");

        return $fail > 0 ? self::FAILURE : self::SUCCESS;
    }
}
