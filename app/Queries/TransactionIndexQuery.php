<?php

declare(strict_types=1);

namespace App\Queries;

use App\Services\TransactionUnifiedQueryService;

/**
 * Read-side entry for the transactions index list.
 * Delegates to the existing unified query service during the incremental move to app/Queries.
 */
final class TransactionIndexQuery
{
    public function __construct(
        private readonly TransactionUnifiedQueryService $unified,
    ) {}

    public function service(): TransactionUnifiedQueryService
    {
        return $this->unified;
    }
}
