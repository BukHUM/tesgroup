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
        ]);
    }
}
