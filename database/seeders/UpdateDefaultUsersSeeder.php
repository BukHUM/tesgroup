<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class UpdateDefaultUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        echo "=== เริ่มอัปเดตผู้ใช้งานทั้งหมด ===\n";

        // สร้าง Role "ผู้ใช้งาน" ถ้ายังไม่มี
        $userRoleId = DB::table('roles')->where('name', 'ผู้ใช้งาน')->first();
        if (!$userRoleId) {
            $userRoleId = DB::table('roles')->insertGetId([
                'name' => 'ผู้ใช้งาน',
                'description' => 'ผู้ใช้งานทั่วไป',
                'inactive' => 0,
                'permissions' => json_encode([
                    'dashboard' => true,
                    'transactions' => true,
                    'reports' => true
                ]),
                'web_permissions' => json_encode([
                    'dashboard' => true,
                    'transactions' => true,
                    'reports' => true
                ]),
                'created_at' => now(),
                'updated_at' => now()
            ]);
            echo "สร้าง Role 'ผู้ใช้งาน' ใหม่ (ID: {$userRoleId})\n";
        } else {
            $userRoleId = $userRoleId->id;
            echo "ใช้ Role 'ผู้ใช้งาน' ที่มีอยู่ (ID: {$userRoleId})\n";
        }

        // อัปเดตผู้ใช้งานใน tb_user table
        $tbUsersUpdated = DB::table('tb_user')
            ->where('email', '!=', 'pairor@gmail.com')
            ->update([
                'full_name' => 'ผู้ใช้งาน',
                'uname' => 'user',
                'user_level' => 'U',
                'user_code' => 'USER',
                'note' => 'ผู้ใช้งานทั่วไป',
                'updated_at' => now()
            ]);

        echo "อัปเดต TB Users: {$tbUsersUpdated} รายการ\n";

        // อัปเดตผู้ใช้งานใน Laravel users table
        $laravelUsersUpdated = DB::table('users')
            ->where('email', '!=', 'pairor@gmail.com')
            ->update([
                'name' => 'ผู้ใช้งาน',
                'updated_at' => now()
            ]);

        echo "อัปเดต Laravel Users: {$laravelUsersUpdated} รายการ\n";

        // สร้าง User ตัวอย่างถ้ายังไม่มี
        $existingUsers = DB::table('tb_user')->where('email', '!=', 'pairor@gmail.com')->count();
        if ($existingUsers == 0) {
            echo "สร้างผู้ใช้งานตัวอย่าง...\n";
            
            // สร้าง User ตัวอย่าง 1
            $user1Id = DB::table('tb_user')->insertGetId([
                'inactive' => 0,
                'uname' => 'user1',
                'full_name' => 'ผู้ใช้งาน',
                'phone' => '081-111-1111',
                'email' => 'user1@tesgroup.com',
                'note' => 'ผู้ใช้งานทั่วไป',
                'password' => Hash::make('password123'),
                'user_img' => null,
                'user_level' => 'U',
                'user_code' => 'USER001',
                'qrcode' => 'USER001',
                'buy_id' => null,
                'update_by' => null,
                'gen_lot' => null,
                'seq' => 2,
                'old_uid' => null,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // สร้าง Laravel User 1
            $laravelUser1Id = DB::table('users')->insertGetId([
                'name' => 'ผู้ใช้งาน',
                'email' => 'user1@tesgroup.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password123'),
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // เชื่อม User 1 กับ Role ผู้ใช้งาน
            DB::table('user_roles')->insert([
                'user_id' => $laravelUser1Id,
                'role_id' => $userRoleId,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            echo "สร้าง User 1: user1@tesgroup.com (TB ID: {$user1Id}, Laravel ID: {$laravelUser1Id})\n";

            // สร้าง User ตัวอย่าง 2
            $user2Id = DB::table('tb_user')->insertGetId([
                'inactive' => 0,
                'uname' => 'user2',
                'full_name' => 'ผู้ใช้งาน',
                'phone' => '082-222-2222',
                'email' => 'user2@tesgroup.com',
                'note' => 'ผู้ใช้งานทั่วไป',
                'password' => Hash::make('password123'),
                'user_img' => null,
                'user_level' => 'U',
                'user_code' => 'USER002',
                'qrcode' => 'USER002',
                'buy_id' => null,
                'update_by' => null,
                'gen_lot' => null,
                'seq' => 3,
                'old_uid' => null,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // สร้าง Laravel User 2
            $laravelUser2Id = DB::table('users')->insertGetId([
                'name' => 'ผู้ใช้งาน',
                'email' => 'user2@tesgroup.com',
                'email_verified_at' => now(),
                'password' => Hash::make('password123'),
                'remember_token' => null,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // เชื่อม User 2 กับ Role ผู้ใช้งาน
            DB::table('user_roles')->insert([
                'user_id' => $laravelUser2Id,
                'role_id' => $userRoleId,
                'created_at' => now(),
                'updated_at' => now()
            ]);

            echo "สร้าง User 2: user2@tesgroup.com (TB ID: {$user2Id}, Laravel ID: {$laravelUser2Id})\n";
        }

        // อัปเดต user_roles ให้ผู้ใช้ทั้งหมด (ยกเว้น pairor@gmail.com) มี Role ผู้ใช้งาน
        $adminUser = DB::table('users')->where('email', 'pairor@gmail.com')->first();
        if ($adminUser) {
            // ลบ user_roles เก่าของผู้ใช้ที่ไม่ใช่ admin
            DB::table('user_roles')
                ->where('user_id', '!=', $adminUser->id)
                ->delete();

            // เพิ่ม user_roles ใหม่ให้ผู้ใช้ทั้งหมด (ยกเว้น admin)
            $otherUsers = DB::table('users')
                ->where('email', '!=', 'pairor@gmail.com')
                ->get();

            foreach ($otherUsers as $user) {
                DB::table('user_roles')->insert([
                    'user_id' => $user->id,
                    'role_id' => $userRoleId,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }

            echo "อัปเดต User Roles: " . count($otherUsers) . " รายการ\n";
        }

        // แสดงสรุป
        $totalTbUsers = DB::table('tb_user')->count();
        $totalLaravelUsers = DB::table('users')->count();
        $adminUsers = DB::table('tb_user')->where('email', 'pairor@gmail.com')->count();

        echo "\n=== สรุปการอัปเดต ===\n";
        echo "ผู้ใช้งานทั้งหมด (TB): {$totalTbUsers} รายการ\n";
        echo "ผู้ใช้งานทั้งหมด (Laravel): {$totalLaravelUsers} รายการ\n";
        echo "Admin Users: {$adminUsers} รายการ\n";
        echo "ผู้ใช้งานทั่วไป: " . ($totalTbUsers - $adminUsers) . " รายการ\n";
        echo "========================\n";

        echo "\n=== ข้อมูลการเข้าสู่ระบบ ===\n";
        echo "Admin: pairor@gmail.com / password123\n";
        echo "User 1: user1@tesgroup.com / password123\n";
        echo "User 2: user2@tesgroup.com / password123\n";
        echo "============================\n";
    }
}