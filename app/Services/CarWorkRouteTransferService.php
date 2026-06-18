<?php

namespace App\Services;

use App\Models\Car;
use App\Models\ParentZone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CarWorkRouteTransferService
{
    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *   planned: list<array<string, mixed>>,
     *   not_found: int,
     *   skipped_no_routes: int,
     *   skipped_same: int,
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
        $unresolvedRoutes = 0;

        $entries = $payload['cars'] ?? [];
        if (! is_array($entries)) {
            return [
                'planned' => [],
                'not_found' => 0,
                'skipped_no_routes' => 0,
                'skipped_same' => 0,
                'unresolved_routes' => 0,
            ];
        }

        foreach ($entries as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $car = $this->findCar($entry);
            if ($car === null) {
                $notFound++;

                continue;
            }

            [$routeIds, $missingRouteCodes] = $this->resolveRouteIdsFromEntry($entry, $routeIdByCode, $validRouteSet);
            $unresolvedRoutes += count($missingRouteCodes);

            if ($routeIds === []) {
                $skippedNoRoutes++;

                continue;
            }

            $carId = (int) $car->id;
            $current = DB::table('tb_car_parent_zone')
                ->where('car_id', $carId)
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
                'car_id' => $carId,
                'car_no' => (string) $car->car_no,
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
            'unresolved_routes' => $unresolvedRoutes,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $planned
     * @return array{cars: int, links: int}
     */
    public function applyImportPlan(array $planned): array
    {
        if ($planned === [] || ! Schema::hasTable('tb_car_parent_zone')) {
            return ['cars' => 0, 'links' => 0];
        }

        $now = now();
        $cars = 0;
        $links = 0;

        DB::transaction(function () use ($planned, $now, &$cars, &$links) {
            foreach ($planned as $item) {
                $carId = (int) $item['car_id'];
                $routeIds = array_map('intval', $item['to_routes'] ?? []);

                DB::table('tb_car_parent_zone')->where('car_id', $carId)->delete();

                foreach ($routeIds as $routeId) {
                    DB::table('tb_car_parent_zone')->insert([
                        'car_id' => $carId,
                        'parent_zone_id' => $routeId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                    $links++;
                }

                if ($routeIds !== []) {
                    $cars++;
                }
            }
        });

        cache()->forget('vehicles_stats');

        return ['cars' => $cars, 'links' => $links];
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function findCar(array $entry): ?Car
    {
        $carId = isset($entry['car_id']) ? (int) $entry['car_id'] : 0;
        if ($carId > 0) {
            $byId = Car::query()->excludingSentinel()->find($carId);
            if ($byId !== null) {
                return $byId;
            }
        }

        $carNo = trim((string) ($entry['car_no'] ?? ''));
        if ($carNo === '') {
            return null;
        }

        return Car::query()
            ->excludingSentinel()
            ->where('car_no', $carNo)
            ->first();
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
}
