<?php

namespace App\Services;

use App\Support\DeployManifest;
use Carbon\Carbon;

/**
 * ข้อมูล deploy สำหรับแสดงบน UI — อ่าน manifest / ไฟล์ .git / config (ไม่ shell git บน web)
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
        $workingTree = config('deploy.prefer_working_tree_head', true)
            ? DeployManifest::readWorkingTreeHead()
            : null;

        $source = 'unknown';
        $active = [];

        if ($workingTree !== null && $manifest !== null) {
            $manifestCommit = strtolower((string) ($manifest['commit'] ?? ''));
            $treeCommit = strtolower((string) $workingTree['commit']);
            if ($manifestCommit !== '' && $this->commitsMatch($manifestCommit, $treeCommit)) {
                $source = 'manifest';
                $active = $manifest;
            } else {
                // Pull แล้ว แต่ hook ไม่เขียน deploy.json — แสดง HEAD จริงจากไฟล์ .git
                $source = 'git-dir';
                $active = [
                    'branch' => $workingTree['branch'],
                    'commit' => $workingTree['commit'],
                    'commit_short' => $workingTree['commit_short'],
                    'commit_message' => (string) ($manifest['commit_message'] ?? ''),
                    'committed_at' => $manifest['committed_at'] ?? null,
                    'deployed_at' => $this->isoFromUnix($workingTree['head_mtime']),
                    'hostname' => (string) ($manifest['hostname'] ?? gethostname() ?: php_uname('n')),
                ];
            }
        } elseif ($workingTree !== null) {
            $source = 'git-dir';
            $active = [
                'branch' => $workingTree['branch'],
                'commit' => $workingTree['commit'],
                'commit_short' => $workingTree['commit_short'],
                'commit_message' => '',
                'committed_at' => null,
                'deployed_at' => $this->isoFromUnix($workingTree['head_mtime']),
                'hostname' => (string) (gethostname() ?: php_uname('n')),
            ];
        } elseif ($manifest !== null) {
            $source = 'manifest';
            $active = $manifest;
        } elseif ($this->hasCommitMeta($configFallback)) {
            $source = 'config';
            $active = $configFallback;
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
        if (in_array($source, ['manifest', 'git-dir'], true)) {
            $deployedAt = DeployManifest::parseTimestamp(
                isset($active['deployed_at'])
                    ? (string) $active['deployed_at']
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

    private function commitsMatch(string $a, string $b): bool
    {
        if ($a === $b) {
            return true;
        }

        $min = min(strlen($a), strlen($b));

        return $min >= 7 && strncmp($a, $b, $min) === 0;
    }

    private function isoFromUnix(?int $timestamp): ?string
    {
        if ($timestamp === null || $timestamp <= 0) {
            return null;
        }

        return Carbon::createFromTimestamp($timestamp, config('app.timezone'))->toIso8601String();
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
