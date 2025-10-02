<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PrinterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $printers = [
            // HP LaserJet Printers
            [
                'brand' => 'HP',
                'model' => 'LaserJet Pro M404dn',
                'serial_number' => 'CN78K9J123',
                'printer_type' => 'Laser',
                'hospital_id' => 1,
                'department' => 'ห้องเก็บอุปกรณ์',
                'location_detail' => 'โรงพยาบาลกรุงเทพ - ชั้น 2',
                'print_speed' => '38 ppm',
                'resolution' => '1200 x 1200 dpi',
                'paper_size' => 'A4, A5, B5',
                'connectivity' => 'USB, Ethernet, Wi-Fi',
                'status' => 'active',
                'qr_code' => 'QR-P001',
                'notes' => 'เครื่องพิมพ์เลเซอร์สำหรับเอกสารทั่วไป',
                'created_at' => Carbon::now()->subDays(30),
                'updated_at' => Carbon::now()->subDays(30),
            ],
            [
                'brand' => 'HP',
                'model' => 'LaserJet Pro M404dn',
                'serial_number' => 'CN78K9J124',
                'printer_type' => 'Laser',
                'hospital_id' => 1,
                'department' => 'ห้องบริหาร',
                'location_detail' => 'โรงพยาบาลกรุงเทพ - ชั้น 3',
                'print_speed' => '38 ppm',
                'resolution' => '1200 x 1200 dpi',
                'paper_size' => 'A4, A5, B5',
                'connectivity' => 'USB, Ethernet, Wi-Fi',
                'status' => 'active',
                'qr_code' => 'QR-P002',
                'notes' => 'เครื่องพิมพ์เลเซอร์สำหรับเอกสารบริหาร',
                'created_at' => Carbon::now()->subDays(29),
                'updated_at' => Carbon::now()->subDays(29),
            ],
            [
                'brand' => 'HP',
                'model' => 'LaserJet Pro M404dn',
                'serial_number' => 'CN78K9J125',
                'printer_type' => 'Laser',
                'hospital_id' => 1,
                'department' => 'ห้องบัญชี',
                'location_detail' => 'โรงพยาบาลกรุงเทพ - ชั้น 1',
                'print_speed' => '38 ppm',
                'resolution' => '1200 x 1200 dpi',
                'paper_size' => 'A4, A5, B5',
                'connectivity' => 'USB, Ethernet, Wi-Fi',
                'status' => 'maintenance',
                'qr_code' => 'QR-P003',
                'notes' => 'เครื่องพิมพ์เลเซอร์สำหรับเอกสารบัญชี - กำลังซ่อมบำรุง',
                'created_at' => Carbon::now()->subDays(28),
                'updated_at' => Carbon::now()->subDays(5),
            ],

            // Canon PIXMA Printers
            [
                'brand' => 'Canon',
                'model' => 'PIXMA G3110',
                'serial_number' => 'CN78K9J126',
                'printer_type' => 'Inkjet',
                'hospital_id' => 1,
                'department' => 'ห้องบริหาร',
                'location_detail' => 'โรงพยาบาลกรุงเทพ - ชั้น 3',
                'print_speed' => '8.8 ppm',
                'resolution' => '4800 x 1200 dpi',
                'paper_size' => 'A4, A5, B5, Letter',
                'connectivity' => 'USB, Wi-Fi',
                'status' => 'active',
                'qr_code' => 'QR-P004',
                'notes' => 'เครื่องพิมพ์อิงค์เจ็ตสำหรับเอกสารสี',
                'created_at' => Carbon::now()->subDays(27),
                'updated_at' => Carbon::now()->subDays(27),
            ],
            [
                'brand' => 'Canon',
                'model' => 'PIXMA G3110',
                'serial_number' => 'CN78K9J127',
                'printer_type' => 'Inkjet',
                'hospital_id' => 1,
                'department' => 'ห้องประชาสัมพันธ์',
                'location_detail' => 'โรงพยาบาลกรุงเทพ - ชั้น 1',
                'print_speed' => '8.8 ppm',
                'resolution' => '4800 x 1200 dpi',
                'paper_size' => 'A4, A5, B5, Letter',
                'connectivity' => 'USB, Wi-Fi',
                'status' => 'active',
                'qr_code' => 'QR-P005',
                'notes' => 'เครื่องพิมพ์อิงค์เจ็ตสำหรับเอกสารประชาสัมพันธ์',
                'created_at' => Carbon::now()->subDays(26),
                'updated_at' => Carbon::now()->subDays(26),
            ],

            // Brother Printers
            [
                'brand' => 'Brother',
                'model' => 'DCP-L2550DW',
                'serial_number' => 'CN78K9J128',
                'printer_type' => 'Laser',
                'hospital_id' => 1,
                'department' => 'ห้องแพทย์',
                'location_detail' => 'โรงพยาบาลกรุงเทพ - ชั้น 4',
                'print_speed' => '30 ppm',
                'resolution' => '2400 x 600 dpi',
                'paper_size' => 'A4, A5, B5, Letter',
                'connectivity' => 'USB, Ethernet, Wi-Fi',
                'status' => 'active',
                'qr_code' => 'QR-P006',
                'notes' => 'เครื่องพิมพ์เลเซอร์สำหรับเอกสารแพทย์',
                'created_at' => Carbon::now()->subDays(25),
                'updated_at' => Carbon::now()->subDays(25),
            ],
            [
                'brand' => 'Brother',
                'model' => 'DCP-L2550DW',
                'serial_number' => 'CN78K9J129',
                'printer_type' => 'Laser',
                'hospital_id' => 1,
                'department' => 'ห้องพยาบาล',
                'location_detail' => 'โรงพยาบาลกรุงเทพ - ชั้น 5',
                'print_speed' => '30 ppm',
                'resolution' => '2400 x 600 dpi',
                'paper_size' => 'A4, A5, B5, Letter',
                'connectivity' => 'USB, Ethernet, Wi-Fi',
                'status' => 'active',
                'qr_code' => 'QR-P007',
                'notes' => 'เครื่องพิมพ์เลเซอร์สำหรับเอกสารพยาบาล',
                'created_at' => Carbon::now()->subDays(24),
                'updated_at' => Carbon::now()->subDays(24),
            ],

            // Epson Printers
            [
                'brand' => 'Epson',
                'model' => 'L3150',
                'serial_number' => 'CN78K9J130',
                'printer_type' => 'Inkjet',
                'hospital_id' => 1,
                'department' => 'ห้องประชาสัมพันธ์',
                'location_detail' => 'โรงพยาบาลกรุงเทพ - ชั้น 1',
                'print_speed' => '10 ppm',
                'resolution' => '5760 x 1440 dpi',
                'paper_size' => 'A4, A5, B5, Letter',
                'connectivity' => 'USB, Wi-Fi',
                'status' => 'active',
                'qr_code' => 'QR-P008',
                'notes' => 'เครื่องพิมพ์อิงค์เจ็ตสำหรับเอกสารประชาสัมพันธ์',
                'created_at' => Carbon::now()->subDays(23),
                'updated_at' => Carbon::now()->subDays(23),
            ],
            [
                'brand' => 'Epson',
                'model' => 'L3150',
                'serial_number' => 'CN78K9J131',
                'printer_type' => 'Inkjet',
                'hospital_id' => 1,
                'department' => 'ห้องบัญชี',
                'location_detail' => 'โรงพยาบาลกรุงเทพ - ชั้น 1',
                'print_speed' => '10 ppm',
                'resolution' => '5760 x 1440 dpi',
                'paper_size' => 'A4, A5, B5, Letter',
                'connectivity' => 'USB, Wi-Fi',
                'status' => 'inactive',
                'qr_code' => 'QR-P009',
                'notes' => 'เครื่องพิมพ์อิงค์เจ็ตสำหรับเอกสารบัญชี - หยุดใช้งาน',
                'created_at' => Carbon::now()->subDays(22),
                'updated_at' => Carbon::now()->subDays(10),
            ],

            // Samsung Printers
            [
                'brand' => 'Samsung',
                'model' => 'Xpress M2020W',
                'serial_number' => 'CN78K9J132',
                'printer_type' => 'Laser',
                'hospital_id' => 1,
                'department' => 'ห้องเก็บอุปกรณ์',
                'location_detail' => 'โรงพยาบาลกรุงเทพ - ชั้น 2',
                'print_speed' => '20 ppm',
                'resolution' => '1200 x 1200 dpi',
                'paper_size' => 'A4, A5, B5, Letter',
                'connectivity' => 'USB, Wi-Fi',
                'status' => 'active',
                'qr_code' => 'QR-P010',
                'notes' => 'เครื่องพิมพ์เลเซอร์ขนาดเล็กสำหรับเอกสารทั่วไป',
                'created_at' => Carbon::now()->subDays(21),
                'updated_at' => Carbon::now()->subDays(21),
            ],
            [
                'brand' => 'Samsung',
                'model' => 'Xpress M2020W',
                'serial_number' => 'CN78K9J133',
                'printer_type' => 'Laser',
                'hospital_id' => 1,
                'department' => 'ห้องแพทย์',
                'location_detail' => 'โรงพยาบาลกรุงเทพ - ชั้น 4',
                'print_speed' => '20 ppm',
                'resolution' => '1200 x 1200 dpi',
                'paper_size' => 'A4, A5, B5, Letter',
                'connectivity' => 'USB, Wi-Fi',
                'status' => 'maintenance',
                'qr_code' => 'QR-P011',
                'notes' => 'เครื่องพิมพ์เลเซอร์ขนาดเล็กสำหรับเอกสารแพทย์ - กำลังซ่อมบำรุง',
                'created_at' => Carbon::now()->subDays(20),
                'updated_at' => Carbon::now()->subDays(3),
            ],

            // Xerox Printers
            [
                'brand' => 'Xerox',
                'model' => 'Phaser 6510',
                'serial_number' => 'CN78K9J134',
                'printer_type' => 'Laser',
                'hospital_id' => 1,
                'department' => 'ห้องบริหาร',
                'location_detail' => 'โรงพยาบาลกรุงเทพ - ชั้น 3',
                'print_speed' => '35 ppm',
                'resolution' => '1200 x 1200 dpi',
                'paper_size' => 'A4, A5, B5, Letter',
                'connectivity' => 'USB, Ethernet, Wi-Fi',
                'status' => 'active',
                'qr_code' => 'QR-P012',
                'notes' => 'เครื่องพิมพ์เลเซอร์สำหรับเอกสารบริหาร',
                'created_at' => Carbon::now()->subDays(19),
                'updated_at' => Carbon::now()->subDays(19),
            ],
        ];

        // Insert data into database
        foreach ($printers as $printer) {
            DB::table('tb_printers')->insert($printer);
        }
        
        $this->command->info('Printer data seeded successfully!');
        $this->command->info('Total printers created: ' . count($printers));
    }
}