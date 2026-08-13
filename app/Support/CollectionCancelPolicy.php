<?php

namespace App\Support;

use App\Models\Transaction;
use App\Models\User;
use App\Services\Mobile\MobileEmployeeTransactionScope;
use App\Services\Mobile\MobileFactoryOpsUserPolicy;
use Illuminate\Support\Facades\DB;

final class CollectionCancelPolicy
{
    public static function canSubmit(User $user, Transaction $transaction): bool
    {
        if (app(MobileFactoryOpsUserPolicy::class)->isFactoryOpsUser($user)) {
            return false;
        }

        if ($user->bypassesMobileEmployeeScope()) {
            return true;
        }

        $query = DB::table('tb_transaction')->where('id', (int) $transaction->id);
        MobileEmployeeTransactionScope::constrainForUser($query, $user, 'tb_transaction');

        return $query->exists();
    }

    public static function canReview(User $user, ?int $routeParentZoneId): bool
    {
        if ($user->bypassesMobileEmployeeScope()) {
            return true;
        }

        if (! app(MobileFactoryOpsUserPolicy::class)->isFactoryOpsUser($user)) {
            return false;
        }

        $routeIds = $user->workRouteIds();
        if ($routeIds === []) {
            return true;
        }

        if ($routeParentZoneId === null || $routeParentZoneId < 1) {
            return true;
        }

        return in_array($routeParentZoneId, $routeIds, true);
    }

    /**
     * @return list<int>|null null = no route filter (admin / unscoped ops)
     */
    public static function reviewRouteIds(User $user): ?array
    {
        if ($user->bypassesMobileEmployeeScope()) {
            return null;
        }

        if (! app(MobileFactoryOpsUserPolicy::class)->isFactoryOpsUser($user)) {
            return [];
        }

        $routeIds = $user->workRouteIds();

        return $routeIds === [] ? null : $routeIds;
    }
}
