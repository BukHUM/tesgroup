<?php

use App\Services\NotificationRuleService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(NotificationRuleService::class)->seedDefaults(true);
    }

    public function down(): void
    {
        // keep seeded rules — no rollback
    }
};
