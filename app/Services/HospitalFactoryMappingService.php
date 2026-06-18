<?php

namespace App\Services;

use App\Models\Factory;
use App\Models\Hospital;
use App\Models\ParentZone;
use App\Models\Transaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * แหล่งข้อมูล โรงพยาบาล → โรงกำจัด: สัญญา → แผนขนส่ง → ประวัติรายการล่าสุด → สายงาน (อนุมาน)
 */
class HospitalFactoryMappingService
{
    /**
     * @return array<int, list<int>>
     */
    public function defaultFactoryIdsByHospital(): array
    {
        if (! Schema::hasTable('tb_hospital') || ! Schema::hasColumn('tb_hospital', 'default_factory_id')) {
            return [];
        }

        return DB::table('tb_hospital')
            ->where('inactive', 0)
            ->whereNotNull('default_factory_id')
            ->where('default_factory_id', '>', 0)
            ->pluck('default_factory_id', 'id')
            ->mapWithKeys(fn ($factoryId, $hospitalId) => [(int) $hospitalId => [(int) $factoryId]])
            ->all();
    }

    /**
     * @return array<int, list<int>>
     */
    public function contractFactoryIdsByHospital(): array
    {
        if (! Schema::hasTable('tb_hospital_contract')) {
            return [];
        }

        $hospitalColumn = $this->hospitalContractHospitalColumn();
        if ($hospitalColumn === null || ! Schema::hasColumn('tb_hospital_contract', 'factory_id')) {
            return [];
        }

        return DB::table('tb_hospital_contract')
            ->where('inactive', 0)
            ->whereNotNull('factory_id')
            ->where('factory_id', '>', 0)
            ->whereNotNull($hospitalColumn)
            ->where($hospitalColumn, '>', 0)
            ->get([$hospitalColumn, 'factory_id'])
            ->groupBy(fn ($row) => (int) $row->{$hospitalColumn})
            ->map(fn ($rows) => $rows
                ->pluck('factory_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all())
            ->all();
    }

    /**
     * @return array<int, list<int>>
     */
    public function planFactoryIdsByHospital(): array
    {
        if (! Schema::hasTable('tb_plan_transport')
            || ! Schema::hasColumn('tb_plan_transport', 'hospital_id')
            || ! Schema::hasColumn('tb_plan_transport', 'factory_id')) {
            return [];
        }

        return DB::table('tb_plan_transport')
            ->where('inactive', 0)
            ->whereNotNull('hospital_id')
            ->where('hospital_id', '>', 0)
            ->whereNotNull('factory_id')
            ->where('factory_id', '>', 0)
            ->get(['hospital_id', 'factory_id'])
            ->groupBy(fn ($row) => (int) $row->hospital_id)
            ->map(fn ($rows) => $rows
                ->pluck('factory_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all())
            ->all();
    }

    /**
     * @return array<int, array{factory_id: int, doc_date: string, transaction_id: int}>
     */
    public function latestTransactionFactoryByHospital(): array
    {
        if (! Schema::hasTable('tb_transaction')) {
            return [];
        }

        $rows = Transaction::query()
            ->where('inactive', 0)
            ->whereNotNull('hospital_id')
            ->where('hospital_id', '>', 0)
            ->whereNotNull('factory_id')
            ->where('factory_id', '>', 0)
            ->orderByDesc('doc_date')
            ->orderByDesc('id')
            ->get(['id', 'hospital_id', 'factory_id', 'doc_date']);

        $latest = [];
        foreach ($rows as $row) {
            $hospitalId = (int) $row->hospital_id;
            if (isset($latest[$hospitalId])) {
                continue;
            }
            $latest[$hospitalId] = [
                'factory_id' => (int) $row->factory_id,
                'doc_date' => $row->doc_date instanceof \DateTimeInterface
                    ? $row->doc_date->format('Y-m-d')
                    : (string) $row->doc_date,
                'transaction_id' => (int) $row->id,
            ];
        }

        return $latest;
    }

    /**
     * @return array{
     *   contract_factory_ids: list<int>,
     *   plan_factory_ids: list<int>,
     *   latest_transaction: ?array{factory_id: int, doc_date: string, transaction_id: int},
     *   route_factory_ids: list<int>,
     *   default_factory_ids: list<int>,
     *   primary_source: string,
     *   primary_factory_ids: list<int>
     * }
     */
    public function resolveForHospital(
        Hospital $hospital,
        ?array $contractMap = null,
        ?array $planMap = null,
        ?array $latestTxnMap = null,
        ?Collection $factoriesById = null,
        ?Collection $routesById = null,
        ?array $defaultMap = null,
    ): array {
        $contractMap ??= $this->contractFactoryIdsByHospital();
        $planMap ??= $this->planFactoryIdsByHospital();
        $latestTxnMap ??= $this->latestTransactionFactoryByHospital();
        $defaultMap ??= $this->defaultFactoryIdsByHospital();
        $factoriesById ??= Factory::query()->active()->get(['id', 'full_name', 'shot_name', 'parent_zone_id'])->keyBy('id');
        $routesById ??= ParentZone::query()->active()->routes()->get()->keyBy('id');

        $hospitalId = (int) $hospital->id;
        $contractIds = $contractMap[$hospitalId] ?? [];
        $planIds = $planMap[$hospitalId] ?? [];
        $latestTxn = $latestTxnMap[$hospitalId] ?? null;
        $defaultIds = $defaultMap[$hospitalId] ?? [];
        if ($defaultIds === [] && Schema::hasColumn('tb_hospital', 'default_factory_id')) {
            $savedDefault = (int) ($hospital->default_factory_id ?? 0);
            if ($savedDefault > 0) {
                $defaultIds = [$savedDefault];
            }
        }

        $routeIds = [];
        $hospital->loadMissing('parentZone.parentZone');
        $route = $hospital->parentZone?->isRoute() ? $hospital->parentZone : null;
        if ($route !== null) {
            $selection = app(TransactionFactorySelectionService::class);
            $allowed = $selection->allowedFactoryIds($route, $hospital, $contractIds, $factoriesById);
            if (is_array($allowed)) {
                $routeIds = $allowed;
            }
        }

        $primarySource = 'none';
        $primaryIds = [];

        if ($defaultIds !== []) {
            $primarySource = 'hospital_default';
            $primaryIds = $defaultIds;
        } elseif ($contractIds !== []) {
            $primarySource = 'contract';
            $primaryIds = $contractIds;
        } elseif ($planIds !== []) {
            $primarySource = 'plan';
            $primaryIds = $planIds;
        } elseif ($latestTxn !== null) {
            $primarySource = 'transaction';
            $primaryIds = [$latestTxn['factory_id']];
        } elseif ($routeIds !== []) {
            $primarySource = 'route';
            $primaryIds = $routeIds;
        }

        return [
            'contract_factory_ids' => $contractIds,
            'plan_factory_ids' => $planIds,
            'latest_transaction' => $latestTxn,
            'route_factory_ids' => $routeIds,
            'default_factory_ids' => $defaultIds,
            'primary_source' => $primarySource,
            'primary_factory_ids' => $primaryIds,
        ];
    }

    /**
     * @param  Collection<int, Hospital>  $hospitals
     * @return array<int, array{label: string, source: string, source_label: string}>
     */
    public function primaryDisplayByHospitals(Collection $hospitals): array
    {
        if ($hospitals->isEmpty()) {
            return [];
        }

        $contractMap = $this->contractFactoryIdsByHospital();
        $planMap = $this->planFactoryIdsByHospital();
        $latestTxnMap = $this->latestTransactionFactoryByHospital();
        $defaultMap = $this->defaultFactoryIdsByHospital();
        $factoriesById = Factory::query()->active()->get(['id', 'full_name', 'shot_name', 'parent_zone_id'])->keyBy('id');
        $routesById = ParentZone::query()->active()->routes()->get()->keyBy('id');

        $hospitals->loadMissing(['parentZone.parentZone']);

        $display = [];
        foreach ($hospitals as $hospital) {
            $mapping = $this->resolveForHospital(
                $hospital,
                $contractMap,
                $planMap,
                $latestTxnMap,
                $factoriesById,
                $routesById,
                $defaultMap,
            );

            $label = $this->formatFactoryList($mapping['primary_factory_ids'], $factoriesById);
            $display[(int) $hospital->id] = [
                'label' => $label === '—' ? '' : $label,
                'source' => $mapping['primary_source'],
                'source_label' => $this->primarySourceLabel($mapping['primary_source']),
            ];
        }

        return $display;
    }

    /**
     * @return list<string>
     */
    public function exportHeaders(): array
    {
        return [
            'ลำดับ',
            'ID รพ.',
            'รหัส รพ.',
            'ชื่อโรงพยาบาล',
            'สายงาน',
            'โรงกำจัด (สัญญา)',
            'โรงกำจัด (แผนขนส่ง)',
            'โรงกำจัด (รายการล่าสุด)',
            'วันที่รายการล่าสุด',
            'แหล่งที่ใช้เป็นหลัก',
            'โรงกำจัดหลัก',
            'สถานะ รพ.',
        ];
    }

    /**
     * @return Collection<int, array<int, mixed>>
     */
    public function exportRows(?Collection $hospitals = null): Collection
    {
        $contractMap = $this->contractFactoryIdsByHospital();
        $planMap = $this->planFactoryIdsByHospital();
        $latestTxnMap = $this->latestTransactionFactoryByHospital();
        $factoriesById = Factory::query()->get(['id', 'full_name', 'shot_name'])->keyBy('id');
        $routesById = ParentZone::query()->routes()->get()->keyBy('id');

        $hospitals ??= Hospital::query()
            ->with(['parentZone.parentZone', 'parentZone.thailandProvinces'])
            ->orderBy('hospital_name')
            ->get();

        return $hospitals->values()->map(function (Hospital $hospital, int $index) use (
            $contractMap,
            $planMap,
            $latestTxnMap,
            $factoriesById,
            $routesById,
        ) {
            $mapping = $this->resolveForHospital(
                $hospital,
                $contractMap,
                $planMap,
                $latestTxnMap,
                $factoriesById,
                $routesById,
            );

            $latestTxn = $mapping['latest_transaction'];
            $latestFactory = $latestTxn
                ? $this->factoryLabel($factoriesById->get($latestTxn['factory_id']))
                : '—';

            return [
                $index + 1,
                $hospital->id,
                $hospital->hospital_code ?? '',
                $hospital->hospital_name,
                $hospital->workRouteDisplayLabel() ?? '—',
                $this->formatFactoryList($mapping['contract_factory_ids'], $factoriesById),
                $this->formatFactoryList($mapping['plan_factory_ids'], $factoriesById),
                $latestFactory,
                $latestTxn['doc_date'] ?? '—',
                $this->primarySourceLabel($mapping['primary_source']),
                $this->formatFactoryList($mapping['primary_factory_ids'], $factoriesById),
                (int) $hospital->inactive === 0 ? 'ใช้งาน' : 'ระงับ',
            ];
        });
    }

    /**
     * @param  list<int>  $factoryIds
     */
    public function formatFactoryList(array $factoryIds, Collection $factoriesById): string
    {
        if ($factoryIds === []) {
            return '—';
        }

        return collect($factoryIds)
            ->map(fn (int $id) => $this->factoryLabel($factoriesById->get($id)) ?: (string) $id)
            ->implode('; ');
    }

    public function primarySourceLabel(string $source): string
    {
        return match ($source) {
            'hospital_default' => 'ตั้งค่าในโรงพยาบาล',
            'contract' => 'สัญญา',
            'plan' => 'แผนขนส่ง',
            'transaction' => 'ประวัติรายการล่าสุด',
            'route' => 'สายงาน/ภูมิภาค',
            default => 'ไม่ระบุ',
        };
    }

    private function factoryLabel(?Factory $factory): string
    {
        if ($factory === null) {
            return '';
        }

        $name = trim((string) ($factory->full_name ?: $factory->shot_name));

        return $name !== '' ? $name : (string) $factory->id;
    }

    private function hospitalContractHospitalColumn(): ?string
    {
        if (Schema::hasColumn('tb_hospital_contract', 'hospital_id')) {
            return 'hospital_id';
        }
        if (Schema::hasColumn('tb_hospital_contract', 'hos_id')) {
            return 'hos_id';
        }

        return null;
    }
}
