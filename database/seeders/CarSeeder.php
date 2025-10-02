<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Car;

class CarSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cars = [
            [
                'car_no' => 'กท-1234',
                'note' => 'รถบรรทุกเก็บขนมูลฝอยติดเชื้อ',
                'qrcode' => 'QR001234',
                'buy_id' => 1001,
                'mile_number' => 125000,
                'gen_lot' => 'Isuzu NPR 2020',
                'inactive' => 0,
                'seq' => 1,
                'car_approve_id' => 'APP001',
                'car_approve_act' => 1,
            ],
            [
                'car_no' => 'กท-5678',
                'note' => 'รถตู้ขนส่งมูลฝอยทั่วไป',
                'qrcode' => 'QR001235',
                'buy_id' => 1002,
                'mile_number' => 89000,
                'gen_lot' => 'Toyota Hiace 2019',
                'inactive' => 0,
                'seq' => 2,
                'car_approve_id' => 'APP002',
                'car_approve_act' => 1,
            ],
            [
                'car_no' => 'กท-9012',
                'note' => 'รถกระบะขนส่งมูลฝอยอันตราย',
                'qrcode' => null,
                'buy_id' => 1003,
                'mile_number' => 156000,
                'gen_lot' => 'Ford Ranger 2018',
                'inactive' => 1,
                'seq' => 3,
                'car_approve_id' => 'APP003',
                'car_approve_act' => 0,
            ],
            [
                'car_no' => 'กท-3456',
                'note' => 'รถบรรทุกขนาดใหญ่',
                'qrcode' => 'QR001236',
                'buy_id' => 1004,
                'mile_number' => 78000,
                'gen_lot' => 'Hino 500 2021',
                'inactive' => 0,
                'seq' => 4,
                'car_approve_id' => 'APP004',
                'car_approve_act' => 1,
            ],
            [
                'car_no' => 'กท-7890',
                'note' => 'รถตู้ขนส่งพิเศษ',
                'qrcode' => 'QR001237',
                'buy_id' => 1005,
                'mile_number' => 45000,
                'gen_lot' => 'Mitsubishi L300 2022',
                'inactive' => 0,
                'seq' => 5,
                'car_approve_id' => 'APP005',
                'car_approve_act' => 1,
            ],
        ];

        foreach ($cars as $carData) {
            Car::create($carData);
        }
    }
}
