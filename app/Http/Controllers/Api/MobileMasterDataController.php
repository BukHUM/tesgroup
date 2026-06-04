<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\RespondsWithMobileJson;
use App\Http\Controllers\Controller;
use App\Support\MobileMasterData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class MobileMasterDataController extends Controller
{
    use RespondsWithMobileJson;

    private const MAX_QR_HOSPITAL_IDS = 30;

    public function sync(Request $request)
    {
        $payload = Cache::remember('mobile_master_sync_allpos:v1', 600, static fn () => [
            'allpos' => MobileMasterData::allPositions(),
            'qr' => [],
            'qr_deferred' => true,
        ]);

        return $this->mobileJsonResponse(array_merge([
            'fnsuccess' => 'true',
            'message' => '',
        ], $payload));
    }

    public function syncQr(Request $request)
    {
        $request->validate([
            'hospital_id' => 'nullable|integer|min:1',
            'hospital_ids' => 'nullable',
        ]);

        $ids = $request->input('hospital_ids', []);
        if (is_string($ids)) {
            $decoded = json_decode($ids, true);
            $ids = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($ids)) {
            $ids = [];
        }
        if ($request->filled('hospital_id')) {
            $ids[] = (int) $request->input('hospital_id');
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if ($ids === []) {
            return $this->mobileJsonResponse([
                'fnsuccess' => 'false',
                'message' => 'hospital_ids required',
                'qr' => [],
                'hospital_ids' => [],
            ], 422);
        }

        if (count($ids) > self::MAX_QR_HOSPITAL_IDS) {
            $ids = array_slice($ids, 0, self::MAX_QR_HOSPITAL_IDS);
        }

        sort($ids);
        $cacheKey = 'mobile_master_sync_qr:v1:'.implode(',', $ids);
        $qr = Cache::remember($cacheKey, 300, static fn () => MobileMasterData::tankQrCodesForHospitals($ids));

        return $this->mobileJsonResponse([
            'fnsuccess' => 'true',
            'message' => '',
            'qr' => $qr,
            'hospital_ids' => $ids,
        ]);
    }
}
