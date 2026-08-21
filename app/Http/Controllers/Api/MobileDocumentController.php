<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Mobile\MobileDocA5PngService;
use App\Services\Mobile\MobileReceiptThermalService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MobileDocumentController extends Controller
{
    /**
     * Mobile DocA5 manifest — PNG previews rendered on Laravel (Flutter: data[].URL = base64 PNG).
     *
     * Query: no = tb_transaction.id (digits) or ref_no; doc = comma-separated doc keys (e.g. doc011,doc012).
     */
    public function docA5(Request $request, MobileDocA5PngService $docA5)
    {
        $no = trim((string) $request->query('no', ''));
        $doc = trim((string) $request->query('doc', ''));

        if ($no === '' || $doc === '') {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'ต้องระบุพารามิเตอร์ no และ doc',
                'data' => [],
                'appver' => $this->mobileApiAppVersion(),
            ], 200);
        }

        if (! preg_match('/^[a-zA-Z0-9_,]+$/', $doc)) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'รูปแบบ doc ไม่ถูกต้อง',
                'data' => [],
                'appver' => $this->mobileApiAppVersion(),
            ], 200);
        }

        $transaction = $docA5->resolveTransaction($no);
        if ($transaction === null) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'ไม่พบธุรกรรมตามเลขที่ระบุ',
                'data' => [],
                'appver' => $this->mobileApiAppVersion(),
            ], 200);
        }

        try {
            $data = $docA5->renderManifest($transaction, $doc);
        } catch (\Throwable $e) {
            Log::error('DocA5 render failed', ['no' => $no, 'error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);

            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'สร้างเอกสารไม่สำเร็จ: '.$e->getMessage(),
                'data' => [],
                'appver' => $this->mobileApiAppVersion(),
            ], 200);
        }

        if ($data === []) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'ไม่มีรหัสเอกสารที่ใช้ได้ใน doc (หลังแยกค่า)',
                'data' => [],
                'no' => $no,
                'doc' => $doc,
                'appver' => $this->mobileApiAppVersion(),
            ], 200);
        }

        return response()->json([
            'fnsuccess' => 'true',
            'message' => '',
            'data' => $data,
            'appver' => $this->mobileApiAppVersion(),
        ], 200);
    }

    /**
     * Thermal receipt payload for mobile ESC/POS (58mm) — legacy field names.
     *
     * Query: no = tb_transaction.id (digits) or ref_no;
     *        variant = summary|full (default full).
     */
    public function receipt(Request $request, MobileReceiptThermalService $thermal)
    {
        $no = trim((string) $request->query('no', ''));
        $variant = MobileReceiptThermalService::normalizeVariant(
            $request->query('variant')
        );

        if ($no === '') {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'ต้องระบุพารามิเตอร์ no',
                'data' => null,
                'appver' => $this->mobileApiAppVersion(),
            ], 200);
        }

        $transaction = $thermal->resolveTransaction($no);
        if ($transaction === null) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'ไม่พบธุรกรรมตามเลขที่ระบุ',
                'data' => null,
                'appver' => $this->mobileApiAppVersion(),
            ], 200);
        }

        try {
            $data = $thermal->buildWithPreview($transaction, $variant);
        } catch (\Throwable $e) {
            Log::error('Receipt thermal payload failed', [
                'no' => $no,
                'variant' => $variant,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'สร้างข้อมูลใบเสร็จไม่สำเร็จ: '.$e->getMessage(),
                'data' => null,
                'appver' => $this->mobileApiAppVersion(),
            ], 200);
        }

        return response()->json([
            'fnsuccess' => 'true',
            'message' => '',
            'data' => $data,
            'appver' => $this->mobileApiAppVersion(),
        ], 200);
    }

    /**
     * Same source as other mobile API responses (`tb_appversion`).
     */
    private function mobileApiAppVersion(): string
    {
        try {
            $data = DB::select('SELECT * FROM tb_appversion LIMIT 1');
            $row = $data[0] ?? null;
            if ($row === null) {
                return '1.0.0';
            }

            return $row->version_id ?? $row->version ?? '1.0.0';
        } catch (\Throwable $e) {
            return '1.0.0';
        }
    }
}
