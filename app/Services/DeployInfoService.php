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
        $liveGit = DeployManifest::readGitHead();
        $hasLiveGit = ($liveGit['commit'] ?? '') !== '';

        if ($hasLiveGit && ($manifest === null || $this->manifestIsStale($manifest, $liveGit))) {
            $source = 'git';
            $active = $liveGit;
        } elseif ($manifest !== null) {
            $source = 'manifest';
            $active = $manifest;
        } else {
            $source = 'unknown';
            $active = [];
        }

        $env = (string) config('app.env');
        $envLabel = (string) (config('deploy.env_label') ?: $env);

        $branch = (string) ($active['branch'] ?? env('DEPLOY_GIT_BRANCH', ''));
        $commitShort = (string) ($active['commit_short'] ?? env('DEPLOY_GIT_COMMIT_SHORT', ''));
        $commitFull = (string) ($active['commit'] ?? env('DEPLOY_GIT_COMMIT', ''));
        $commitMessage = (string) ($active['commit_message'] ?? env('DEPLOY_GIT_COMMIT_MESSAGE', ''));

        $committedAt = DeployManifest::parseTimestamp(
            isset($active['committed_at']) ? (string) $active['committed_at'] : env('DEPLOY_GIT_COMMITTED_AT')
        );
        $deployedAt = $source === 'manifest'
            ? DeployManifest::parseTimestamp(
                isset($manifest['deployed_at']) ? (string) $manifest['deployed_at'] : (env('DEPLOY_GIT_DEPLOYED_AT') ?: null)
            )
            : null;

        $hostname = (string) ($active['hostname'] ?? gethostname() ?: php_uname('n'));
        $hasCommit = $commitShort !== '' || $commitFull !== '';

        return [
            'available' => $hasCommit,
            'source' => $hasCommit ? $source : 'unknown',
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
            'app_version' => (string) config('app.version', '1.0.2'),
            'app_build' => (string) config('app.build', '5'),
        ];
    }

    /**
     * @param  array<string, mixed>  $manifest
     * @param  array<string, mixed>  $liveGit
     */
    private function manifestIsStale(array $manifest, array $liveGit): bool
    {
        $manifestCommit = (string) ($manifest['commit'] ?? '');
        $liveCommit = (string) ($liveGit['commit'] ?? '');

        return $manifestCommit !== '' && $liveCommit !== '' && $manifestCommit !== $liveCommit;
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
