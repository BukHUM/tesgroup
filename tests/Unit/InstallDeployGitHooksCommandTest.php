<?php

declare(strict_types=1);

namespace Tests\Unit;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

final class InstallDeployGitHooksCommandTest extends TestCase
{
    public function test_install_writes_php_cli_path_and_sets_hooks_path(): void
    {
        $phpCli = base_path('scripts/git-hooks/.php-cli');
        $backup = is_file($phpCli) ? (string) file_get_contents($phpCli) : null;

        try {
            $this->artisan('deploy:install-git-hooks')
                ->assertSuccessful();

            $this->assertFileExists($phpCli);
            $written = trim(str_replace("\r", '', (string) file_get_contents($phpCli)));
            $this->assertSame(PHP_BINARY, $written);

            $hooksPath = trim((string) shell_exec('git config --get core.hooksPath'));
            $this->assertSame('scripts/git-hooks', $hooksPath);
        } finally {
            if ($backup === null) {
                if (is_file($phpCli)) {
                    File::delete($phpCli);
                }
            } else {
                File::put($phpCli, $backup);
            }
        }
    }
}
