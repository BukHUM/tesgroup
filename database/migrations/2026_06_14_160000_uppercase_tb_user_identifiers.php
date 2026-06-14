<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_user')) {
            return;
        }

        DB::table('tb_user')
            ->select(['id', 'uname', 'user_code'])
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    $updates = [];

                    if ($row->uname !== null && $row->uname !== '') {
                        $upper = strtoupper(trim((string) $row->uname));
                        if ($upper !== $row->uname
                            && ! DB::table('tb_user')->where('uname', $upper)->where('id', '!=', $row->id)->exists()) {
                            $updates['uname'] = $upper;
                        }
                    }

                    if ($row->user_code !== null && $row->user_code !== '') {
                        $upperCode = strtoupper(trim((string) $row->user_code));
                        if ($upperCode !== $row->user_code
                            && ! DB::table('tb_user')->where('user_code', $upperCode)->where('id', '!=', $row->id)->exists()) {
                            $updates['user_code'] = $upperCode;
                        }
                    }

                    if ($updates !== []) {
                        DB::table('tb_user')->where('id', $row->id)->update($updates);
                    }
                }
            });
    }

    public function down(): void
    {
        // ไม่ย้อนกลับ — ไม่ทราบรูปแบบเดิมก่อน upper case
    }
};
