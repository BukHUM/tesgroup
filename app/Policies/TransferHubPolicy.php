<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Transaction;
use App\Models\TransferShipment;
use App\Models\User;

/**
 * Authorization for transfer-hub yard / load / shipment actions.
 * Reuses web permission `transactions` (same route group as factory visits).
 */
final class TransferHubPolicy
{
    public function viewYard(User $user): bool
    {
        return $user->hasWebPermission('transactions');
    }

    public function receiveAtHub(User $user, Transaction $transaction): bool
    {
        return $user->hasWebPermission('transactions');
    }

    public function createLoad(User $user): bool
    {
        return $user->hasWebPermission('transactions');
    }

    public function createShipment(User $user): bool
    {
        return $user->hasWebPermission('transactions');
    }

    public function updateShipment(User $user, TransferShipment $shipment): bool
    {
        return $user->hasWebPermission('transactions');
    }

    public function completeShipment(User $user, TransferShipment $shipment): bool
    {
        return $user->hasWebPermission('transactions');
    }

    public function viewReport(User $user): bool
    {
        return $user->hasWebPermission('transactions');
    }
}
