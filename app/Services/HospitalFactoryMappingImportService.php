<?php

namespace App\Services;

use App\Models\Factory;
use App\Models\Hospital;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class HospitalFactoryMappingImportService
{
    /**
     * @param  list<array{hospital_id: int, factory_label: string}>  $payload
     * @return array{
     *   planned: list<array{
     *     hospital_id: int,
     *     hospital_name: string,
     *     from_factory_id: ?int,
     *     from_factory_label: string,
     *     to_factory_id: ?int,
     *     to_factory_label: string,
     *     missing_factory: bool
     *   }>,
     *   skipped_same: int,
     *   not_found: int,
     *   skipped_empty: int,
     *   unresolved_factory: int
     * }
     */
    public function buildImportPlan(array $payload, bool $onlyChanged = true): array
    {
        if (! Schema::hasColumn('tb_hospital', 'default_factory_id')) {
            return [
                'planned' => [],
                'skipped_same' => 0,
                'not_found' => 0,
                'skipped_empty' => 0,
                'unresolved_factory' => 0,
            ];
        }

        $hospitalIds = collect($payload)->pluck('hospital_id')->unique()->values()->all();
        $hospitalsById = Hospital::query()
            ->whereIn('id', $hospitalIds)
            ->get(['id', 'hospital_name', 'default_factory_id'])
            ->keyBy('id');

        $factoriesById = Factory::query()->active()->get(['id', 'full_name', 'shot_name'])->keyBy('id');
        $factoryIdByLabel = $this->factoryIdByLabelMap($factoriesById);

        $planned = [];
        $skippedSame = 0;
        $notFound = 0;
        $skippedEmpty = 0;
        $unresolvedFactory = 0;

        foreach ($payload as $row) {
            $hospitalId = (int) $row['hospital_id'];
            $hospital = $hospitalsById->get($hospitalId);
            if ($hospital === null) {
                $notFound++;

                continue;
            }

            $factoryLabel = trim((string) ($row['factory_label'] ?? ''));
            if ($factoryLabel === '') {
                $skippedEmpty++;

                continue;
            }

            $targetFactoryId = $this->resolveFactoryId($factoryLabel, $factoryIdByLabel);
            if ($targetFactoryId === null) {
                $unresolvedFactory++;

                continue;
            }

            $currentFactoryId = (int) ($hospital->default_factory_id ?? 0);
            if ($onlyChanged && $currentFactoryId === $targetFactoryId) {
                $skippedSame++;

                continue;
            }

            $planned[] = [
                'hospital_id' => $hospitalId,
                'hospital_name' => (string) $hospital->hospital_name,
                'from_factory_id' => $currentFactoryId > 0 ? $currentFactoryId : null,
                'from_factory_label' => $this->factoryLabel($factoriesById->get($currentFactoryId)),
                'to_factory_id' => $targetFactoryId,
                'to_factory_label' => $this->factoryLabel($factoriesById->get($targetFactoryId)),
                'missing_factory' => false,
            ];
        }

        return [
            'planned' => $planned,
            'skipped_same' => $skippedSame,
            'not_found' => $notFound,
            'skipped_empty' => $skippedEmpty,
            'unresolved_factory' => $unresolvedFactory,
        ];
    }

    /**
     * @param  list<array{hospital_id: int, to_factory_id: int}>  $planned
     * @return array{updated: int}
     */
    public function applyImportPlan(array $planned): array
    {
        $updated = 0;
        foreach ($planned as $item) {
            $affected = Hospital::query()
                ->whereKey((int) $item['hospital_id'])
                ->update(['default_factory_id' => (int) $item['to_factory_id']]);
            if ($affected > 0) {
                $updated++;
            }
        }

        return ['updated' => $updated];
    }

    /**
     * @param  Collection<int, Factory>  $factoriesById
     * @return array<string, int>
     */
    private function factoryIdByLabelMap(Collection $factoriesById): array
    {
        $map = [];
        foreach ($factoriesById as $factory) {
            foreach ([$factory->full_name, $factory->shot_name] as $label) {
                $key = $this->normalizeLabel((string) $label);
                if ($key !== '') {
                    $map[$key] = (int) $factory->id;
                }
            }
        }

        return $map;
    }

    /**
     * @param  array<string, int>  $factoryIdByLabel
     */
    private function resolveFactoryId(string $rawLabel, array $factoryIdByLabel): ?int
    {
        $first = trim(explode(';', $rawLabel)[0] ?? '');
        $key = $this->normalizeLabel($first);

        return $key !== '' ? ($factoryIdByLabel[$key] ?? null) : null;
    }

    private function normalizeLabel(string $label): string
    {
        return mb_strtolower(trim($label));
    }

    private function factoryLabel(?Factory $factory): string
    {
        if ($factory === null) {
            return '—';
        }

        $name = trim((string) ($factory->full_name ?: $factory->shot_name));

        return $name !== '' ? $name : (string) $factory->id;
    }
}
