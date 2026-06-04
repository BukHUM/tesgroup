<?php

namespace App\Services\Mobile;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MobileDamageService
{
    public function __construct(
        private readonly MobileTankQrResolver $tanks,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function listWaitApprove(): array
    {
        return DB::table('tb_damage')
            ->where('inactive', 0)
            ->whereIn('status', ['1', 'wait_approve'])
            ->orderByDesc('id')
            ->limit(500)
            ->get()
            ->map(fn ($r) => [
                'id' => (string) $r->id,
                'qrcode' => (string) $r->qrcode,
                'tankweight' => (string) $r->tank_weight,
                'createdate' => optional($r->created_at)->format('Y-m-d H:i') ?? '',
                'status' => (string) $r->status,
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function save(string $qrcode, string $status, int $updateBy): array
    {
        $qrcode = trim($qrcode);
        if ($qrcode === '') {
            return ['ok' => false, 'qrid' => '', 'msg' => 'ไม่พบคิวอาร์โค้ด'];
        }

        $tank = $this->tanks->findActiveByQrcode($qrcode);
        $qrId = $tank ? (int) $tank->id : 0;
        $weight = $tank ? $this->tanks->tankWeightOf($tank) : 0;

        $existing = DB::table('tb_damage')
            ->where('inactive', 0)
            ->where('qrcode', $qrcode)
            ->first();

        $now = now();
        if ($existing) {
            DB::table('tb_damage')->where('id', $existing->id)->update([
                'status' => $status,
                'tank_weight' => $weight,
                'updated_at' => $now,
                'update_by' => $updateBy,
            ]);
            $id = (int) $existing->id;
        } else {
            $id = (int) DB::table('tb_damage')->insertGetId([
                'inactive' => 0,
                'qr_id' => $qrId,
                'qrcode' => $qrcode,
                'tank_weight' => $weight,
                'status' => $status,
                'update_by' => $updateBy,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return [
            'ok' => true,
            'qrid' => (string) $id,
            'data' => $this->listWaitApprove(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function delete(int $qrid, int $updateBy): array
    {
        DB::table('tb_damage')
            ->where('id', $qrid)
            ->update(['inactive' => 1, 'updated_at' => now(), 'update_by' => $updateBy]);

        return ['ok' => true, 'data' => $this->listWaitApprove()];
    }

    /**
     * @return array<string, mixed>
     */
    public function imageGet(string $qrcode): array
    {
        $qrcode = trim($qrcode);
        $path = 'storage/damage/'.Str::slug($qrcode, '_').'/';
        $slots = ['img1' => '', 'img2' => '', 'img3' => '', 'img4' => '', 'img5' => ''];

        $rows = DB::table('tb_damage_image')
            ->where('inactive', 0)
            ->where('qrcode', $qrcode)
            ->get(['slot_no', 'file_name']);

        foreach ($rows as $row) {
            $key = 'img'.(int) $row->slot_no;
            if (array_key_exists($key, $slots)) {
                $slots[$key] = (string) $row->file_name;
            }
        }

        return array_merge($slots, ['path' => $path]);
    }

    /**
     * @return array<string, mixed>
     */
    public function imageSave(string $qrcode, int $slotNo, string $base64, int $updateBy): array
    {
        $qrcode = trim($qrcode);
        if ($qrcode === '' || $slotNo < 1 || $slotNo > 5 || $base64 === '') {
            return ['ok' => false, 'err' => '1', 'msg' => 'ข้อมูลรูปไม่ครบ'];
        }

        $binary = base64_decode($base64, true);
        if ($binary === false || $binary === '') {
            return ['ok' => false, 'err' => '1', 'msg' => 'รูปภาพไม่ถูกต้อง'];
        }

        $dir = 'damage/'.Str::slug($qrcode, '_');
        $fileName = 'img'.$slotNo.'_'.time().'.jpg';
        Storage::disk('public')->put($dir.'/'.$fileName, $binary);

        $now = now();
        DB::table('tb_damage_image')
            ->where('qrcode', $qrcode)
            ->where('slot_no', $slotNo)
            ->update(['inactive' => 1, 'updated_at' => $now]);

        DB::table('tb_damage_image')->insert([
            'inactive' => 0,
            'qrcode' => $qrcode,
            'slot_no' => $slotNo,
            'file_name' => $fileName,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return ['ok' => true];
    }
}
