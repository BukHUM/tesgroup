<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * แมป user id จาก transaction/สัญญา (มักเป็น legacy id) → tb_user.id ปัจจุบัน
 * ใช้ user_code / uname / old_uid จาก CSV และข้อมูลใน DB
 */
final class LegacyUserIdMapper
{
    /** @var array<int, int> */
    private array $legacyToCurrent = [];

    /** @var array<int, true> */
    private array $existingUserIds = [];

    /** @var array<string, int> */
    private array $byUserCode = [];

    /** @var array<string, int> */
    private array $byUname = [];

    /** @var array<string, int> */
    private array $byOldUid = [];

    /** @var array<string, int> */
    private array $indexInactive = [];

    public function warm(?string $csvPath = null): void
    {
        $this->legacyToCurrent = [];
        $this->existingUserIds = [];
        $this->byUserCode = [];
        $this->byUname = [];
        $this->byOldUid = [];
        $this->indexInactive = [];

        if (! Schema::hasTable('tb_user')) {
            return;
        }

        foreach (DB::table('tb_user')->select('id', 'uname', 'user_code', 'old_uid', 'inactive')->orderBy('id')->cursor() as $row) {
            $id = (int) $row->id;
            if ($id <= 0) {
                continue;
            }

            $this->existingUserIds[$id] = true;
            $this->legacyToCurrent[$id] = $id;

            $code = UserIdentifierNormalizer::userCode($row->user_code ?? null);
            if ($code !== null) {
                $this->rememberIndex($this->byUserCode, 'code:'.$code, $code, $id, (int) ($row->inactive ?? 0));
            }

            $uname = UserIdentifierNormalizer::uname($row->uname ?? null);
            if ($uname !== '') {
                $this->rememberIndex($this->byUname, 'uname:'.$uname, $uname, $id, (int) ($row->inactive ?? 0));
            }

            $oldUid = $this->normalizeOldUid($row->old_uid ?? null);
            if ($oldUid !== null) {
                $this->rememberIndex($this->byOldUid, 'old:'.$oldUid, $oldUid, $id, (int) ($row->inactive ?? 0));
            }
        }

        if ($csvPath !== null && is_file($csvPath)) {
            $this->mapFromCsv($csvPath);
        }
    }

    public function resolve(int $rawUserId): ?int
    {
        if ($rawUserId <= 0) {
            return null;
        }

        if (isset($this->legacyToCurrent[$rawUserId])) {
            return $this->legacyToCurrent[$rawUserId];
        }

        if (isset($this->existingUserIds[$rawUserId])) {
            return $rawUserId;
        }

        return null;
    }

    /**
     * @return array{mapped_legacy_ids: int, db_users: int}
     */
    public function stats(): array
    {
        $mappedLegacy = 0;
        foreach ($this->legacyToCurrent as $legacyId => $currentId) {
            if ($legacyId !== $currentId) {
                $mappedLegacy++;
            }
        }

        return [
            'mapped_legacy_ids' => $mappedLegacy,
            'db_users' => count($this->existingUserIds),
        ];
    }

    private function mapFromCsv(string $csvPath): void
    {
        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            return;
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);

            return;
        }

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < count($header)) {
                continue;
            }

            $data = array_combine($header, $row);
            if (! is_array($data) || ! isset($data['id'])) {
                continue;
            }

            $legacyId = (int) $data['id'];
            if ($legacyId <= 0) {
                continue;
            }

            $currentId = $this->resolveCurrentUserIdFromLegacyRow($data);
            if ($currentId !== null) {
                $this->legacyToCurrent[$legacyId] = $currentId;
            }
        }

        fclose($handle);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public function resolveCurrentUserIdFromLegacyRow(array $row): ?int
    {
        $legacyId = (int) ($row['id'] ?? 0);
        if ($legacyId > 0 && isset($this->existingUserIds[$legacyId])) {
            return $legacyId;
        }

        $code = UserIdentifierNormalizer::userCode($row['user_code'] ?? null);
        if ($code !== null && isset($this->byUserCode[$code])) {
            return $this->byUserCode[$code];
        }

        $uname = UserIdentifierNormalizer::uname($row['uname'] ?? null);
        if ($uname !== '' && isset($this->byUname[$uname])) {
            return $this->byUname[$uname];
        }

        $qrcode = UserIdentifierNormalizer::uname($row['qrcode'] ?? null);
        if ($qrcode !== '' && isset($this->byUname[$qrcode])) {
            return $this->byUname[$qrcode];
        }

        $oldUid = $this->normalizeOldUid($row['old_uid'] ?? null);
        if ($oldUid !== null && isset($this->byOldUid[$oldUid])) {
            return $this->byOldUid[$oldUid];
        }

        return null;
    }

    /**
     * @param  array<string, int>  $index
     */
    private function rememberIndex(array &$index, string $metaKey, string $lookupKey, int $userId, int $inactive): void
    {
        if (! isset($index[$lookupKey])) {
            $index[$lookupKey] = $userId;
            $this->indexInactive[$metaKey] = $inactive;

            return;
        }

        $currentInactive = $this->indexInactive[$metaKey] ?? 1;

        if ($currentInactive === 1 && $inactive === 0) {
            $index[$lookupKey] = $userId;
            $this->indexInactive[$metaKey] = $inactive;

            return;
        }

        if ($currentInactive === $inactive && $userId < $index[$lookupKey]) {
            $index[$lookupKey] = $userId;
        }
    }

    private function normalizeOldUid(mixed $value): ?string
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return null;
        }

        return ltrim($raw, '0') !== '' ? ltrim($raw, '0') : '0';
    }
}
