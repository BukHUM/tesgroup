<?php

namespace App\Services;

use App\Support\DeployManifest;
use Carbon\Carbon;

/**
 * ข้อมูล deploy สำหรับแสดงบน UI — อ่าน manifest / config เท่านั้น (ไม่ shell git บน web request)
 */
class DeployInfoService
{
    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        $manifest = DeployManifest::read();
        $configFallback = $this->configFallback();

        if ($manifest !== null) {
            $source = 'manifest';
            $active = $manifest;
        } elseif ($this->hasCommitMeta($configFallback)) {
            $source = 'config';
            $active = $configFallback;
        } else {
            $source = 'unknown';
            $active = [];
        }

        $env = (string) config('app.env');
        $envLabel = (string) (config('deploy.env_label') ?: $env);

        $branch = (string) ($active['branch'] ?? $configFallback['branch'] ?? '');
        $commitShort = (string) ($active['commit_short'] ?? $configFallback['commit_short'] ?? '');
        $commitFull = (string) ($active['commit'] ?? $configFallback['commit'] ?? '');
        $commitMessage = (string) ($active['commit_message'] ?? $configFallback['commit_message'] ?? '');

        $committedAtRaw = isset($active['committed_at'])
            ? (string) $active['committed_at']
            : ($configFallback['committed_at'] ?? null);
        $committedAt = DeployManifest::parseTimestamp(
            is_string($committedAtRaw) ? $committedAtRaw : null
        );

        $deployedAt = null;
        if ($source === 'manifest') {
            $deployedAt = DeployManifest::parseTimestamp(
                isset($manifest['deployed_at'])
                    ? (string) $manifest['deployed_at']
                    : (is_string($configFallback['deployed_at'] ?? null) ? $configFallback['deployed_at'] : null)
            );
        }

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
     * @return array<string, mixed>
     */
    private function configFallback(): array
    {
        $git = config('deploy.git', []);

        return is_array($git) ? $git : [];
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    private function hasCommitMeta(array $meta): bool
    {
        return trim((string) ($meta['commit_short'] ?? '')) !== ''
            || trim((string) ($meta['commit'] ?? '')) !== '';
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
