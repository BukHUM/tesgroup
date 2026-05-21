<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_line_pending_link', function (Blueprint $table) {
            $table->string('line_picture_url', 512)->nullable()->after('display_name');
        });

        Schema::table('tb_hospital_line_recipient', function (Blueprint $table) {
            $table->string('line_picture_url', 512)->nullable()->after('display_name');
        });
    }

    public function down(): void
    {
        Schema::table('tb_hospital_line_recipient', function (Blueprint $table) {
            $table->dropColumn('line_picture_url');
        });

        Schema::table('tb_line_pending_link', function (Blueprint $table) {
            $table->dropColumn('line_picture_url');
        });
    }
};
