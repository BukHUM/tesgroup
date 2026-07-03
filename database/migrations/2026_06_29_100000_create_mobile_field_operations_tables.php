<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_transaction_collection_photo')) {
            Schema::create('tb_transaction_collection_photo', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('transaction_id')->index();
                $table->string('kind', 32)->default('evidence')->comment('before|after|evidence');
                $table->string('storage_path', 500);
                $table->unsignedBigInteger('taken_by')->nullable();
                $table->timestamp('taken_at')->nullable();
                $table->smallInteger('inactive')->default(0);
                $table->timestamps();

                $table->index(['transaction_id', 'inactive']);
            });
        }

        if (! Schema::hasTable('tb_transaction_customer_confirmation')) {
            Schema::create('tb_transaction_customer_confirmation', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('transaction_id')->unique();
                $table->string('pin_hash', 255)->nullable();
                $table->timestamp('pin_expires_at')->nullable();
                $table->timestamp('confirmed_at')->nullable();
                $table->string('confirmed_via', 16)->nullable()->comment('mobile|portal');
                $table->string('confirmed_by_line_user_id', 64)->nullable();
                $table->unsignedBigInteger('confirmed_by_user_id')->nullable();
                $table->timestamp('equipment_on_truck_at')->nullable();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('tb_checkin') && ! Schema::hasColumn('tb_checkin', 'shift_direction')) {
            Schema::table('tb_checkin', function (Blueprint $table) {
                $table->string('shift_direction', 8)->default('in')->after('checkin_type')
                    ->comment('in=เข้างาน out=ออกงาน');
            });
        }

        if (Schema::hasTable('tb_transaction') && ! Schema::hasColumn('tb_transaction', 'customer_confirmed_at')) {
            Schema::table('tb_transaction', function (Blueprint $table) {
                $table->timestamp('customer_confirmed_at')->nullable()->after('hospital_checked_out_at');
                $table->string('customer_confirmed_via', 16)->nullable()->after('customer_confirmed_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('tb_transaction')) {
            Schema::table('tb_transaction', function (Blueprint $table) {
                if (Schema::hasColumn('tb_transaction', 'customer_confirmed_via')) {
                    $table->dropColumn('customer_confirmed_via');
                }
                if (Schema::hasColumn('tb_transaction', 'customer_confirmed_at')) {
                    $table->dropColumn('customer_confirmed_at');
                }
            });
        }

        if (Schema::hasTable('tb_checkin') && Schema::hasColumn('tb_checkin', 'shift_direction')) {
            Schema::table('tb_checkin', function (Blueprint $table) {
                $table->dropColumn('shift_direction');
            });
        }

        Schema::dropIfExists('tb_transaction_customer_confirmation');
        Schema::dropIfExists('tb_transaction_collection_photo');
    }
};
