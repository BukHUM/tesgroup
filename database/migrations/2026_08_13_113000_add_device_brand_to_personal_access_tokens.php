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
            if (! Schema::hasColumn('personal_access_tokens', 'device_brand')) {
                $after = Schema::hasColumn('personal_access_tokens', 'device_model')
                    ? 'device_model'
                    : (Schema::hasColumn('personal_access_tokens', 'os_sdk') ? 'os_sdk' : null);
                $col = $table->string('device_brand', 48)->nullable();
                if ($after !== null) {
                    $col->after($after);
                }
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('personal_access_tokens')) {
            return;
        }

        Schema::table('personal_access_tokens', function (Blueprint $table) {
            if (Schema::hasColumn('personal_access_tokens', 'device_brand')) {
                $table->dropColumn('device_brand');
            }
        });
    }
};
