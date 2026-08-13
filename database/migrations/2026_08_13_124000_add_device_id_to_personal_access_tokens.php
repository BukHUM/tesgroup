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
            if (! Schema::hasColumn('personal_access_tokens', 'device_id')) {
                $after = Schema::hasColumn('personal_access_tokens', 'device_brand')
                    ? 'device_brand'
                    : (Schema::hasColumn('personal_access_tokens', 'device_model') ? 'device_model' : null);
                $col = $table->string('device_id', 32)->nullable();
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
            if (Schema::hasColumn('personal_access_tokens', 'device_id')) {
                $table->dropColumn('device_id');
            }
        });
    }
};
