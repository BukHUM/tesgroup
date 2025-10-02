<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class CreateAdminUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'user:create-admin';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create admin user';

    /**
     * Execute the console command.
     */
    public function handle()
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

        $this->info('Admin user created successfully!');
        $this->info('Email: admin@tesgroup.com');
        $this->info('Password: admin123');
    }
}