<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Services\LineCollectionNotificationService;
use App\Support\GeoDistance;
use Illuminate\Http\Request;

class MobileLineController extends Controller
{
    public function __construct(
        private readonly LineCollectionNotificationService $lineNotifications,
    ) {}

    /**
     * เริ่มเดินทางไปโรงพยาบาล — ส่ง LINE "กำลังจะไป"
     */
    public function startDeparture(Request $request)
    {
        $request->validate([
            'transaction_id' => 'required_without:transection_id|integer',
            'transection_id' => 'required_without:transaction_id|integer',
            'next_hospital_id' => 'nullable|integer|exists:tb_hospital,id',
        ]);

        $transactionId = (int) ($request->input('transaction_id') ?? $request->input('transection_id'));
        $transaction = Transaction::query()->where('id', $transactionId)->where('inactive', 0)->first();

        if (! $transaction) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'ไม่พบรายการขนส่ง',
                'line_sent' => false,
            ], 200);
        }

        $result = $this->lineNotifications->startDeparture(
            $transaction,
            $request->input('next_hospital_id') ? (int) $request->input('next_hospital_id') : null,
        );

        return response()->json($result, 200);
    }

    /**
     * รับพิกัดพนักงาน — อาจส่ง LINE "ใกล้จะถึง"
     */
    public function reportLocation(Request $request)
    {
        $request->validate([
            'transaction_id' => 'required_without:transection_id|integer',
            'transection_id' => 'required_without:transaction_id|integer',
            'latitude' => 'required',
            'longitude' => 'required',
        ]);

        $lat = GeoDistance::parseCoordinate($request->input('latitude'));
        $lng = GeoDistance::parseCoordinate($request->input('longitude'));

        if ($lat === null || $lng === null) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'พิกัดไม่ถูกต้อง',
                'line_sent' => false,
            ], 200);
        }

        $transactionId = (int) ($request->input('transaction_id') ?? $request->input('transection_id'));
        $transaction = Transaction::query()->where('id', $transactionId)->where('inactive', 0)->first();

        if (! $transaction) {
            return response()->json([
                'fnsuccess' => 'false',
                'message' => 'ไม่พบรายการขนส่ง',
                'line_sent' => false,
            ], 200);
        }

        $result = $this->lineNotifications->reportLocation($transaction, $lat, $lng);

        return response()->json($result, 200);
    }
}
