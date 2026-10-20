<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Factory;
use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Models\WasteType;
use App\Services\Transfer\TransferHubService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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
                            {--count=24 : จำนวนรายการที่จะสุ่ม}
                            {--hub-count=6 : จำนวนศูนย์พักที่จะกระจายงานไป (เมื่อไม่ระบุ --hub-id)}
                            {--per-hospital=2 : จำนวนรายการสูงสุดต่อโรงพยาบาลในรอบสุ่มแรก}
                            {--hub-id= : รหัสโรงกำจัดที่จะใช้เป็นศูนย์พักเดียว (ไม่ระบุ = กระจายหลายศูนย์พัก)}';

    protected $description = 'สุ่มงานเก็บขนที่ยังค้างอยู่ให้เป็นรายการส่งต่อ (via_transfer + รับที่ศูนย์พักแล้ว) กระจายหลายโรงพยาบาล/ศูนย์พัก สำหรับทดสอบ — dev เท่านั้น, ย้อนกลับได้';

    private const BACKUP_FILE = 'transfer-hub-demo-backup.json';

    /** ช่วงน้ำหนัก Manifest สาธิต (กก.) สำหรับรายการที่ยังไม่มีน้ำหนัก — ลบออกเมื่อ --undo */
    private const DEMO_MANIFEST_MIN_KG = 18.5;

    private const DEMO_MANIFEST_MAX_KG = 92.5;

    public function handle(TransferHubService $hub): int
    {
        if (app()->isProduction()) {
            $this->error('คำสั่งนี้ใช้สำหรับทดสอบในเครื่อง dev เท่านั้น — ไม่ทำงานบน production');

            return self::FAILURE;
        }

        if ($this->option('undo')) {
            return $this->undo();
        }

        $count = min(200, max(1, (int) $this->option('count')));
        $hubCount = min(20, max(1, (int) $this->option('hub-count')));
        $perHospital = min(20, max(1, (int) $this->option('per-hospital')));
        $execute = (bool) $this->option('execute');

        $fixedHub = null;
        if ((int) $this->option('hub-id') > 0) {
            $fixedHub = Factory::query()->active()->find((int) $this->option('hub-id'));
            if (! $fixedHub) {
                $this->error('ไม่พบโรงกำจัดที่ใช้งานอยู่ตาม --hub-id ที่ระบุ');

                return self::FAILURE;
            }
        }

        $hubFactories = $fixedHub
            ? collect([$fixedHub])
            : Factory::query()->active()->with(['regions', 'parentZone.parentZone'])->get();
        if ($hubFactories->isEmpty()) {
            $this->error('ไม่พบโรงกำจัดที่ใช้งานอยู่สำหรับใช้เป็นศูนย์พัก');

            return self::FAILURE;
        }

        $eligibleCount = $this->candidateQuery()->count();
        $eligibleHospitalCount = $this->candidateQuery()->distinct()->count('hospital_id');
        $checkedOutCount = $this->candidateQuery()->whereNotNull('hospital_checked_out_at')->count();

        $candidates = $this->selectCandidates($count, $perHospital);
        if ($candidates->isEmpty()) {
            $this->warn('ไม่พบงานเก็บขนที่เข้าเงื่อนไข (ยังไม่ปิดงาน, ยังไม่จัดการงานค้าง, ยังไม่รับที่ศูนย์ และยังไม่มีรายการถ่ายขึ้นรถ)');

            return self::SUCCESS;
        }

        $assignments = $this->assignHubs($candidates, $hubFactories, $fixedHub, $hubCount, $hub);
        $selectedHospitalCount = $candidates->pluck('hospital_id')->unique()->count();
        $selectedHubCount = collect($assignments)->pluck('hub.id')->unique()->count();

        $this->line('โหมด: '.($execute ? 'บันทึกจริง' : 'dry-run'));
        $this->line('เกณฑ์งานค้าง: ยังไม่ปิดงาน + ยังไม่จัดการงานค้าง/รวมรายการ + ถึงวันเก็บแล้ว + ยังไม่รับที่ศูนย์พัก + ยังไม่มีรายการถ่ายขึ้นรถ');
        $this->line("พบงานเข้าเกณฑ์ {$eligibleCount} รายการ จาก {$eligibleHospitalCount} โรงพยาบาล (เช็คเอาท์จากโรงพยาบาลแล้ว {$checkedOutCount} รายการ)");
        $this->line("ผลการสุ่ม: {$candidates->count()} รายการ จาก {$selectedHospitalCount} โรงพยาบาล กระจายไป {$selectedHubCount} ศูนย์พัก");
        $this->newLine();
        $this->table(
            ['ID', 'เลขที่', 'วันที่', 'โรงพยาบาล', 'ศูนย์พักที่จะตั้ง', 'สถานะขาเก็บ', 'Manifest (กก.)'],
            collect($assignments)->map(function (array $assignment) {
                $tx = $assignment['transaction'];
                $hubFactory = $assignment['hub'];

                return [
                    $tx->id,
                    $tx->ref_no ?: '-',
                    optional($tx->doc_date)->format('Y-m-d') ?: '-',
                    $tx->hospital?->hospital_name ?: '-',
                    ($hubFactory->shot_name ?: $hubFactory->full_name).' (#'.$hubFactory->id.')',
                    $tx->hospital_checked_out_at ? 'เช็คเอาท์แล้ว' : 'ยังไม่เช็คเอาท์',
                    number_format($assignment['manifest_kg'], 2).($assignment['demo_manifest_kg'] !== null ? ' (สาธิต)' : ''),
                ];
            })->all(),
        );

        if (! $execute) {
            $this->newLine();
            $this->comment('ยังไม่ได้บันทึก — รันเพิ่ม --execute เพื่อตั้งเป็นรายการส่งต่อจริง');

            return self::SUCCESS;
        }

        $backup = $this->loadBackup();
        $newBackupRows = DB::transaction(function () use ($assignments) {
            $rows = [];
            foreach ($assignments as $assignment) {
                $tx = $assignment['transaction'];
                $demoDetailId = null;
                if ($assignment['demo_manifest_kg'] !== null) {
                    $demoDetailId = (int) TransactionDtl::query()->create([
                        'transaction_id' => (int) $tx->id,
                        'inactive' => 0,
                        'seq' => 1,
                        'waste_type_id' => (int) ($tx->waste_type_id ?: WasteType::query()->value('id')),
                        'qr_id' => 0,
                        'tank_weight' => 0,
                        'waste_weight' => $assignment['demo_manifest_kg'],
                        'tank_waste_weight' => $assignment['demo_manifest_kg'],
                    ])->id;
                }

                $rows[] = [
                    'transaction_id' => (int) $tx->id,
                    'delivery_mode' => $tx->delivery_mode,
                    'transfer_factory_id' => $tx->transfer_factory_id,
                    'hub_received_at' => optional($tx->hub_received_at)->toDateTimeString(),
                    'demo_detail_id' => $demoDetailId,
                    'seeded_at' => now()->toDateTimeString(),
                ];

                $tx->delivery_mode = 'via_transfer';
                $tx->transfer_factory_id = (int) $assignment['hub']->id;
                $tx->hub_received_at = now();
                $tx->save();
            }

            return $rows;
        });
        $this->saveBackup(array_merge($backup, $newBackupRows));

        $this->newLine();
        $this->info("ตั้งเป็นรายการส่งต่อแล้ว {$candidates->count()} รายการ จาก {$selectedHospitalCount} โรงพยาบาล / {$selectedHubCount} ศูนย์พัก — เปิดหน้า \"รายการส่งต่อ\" เพื่อดูผล");
        $this->comment('ย้อนกลับ: php artisan transfer-hub:seed-demo --undo');

        return self::SUCCESS;
    }

    private function candidateQuery(): Builder
    {
        return Transaction::query()
            ->with([
                'hospital:id,hospital_name,parent_zone_id,default_factory_id',
                'hospital.parentZone:id,parent_id,applies_all_regions',
                'routeParentZone:id,parent_id,applies_all_regions',
                'details' => fn ($query) => $query
                    ->select('id', 'transaction_id', 'waste_weight', 'inactive')
                    ->where('inactive', 0),
            ])
            ->where('inactive', 0)
            ->where('hospital_id', '>', 0)
            ->whereNull('completed_at')
            ->whereNull('hub_received_at')
            ->whereNull('backlog_resolved_at')
            ->whereNull('merged_into_transaction_id')
            ->whereNull('factory_checked_in_at')
            ->whereDate('doc_date', '<=', now()->toDateString())
            ->whereDoesntHave('transferLoads', fn (Builder $query) => $query->where('inactive', 0));
    }

    private function selectCandidates(int $count, int $perHospital): Collection
    {
        $poolSize = min(1000, max($count * 20, 200));
        $hospitalCounts = [];
        $selected = collect();

        $checkedOutPool = $this->fetchCandidatePool(true, $poolSize);
        $selected = $this->pickSpread($checkedOutPool, $count, $perHospital, $hospitalCounts, $selected, true);

        if ($selected->count() < $count) {
            $notCheckedOutPool = $this->fetchCandidatePool(false, $poolSize);
            $selected = $this->pickSpread($notCheckedOutPool, $count, $perHospital, $hospitalCounts, $selected, true);

            if ($selected->count() < $count) {
                $selected = $this->pickSpread(
                    $checkedOutPool->concat($notCheckedOutPool),
                    $count,
                    $perHospital,
                    $hospitalCounts,
                    $selected,
                    false,
                );
            }
        }

        return $selected->take($count)->values();
    }

    private function fetchCandidatePool(bool $checkedOut, int $limit): Collection
    {
        $query = $this->candidateQuery()->inRandomOrder()->limit($limit);

        return $checkedOut
            ? $query->whereNotNull('hospital_checked_out_at')->get()
            : $query->whereNull('hospital_checked_out_at')->get();
    }

    /**
     * @param  array<int, int>  $hospitalCounts
     */
    private function pickSpread(
        Collection $pool,
        int $count,
        int $perHospital,
        array &$hospitalCounts,
        Collection $selected,
        bool $respectPerHospital,
    ): Collection {
        $selectedIds = $selected->pluck('id')->map(fn ($id) => (int) $id)->all();

        foreach ($pool as $tx) {
            if ($selected->count() >= $count) {
                break;
            }
            if (in_array((int) $tx->id, $selectedIds, true)) {
                continue;
            }

            $hospitalId = (int) $tx->hospital_id;
            if ($respectPerHospital && ($hospitalCounts[$hospitalId] ?? 0) >= $perHospital) {
                continue;
            }

            $selected->push($tx);
            $selectedIds[] = (int) $tx->id;
            $hospitalCounts[$hospitalId] = ($hospitalCounts[$hospitalId] ?? 0) + 1;
        }

        return $selected;
    }

    /**
     * @return list<array{transaction: Transaction, hub: Factory, manifest_kg: float, demo_manifest_kg: ?float}>
     */
    private function assignHubs(
        Collection $candidates,
        Collection $hubFactories,
        ?Factory $fixedHub,
        int $hubCount,
        TransferHubService $hub,
    ): array {
        $selectedHubs = $fixedHub ? collect([$fixedHub]) : collect();
        $usage = $fixedHub ? [(int) $fixedHub->id => 0] : [];
        $assignments = [];

        foreach ($candidates as $tx) {
            $hubFactory = $fixedHub ?? $this->chooseHub($tx, $hubFactories, $selectedHubs, $usage, $hubCount);
            $usage[(int) $hubFactory->id] = ($usage[(int) $hubFactory->id] ?? 0) + 1;

            $manifestKg = $hub->manifestWeightKg($tx);
            $demoManifestKg = $manifestKg > 0 ? null : $this->randomDemoManifestKg();

            $assignments[] = [
                'transaction' => $tx,
                'hub' => $hubFactory,
                'manifest_kg' => $demoManifestKg ?? $manifestKg,
                'demo_manifest_kg' => $demoManifestKg,
            ];
        }

        return $assignments;
    }

    /**
     * @param  array<int, int>  $usage
     */
    private function chooseHub(
        Transaction $tx,
        Collection $hubFactories,
        Collection $selectedHubs,
        array $usage,
        int $hubCount,
    ): Factory {
        $eligible = $this->eligibleHubs($tx, $hubFactories);
        $selectedEligible = $eligible->filter(
            fn (Factory $factory) => $selectedHubs->contains('id', (int) $factory->id)
        );

        if ($selectedEligible->isNotEmpty()) {
            $leastUsed = $this->leastUsedHub($selectedEligible, $usage);
            $hasUnselectedEligible = $eligible->contains(
                fn (Factory $factory) => ! $selectedHubs->contains('id', (int) $factory->id)
            );

            // กระจายศูนย์พักเพิ่มในภูมิภาคเดิมเมื่อศูนย์แรกเริ่มมีงานหลายรายการ (ไม่เกิน --hub-count)
            if (
                $selectedHubs->count() < $hubCount
                && $hasUnselectedEligible
                && ($usage[(int) $leastUsed->id] ?? 0) >= 2
            ) {
                $newHub = $this->prioritizedHub($tx, $eligible->filter(
                    fn (Factory $factory) => ! $selectedHubs->contains('id', (int) $factory->id)
                ));
                $selectedHubs->push($newHub);

                return $newHub;
            }

            return $leastUsed;
        }

        if ($selectedHubs->count() < $hubCount) {
            $newHub = $this->prioritizedHub($tx, $eligible);
            $selectedHubs->push($newHub);

            return $newHub;
        }

        return $this->leastUsedHub($selectedHubs, $usage);
    }

    private function eligibleHubs(Transaction $tx, Collection $hubFactories): Collection
    {
        $regionId = $this->candidateRegionId($tx);
        $eligible = $hubFactories->filter(function (Factory $factory) use ($regionId) {
            if ($regionId === null) {
                return true;
            }

            $servedRegionIds = $factory->servedRegionIds();

            return $servedRegionIds === [] || in_array($regionId, $servedRegionIds, true);
        });

        return $eligible->isNotEmpty() ? $eligible->values() : $hubFactories->values();
    }

    private function prioritizedHub(Transaction $tx, Collection $eligible): Factory
    {
        $defaultFactoryId = (int) ($tx->hospital?->default_factory_id ?? 0);

        return $eligible
            ->shuffle()
            ->sortBy(fn (Factory $factory) => -(
                ((bool) $factory->can_receive_transfer ? 2 : 0)
                + ((int) $factory->id === $defaultFactoryId ? 1 : 0)
            ))
            ->first();
    }

    /**
     * @param  array<int, int>  $usage
     */
    private function leastUsedHub(Collection $hubs, array $usage): Factory
    {
        return $hubs
            ->shuffle()
            ->sortBy(fn (Factory $factory) => $usage[(int) $factory->id] ?? 0)
            ->first();
    }

    private function candidateRegionId(Transaction $tx): ?int
    {
        $route = $tx->routeParentZone;
        if ($route) {
            if ($route->isAllRegionsRoute()) {
                return null;
            }

            return $route->parent_id !== null ? (int) $route->parent_id : (int) $route->id;
        }

        return $tx->hospital?->resolvedRegionId();
    }

    private function randomDemoManifestKg(): float
    {
        $min = (int) round(self::DEMO_MANIFEST_MIN_KG * 2);
        $max = (int) round(self::DEMO_MANIFEST_MAX_KG * 2);

        return random_int($min, $max) / 2;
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
