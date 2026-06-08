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
            if (! Schema::hasColumn('personal_access_tokens', 'login_method')) {
                $table->string('login_method', 16)->nullable()->after('name');
            }
            if (! Schema::hasColumn('personal_access_tokens', 'login_latitude')) {
                $table->decimal('login_latitude', 10, 7)->nullable()->after('login_method');
            }
            if (! Schema::hasColumn('personal_access_tokens', 'login_longitude')) {
                $table->decimal('login_longitude', 10, 7)->nullable()->after('login_latitude');
            }
            if (! Schema::hasColumn('personal_access_tokens', 'login_location_at')) {
                $table->timestamp('login_location_at')->nullable()->after('login_longitude');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('personal_access_tokens')) {
            return;
        }

        Schema::table('personal_access_tokens', function (Blueprint $table) {
            foreach (['login_location_at', 'login_longitude', 'login_latitude', 'login_method'] as $col) {
                if (Schema::hasColumn('personal_access_tokens', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
