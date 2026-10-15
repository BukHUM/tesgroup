<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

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

        $required = [
            'run-write-manifest.sh',
            'post-merge',
            'post-commit',
            'post-checkout',
            'run-write-manifest.cmd',
            'post-merge.cmd',
            'post-commit.cmd',
        ];

        foreach ($required as $hook) {
            $path = $hooksDir.DIRECTORY_SEPARATOR.$hook;
            if (! is_file($path)) {
                $this->error('ไม่พบ hook: '.$path);

                return self::FAILURE;
            }
            @chmod($path, 0755);
        }

        $phpBinary = PHP_BINARY;
        if ($phpBinary === '' || ! is_file($phpBinary)) {
            $this->error('หา PHP_BINARY ไม่เจอ — รันคำสั่งนี้ด้วย php ที่ใช้บนเซิร์ฟเวอร์');

            return self::FAILURE;
        }

        $phpCliPath = $hooksDir.DIRECTORY_SEPARATOR.'.php-cli';
        File::put($phpCliPath, $phpBinary.PHP_EOL);
        $this->line('บันทึก PHP สำหรับ hook: '.$phpBinary);

        $relative = 'scripts/git-hooks';
        $result = Process::path(base_path())
            ->run(['git', 'config', 'core.hooksPath', $relative]);

        if (! $result->successful()) {
            $this->error('ตั้ง core.hooksPath ไม่สำเร็จ: '.$result->errorOutput());

            return self::FAILURE;
        }

        $write = $this->call('deploy:write-manifest');
        if ($write !== self::SUCCESS) {
            $this->warn('ตั้ง hook แล้ว แต่เขียน deploy.json ไม่สำเร็จ — ตรวจ storage/logs/deploy-manifest-hook.log');
        }

        $this->info('ตั้ง core.hooksPath = '.$relative.' แล้ว');
        $this->line('หลังจากนี้: git pull → post-merge / post-checkout เขียน deploy.json');
        $this->line('            git commit → post-commit เขียนบนเครื่อง local');
        $this->line('ถ้า badge ไม่อัปเดต: ดู storage/logs/deploy-manifest-hook.log');

        return self::SUCCESS;
    }
}
