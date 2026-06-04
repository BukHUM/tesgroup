<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Http\JsonResponse;

/**
 * Standard mobile envelope for simple read/write endpoints.
 */
trait MobileSimpleApiResult
{
    /**
     * @param  array<string, mixed>  $extra
     */
    protected function mobileSimpleResult(
        string $success,
        mixed $data = [],
        string $message = '',
        array $extra = [],
    ): JsonResponse {
        return $this->mobileJsonResponse(array_merge([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $message,
        ], $extra));
    }
}
