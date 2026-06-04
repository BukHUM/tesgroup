<?php

namespace App\Services\Mobile;

use Illuminate\Support\Facades\Cache;

class MobileTransactionEmpEnvelopeCache
{
    private const TTL_SECONDS = 60;

    /**
     * @return array<string, mixed>
     */
    public function remember(int $transactionId, callable $builder): array
    {
        if ($transactionId <= 0) {
            return $builder();
        }

        return Cache::remember(
            'mobile_tx_emp_envelope:v1:'.$transactionId,
            self::TTL_SECONDS,
            static fn () => $builder(),
        );
    }

    public function forget(int $transactionId): void
    {
        if ($transactionId > 0) {
            Cache::forget('mobile_tx_emp_envelope:v1:'.$transactionId);
        }
    }
}
