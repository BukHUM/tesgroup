<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_hospital', function (Blueprint $table) {
            $table->boolean('line_notify_enabled')->default(false)->after('collection_schedule_note')
                ->comment('เปิดแจ้งเตือน LINE ลูกค้า');
            $table->decimal('line_near_distance_km', 5, 2)->nullable()->after('line_notify_enabled')
                ->comment('ระยะแจ้งใกล้ถึง (กม.) null=ใช้ค่า global');
        });

        Schema::table('tb_transaction', function (Blueprint $table) {
            $table->timestamp('departure_started_at')->nullable()->after('time_out')
                ->comment('เวลาเริ่มเดินทางไปปลายทาง');
            $table->unsignedBigInteger('next_hospital_id')->nullable()->after('departure_started_at')
                ->comment('โรงพยาบาลปลายทางขณะเดินทาง');
            $table->timestamp('line_departure_sent_at')->nullable()->after('next_hospital_id');
            $table->timestamp('line_near_arrival_sent_at')->nullable()->after('line_departure_sent_at');
            $table->timestamp('line_completed_sent_at')->nullable()->after('line_near_arrival_sent_at');
            $table->decimal('driver_last_lat', 10, 7)->nullable()->after('line_completed_sent_at');
            $table->decimal('driver_last_lng', 10, 7)->nullable()->after('driver_last_lat');
            $table->timestamp('driver_location_at')->nullable()->after('driver_last_lng');
        });

        Schema::create('tb_hospital_line_recipient', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hospital_id');
            $table->string('line_user_id', 64)->comment('LINE userId (U...)');
            $table->string('display_name', 120)->nullable();
            $table->string('role', 20)->default('primary')->comment('primary|backup');
            $table->boolean('is_active')->default(true);
            $table->timestamp('linked_at')->nullable();
            $table->unsignedBigInteger('linked_by')->nullable();
            $table->timestamp('opt_in_at')->nullable();
            $table->timestamps();

            $table->index(['hospital_id', 'is_active']);
            $table->unique(['hospital_id', 'line_user_id']);
        });

        Schema::create('tb_line_message_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('hospital_id')->nullable();
            $table->unsignedBigInteger('transaction_id')->nullable();
            $table->string('message_type', 32)->comment('departure|near_arrival|completed_survey|test');
            $table->string('line_user_id', 64)->nullable();
            $table->string('status', 16)->comment('sent|failed|skipped');
            $table->string('line_request_id', 64)->nullable();
            $table->text('error_message')->nullable();
            $table->json('payload_snapshot')->nullable();
            $table->timestamp('sent_at')->useCurrent();

            $table->index(['transaction_id', 'message_type']);
            $table->index(['hospital_id', 'sent_at']);
        });

        Schema::create('tb_line_pending_link', function (Blueprint $table) {
            $table->id();
            $table->string('line_user_id', 64)->unique();
            $table->string('display_name', 120)->nullable();
            $table->string('last_event_type', 32)->nullable();
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_line_pending_link');
        Schema::dropIfExists('tb_line_message_log');
        Schema::dropIfExists('tb_hospital_line_recipient');

        Schema::table('tb_transaction', function (Blueprint $table) {
            $table->dropColumn([
                'departure_started_at',
                'next_hospital_id',
                'line_departure_sent_at',
                'line_near_arrival_sent_at',
                'line_completed_sent_at',
                'driver_last_lat',
                'driver_last_lng',
                'driver_location_at',
            ]);
        });

        Schema::table('tb_hospital', function (Blueprint $table) {
            $table->dropColumn(['line_notify_enabled', 'line_near_distance_km']);
        });
    }
};
