<?php

namespace App\Services\Mobile;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MobileAuxiliaryWriteService
{
    public function __construct(
        private readonly MobileTankQrResolver $tanks,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function saveRequestChange(array $input, int $userId, int $updateBy): array
    {
        $rowId = (int) ($input['id'] ?? 0);
        $dataId = (string) ($input['data_id'] ?? '');
        $dataType = (string) ($input['data_type'] ?? '');
        $dataName = trim((string) ($input['data_name'] ?? ''));
        $qrcode = trim((string) ($input['qrcode'] ?? ''));
        $inactive = (int) ($input['inactive'] ?? 0);
        $now = now();

        if ($inactive === 0 && $qrcode === '') {
            return ['ok' => false, 'msg' => 'ไม่พบคิวอาร์โค้ด'];
        }

        if ($inactive === 0 && $this->tanks->findActiveByQrcode($qrcode) === null) {
            return ['ok' => false, 'msg' => 'ไม่พบถัง #'.$qrcode];
        }

        if ($rowId > 0) {
            $update = [
                'inactive' => $inactive,
                'data_id' => $dataId,
                'data_type' => $dataType,
                'qrcode' => $qrcode,
                'update_by' => $updateBy,
                'updated_at' => $now,
            ];
            if ($dataName !== '') {
                $update['data_name'] = $dataName;
            }

            DB::table('tb_request_change')->where('id', $rowId)->update($update);

            return ['ok' => true, 'id' => $rowId];
        }

        if (! Schema::hasTable('tb_request_change')) {
            return ['ok' => false, 'msg' => 'ระบบคำขอเปลี่ยนถังยังไม่พร้อม'];
        }

        $id = (int) DB::table('tb_request_change')->insertGetId([
            'inactive' => $inactive,
            'user_id' => $userId,
            'data_id' => $dataId,
            'data_type' => $dataType,
            'data_name' => $dataName,
            'qrcode' => $qrcode,
            'update_by' => $updateBy,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return ['ok' => true, 'id' => $id];
    }

    public function saveLocalStorage(int $userId, string $data): void
    {
        $now = now();
        $existing = DB::table('tb_local_storage')->where('user_id', $userId)->first();

        if ($existing) {
            DB::table('tb_local_storage')->where('user_id', $userId)->update([
                'inactive' => 0,
                'data' => $data,
                'updated_at' => $now,
            ]);
        } else {
            DB::table('tb_local_storage')->insert([
                'inactive' => 0,
                'user_id' => $userId,
                'data' => $data,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
