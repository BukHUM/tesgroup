<?php

namespace App\Services;

use App\Support\SchemaCache;

use App\Models\ParentZone;
use App\Support\UserIdentifierNormalizer;
use App\Support\UserImportMatcher;
use Illuminate\Support\Facades\DB;

class UserWorkRouteTransferService
{
    public function __construct(
        protected UserImportMatcher $importMatcher = new UserImportMatcher,
    ) {}
    public function exportPayload(): array
    {
        return $this->exportPayloadForUserIds(null);
    }

    /**
     * @param  list<int>|null  $userIds  null = ผู้ใช้ที่ใช้งานทั้งหมดที่มีรหัสพนักงาน
     * @return array{
     *   exported_at: string,
     *   route_count: int,
     *   users: list<array{user_code: string, uname: ?string, full_name: ?string, user_level: ?string, route_ids: list<int>, route_codes: list<string>}>
     * }
     */
    public function exportPayloadForUserIds(?array $userIds): array
    {
        if (! SchemaCache::hasTable('tb_user_parent_zone') || ! SchemaCache::hasTable('tb_user')) {
            return [
                'exported_at' => now()->toIso8601String(),
                'route_count' => 0,
                'users' => [],
            ];
        }

        $routeLabels = ParentZone::query()
            ->routes()
            ->active()
            ->get(['id', 'parent_zone_code'])
            ->keyBy('id');

        $query = DB::table('tb_user_parent_zone as up')
            ->join('tb_user as u', 'u.id', '=', 'up.user_id')
            ->where('u.inactive', 0)
            ->whereNotNull('u.user_code')
            ->where('u.user_code', '!=', '')
            ->orderBy('u.user_code')
            ->orderBy('up.parent_zone_id');

        if ($userIds !== null) {
            $userIds = array_values(array_unique(array_map('intval', $userIds)));
            if ($userIds === []) {
                return [
                    'exported_at' => now()->toIso8601String(),
                    'route_count' => ParentZone::query()->routes()->active()->count(),
                    'users' => [],
                ];
            }

            $query->whereIn('u.id', $userIds);
        }

        $rows = $query->get([
            'u.user_code',
            'u.uname',
            'u.full_name',
            'u.user_level',
            'up.parent_zone_id',
        ]);

        $users = [];
        foreach ($rows as $row) {
            $code = UserIdentifierNormalizer::userCode($row->user_code ?? null);
            if ($code === null) {
                continue;
            }

            $routeId = (int) $row->parent_zone_id;
            $route = $routeLabels->get($routeId);
            $routeCode = trim((string) ($route?->parent_zone_code ?? ''));
            if ($routeCode === '') {
                continue;
            }

            if (! isset($users[$code])) {
                $users[$code] = [
                    'user_code' => $code,
                    'uname' => $row->uname !== null ? (string) $row->uname : null,
                    'full_name' => $row->full_name !== null ? (string) $row->full_name : null,
                    'user_level' => $row->user_level !== null ? (string) $row->user_level : null,
                    'route_codes' => [],
                    'route_ids' => [],
                ];
            }

            if (! in_array($routeCode, $users[$code]['route_codes'], true)) {
                $users[$code]['route_codes'][] = $routeCode;
                $users[$code]['route_ids'][] = $routeId;
            }
        }

        foreach ($users as &$user) {
            sort($user['route_codes']);
            sort($user['route_ids']);
        }
        unset($user);

        return [
            'exported_at' => now()->toIso8601String(),
            'route_count' => ParentZone::query()->routes()->active()->count(),
            'users' => array_values($users),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *   planned: list<array<string, mixed>>,
     *   not_found: int,
     *   skipped_no_routes: int,
     *   skipped_same: int,
     *   skipped_ambiguous: int,
     *   unresolved_routes: int
     * }
     */
    public function buildImportPlan(array $payload, bool $onlyChanged = true): array
    {
        $validRouteIds = ParentZone::query()->routes()->active()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $validRouteSet = array_fill_keys($validRouteIds, true);
        $routeIdByCode = $this->routeIdByCodeMap();

        $planned = [];
        $notFound = 0;
        $skippedNoRoutes = 0;
        $skippedSame = 0;
        $skippedAmbiguous = 0;
        $unresolvedRoutes = 0;

        $entries = $payload['users'] ?? [];
        if (! is_array($entries)) {
            return [
                'planned' => [],
                'not_found' => 0,
                'skipped_no_routes' => 0,
                'skipped_same' => 0,
                'skipped_ambiguous' => 0,
                'unresolved_routes' => 0,
            ];
        }

        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $user = $this->importMatcher->findUser($entry);
            if ($user === null) {
                if ($this->importMatcher->hasMultipleCandidates($entry)) {
                    $skippedAmbiguous++;
                } else {
                    $notFound++;
                }

                continue;
            }

            [$routeIds, $missingRouteCodes] = $this->resolveRouteIdsFromEntry($entry, $routeIdByCode, $validRouteSet);
            $unresolvedRoutes += count($missingRouteCodes);

            if ($routeIds === []) {
                $skippedNoRoutes++;

                continue;
            }

            $userId = (int) $user->id;
            $code = UserIdentifierNormalizer::userCode($entry['user_code'] ?? null)
                ?? UserIdentifierNormalizer::uname($entry['uname'] ?? '');
            $current = DB::table('tb_user_parent_zone')
                ->where('user_id', $userId)
                ->pluck('parent_zone_id')
                ->map(fn ($id) => (int) $id)
                ->filter(fn ($id) => isset($validRouteSet[$id]))
                ->values()
                ->all();
            sort($current);
            $proposed = $routeIds;
            sort($proposed);

            if ($onlyChanged && $current === $proposed) {
                $skippedSame++;

                continue;
            }

            $planned[] = [
                'user_id' => $userId,
                'user_code' => $code,
                'uname' => (string) ($user->uname ?? ''),
                'full_name' => (string) ($user->full_name ?? ''),
                'from_routes' => $current,
                'to_routes' => $proposed,
                'missing_route_codes' => $missingRouteCodes,
            ];
        }

        return [
            'planned' => $planned,
            'not_found' => $notFound,
            'skipped_no_routes' => $skippedNoRoutes,
            'skipped_same' => $skippedSame,
            'skipped_ambiguous' => $skippedAmbiguous,
            'unresolved_routes' => $unresolvedRoutes,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $planned
     * @return array{users: int, links: int}
     */
    public function applyImportPlan(array $planned): array
    {
        if ($planned === [] || ! SchemaCache::hasTable('tb_user_parent_zone')) {
            return ['users' => 0, 'links' => 0];
        }

        $now = now();
        $users = 0;
        $links = 0;

        DB::transaction(function () use ($planned, $now, &$users, &$links) {
            foreach ($planned as $item) {
                $userId = (int) $item['user_id'];
                $routeIds = array_map('intval', $item['to_routes'] ?? []);

                DB::table('tb_user_parent_zone')->where('user_id', $userId)->delete();

                foreach ($routeIds as $routeId) {
                    DB::table('tb_user_parent_zone')->insert([
                        'user_id' => $userId,
                        'parent_zone_id' => $routeId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $links++;
                }

                if ($routeIds !== []) {
                    $users++;
                }
            }
        });

        return ['users' => $users, 'links' => $links];
    }

    /**
     * @return array<string, int>
     */
    private function routeIdByCodeMap(): array
    {
        $map = [];
        foreach (ParentZone::query()->routes()->active()->get() as $route) {
            $id = (int) $route->id;
            $code = trim((string) ($route->parent_zone_code ?? ''));
            if ($code !== '') {
                $map[$code] = $id;
            }

            $label = $route->routeCodeLabel();
            if ($label !== '—') {
                $map[$label] = $id;
                $this->addRouteAlias($map, $label, $id);
            }
        }

        return $map;
    }

    /**
     * @param  array<string, int>  $map
     */
    private function addRouteAlias(array &$map, string $label, int $id): void
    {
        if (preg_match('/^สาย\s+(.+)$/u', $label, $matches) === 1) {
            $suffix = trim((string) ($matches[1] ?? ''));
            if ($suffix !== '') {
                $map[$suffix] = $id;
                $map['สาย'.$suffix] = $id;
            }
        }
    }

    /**
     * @param  array<string, mixed>  $entry
     * @param  array<string, int>  $routeIdByCode
     * @param  array<int, true>  $validRouteSet
     * @return array{0: list<int>, 1: list<string>}
     */
    private function resolveRouteIdsFromEntry(array $entry, array $routeIdByCode, array $validRouteSet): array
    {
        $ids = [];
        $missing = [];

        $codes = $entry['route_codes'] ?? [];
        if (is_array($codes)) {
            foreach ($codes as $code) {
                $key = trim((string) $code);
                if ($key === '') {
                    continue;
                }

                $routeId = $this->lookupRouteId($key, $routeIdByCode);
                if ($routeId === null || ! isset($validRouteSet[$routeId])) {
                    $missing[] = $key;

                    continue;
                }

                $ids[] = $routeId;
            }
        }

        if ($ids === []) {
            $ids = $this->normalizeRouteIds($entry['route_ids'] ?? [], $validRouteSet);
        }

        sort($ids);

        return [array_values(array_unique($ids)), $missing];
    }

    /**
     * @param  array<string, int>  $routeIdByCode
     */
    private function lookupRouteId(string $label, array $routeIdByCode): ?int
    {
        if (isset($routeIdByCode[$label])) {
            return (int) $routeIdByCode[$label];
        }

        $candidates = [$label];
        if (preg_match('/^สาย\s+(.+)$/u', $label, $matches) === 1) {
            $candidates[] = trim((string) ($matches[1] ?? ''));
            $candidates[] = 'สาย'.trim((string) ($matches[1] ?? ''));
        } else {
            $candidates[] = 'สาย '.$label;
            $candidates[] = 'สาย'.$label;
        }

        foreach ($candidates as $candidate) {
            if ($candidate !== '' && isset($routeIdByCode[$candidate])) {
                return (int) $routeIdByCode[$candidate];
            }
        }

        return null;
    }

    /**
     * @param  mixed  $raw
     * @param  array<int, true>  $validRouteSet
     * @return list<int>
     */
    private function normalizeRouteIds(mixed $raw, array $validRouteSet): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $ids = [];
        foreach ($raw as $value) {
            $id = (int) $value;
            if ($id > 0 && isset($validRouteSet[$id])) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }
}
