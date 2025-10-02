<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // สร้าง Admin User
        $admin = User::firstOrCreate(
            ['email' => 'admin@tesgroup.com'],
            [
                'uname' => 'admin',
                'full_name' => 'ผู้ดูแลระบบ',
                'email' => 'admin@tesgroup.com',
                'phone' => '0812345678',
                'user_code' => 'ADM001',
                'user_level' => 3, // Admin level
                'note' => 'ผู้ดูแลระบบหลัก',
                'password' => Hash::make('admin123'),
                'inactive' => 0,
                'update_by' => 1
            ]
        );

        // สร้าง Test User
        $testUser = User::firstOrCreate(
            ['email' => 'test@tesgroup.com'],
            [
                'uname' => 'test',
                'full_name' => 'ผู้ทดสอบ',
                'email' => 'test@tesgroup.com',
                'phone' => '0812345679',
                'user_code' => 'TST001',
                'user_level' => 2, // Manager level
                'note' => 'ผู้ใช้สำหรับทดสอบ',
                'password' => Hash::make('test123'),
                'inactive' => 0,
                'update_by' => 1
            ]
        );

        $this->command->info('Users created successfully!');
        $this->command->info('Admin: admin@tesgroup.com / admin123');
        $this->command->info('Test: test@tesgroup.com / test123');
    }
}