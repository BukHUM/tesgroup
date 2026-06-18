<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class UserImportMatcher
{
    /**
     * @param  array{user_code?: ?string, uname?: ?string, full_name?: ?string}  $entry
     * @return object{id: int|string, uname: ?string, full_name: ?string, user_level: ?string}|null
     */
    public function findUser(array $entry): ?object
    {
        $uname = UserIdentifierNormalizer::uname($entry['uname'] ?? '');
        $userCode = UserIdentifierNormalizer::userCode($entry['user_code'] ?? null);
        $fullName = trim((string) ($entry['full_name'] ?? ''));

        if ($uname !== '') {
            $matched = $this->pickSingleMatch(
                $this->candidatesByUname($uname),
                $fullName,
            );
            if ($matched !== null) {
                return $matched;
            }
        }

        if ($userCode !== null) {
            $matched = $this->pickSingleMatch(
                $this->candidatesByUserCode($userCode),
                $fullName,
            );
            if ($matched !== null) {
                return $matched;
            }
        }

        if ($fullName !== '') {
            return $this->pickSingleMatch(
                $this->candidatesByFullName($fullName),
                $fullName,
            );
        }

        return null;
    }

    /**
     * @param  array{user_code?: ?string, uname?: ?string, full_name?: ?string}  $entry
     */
    public function hasMultipleCandidates(array $entry): bool
    {
        $uname = UserIdentifierNormalizer::uname($entry['uname'] ?? '');
        $userCode = UserIdentifierNormalizer::userCode($entry['user_code'] ?? null);
        $fullName = trim((string) ($entry['full_name'] ?? ''));

        if ($uname !== '') {
            $byUname = $this->candidatesByUname($uname);
            if ($byUname->count() > 1 && $this->pickSingleMatch($byUname, $fullName) === null) {
                return true;
            }
        }

        if ($userCode !== null) {
            $byCode = $this->candidatesByUserCode($userCode);
            if ($byCode->count() > 1 && $this->pickSingleMatch($byCode, $fullName) === null) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  Collection<int, object>  $candidates
     * @return object{id: int|string, uname: ?string, full_name: ?string, user_level: ?string}|null
     */
    private function pickSingleMatch(Collection $candidates, string $fullName): ?object
    {
        if ($candidates->isEmpty()) {
            return null;
        }

        if ($candidates->count() === 1) {
            return $candidates->first();
        }

        if ($fullName === '') {
            return null;
        }

        $named = $candidates
            ->filter(fn ($user) => $this->namesMatch($user->full_name ?? null, $fullName))
            ->values();

        return $named->count() === 1 ? $named->first() : null;
    }

    /**
     * @return Collection<int, object>
     */
    private function candidatesByUname(string $uname): Collection
    {
        return DB::table('tb_user')
            ->whereRaw('UPPER(TRIM(uname)) = ?', [$uname])
            ->orderBy('inactive')
            ->orderBy('id')
            ->get(['id', 'uname', 'full_name', 'user_level']);
    }

    /**
     * @return Collection<int, object>
     */
    private function candidatesByUserCode(string $userCode): Collection
    {
        return DB::table('tb_user')
            ->where('user_code', $userCode)
            ->orderBy('inactive')
            ->orderBy('id')
            ->get(['id', 'uname', 'full_name', 'user_level']);
    }

    /**
     * @return Collection<int, object>
     */
    private function candidatesByFullName(string $fullName): Collection
    {
        $normalized = $this->normalizePersonName($fullName);
        if ($normalized === '') {
            return collect();
        }

        return DB::table('tb_user')
            ->where('inactive', 0)
            ->orderBy('id')
            ->get(['id', 'uname', 'full_name', 'user_level'])
            ->filter(fn ($user) => $this->namesMatch($user->full_name ?? null, $fullName))
            ->values();
    }

    public function namesMatch(?string $left, ?string $right): bool
    {
        $a = $this->normalizePersonName($left);
        $b = $this->normalizePersonName($right);

        if ($a === '' || $b === '') {
            return false;
        }

        return $a === $b
            || str_contains($a, $b)
            || str_contains($b, $a);
    }

    private function normalizePersonName(?string $name): string
    {
        $name = trim((string) $name);
        $name = preg_replace('/\s+/u', '', $name) ?? '';
        $name = preg_replace('/^(นางสาว|นาย|นาง|น\.ส\.|น\.)/u', '', $name) ?? '';

        return $name;
    }
}
