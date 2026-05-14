<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // สร้าง Admin Role
        $adminRole = DB::table('roles')->insertGetId([
            'name' => 'Admin',
            'description' => 'ผู้ดูแลระบบ',
            'inactive' => 0,
            'permissions' => json_encode(['all' => true]),
            'web_permissions' => json_encode([
                'dashboard' => true,
                'users' => true,
                'hospitals' => true,
                'factories' => true,
                'waste_types' => true,
                'transactions' => true,
                'reports' => true,
                'settings' => true,
                'qr_codes' => true,
                'tanks' => true,
                'cars' => true,
                'suppliers' => true,
                'departments' => true,
                'feedback_tickets' => true
            ]),
            'created_at' => now(),
            'updated_at' => now()
        ]);

        echo "Admin Role created with ID: {$adminRole}\n";

        // สร้าง Admin User ใน Laravel users table
        $adminUser = DB::table('users')->insertGetId([
            'name' => 'Admin User',
            'email' => 'pairor@gmail.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password123'),
            'remember_token' => null,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        echo "Admin User created with ID: {$adminUser}\n";

        // เชื่อม Admin User กับ Admin Role
        DB::table('user_roles')->insert([
            'user_id' => $adminUser,
            'role_id' => $adminRole,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        echo "Admin User assigned to Admin Role\n";

        // สร้าง Admin User ใน tb_user table (ระบบเดิม)
        $tbAdminUser = DB::table('tb_user')->insertGetId([
            'inactive' => 0,
            'uname' => 'admin',
            'full_name' => 'Admin User',
            'phone' => '000-000-0000',
            'email' => 'pairor@gmail.com',
            'note' => 'ผู้ดูแลระบบ',
            'password' => Hash::make('password123'),
            'user_img' => null,
            'user_level' => 'A',
            'user_code' => 'ADMIN001',
            'qrcode' => 'ADMIN001',
            'buy_id' => null,
            'update_by' => null,
            'gen_lot' => null,
            'seq' => 1,
            'old_uid' => null,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        echo "TB Admin User created with ID: {$tbAdminUser}\n";

        // สร้าง Department สำหรับ Admin
        $adminDept = DB::table('tb_department')->insertGetId([
            'inactive' => 0,
            'dep_id' => 'ADM',
            'dep_name' => 'Administration',
            'note' => 'แผนกบริหาร',
            'web_login' => '1',
            'web_user' => '1',
            'web_hospital' => '1',
            'web_factory' => '1',
            'web_tank' => '1',
            'web_waste_type' => '1',
            'web_transection' => '1',
            'web_qrcode' => '1',
            'web_report' => '1',
            'created_at' => now(),
            'updated_at' => now()
        ]);

        echo "Admin Department created with ID: {$adminDept}\n";

        echo "\n=== Admin User Created Successfully ===\n";
        echo "Email: pairor@gmail.com\n";
        echo "Password: password123\n";
        echo "Role: Admin (Full Access)\n";
        echo "=====================================\n";
    }
}