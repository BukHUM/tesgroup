<?php

namespace App\Console\Commands;

use App\Support\DeployManifest;
use Illuminate\Console\Command;

class WriteDeployManifestCommand extends Command
{
    protected $signature = 'deploy:write-manifest
                            {--from-git : บังคับอ่านจาก Git แม้มีไฟล์เดิม}';

    protected $description = 'บันทึก branch/commit/deploy time ลง storage/app/deploy.json (หลัง git pull/commit หรือเรียกจาก git hooks)';

    public function handle(): int
    {
        if (! is_dir(base_path('.git'))) {
            $this->error('ไม่พบ .git — รันบนเครื่องที่มี repository หรือตั้งค่า DEPLOY_GIT_* ใน .env');

            return self::FAILURE;
        }

        $data = DeployManifest::writeFromGit();

        $this->info('บันทึก deploy manifest แล้ว: '.($data['branch'] ?? '?').'@'.($data['commit_short'] ?? '?'));
        $this->line('ไฟล์: '.DeployManifest::path());

        return self::SUCCESS;
    }
}
