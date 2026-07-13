<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_request_change')) {
            return;
        }

        Schema::table('tb_request_change', function (Blueprint $table) {
            if (! Schema::hasColumn('tb_request_change', 'status')) {
                $table->string('status', 20)->default('pending')->after('inactive');
            }
            if (! Schema::hasColumn('tb_request_change', 'note')) {
                $table->string('note', 500)->nullable()->after('qrcode');
            }
            if (! Schema::hasColumn('tb_request_change', 'reject_reason')) {
                $table->string('reject_reason', 500)->nullable()->after('note');
            }
            if (! Schema::hasColumn('tb_request_change', 'from_hospital_id')) {
                $table->unsignedBigInteger('from_hospital_id')->nullable()->after('reject_reason');
            }
            if (! Schema::hasColumn('tb_request_change', 'from_snapshot')) {
                $table->json('from_snapshot')->nullable()->after('from_hospital_id');
            }
            if (! Schema::hasColumn('tb_request_change', 'reviewed_by')) {
                $table->unsignedBigInteger('reviewed_by')->nullable()->after('from_snapshot');
            }
            if (! Schema::hasColumn('tb_request_change', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            }
        });

        // Backfill legacy rows.
        if (Schema::hasColumn('tb_request_change', 'status')) {
            DB::table('tb_request_change')
                ->where('inactive', 0)
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', '');
                })
                ->update(['status' => 'pending']);

            DB::table('tb_request_change')
                ->where('inactive', 1)
                ->where(function ($q) {
                    $q->whereNull('status')->orWhere('status', '')->orWhere('status', 'pending');
                })
                ->update(['status' => 'cancelled']);
        }

        Schema::table('tb_request_change', function (Blueprint $table) {
            if (! $this->hasIndex('tb_request_change', 'tb_request_change_status_index')) {
                $table->index('status');
            }
            if (! $this->hasIndex('tb_request_change', 'tb_request_change_status_created_at_index')) {
                $table->index(['status', 'created_at']);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_request_change')) {
            return;
        }

        Schema::table('tb_request_change', function (Blueprint $table) {
            foreach ([
                'status',
                'note',
                'reject_reason',
                'from_hospital_id',
                'from_snapshot',
                'reviewed_by',
                'reviewed_at',
            ] as $column) {
                if (Schema::hasColumn('tb_request_change', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    private function hasIndex(string $table, string $indexName): bool
    {
        try {
            return Schema::hasIndex($table, $indexName);
        } catch (\Throwable) {
            return false;
        }
    }
};
