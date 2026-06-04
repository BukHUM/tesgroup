<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Services\Mobile\MobileAppVersionService;
use Illuminate\Http\JsonResponse;

/**
 * Shared mobile API JSON envelope (`fnsuccess`, `appver`, …).
 */
trait RespondsWithMobileJson
{
    /**
     * @param  array<string, mixed>  $payload
     */
    protected function mobileJsonResponse(array $payload, int $status = 200): JsonResponse
    {
        if (! array_key_exists('appver', $payload)) {
            $payload['appver'] = $this->mobileApiAppVersion();
        }

        return response()->json($payload, $status);
    }

    protected function mobileApiAppVersion(): string
    {
        return app(MobileAppVersionService::class)->current();
    }
}
