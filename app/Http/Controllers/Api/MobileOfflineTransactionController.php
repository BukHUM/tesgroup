<?php

namespace App\Http\Controllers\Api;

use App\Http\Concerns\HandlesMobileIdempotency;
use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOfflineTransactionPhotosRequest;
use App\Http\Requests\StoreOfflineTransactionRequest;
use App\Http\Requests\StoreOfflineTransactionSignaturesRequest;
use App\Http\Requests\StoreOfflineTransactionWeightsRequest;
use App\Services\Mobile\OfflineTransactionIngestService;
use Illuminate\Http\JsonResponse;

class MobileOfflineTransactionController extends Controller
{
    use HandlesMobileIdempotency;
    use RespondsWithMobileJson;

    public function __construct(
        private readonly OfflineTransactionIngestService $ingest,
    ) {}

    public function create(StoreOfflineTransactionRequest $request): JsonResponse
    {
        if ($cached = $this->mobileIdempotencyCachedResponse($request)) {
            return response()->json($cached, 200);
        }

        $result = $this->ingest->create($request->validated(), (int) ($request->user()?->id ?? 0));
        $payload = $this->payloadFromResult($result);
        if (($result['ok'] ?? false) === true) {
            $this->mobileIdempotencyStore($request, $payload);
        }

        return response()->json($payload, (int) ($result['http_status'] ?? 200));
    }

    public function weights(StoreOfflineTransactionWeightsRequest $request, string $clientTxnId): JsonResponse
    {
        if ($cached = $this->mobileIdempotencyCachedResponse($request)) {
            return response()->json($cached, 200);
        }

        $result = $this->ingest->saveWeights($clientTxnId, $request->validated(), (int) ($request->user()?->id ?? 0));
        $payload = $this->payloadFromResult($result);
        if (($result['ok'] ?? false) === true) {
            $this->mobileIdempotencyStore($request, $payload);
        }

        return response()->json($payload, (int) ($result['http_status'] ?? 200));
    }

    public function photos(StoreOfflineTransactionPhotosRequest $request, string $clientTxnId): JsonResponse
    {
        if ($cached = $this->mobileIdempotencyCachedResponse($request)) {
            return response()->json($cached, 200);
        }

        $result = $this->ingest->savePhoto($clientTxnId, $request->validated(), (int) ($request->user()?->id ?? 0));
        $payload = $this->payloadFromResult($result);
        if (($result['ok'] ?? false) === true) {
            $this->mobileIdempotencyStore($request, $payload);
        }

        return response()->json($payload, (int) ($result['http_status'] ?? 200));
    }

    public function signatures(StoreOfflineTransactionSignaturesRequest $request, string $clientTxnId): JsonResponse
    {
        if ($cached = $this->mobileIdempotencyCachedResponse($request)) {
            return response()->json($cached, 200);
        }

        $result = $this->ingest->saveSignature($clientTxnId, $request->validated(), (int) ($request->user()?->id ?? 0));
        $payload = $this->payloadFromResult($result);
        if (($result['ok'] ?? false) === true) {
            $this->mobileIdempotencyStore($request, $payload);
        }

        return response()->json($payload, (int) ($result['http_status'] ?? 200));
    }

    /**
     * @param  array<string, mixed>  $result
     * @return array<string, mixed>
     */
    private function payloadFromResult(array $result): array
    {
        if (($result['ok'] ?? false) === true) {
            return [
                'fnsuccess' => 'true',
                'message' => '',
                'data' => (array) ($result['data'] ?? []),
            ];
        }

        return [
            'fnsuccess' => 'false',
            'message' => (string) ($result['message'] ?? 'ดำเนินการไม่สำเร็จ'),
            'data' => [],
        ];
    }
}
