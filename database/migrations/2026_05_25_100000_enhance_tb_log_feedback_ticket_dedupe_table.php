<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_log_feedback_ticket_dedupe')) {
            return;
        }

        Schema::table('tb_log_feedback_ticket_dedupe', function (Blueprint $table) {
            $table->dropForeign(['feedback_ticket_id']);
        });

        if (Schema::hasColumn('tb_log_feedback_ticket_dedupe', 'feedback_ticket_id')) {
            DB::statement('ALTER TABLE tb_log_feedback_ticket_dedupe MODIFY feedback_ticket_id BIGINT UNSIGNED NULL');
        }

        Schema::table('tb_log_feedback_ticket_dedupe', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_log_feedback_ticket_dedupe', 'normalized_signature')) {
                $table->string('normalized_signature', 512)->nullable()->after('fingerprint');
            }
            if (! Schema::hasColumn('tb_log_feedback_ticket_dedupe', 'occurrence_count')) {
                $table->unsignedInteger('occurrence_count')->default(1)->after('log_summary');
            }

            $table->foreign('feedback_ticket_id')
                ->references('id')
                ->on('tb_feedback_tickets')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_log_feedback_ticket_dedupe')) {
            return;
        }

        Schema::table('tb_log_feedback_ticket_dedupe', function (Blueprint $table) {
            $table->dropForeign(['feedback_ticket_id']);
        });

        Schema::table('tb_log_feedback_ticket_dedupe', function (Blueprint $table) {
            if (Schema::hasColumn('tb_log_feedback_ticket_dedupe', 'normalized_signature')) {
                $table->dropColumn('normalized_signature');
            }
            if (Schema::hasColumn('tb_log_feedback_ticket_dedupe', 'occurrence_count')) {
                $table->dropColumn('occurrence_count');
            }
        });

        DB::statement('ALTER TABLE tb_log_feedback_ticket_dedupe MODIFY feedback_ticket_id BIGINT UNSIGNED NOT NULL');

        Schema::table('tb_log_feedback_ticket_dedupe', function (Blueprint $table) {
            $table->foreign('feedback_ticket_id')
                ->references('id')
                ->on('tb_feedback_tickets')
                ->cascadeOnDelete();
        });
    }
};
