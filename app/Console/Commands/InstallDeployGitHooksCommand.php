<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Point git at repo-managed hooks so `git pull` / `git commit` refresh deploy.json
 * (no separate deploy script required).
 */
final class InstallDeployGitHooksCommand extends Command
{
    protected $signature = 'deploy:install-git-hooks';

    protected $description = 'ตั้ง git hooksPath = scripts/git-hooks (อัปเดต deploy.json หลัง pull/commit)';

    public function handle(): int
    {
        $hooksDir = base_path('scripts/git-hooks');
        if (! is_dir($hooksDir)) {
            $this->error('ไม่พบ '.$hooksDir);

            return self::FAILURE;
        }

        foreach (['post-merge', 'post-commit'] as $hook) {
            $path = $hooksDir.DIRECTORY_SEPARATOR.$hook;
            if (! is_file($path)) {
                $this->error('ไม่พบ hook: '.$path);

                return self::FAILURE;
            }
            @chmod($path, 0755);
        }

        $relative = 'scripts/git-hooks';
        $result = \Illuminate\Support\Facades\Process::path(base_path())
            ->run(['git', 'config', 'core.hooksPath', $relative]);

        if (! $result->successful()) {
            $this->error('ตั้ง core.hooksPath ไม่สำเร็จ: '.$result->errorOutput());

            return self::FAILURE;
        }

        $this->info('ตั้ง core.hooksPath = '.$relative.' แล้ว');
        $this->line('หลังจากนี้: git pull → อัปเดต Source Code อัตโนมัติ (post-merge)');
        $this->line('            git commit → อัปเดตบนเครื่อง local (post-commit)');

        return self::SUCCESS;
    }
}
