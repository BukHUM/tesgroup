<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Factory;
use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Models\WasteType;
use App\Services\Transfer\TransferHubService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * สุ่มรายการเก็บขนปัจจุบัน (สถานะใดก็ได้ที่ยังไม่ปิดงาน) ให้เป็นรายการส่งต่อ
 * เพื่อทดสอบหน้า "คิวศูนย์พัก / ขนถ่าย" ด้วยข้อมูลจริงในเครื่อง dev
 *
 * ปลอดภัย: dry-run เป็นค่าเริ่มต้น, เก็บค่าเดิมไว้ในไฟล์ backup และย้อนกลับได้ด้วย --undo
 * ห้ามใช้บน production (คำสั่งจะปฏิเสธเอง)
 */
final class SeedTransferHubDemoCommand extends Command
{
    protected $signature = 'transfer-hub:seed-demo
                            {--execute : บันทึกจริง (ค่าเริ่มต้นคือ dry-run)}
                            {--undo : ย้อนกลับรายการที่ seed ไว้ (คืนค่าเดิมจากไฟล์ backup)}
                            {--count=3 : จำนวนรายการที่จะสุ่ม}
                            {--hub-id= : รหัสโรงกำจัดที่จะใช้เป็นศูนย์พัก (ไม่ระบุ = เลือกอัตโนมัติ)}';

    protected $description = 'สุ่มรายการเก็บขนปัจจุบันให้เป็นรายการส่งต่อ (via_transfer + รับที่ศูนย์พักแล้ว) สำหรับทดสอบหน้าคิวศูนย์พัก — dev เท่านั้น, ย้อนกลับได้';

    private const BACKUP_FILE = 'transfer-hub-demo-backup.json';

    /** น้ำหนัก Manifest สาธิต (กก.) สำหรับรายการที่ยังไม่มีน้ำหนัก — ลบออกเมื่อ --undo */
    private const DEMO_MANIFEST_KG = 50.00;

    public function handle(TransferHubService $hub): int
    {
        if (app()->isProduction()) {
            $this->error('คำสั่งนี้ใช้สำหรับทดสอบในเครื่อง dev เท่านั้น — ไม่ทำงานบน production');

            return self::FAILURE;
        }

        if ($this->option('undo')) {
            return $this->undo();
        }

        $count = max(1, (int) $this->option('count'));
        $execute = (bool) $this->option('execute');

        $hubFactory = $this->resolveHubFactory();
        if (! $hubFactory) {
            $this->error('ไม่พบโรงกำจัดที่ใช้งานอยู่สำหรับใช้เป็นศูนย์พัก');

            return self::FAILURE;
        }

        $candidates = Transaction::query()
            ->with(['hospital:id,hospital_name', 'details'])
            ->where('inactive', 0)
            ->whereNull('completed_at')
            ->whereNull('hub_received_at')
            ->whereDate('doc_date', '<=', now()->toDateString())
            ->inRandomOrder()
            ->limit($count)
            ->get();

        if ($candidates->isEmpty()) {
            $this->warn('ไม่พบรายการเก็บขนที่เข้าเงื่อนไข (ยังไม่ปิดงาน, ยังไม่รับที่ศูนย์)');

            return self::SUCCESS;
        }

        $this->line('โหมด: '.($execute ? 'บันทึกจริง' : 'dry-run'));
        $this->line('ศูนย์พักที่จะตั้ง: '.$hubFactory->full_name.' (#'.$hubFactory->id.')');
        $this->newLine();
        $this->table(
            ['ID', 'เลขที่', 'วันที่', 'โรงพยาบาล', 'Manifest (กก.)'],
            $candidates->map(function (Transaction $tx) use ($hub) {
                $kg = $hub->manifestWeightKg($tx);

                return [
                    $tx->id,
                    $tx->ref_no ?: '-',
                    optional($tx->doc_date)->format('Y-m-d') ?: '-',
                    $tx->hospital?->hospital_name ?: '-',
                    $kg > 0 ? number_format($kg, 2) : number_format(self::DEMO_MANIFEST_KG, 2).' (สาธิต)',
                ];
            })->all(),
        );

        if (! $execute) {
            $this->newLine();
            $this->comment('ยังไม่ได้บันทึก — รันเพิ่ม --execute เพื่อตั้งเป็นรายการส่งต่อจริง');

            return self::SUCCESS;
        }

        $backup = $this->loadBackup();
        foreach ($candidates as $tx) {
            $demoDetailId = null;
            if ($hub->manifestWeightKg($tx) <= 0) {
                $demoDetailId = (int) TransactionDtl::query()->create([
                    'transaction_id' => (int) $tx->id,
                    'inactive' => 0,
                    'seq' => 1,
                    'waste_type_id' => (int) ($tx->waste_type_id ?: WasteType::query()->value('id')),
                    'qr_id' => 0,
                    'tank_weight' => 0,
                    'waste_weight' => self::DEMO_MANIFEST_KG,
                    'tank_waste_weight' => self::DEMO_MANIFEST_KG,
                ])->id;
            }

            $backup[] = [
                'transaction_id' => (int) $tx->id,
                'delivery_mode' => $tx->delivery_mode,
                'transfer_factory_id' => $tx->transfer_factory_id,
                'hub_received_at' => optional($tx->hub_received_at)->toDateTimeString(),
                'demo_detail_id' => $demoDetailId,
                'seeded_at' => now()->toDateTimeString(),
            ];

            $tx->delivery_mode = 'via_transfer';
            $tx->transfer_factory_id = (int) $hubFactory->id;
            $tx->hub_received_at = now();
            $tx->save();
        }
        $this->saveBackup($backup);

        $this->newLine();
        $this->info('ตั้งเป็นรายการส่งต่อแล้ว '.$candidates->count().' รายการ — เปิดหน้าเมนู "คิวศูนย์พัก/ขนถ่าย" เพื่อดูผล');
        $this->comment('ย้อนกลับ: php artisan transfer-hub:seed-demo --undo');

        return self::SUCCESS;
    }

    private function resolveHubFactory(): ?Factory
    {
        $hubId = (int) $this->option('hub-id');
        if ($hubId > 0) {
            return Factory::query()->active()->find($hubId);
        }

        return Factory::query()->active()->where('can_receive_transfer', true)->orderBy('id')->first()
            ?? Factory::query()->active()->orderBy('id')->first();
    }

    private function undo(): int
    {
        $backup = $this->loadBackup();
        if ($backup === []) {
            $this->warn('ไม่พบไฟล์ backup — ไม่มีรายการให้ย้อนกลับ');

            return self::SUCCESS;
        }

        $restored = 0;
        foreach ($backup as $row) {
            $tx = Transaction::query()->find((int) ($row['transaction_id'] ?? 0));
            if (! $tx) {
                continue;
            }
            $tx->delivery_mode = $row['delivery_mode'] ?? 'direct';
            $tx->transfer_factory_id = $row['transfer_factory_id'] ?? null;
            $tx->hub_received_at = $row['hub_received_at'] ?? null;
            $tx->save();
            if (! empty($row['demo_detail_id'])) {
                TransactionDtl::query()->whereKey((int) $row['demo_detail_id'])->delete();
            }
            $restored++;
        }

        Storage::disk('local')->delete(self::BACKUP_FILE);
        $this->info("ย้อนกลับแล้ว {$restored} รายการ (คืนค่า delivery_mode / ศูนย์พัก / เวลารับศูนย์เดิม)");

        return self::SUCCESS;
    }

    /** @return array<int, array<string, mixed>> */
    private function loadBackup(): array
    {
        if (! Storage::disk('local')->exists(self::BACKUP_FILE)) {
            return [];
        }

        $data = json_decode((string) Storage::disk('local')->get(self::BACKUP_FILE), true);

        return is_array($data) ? $data : [];
    }

    /** @param array<int, array<string, mixed>> $backup */
    private function saveBackup(array $backup): void
    {
        Storage::disk('local')->put(self::BACKUP_FILE, json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }
}
