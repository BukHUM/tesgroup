<?php

namespace App\Services;

use App\Support\DeployManifest;
use Carbon\Carbon;

/**
 * ข้อมูล deploy สำหรับแสดงบน UI — อ่าน manifest หรือ fallback จาก Git / .env
 */
class DeployInfoService
{
    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        $manifest = DeployManifest::read();
        $fromGit = $manifest === null ? DeployManifest::collectFromGit() : [];
        $env = (string) config('app.env');
        $envLabel = (string) (config('deploy.env_label') ?: $env);

        $branch = (string) ($manifest['branch'] ?? $fromGit['branch'] ?? env('DEPLOY_GIT_BRANCH', ''));
        $commitShort = (string) ($manifest['commit_short'] ?? $fromGit['commit_short'] ?? env('DEPLOY_GIT_COMMIT_SHORT', ''));
        $commitFull = (string) ($manifest['commit'] ?? $fromGit['commit'] ?? env('DEPLOY_GIT_COMMIT', ''));
        $commitMessage = (string) ($manifest['commit_message'] ?? $fromGit['commit_message'] ?? env('DEPLOY_GIT_COMMIT_MESSAGE', ''));

        $committedAt = DeployManifest::parseTimestamp(
            isset($manifest['committed_at']) ? (string) $manifest['committed_at'] : ($fromGit['committed_at'] ?? env('DEPLOY_GIT_COMMITTED_AT'))
        );
        $deployedAt = DeployManifest::parseTimestamp(
            isset($manifest['deployed_at']) ? (string) $manifest['deployed_at'] : (env('DEPLOY_GIT_DEPLOYED_AT') ?: null)
        );

        $hostname = (string) ($manifest['hostname'] ?? $fromGit['hostname'] ?? gethostname() ?: php_uname('n'));
        $hasCommit = $commitShort !== '' || $commitFull !== '';

        $source = $manifest !== null ? 'manifest' : ($hasCommit ? 'git' : 'unknown');

        return [
            'available' => $hasCommit,
            'source' => $source,
            'env' => $env,
            'env_label' => $envLabel,
            'env_badge_class' => $this->envBadgeClass($envLabel),
            'branch' => $branch !== '' ? $branch : '—',
            'commit_short' => $commitShort !== '' ? $commitShort : '—',
            'commit_full' => $commitFull,
            'commit_message' => $commitMessage,
            'committed_at' => $committedAt,
            'committed_at_label' => $this->formatTimestamp($committedAt),
            'deployed_at' => $deployedAt,
            'deployed_at_label' => $this->formatTimestamp($deployedAt),
            'hostname' => $hostname,
            'label_short' => $hasCommit
                ? trim($branch.'@'.$commitShort, '@')
                : '—',
            'app_version' => (string) config('app.version', '1.0.0'),
        ];
    }

    private function envBadgeClass(string $envLabel): string
    {
        $key = strtolower($envLabel);

        if (in_array($key, ['production', 'prod'], true)) {
            return 'bg-emerald-100 text-emerald-800';
        }

        if (str_contains($key, 'stag') || in_array($key, ['uat', 'demo'], true)) {
            return 'bg-amber-100 text-amber-900';
        }

        if (in_array($key, ['local', 'development', 'dev'], true)) {
            return 'bg-sky-100 text-sky-800';
        }

        return 'bg-gray-100 text-gray-800';
    }

    private function formatTimestamp(?Carbon $at): string
    {
        if ($at === null) {
            return '—';
        }

        return $at->format('d/m/Y H:i');
    }
}
