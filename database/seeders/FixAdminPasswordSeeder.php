<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class FixAdminPasswordSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // อัปเดต password ใน Laravel users table
        $updated = DB::table('users')
            ->where('email', 'pairor@gmail.com')
            ->update([
                'password' => Hash::make('password123'),
                'updated_at' => now()
            ]);

        if ($updated) {
            echo "Laravel User password updated successfully!\n";
        } else {
            echo "Laravel User not found!\n";
        }

        // อัปเดต password ใน tb_user table
        $tbUpdated = DB::table('tb_user')
            ->where('email', 'pairor@gmail.com')
            ->update([
                'password' => Hash::make('password123'),
                'updated_at' => now()
            ]);

        if ($tbUpdated) {
            echo "TB User password updated successfully!\n";
        } else {
            echo "TB User not found!\n";
        }

        // ตรวจสอบ password
        $user = DB::table('users')->where('email', 'pairor@gmail.com')->first();
        if ($user) {
            $isValid = Hash::check('password123', $user->password);
            echo "Password verification: " . ($isValid ? "SUCCESS" : "FAILED") . "\n";
            echo "User ID: " . $user->id . "\n";
            echo "Email: " . $user->email . "\n";
        }

        echo "\n=== Password Fix Complete ===\n";
        echo "Email: pairor@gmail.com\n";
        echo "Password: password123\n";
        echo "=============================\n";
    }
}