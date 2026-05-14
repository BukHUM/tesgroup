<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class CreateTbUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // ลบ user เก่า
        DB::table('tb_user')->where('email', 'pairor@gmail.com')->delete();
        DB::table('users')->where('email', 'pairor@gmail.com')->delete();
        DB::table('user_roles')->where('user_id', 1)->delete();

        // สร้าง Admin User ใน tb_user table
        $tbUserId = DB::table('tb_user')->insertGetId([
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

        echo "TB User created with ID: {$tbUserId}\n";

        // สร้าง Admin User ใน Laravel users table
        $laravelUserId = DB::table('users')->insertGetId([
            'name' => 'Admin User',
            'email' => 'pairor@gmail.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password123'),
            'remember_token' => null,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        echo "Laravel User created with ID: {$laravelUserId}\n";

        // สร้าง Admin Role
        $adminRoleId = DB::table('roles')->insertGetId([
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

        echo "Admin Role created with ID: {$adminRoleId}\n";

        // เชื่อม Admin User กับ Admin Role
        DB::table('user_roles')->insert([
            'user_id' => $laravelUserId,
            'role_id' => $adminRoleId,
            'created_at' => now(),
            'updated_at' => now()
        ]);

        echo "User-Role assignment created\n";

        // ตรวจสอบ password
        $user = DB::table('tb_user')->where('email', 'pairor@gmail.com')->first();
        if ($user) {
            $isValid = Hash::check('password123', $user->password);
            echo "TB User Password verification: " . ($isValid ? "SUCCESS" : "FAILED") . "\n";
        }

        $laravelUser = DB::table('users')->where('email', 'pairor@gmail.com')->first();
        if ($laravelUser) {
            $isValid = Hash::check('password123', $laravelUser->password);
            echo "Laravel User Password verification: " . ($isValid ? "SUCCESS" : "FAILED") . "\n";
        }

        echo "\n=== Admin User Created Successfully ===\n";
        echo "Email: pairor@gmail.com\n";
        echo "Password: password123\n";
        echo "TB User ID: {$tbUserId}\n";
        echo "Laravel User ID: {$laravelUserId}\n";
        echo "Role ID: {$adminRoleId}\n";
        echo "=====================================\n";
    }
}