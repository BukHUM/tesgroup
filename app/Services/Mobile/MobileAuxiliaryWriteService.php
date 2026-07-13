<?php

namespace App\Services\Mobile;

use App\Services\TankChangeRequestService;
use App\Support\SchemaCache;
use Illuminate\Support\Facades\DB;

class MobileAuxiliaryWriteService
{
    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function saveRequestChange(array $input, int $userId, int $updateBy): array
    {
        return app(TankChangeRequestService::class)->submit($input, $userId > 0 ? $userId : $updateBy);
    }

    public function saveLocalStorage(int $userId, string $data): void
    {
        if (! SchemaCache::hasTable('tb_local_storage')) {
            return;
        }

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
