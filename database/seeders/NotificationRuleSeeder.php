<?php

namespace Database\Seeders;

use App\Services\NotificationRuleService;
use Illuminate\Database\Seeder;

class NotificationRuleSeeder extends Seeder
{
    public function run(): void
    {
        app(NotificationRuleService::class)->seedDefaults(onlyMissing: true);
    }
}
