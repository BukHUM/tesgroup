<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class SyncLegacyUserProfileCommand extends Command
{
    protected $signature = 'users:sync-legacy-profile
                            {--execute : บันทึกทั้งแผนกและสายงานจริง (ค่าเริ่มต้นคือ dry-run)}
                            {--csv= : path CSV tb_user (ขั้นที่ 1)}
                            {--user-id= : จำกัด user id}
                            {--force-levels : อัปเดตแผนกแม้ตรงกับ CSV แล้ว}
                            {--force-routes : อัปเดตสายงานแม้ตรงกับที่คำนวณได้แล้ว}
                            {--only-missing-routes : เติมสายงานเฉพาะที่ยังไม่มี (ไม่ลบของเดิม)}
                            {--include-inactive : รวม user inactive ในขั้นสายงาน}';

    protected $description = 'ซิงค์โปรไฟล์พนักงานจาก legacy: (1) แผนกจาก CSV (2) สายงานจากประวัติงาน';

    public function handle(): int
    {
        $execute = (bool) $this->option('execute');
        $userId = $this->option('user-id');

        $this->info('ขั้นที่ 1/2 — ซิงค์แผนก (user_level) จาก CSV');
        $levelArgs = [];
        if ($execute) {
            $levelArgs['--execute'] = true;
            $levelArgs['--no-interaction'] = true;
        }
        if ($this->option('csv')) {
            $levelArgs['--csv'] = $this->option('csv');
        }
        if ($userId !== null) {
            $levelArgs['--user-id'] = $userId;
        }
        if ($this->option('force-levels')) {
            $levelArgs['--force'] = true;
        }

        $levelExit = Artisan::call('users:sync-legacy-levels', $levelArgs);
        $this->output->write(Artisan::output());
        if ($levelExit !== self::SUCCESS) {
            return $levelExit;
        }

        $this->newLine();
        $this->info('ขั้นที่ 2/2 — อนุมานสายงานจาก transaction/สัญญา');

        $routeArgs = [];
        if ($execute) {
            $routeArgs['--execute'] = true;
            $routeArgs['--no-interaction'] = true;
        }
        if ($userId !== null) {
            $routeArgs['--user-id'] = $userId;
        }
        if ($this->option('force-routes')) {
            $routeArgs['--force'] = true;
        }
        if ($this->option('csv')) {
            $routeArgs['--csv'] = $this->option('csv');
        }
        if ($this->option('only-missing-routes')) {
            $routeArgs['--only-missing'] = true;
        }
        if ($this->option('include-inactive')) {
            $routeArgs['--include-inactive'] = true;
        }

        $routeExit = Artisan::call('users:sync-legacy-routes', $routeArgs);
        $this->output->write(Artisan::output());

        return $routeExit;
    }
}
