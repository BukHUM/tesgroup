<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_user_department')) {
            return;
        }

        Schema::create('tb_user_department', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('dep_id', 10);
            $table->timestamps();

            $table->unique(['user_id', 'dep_id']);
            $table->index('dep_id');

            $table->foreign('user_id')
                ->references('id')
                ->on('tb_user')
                ->cascadeOnDelete();
        });

        if (! Schema::hasTable('tb_user')) {
            return;
        }

        foreach (DB::table('tb_user')->whereNotNull('user_level')->select('id', 'user_level')->cursor() as $row) {
            $depId = trim((string) $row->user_level);
            if ($depId === '') {
                continue;
            }
            DB::table('tb_user_department')->updateOrInsert(
                ['user_id' => $row->id, 'dep_id' => $depId],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_user_department');
    }
};
