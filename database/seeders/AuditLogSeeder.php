<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;

class AuditLogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ตรวจสอบว่ามีผู้ใช้หรือไม่
        $users = User::take(3)->get();
        
        if ($users->isEmpty()) {
            $this->command->info('No users found. Please run UserSeeder first.');
            return;
        }

        $actions = ['login', 'logout', 'create', 'update', 'delete', 'view'];
        $models = ['User', 'Transaction', 'Hospital', 'Factory', 'WasteType'];
        $descriptions = [
            'login' => 'เข้าสู่ระบบ',
            'logout' => 'ออกจากระบบ', 
            'create' => 'สร้างข้อมูลใหม่',
            'update' => 'แก้ไขข้อมูล',
            'delete' => 'ลบข้อมูล',
            'view' => 'ดูข้อมูล'
        ];

        // สร้าง audit logs ตัวอย่าง
        for ($i = 0; $i < 50; $i++) {
            $user = $users->random();
            $action = $actions[array_rand($actions)];
            $model = $models[array_rand($models)];
            
            AuditLog::create([
                'user_id' => $user->id,
                'action' => $action,
                'model_type' => $action !== 'login' && $action !== 'logout' ? $model : null,
                'model_id' => $action !== 'login' && $action !== 'logout' ? rand(1, 100) : null,
                'old_values' => $action === 'update' ? ['name' => 'Old Name', 'email' => 'old@example.com'] : null,
                'new_values' => $action === 'create' || $action === 'update' ? ['name' => 'New Name', 'email' => 'new@example.com'] : null,
                'ip_address' => '192.168.1.' . rand(1, 255),
                'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                'description' => $descriptions[$action] . ' ' . ($action !== 'login' && $action !== 'logout' ? $model : ''),
                'created_at' => Carbon::now()->subDays(rand(0, 30))->subHours(rand(0, 23))->subMinutes(rand(0, 59)),
                'updated_at' => Carbon::now()->subDays(rand(0, 30))->subHours(rand(0, 23))->subMinutes(rand(0, 59)),
            ]);
        }

        $this->command->info('Audit logs seeded successfully!');
    }
}