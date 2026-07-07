<?php

namespace App\Services\Mobile;

use App\Support\SchemaCache;

use App\Support\ParentZoneRouteLookup;
use Illuminate\Support\Facades\DB;

class MobileRequestChangeService
{
    /**
     * Legacy mobile shape: selectable destinations for tank reposition requests.
     *
     * @return list<array{id: string, name: string, type: string}>
     */
    public function listDestinationNames(?string $search = null): array
    {
        $rows = array_merge(
            $this->hospitals(),
            $this->factories(),
            $this->cars(),
            $this->routes(),
        );

        $needle = mb_strtolower(trim((string) $search));
        if ($needle !== '') {
            $rows = array_values(array_filter(
                $rows,
                static fn (array $row): bool => mb_strpos(mb_strtolower($row['name']), $needle) !== false,
            ));
        }

        usort(
            $rows,
            static fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']),
        );

        return $rows;
    }

    /**
     * @return list<array{id: string, name: string, type: string}>
     */
    private function hospitals(): array
    {
        if (! SchemaCache::hasTable('tb_hospital')) {
            return [];
        }

        try {
            $items = DB::select("
                SELECT id, hospital_name AS name
                FROM tb_hospital
                WHERE inactive = 0
                  AND IFNULL(zone_id, '') NOT IN ('TES', '')
                  AND IFNULL(hospital_name, '') <> ''
                ORDER BY hospital_name
            ");
        } catch (\Throwable) {
            return [];
        }

        return array_map(
            static fn (object $row): array => [
                'id' => (string) ($row->id ?? ''),
                'name' => (string) ($row->name ?? ''),
                'type' => 'hos',
            ],
            $items,
        );
    }

    /**
     * @return list<array{id: string, name: string, type: string}>
     */
    private function factories(): array
    {
        if (! SchemaCache::hasTable('tb_factory')) {
            return [];
        }

        try {
            $items = DB::table('tb_factory')
                ->where('inactive', 0)
                ->orderBy('shot_name')
                ->get(['id', 'shot_name']);
        } catch (\Throwable) {
            return [];
        }

        return $items
            ->map(static fn ($row): array => [
                'id' => (string) ($row->id ?? ''),
                'name' => (string) ($row->shot_name ?? ''),
                'type' => 'fac',
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: string, name: string, type: string}>
     */
    private function cars(): array
    {
        if (! SchemaCache::hasTable('tb_car')) {
            return [];
        }

        try {
            $items = DB::table('tb_car')
                ->where('inactive', 0)
                ->orderBy('car_no')
                ->get(['id', 'car_no']);
        } catch (\Throwable) {
            return [];
        }

        return $items
            ->map(static fn ($row): array => [
                'id' => (string) ($row->id ?? ''),
                'name' => trim((string) ($row->car_no ?? '')),
                'type' => 'car',
            ])
            ->filter(static fn (array $row): bool => $row['name'] !== '')
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: string, name: string, type: string}>
     */
    private function routes(): array
    {
        if (! SchemaCache::hasTable('tb_parent_zone')) {
            return [];
        }

        try {
            return ParentZoneRouteLookup::activeRoutes()
                ->map(static fn ($zone): array => [
                    'id' => (string) $zone->id,
                    'name' => $zone->routeHospitalDisplayLabel(),
                    'type' => 'zon',
                ])
                ->filter(static fn (array $row): bool => $row['name'] !== '')
                ->values()
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }
}
