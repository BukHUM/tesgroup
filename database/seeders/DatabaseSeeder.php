<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            TankQrcodeSeeder::class,
            PrinterSeeder::class,
            // Optional: demo transactions for mobile (see MobileDevTransactionSeeder docblock).
            // php artisan db:seed --class=MobileDevTransactionSeeder
            // Optional: 5 backlog demo rows from real routes/drivers — BacklogDemoSeeder
            // BACKLOG_DEMO_SEED=true php artisan db:seed --class=BacklogDemoSeeder
            // Optional: Corporate CMS roles — php artisan db:seed --class=CorporateCmsRoleSeeder
        ]);
    }
}
