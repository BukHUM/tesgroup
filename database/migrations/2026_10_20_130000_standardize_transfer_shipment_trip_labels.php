<?php

declare(strict_types=1);

use App\Support\TransferShipmentRefNo;
use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_transfer_shipment') || ! Schema::hasColumn('tb_transfer_shipment', 'trip_label')) {
            return;
        }

        $shipments = DB::table('tb_transfer_shipment')
            ->orderBy('shipment_date')
            ->orderBy('id')
            ->get(['id', 'trip_label', 'shipment_date', 'created_at']);

        $nextSequenceByDate = [];
        foreach ($shipments as $shipment) {
            $sequence = TransferShipmentRefNo::parseSequence((string) ($shipment->trip_label ?? ''));
            if ($sequence === null) {
                continue;
            }

            $dateKey = $this->shipmentDateKey($shipment);
            $nextSequenceByDate[$dateKey] = max($nextSequenceByDate[$dateKey] ?? 0, $sequence);
        }

        foreach ($shipments as $shipment) {
            if (TransferShipmentRefNo::isStandardFormat((string) ($shipment->trip_label ?? ''))) {
                continue;
            }

            $date = Carbon::parse($this->shipmentDateKey($shipment))->startOfDay();
            $dateKey = $date->toDateString();
            $sequence = ($nextSequenceByDate[$dateKey] ?? 0) + 1;
            $nextSequenceByDate[$dateKey] = $sequence;

            DB::table('tb_transfer_shipment')
                ->where('id', $shipment->id)
                ->update(['trip_label' => TransferShipmentRefNo::build($date, $sequence)]);
        }
    }

    public function down(): void
    {
        // รหัสเดิมก่อนแปลงไม่ได้จัดเก็บไว้ จึงย้อนกลับไม่ได้
    }

    private function shipmentDateKey(object $shipment): string
    {
        $date = $shipment->shipment_date ?: $shipment->created_at;

        return Carbon::parse($date ?: now())->toDateString();
    }
};
