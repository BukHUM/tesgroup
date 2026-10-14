<?php

namespace App\Services;

use App\Models\User;
use App\Support\SchemaCache;
use App\Support\TransactionRefNo;
use App\Support\TransactionTables;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Global header search across master + operational tables, scoped by work routes.
 */
class GlobalSearchService
{
    private const CACHE_TTL_SECONDS = 300;

    private const PER_TYPE_LIMIT = 3;

    /**
     * @return list<array<string, mixed>>
     */
    public function search(User $user, string $query, int $limit = 10): array
    {
        $query = trim($query);
        $limit = max(1, min(50, $limit));

        if (mb_strlen($query) < 2) {
            return [];
        }

        $routeIds = $this->resolveRouteScope($user);
        $cacheKey = $this->cacheKey((int) $user->id, $query, $limit, $routeIds);

        return Cache::remember(
            $cacheKey,
            self::CACHE_TTL_SECONDS,
            fn () => $this->performSearch($user, $query, $limit, $routeIds)
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchUncached(User $user, string $query, int $limit = 10): array
    {
        $query = trim($query);
        $limit = max(1, min(100, $limit));

        if (mb_strlen($query) < 2) {
            return [];
        }

        return $this->performSearch($user, $query, $limit, $this->resolveRouteScope($user));
    }

    /**
     * null = admin (ทุกสาย), list = สายที่ดูแล, [] = ไม่มีสาย (ประเภทผูกสายคืนว่าง)
     *
     * @return list<int>|null
     */
    public function resolveRouteScope(User $user): ?array
    {
        if ($user->isAdmin()) {
            return null;
        }

        return $user->workRouteIds();
    }

    /**
     * @param  list<int>|null  $routeIds
     */
    public function cacheKey(int $userId, string $query, int $limit, ?array $routeIds): string
    {
        $routeHash = $routeIds === null
            ? 'all'
            : md5(implode(',', $routeIds));

        return 'global_search_'.$userId.'_'.md5($query.'_'.$limit.'_'.$routeHash);
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return list<array<string, mixed>>
     */
    private function performSearch(User $user, string $query, int $limit, ?array $routeIds): array
    {
        $perType = max(self::PER_TYPE_LIMIT, (int) ceil($limit / 4));
        $results = collect();

        if ($user->hasWebPermission('users')) {
            $results = $results->merge($this->searchUsers($query, $perType, $routeIds));
        }
        if ($user->hasWebPermission('hospitals')) {
            $results = $results->merge($this->searchHospitals($query, $perType, $routeIds));
        }
        if ($user->hasWebPermission('factories')) {
            $results = $results->merge($this->searchFactories($query, $perType, $routeIds));
        }
        if ($user->hasWebPermission('suppliers')) {
            $results = $results->merge($this->searchSuppliers($query, $perType));
        }
        if ($user->hasWebPermission('cars')) {
            $results = $results->merge($this->searchVehicles($query, $perType, $routeIds));
        }
        if ($user->hasWebPermission('transactions')) {
            $results = $results->merge($this->searchTransactions($query, $perType, $routeIds));
        }
        if ($user->hasWebPermission('waste_types')) {
            $results = $results->merge($this->searchWasteTypes($query, $perType));
        }

        return $results->take($limit)->values()->all();
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return Collection<int, array<string, mixed>>
     */
    private function searchUsers(string $query, int $limit, ?array $routeIds): Collection
    {
        if ($routeIds !== null && $routeIds === []) {
            return collect();
        }

        $like = '%'.$query.'%';
        $q = DB::table('tb_user')
            ->where('inactive', 0)
            ->where(function ($inner) use ($like) {
                $inner->where('full_name', 'like', $like)
                    ->orWhere('uname', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhere('user_code', 'like', $like);
            })
            ->select('id', 'full_name', 'uname', 'email', 'phone', 'user_code');

        if ($routeIds !== null) {
            $q->whereExists(function ($sub) use ($routeIds) {
                $sub->selectRaw('1')
                    ->from('tb_user_parent_zone as upz')
                    ->whereColumn('upz.user_id', 'tb_user.id')
                    ->whereIn('upz.parent_zone_id', $routeIds);
            });
        }

        return $q->orderBy('full_name')->limit($limit)->get()->map(function ($user) use ($query) {
            $name = $user->full_name ?: $user->uname;

            return [
                'type' => 'user',
                'id' => (int) $user->id,
                'title' => $this->highlightText((string) $name, $query),
                'subtitle' => $user->email ?: ($user->user_code ?: $user->uname),
                'url' => route('users.show', $user->id),
                'icon' => 'fas fa-user',
                'icon_color' => 'text-blue-500',
            ];
        });
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return Collection<int, array<string, mixed>>
     */
    private function searchHospitals(string $query, int $limit, ?array $routeIds): Collection
    {
        if ($routeIds !== null && $routeIds === []) {
            return collect();
        }

        $like = '%'.$query.'%';
        $q = DB::table('tb_hospital')
            ->where('inactive', 0)
            ->where(function ($inner) use ($like) {
                $inner->where('hospital_name', 'like', $like)
                    ->orWhere('hospital_code', 'like', $like)
                    ->orWhere('tel', 'like', $like);
            })
            ->select('id', 'hospital_name', 'hospital_code', 'tel');

        if ($routeIds !== null) {
            $q->whereIn('parent_zone_id', $routeIds);
        }

        return $q->orderBy('hospital_name')->limit($limit)->get()->map(function ($hospital) use ($query) {
            $subtitle = $hospital->hospital_code
                ? $hospital->hospital_code.($hospital->tel ? ' - '.$hospital->tel : '')
                : (string) $hospital->tel;

            return [
                'type' => 'hospital',
                'id' => (int) $hospital->id,
                'title' => $this->highlightText((string) $hospital->hospital_name, $query),
                'subtitle' => $subtitle,
                'url' => route('hospitals.show', $hospital->id),
                'icon' => 'fas fa-hospital',
                'icon_color' => 'text-pink-500',
            ];
        });
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return Collection<int, array<string, mixed>>
     */
    private function searchFactories(string $query, int $limit, ?array $routeIds): Collection
    {
        if ($routeIds !== null && $routeIds === []) {
            return collect();
        }

        $like = '%'.$query.'%';
        $q = DB::table('tb_factory')
            ->where('inactive', 0)
            ->where(function ($inner) use ($like) {
                $inner->where('shot_name', 'like', $like)
                    ->orWhere('full_name', 'like', $like)
                    ->orWhere('factory_code', 'like', $like)
                    ->orWhere('address', 'like', $like);
            })
            ->select('id', 'shot_name', 'full_name', 'factory_code', 'address');

        if ($routeIds !== null) {
            $q->where(function ($scope) use ($routeIds) {
                $scope->whereIn('parent_zone_id', $routeIds);
                if (SchemaCache::hasTable('tb_factory_parent_zone')) {
                    $scope->orWhereExists(function ($sub) use ($routeIds) {
                        $sub->selectRaw('1')
                            ->from('tb_factory_parent_zone as fpz')
                            ->whereColumn('fpz.factory_id', 'tb_factory.id')
                            ->whereIn('fpz.parent_zone_id', $routeIds);
                    });
                }
            });
        }

        return $q->orderBy('shot_name')->limit($limit)->get()->map(function ($factory) use ($query) {
            $name = $factory->shot_name ?: $factory->full_name;
            $subtitle = $factory->factory_code
                ? $factory->factory_code.($factory->address ? ' - '.$factory->address : '')
                : (string) $factory->address;

            return [
                'type' => 'factory',
                'id' => (int) $factory->id,
                'title' => $this->highlightText((string) $name, $query),
                'subtitle' => $subtitle,
                'url' => route('factories.show', $factory->id),
                'icon' => 'fas fa-industry',
                'icon_color' => 'text-orange-500',
            ];
        });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function searchSuppliers(string $query, int $limit): Collection
    {
        $like = '%'.$query.'%';

        return DB::table('tb_supplier')
            ->where('inactive', 0)
            ->where(function ($inner) use ($like) {
                $inner->where('sup_name', 'like', $like)
                    ->orWhere('sup_code', 'like', $like);
            })
            ->select('id', 'sup_name', 'sup_code')
            ->orderBy('sup_name')
            ->limit($limit)
            ->get()
            ->map(fn ($supplier) => [
                'type' => 'supplier',
                'id' => (int) $supplier->id,
                'title' => $this->highlightText((string) $supplier->sup_name, $query),
                'subtitle' => (string) $supplier->sup_code,
                'url' => route('suppliers.show', $supplier->id),
                'icon' => 'fas fa-handshake',
                'icon_color' => 'text-green-500',
            ]);
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return Collection<int, array<string, mixed>>
     */
    private function searchVehicles(string $query, int $limit, ?array $routeIds): Collection
    {
        if ($routeIds !== null && $routeIds === []) {
            return collect();
        }

        $like = '%'.$query.'%';
        $q = DB::table('tb_car')
            ->where('inactive', 0)
            ->where('car_no', '!=', \App\Models\Car::SENTINEL_CAR_NO)
            ->where(function ($inner) use ($like) {
                $inner->where('car_no', 'like', $like)
                    ->orWhere('brand', 'like', $like)
                    ->orWhere('model', 'like', $like);
            })
            ->select('id', 'car_no', 'brand', 'model');

        if ($routeIds !== null) {
            if (! SchemaCache::hasTable('tb_car_parent_zone')) {
                return collect();
            }
            $q->whereExists(function ($sub) use ($routeIds) {
                $sub->selectRaw('1')
                    ->from('tb_car_parent_zone as cpz')
                    ->whereColumn('cpz.car_id', 'tb_car.id')
                    ->whereIn('cpz.parent_zone_id', $routeIds);
            });
        }

        return $q->orderBy('car_no')->limit($limit)->get()->map(fn ($vehicle) => [
            'type' => 'vehicle',
            'id' => (int) $vehicle->id,
            'title' => $this->highlightText((string) $vehicle->car_no, $query),
            'subtitle' => trim(($vehicle->brand ?? '').' '.($vehicle->model ?? '')),
            'url' => route('vehicles.show', $vehicle->id),
            'icon' => 'fas fa-truck',
            'icon_color' => 'text-blue-500',
        ]);
    }

    /**
     * @param  list<int>|null  $routeIds
     * @return Collection<int, array<string, mixed>>
     */
    private function searchTransactions(string $query, int $limit, ?array $routeIds): Collection
    {
        if ($routeIds !== null && $routeIds === []) {
            return collect();
        }

        $like = '%'.$query.'%';
        $tbl = TransactionTables::allTransactions();
        $q = DB::table($tbl.' as t')
            ->where('t.inactive', 0)
            ->where(function (Builder $inner) use ($like) {
                $inner->where('t.ref_no', 'like', $like)
                    ->orWhere('t.note', 'like', $like)
                    ->orWhere('t.id', 'like', $like);

                $driver = DB::connection()->getDriverName();
                if ($driver === 'sqlite') {
                    $inner->orWhereRaw("printf('TN-%08d', t.id) LIKE ?", [$like]);
                } else {
                    $inner->orWhereRaw("CONCAT('TN-', LPAD(t.id, 8, '0')) LIKE ?", [$like]);
                }

                $inner->orWhereExists(function ($sub) use ($like) {
                    $sub->selectRaw('1')
                        ->from('tb_hospital as h2')
                        ->whereColumn('h2.id', 't.hospital_id')
                        ->where('h2.hospital_name', 'like', $like);
                });

                if (SchemaCache::hasColumn('tb_transaction', 'driver_id')) {
                    $inner->orWhereExists(function ($sub) use ($like) {
                        $sub->selectRaw('1')
                            ->from('tb_user as u_drv')
                            ->whereColumn('u_drv.id', 't.driver_id')
                            ->where(function ($uq) use ($like) {
                                $uq->where('u_drv.full_name', 'like', $like)
                                    ->orWhere('u_drv.user_code', 'like', $like)
                                    ->orWhere('u_drv.uname', 'like', $like);
                            });
                    });
                }

                if (SchemaCache::hasTable('tb_transaction_worker')) {
                    $inner->orWhereExists(function ($sub) use ($like) {
                        $sub->selectRaw('1')
                            ->from('tb_transaction_worker as tw')
                            ->join('tb_user as u_tw', 'u_tw.id', '=', 'tw.user_id')
                            ->whereColumn('tw.transaction_id', 't.id')
                            ->where('tw.inactive', 0)
                            ->where(function ($uq) use ($like) {
                                $uq->where('u_tw.full_name', 'like', $like)
                                    ->orWhere('u_tw.user_code', 'like', $like)
                                    ->orWhere('u_tw.uname', 'like', $like);
                            });
                    });
                }

                if (SchemaCache::hasColumn('tb_transaction', 'car_id') && SchemaCache::hasTable('tb_car')) {
                    $inner->orWhereExists(function ($sub) use ($like) {
                        $sub->selectRaw('1')
                            ->from('tb_car as c2')
                            ->whereColumn('c2.id', 't.car_id')
                            ->where('c2.car_no', 'like', $like);
                    });
                }
            })
            ->select('t.id', 't.ref_no', 't.note', 't.doc_date');

        if ($routeIds !== null) {
            $q->whereIn('t.route_parent_zone_id', $routeIds);
        }

        return $q->orderByDesc('t.doc_date')->orderByDesc('t.id')->limit($limit)->get()
            ->map(function ($transaction) use ($query) {
                $display = TransactionRefNo::display($transaction->ref_no, $transaction->id);
                $subtitle = $transaction->note
                    ? $transaction->note.' - '.$transaction->doc_date
                    : (string) $transaction->doc_date;

                return [
                    'type' => 'transaction',
                    'id' => (int) $transaction->id,
                    'title' => $this->highlightText($display, $query),
                    'subtitle' => $subtitle,
                    'url' => route('transactions.show', $transaction->id),
                    'icon' => 'fas fa-clipboard-list',
                    'icon_color' => 'text-purple-500',
                ];
            });
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    private function searchWasteTypes(string $query, int $limit): Collection
    {
        $like = '%'.$query.'%';

        return DB::table('tb_waste_type')
            ->where('inactive', 0)
            ->where('waste_name', 'like', $like)
            ->select('id', 'waste_name')
            ->orderBy('waste_name')
            ->limit($limit)
            ->get()
            ->map(fn ($wasteType) => [
                'type' => 'waste_type',
                'id' => (int) $wasteType->id,
                'title' => $this->highlightText((string) $wasteType->waste_name, $query),
                'subtitle' => 'ประเภทมูลฝอย',
                'url' => route('waste-types.show', $wasteType->id),
                'icon' => 'fas fa-trash',
                'icon_color' => 'text-red-500',
            ]);
    }

    private function highlightText(?string $text, string $query): string
    {
        if ($query === '' || $text === null || $text === '') {
            return e((string) $text);
        }

        $escaped = e($text);

        return (string) preg_replace(
            '/('.preg_quote(e($query), '/').')/iu',
            '<mark class="bg-yellow-200 px-1 rounded">$1</mark>',
            $escaped
        );
    }
}
