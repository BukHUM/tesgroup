<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Http\Concerns\HandlesMobileIdempotency;
use App\Services\Mobile\OfflineTransactionIngestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MobileOfflineTransactionController extends Controller
{
    use HandlesMobileIdempotency;
    use RespondsWithMobileJson;

    public function __construct(
        private readonly OfflineTransactionIngestService $ingest,
    ) {}

    public function create(Request $request): JsonResponse
    {
        if ($cached = $this->mobileIdempotencyCachedResponse($request)) {
            return response()->json($cached, 200);
        }

        $request->validate([
            'client_txn_id' => 'required|uuid',
            'hospital_id' => 'required|integer|min:1',
            'factory_id' => 'required|integer|min:1',
            'driver_id' => 'required|integer|min:1',
            'doc_date' => 'required|date',
            'waste_type_id' => 'required|integer|min:1',
            'tankcar' => 'nullable|in:N,Y,X',
            'qty' => 'nullable|integer|min:0',
            'car_id' => 'nullable|integer|min:0',
            'route_parent_zone_id' => 'nullable|integer|min:1',
            'is_emergency_origin' => 'nullable|boolean',
            'workers' => 'nullable|array',
        ]);

        $result = $this->ingest->create($request->all(), (int) ($request->user()?->id ?? 0));
        $payload = $this->payloadFromResult($result);
        if (($result['ok'] ?? false) === true) {
            $this->mobileIdempotencyStore($request, $payload);
        }

        return response()->json($payload, (int) ($result['http_status'] ?? 200));
    }

    public function weights(Request $request, string $clientTxnId): JsonResponse
    {
        if ($cached = $this->mobileIdempotencyCachedResponse($request)) {
            return response()->json($cached, 200);
        }

        $request->validate([
            'bag_mode' => 'nullable|boolean',
            'bag_count' => 'required_if:bag_mode,true|integer|min:1|max:999',
            'total_weight_kg' => 'required_if:bag_mode,true|numeric|min:0.01|max:99999',
            'lines' => 'required_unless:bag_mode,true|array',
            'lines.*.qrcode' => 'required_with:lines|string',
        ]);

        $result = $this->ingest->saveWeights($clientTxnId, $request->all(), (int) ($request->user()?->id ?? 0));
        $payload = $this->payloadFromResult($result);
        if (($result['ok'] ?? false) === true) {
            $this->mobileIdempotencyStore($request, $payload);
        }

        return response()->json($payload, (int) ($result['http_status'] ?? 200));
    }

    public function photos(Request $request, string $clientTxnId): JsonResponse
    {
        if ($cached = $this->mobileIdempotencyCachedResponse($request)) {
            return response()->json($cached, 200);
        }

        $request->validate([
            'base64' => 'required_without:image|string',
            'image' => 'required_without:base64|string',
            'kind' => 'nullable|in:before,after,evidence',
        ]);

        $result = $this->ingest->savePhoto($clientTxnId, $request->all(), (int) ($request->user()?->id ?? 0));
        $payload = $this->payloadFromResult($result);
        if (($result['ok'] ?? false) === true) {
            $this->mobileIdempotencyStore($request, $payload);
        }

        return response()->json($payload, (int) ($result['http_status'] ?? 200));
    }

    public function signatures(Request $request, string $clientTxnId): JsonResponse
    {
        if ($cached = $this->mobileIdempotencyCachedResponse($request)) {
            return response()->json($cached, 200);
        }

        $request->validate([
            'sign_type' => 'required|in:tes,hos,fac',
            'sign_name' => 'required|string|max:255',
            'base64' => 'required_without:sign_image|string',
            'sign_image' => 'required_without:base64|string',
        ]);

        $result = $this->ingest->saveSignature($clientTxnId, $request->all(), (int) ($request->user()?->id ?? 0));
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
