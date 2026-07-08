<?php

namespace App\Services;

use App\Models\ParentZone;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EquipmentWorkRouteService
{
    public function assignableRouteZones()
    {
        return ParentZone::query()
            ->routes()
            ->active()
            ->with('parentZone')
            ->orderBy('parent_zone_name')
            ->get();
    }

    /**
     * @return array<int>
     */
    public function validatedRouteZoneIds(Request $request): array
    {
        $raw = $request->input('route_zone_ids', []);
        if (! is_array($raw)) {
            return [];
        }

        $ids = collect($raw)
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $validIds = ParentZone::query()
            ->whereIn('id', $ids)
            ->where(function ($q) {
                $q->whereNotNull('parent_id')
                    ->orWhere('applies_all_regions', true);
            })
            ->where('inactive', 0)
            ->pluck('id');

        if ($validIds->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'route_zone_ids' => 'มีรายการสายงานที่ไม่ถูกต้องหรือไม่ใช่ระดับสายที่ใช้งาน',
            ]);
        }

        return $validIds->map(fn ($id) => (int) $id)->sort()->values()->all();
    }

    public function applyRouteFilter(Builder $query, int $routeId, ?string $hospitalRelation = 'hospital'): void
    {
        $route = ParentZone::query()->active()->routes()->find($routeId);
        if (! $route) {
            $query->whereRaw('0 = 1');

            return;
        }

        $regionId = (int) $route->parent_id;

        $query->where(function (Builder $outer) use ($routeId, $hospitalRelation, $regionId) {
            $outer->whereHas('parentZones', fn (Builder $pz) => $pz->where('tb_parent_zone.id', $routeId));

            if ($hospitalRelation !== null) {
                $outer->orWhereHas($hospitalRelation, function (Builder $hq) use ($routeId, $regionId) {
                    $hq->where(function (Builder $h) use ($routeId, $regionId) {
                        $h->where('parent_zone_id', $routeId);
                        if ($regionId > 0) {
                            $h->orWhere('parent_zone_id', $regionId);
                        }
                    });
                });
            }
        });
    }
}
