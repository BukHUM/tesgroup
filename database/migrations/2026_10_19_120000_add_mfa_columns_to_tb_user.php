<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tb_user')) {
            return;
        }

        Schema::table('tb_user', function (Blueprint $table): void {
            if (! Schema::hasColumn('tb_user', 'mfa_secret')) {
                $table->text('mfa_secret')->nullable()->after('password');
            }
            if (! Schema::hasColumn('tb_user', 'mfa_confirmed_at')) {
                $table->timestamp('mfa_confirmed_at')->nullable()->after('mfa_secret');
            }
            if (! Schema::hasColumn('tb_user', 'mfa_recovery_codes')) {
                $table->text('mfa_recovery_codes')->nullable()->after('mfa_confirmed_at');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('tb_user')) {
            return;
        }

        Schema::table('tb_user', function (Blueprint $table): void {
            if (Schema::hasColumn('tb_user', 'mfa_recovery_codes')) {
                $table->dropColumn('mfa_recovery_codes');
            }
            if (Schema::hasColumn('tb_user', 'mfa_confirmed_at')) {
                $table->dropColumn('mfa_confirmed_at');
            }
            if (Schema::hasColumn('tb_user', 'mfa_secret')) {
                $table->dropColumn('mfa_secret');
            }
        });
    }
};
