<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('personal_access_tokens')) {
            return;
        }

        Schema::table('personal_access_tokens', function (Blueprint $table) {
            if (! Schema::hasColumn('personal_access_tokens', 'device_platform')) {
                $table->string('device_platform', 16)->nullable()->after('login_location_at');
            }
            if (! Schema::hasColumn('personal_access_tokens', 'os_version')) {
                $table->string('os_version', 32)->nullable()->after('device_platform');
            }
            if (! Schema::hasColumn('personal_access_tokens', 'os_sdk')) {
                $table->unsignedSmallInteger('os_sdk')->nullable()->after('os_version');
            }
            if (! Schema::hasColumn('personal_access_tokens', 'device_model')) {
                $table->string('device_model', 96)->nullable()->after('os_sdk');
            }
            if (! Schema::hasColumn('personal_access_tokens', 'app_version')) {
                $table->string('app_version', 64)->nullable()->after('device_model');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('personal_access_tokens')) {
            return;
        }

        Schema::table('personal_access_tokens', function (Blueprint $table) {
            foreach (['app_version', 'device_model', 'os_sdk', 'os_version', 'device_platform'] as $col) {
                if (Schema::hasColumn('personal_access_tokens', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
