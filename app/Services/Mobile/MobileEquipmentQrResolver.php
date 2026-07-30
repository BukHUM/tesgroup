<?php

namespace App\Services\Mobile;

use App\Support\SchemaCache;

use Illuminate\Support\Facades\DB;

/**
 * Resolve equipment QR codes (inverters, printers, scales) — same tables as check-in prepare.
 */
final class MobileEquipmentQrResolver
{
    /**
     * @return array{type: string, id: int, label: string, table: string}|null
     */
    public function resolve(string $qrcode): ?array
    {
        $lookup = $this->lookup($qrcode);
        if (! ($lookup['found'] ?? false) || ($lookup['status'] ?? '') !== 'active') {
            return null;
        }

        return [
            'type' => 'equipment',
            'id' => (int) $lookup['id'],
            'label' => (string) $lookup['label'],
            'table' => (string) $lookup['table'],
        ];
    }

    /**
     * @return array{
     *     found: bool,
     *     status: string|null,
     *     table: string|null,
     *     id: int|null,
     *     label: string|null,
     *     block_message: string|null
     * }
     */
    public function lookup(string $qrcode): array
    {
        $qrcode = trim($qrcode);
        if ($qrcode === '') {
            return $this->notFound();
        }

        foreach ($this->equipmentTables() as $cfg) {
            if (! SchemaCache::hasTable($cfg['table']) || ! SchemaCache::hasColumn($cfg['table'], 'qr_code')) {
                continue;
            }

            $row = DB::table($cfg['table'])
                ->where('qr_code', $qrcode)
                ->first();

            if ($row === null) {
                continue;
            }

            $status = (string) ($row->status ?? 'active');
            $label = $this->buildLabel($cfg['prefix'], $row, $qrcode);

            return [
                'found' => true,
                'status' => $status,
                'table' => $cfg['table'],
                'id' => (int) $row->id,
                'label' => $label,
                'block_message' => $this->blockMessageForStatus($status, $label),
            ];
        }

        return $this->notFound();
    }

    /**
     * ชนิดอุปกรณ์ที่ QR สื่อถึง จาก prefix มาตรฐาน (INV- / PRT- / SCA-)
     */
    public function equipmentTableFromQrPrefix(string $qrcode): ?string
    {
        return match (strtoupper(substr(trim($qrcode), 0, 4))) {
            'INV-' => 'tb_inverters',
            'PRT-' => 'tb_printers',
            'SCA-' => 'tb_scales',
            default => null,
        };
    }

    /**
     * โหมด Demo/ฝึกอบรม — เลือกอุปกรณ์ที่ว่างแบบสุ่มเมื่อสแกน QR อะไรก็ได้
     * [$preferTable] ให้เลือกเฉพาะชนิดนั้นก่อน เพื่อให้ QR จำลองแต่ละใบได้อุปกรณ์คนละชนิด
     *
     * @return array{id: int, label: string, table: string}|null
     */
    public function pickActiveAvailableForDemo(int $driverId = 0, ?string $preferTable = null): ?array
    {
        $candidates = $this->listActiveEquipment();
        if ($candidates === []) {
            return null;
        }

        shuffle($candidates);

        if ($preferTable !== null) {
            $preferred = array_values(array_filter(
                $candidates,
                static fn (array $c): bool => $c['table'] === $preferTable,
            ));
            if ($preferred !== []) {
                $candidates = array_merge(
                    $preferred,
                    array_values(array_filter(
                        $candidates,
                        static fn (array $c): bool => $c['table'] !== $preferTable,
                    )),
                );
            }
        }

        if ($driverId < 1) {
            return $candidates[0];
        }

        $guard = app(MobileEquipmentScanGuard::class);
        foreach ($candidates as $candidate) {
            $block = $guard->assertAvailableForCheckIn(
                $candidate['id'],
                $candidate['label'],
                $driverId,
                $candidate['table'],
            );
            if ($block === null) {
                return $candidate;
            }
        }

        // ว่างไม่มีแล้ว — คืนตัวแรกให้ flow already_checked_in / ข้อความเดิมทำงาน
        return $candidates[0];
    }

    /**
     * @return list<array{id: int, label: string, table: string}>
     */
    public function listActiveEquipment(): array
    {
        $out = [];
        foreach ($this->equipmentTables() as $cfg) {
            if (! SchemaCache::hasTable($cfg['table']) || ! SchemaCache::hasColumn($cfg['table'], 'qr_code')) {
                continue;
            }

            $query = DB::table($cfg['table'])->orderBy('id');
            if (SchemaCache::hasColumn($cfg['table'], 'status')) {
                $query->where(function ($q) {
                    $q->where('status', 'active')->orWhereNull('status')->orWhere('status', '');
                });
            }

            foreach ($query->limit(100)->get() as $row) {
                $qr = trim((string) ($row->qr_code ?? ''));
                $out[] = [
                    'id' => (int) $row->id,
                    'label' => $this->buildLabel($cfg['prefix'], $row, $qr !== '' ? $qr : ('#'.$row->id)),
                    'table' => $cfg['table'],
                ];
            }
        }

        return $out;
    }

    /**
     * @return list<array{table: string, prefix: string}>
     */
    private function equipmentTables(): array
    {
        return [
            ['table' => 'tb_inverters', 'prefix' => 'UPS/อินเวอร์เตอร์'],
            ['table' => 'tb_printers', 'prefix' => 'เครื่องพิมพ์'],
            ['table' => 'tb_scales', 'prefix' => 'เครื่องชั่ง'],
        ];
    }

    private function buildLabel(string $prefix, object $row, string $qrcode): string
    {
        $brand = trim((string) ($row->brand ?? ''));
        $model = trim((string) ($row->model ?? ''));
        $parts = array_filter([$prefix, $brand, $model, $qrcode]);

        return implode(' ', $parts);
    }

    private function blockMessageForStatus(string $status, string $label): ?string
    {
        $equip = trim($label) !== '' ? trim($label) : 'อุปกรณ์นี้';

        return match ($status) {
            'maintenance' => "{$equip} อยู่ในสถานะซ่อมบำรุง — ไม่สามารถสแกนใช้งานได้",
            'inactive' => "{$equip} หยุดใช้งานแล้ว — ไม่สามารถสแกนใช้งานได้",
            default => null,
        };
    }

    /**
     * @return array{found: bool, status: null, table: null, id: null, label: null, block_message: string}
     */
    private function notFound(): array
    {
        return [
            'found' => false,
            'status' => null,
            'table' => null,
            'id' => null,
            'label' => null,
            'block_message' => 'ไม่พบรหัส QR ในระบบ',
        ];
    }
}
