<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_transaction', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_transaction', 'backlog_resolved_at')) {
                $table->dateTime('backlog_resolved_at')->nullable()->after('completed_at');
            }
            if (! Schema::hasColumn('tb_transaction', 'merged_into_transaction_id')) {
                $table->unsignedBigInteger('merged_into_transaction_id')->nullable()->after('backlog_resolved_at');
            }
        });

        if (Schema::hasTable('tb_transaction_archive')) {
            Schema::table('tb_transaction_archive', function (Blueprint $table) {
                if (! Schema::hasColumn('tb_transaction_archive', 'backlog_resolved_at')) {
                    $table->dateTime('backlog_resolved_at')->nullable()->after('completed_at');
                }
                if (! Schema::hasColumn('tb_transaction_archive', 'merged_into_transaction_id')) {
                    $table->unsignedBigInteger('merged_into_transaction_id')->nullable()->after('backlog_resolved_at');
                }
            });
        }

        Schema::create('tb_transaction_backlog_resolutions', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch_id')->nullable()->index();
            $table->unsignedBigInteger('source_transaction_id')->index();
            $table->string('action', 32);
            $table->unsignedBigInteger('target_transaction_id')->nullable()->index();
            $table->date('target_doc_date')->nullable();
            $table->string('reason_code', 64);
            $table->text('reason_note')->nullable();
            $table->unsignedBigInteger('resolved_by')->nullable()->index();
            $table->dateTime('resolved_at');
            $table->string('client', 16)->nullable();
            $table->json('meta_json')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_transaction_backlog_resolutions');

        if (Schema::hasTable('tb_transaction_archive')) {
            Schema::table('tb_transaction_archive', function (Blueprint $table) {
                if (Schema::hasColumn('tb_transaction_archive', 'merged_into_transaction_id')) {
                    $table->dropColumn('merged_into_transaction_id');
                }
                if (Schema::hasColumn('tb_transaction_archive', 'backlog_resolved_at')) {
                    $table->dropColumn('backlog_resolved_at');
                }
            });
        }

        Schema::table('tb_transaction', function (Blueprint $table) {
            if (Schema::hasColumn('tb_transaction', 'merged_into_transaction_id')) {
                $table->dropColumn('merged_into_transaction_id');
            }
            if (Schema::hasColumn('tb_transaction', 'backlog_resolved_at')) {
                $table->dropColumn('backlog_resolved_at');
            }
        });
    }
};
