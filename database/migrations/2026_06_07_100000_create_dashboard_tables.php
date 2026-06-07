<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_dashboards')) {
            Schema::create('tb_dashboards', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique()->comment('รหัสชุดแดชบอร์ด เช่น executive, operations');
                $table->string('name', 100)->comment('ชื่อแสดง');
                $table->string('description', 255)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->smallInteger('inactive')->default(0)->comment('0=ใช้งาน 1=ระงับ');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('tb_role_dashboard')) {
            Schema::create('tb_role_dashboard', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('role_id');
                $table->unsignedBigInteger('dashboard_id');
                $table->boolean('is_default')->default(false);
                $table->timestamps();

                $table->unique(['role_id', 'dashboard_id']);
                $table->index('role_id');
                $table->index('dashboard_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_role_dashboard');
        Schema::dropIfExists('tb_dashboards');
    }
};
