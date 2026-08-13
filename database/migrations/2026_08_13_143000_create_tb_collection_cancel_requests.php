<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tb_collection_cancel_requests')) {
            return;
        }

        Schema::create('tb_collection_cancel_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('transaction_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('route_parent_zone_id')->nullable();
            $table->string('reason_code', 32);
            $table->string('reason_note', 500)->nullable();
            $table->string('status', 16)->default('pending');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('reject_reason', 500)->nullable();
            $table->timestamps();

            $table->index(['status', 'route_parent_zone_id'], 'ccr_status_route_idx');
            $table->index(['transaction_id', 'status'], 'ccr_tx_status_idx');
            $table->index('user_id', 'ccr_user_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_collection_cancel_requests');
    }
};
