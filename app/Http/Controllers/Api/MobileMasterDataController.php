<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Support\MobileMasterData;
use Illuminate\Http\Request;

class MobileMasterDataController extends Controller
{
    /**
     * Sync lightweight master (allpos). QR is loaded per hospital via syncQr.
     */
    public function sync(Request $request)
    {
        return response()->json([
            'fnsuccess' => 'true',
            'message' => '',
            'allpos' => MobileMasterData::allPositions(),
            'qr' => [],
            'qr_deferred' => true,
            'appver' => $this->appVersion(),
        ], 200);
    }

    /**
     * Incremental tank QR for hospitals the driver works with today.
     */
    public function syncQr(Request $request)
    {
        $request->validate([
            'hospital_id' => 'nullable|integer|min:1',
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

        $qr = MobileMasterData::tankQrCodesForHospitals($ids);

        return response()->json([
            'fnsuccess' => 'true',
            'message' => '',
            'qr' => $qr,
            'hospital_ids' => array_values(array_unique(array_map('intval', $ids))),
            'appver' => $this->appVersion(),
        ], 200);
    }

    private function appVersion(): string
    {
        try {
            $data = \Illuminate\Support\Facades\DB::select('SELECT * FROM tb_appversion LIMIT 1');
            $row = $data[0] ?? null;
            if ($row === null) {
                return '1.0.0';
            }

            return $row->version_id ?? $row->version ?? '1.0.0';
        } catch (\Throwable) {
            return '1.0.0';
        }
    }
}
