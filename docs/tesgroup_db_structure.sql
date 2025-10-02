-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Sep 25, 2025 at 09:52 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.4.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `tesgroup`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) DEFAULT NULL COMMENT 'รหัสผู้ใช้',
  `action` varchar(100) NOT NULL COMMENT 'การกระทำ',
  `model_type` varchar(100) DEFAULT NULL COMMENT 'ประเภทโมเดล',
  `model_id` bigint(20) DEFAULT NULL COMMENT 'รหัสโมเดล',
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'ข้อมูลเดิม' CHECK (json_valid(`old_values`)),
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'ข้อมูลใหม่' CHECK (json_valid(`new_values`)),
  `ip_address` varchar(45) DEFAULT NULL COMMENT 'IP Address',
  `user_agent` varchar(500) DEFAULT NULL COMMENT 'User Agent',
  `description` text DEFAULT NULL COMMENT 'คำอธิบาย',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) UNSIGNED NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL COMMENT 'ชื่อบทบาท',
  `description` varchar(255) DEFAULT NULL COMMENT 'คำอธิบายบทบาท',
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `permissions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'สิทธิ์การเข้าถึง (JSON)' CHECK (json_valid(`permissions`)),
  `web_permissions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL COMMENT 'สิทธิ์การเข้าถึงหน้าเว็บ (JSON)' CHECK (json_valid(`web_permissions`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_appversion`
--

CREATE TABLE `tb_appversion` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `app_name` varchar(100) NOT NULL COMMENT 'ชื่อแอปพลิเคชัน',
  `version` varchar(20) NOT NULL COMMENT 'เวอร์ชัน',
  `build_number` varchar(20) DEFAULT NULL COMMENT 'หมายเลข Build',
  `platform` varchar(50) NOT NULL COMMENT 'แพลตฟอร์ม (android/ios)',
  `release_notes` text DEFAULT NULL COMMENT 'บันทึกการอัปเดต',
  `download_url` varchar(255) DEFAULT NULL COMMENT 'URL ดาวน์โหลด',
  `is_force_update` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'บังคับอัปเดต',
  `is_latest` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'เป็นเวอร์ชันล่าสุด',
  `release_date` date NOT NULL COMMENT 'วันที่ปล่อยเวอร์ชัน',
  `update_by` bigint(20) DEFAULT NULL COMMENT 'ผู้แก้ไขล่าสุด',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `version_id` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_buyitem`
--

CREATE TABLE `tb_buyitem` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `buy_no` varchar(50) NOT NULL COMMENT 'เลขที่การซื้อ',
  `buy_date` date NOT NULL COMMENT 'วันที่ซื้อ',
  `supplier_id` bigint(20) NOT NULL COMMENT 'รหัสผู้จำหน่าย',
  `item_id` bigint(20) NOT NULL COMMENT 'รหัสสินค้า',
  `quantity` int(11) NOT NULL COMMENT 'จำนวน',
  `unit_price` decimal(10,2) NOT NULL COMMENT 'ราคาต่อหน่วย',
  `total_price` decimal(15,2) NOT NULL COMMENT 'ราคารวม',
  `status` varchar(50) NOT NULL DEFAULT 'pending' COMMENT 'สถานะการซื้อ',
  `note` text DEFAULT NULL COMMENT 'หมายเหตุ',
  `created_by` bigint(20) NOT NULL COMMENT 'ผู้สร้าง',
  `update_by` bigint(20) DEFAULT NULL COMMENT 'ผู้แก้ไขล่าสุด',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_car`
--

CREATE TABLE `tb_car` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `car_no` varchar(10) NOT NULL COMMENT 'ป้ายทะเบียนรถ',
  `note` varchar(255) DEFAULT NULL COMMENT 'หมายเหตุ',
  `qrcode` varchar(50) DEFAULT NULL COMMENT 'รหัส QR Code',
  `buy_id` bigint(20) DEFAULT NULL COMMENT 'รหัสการซื้อ',
  `mile_number` bigint(20) DEFAULT NULL COMMENT 'จำนวนไมล์',
  `gen_lot` varchar(20) DEFAULT NULL COMMENT 'รุ่น/ล็อตรถ',
  `update_by` bigint(20) DEFAULT NULL COMMENT 'ผู้แก้ไขล่าสุด',
  `seq` int(11) DEFAULT NULL COMMENT 'ลำดับ',
  `car_approve_id` varchar(100) DEFAULT NULL COMMENT 'รหัสอนุมัติรถ',
  `car_approve_act` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการอนุมัติ',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_checkin`
--

CREATE TABLE `tb_checkin` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `user_id` bigint(20) NOT NULL COMMENT 'รหัสผู้ใช้',
  `transaction_id` bigint(20) DEFAULT NULL COMMENT 'รหัสรายการ',
  `checkin_type` varchar(50) NOT NULL COMMENT 'ประเภทการเช็คอิน',
  `checkin_time` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'เวลาการเช็คอิน',
  `location` varchar(255) DEFAULT NULL COMMENT 'ตำแหน่งที่เช็คอิน',
  `latitude` decimal(10,8) DEFAULT NULL COMMENT 'ละติจูด',
  `longitude` decimal(11,8) DEFAULT NULL COMMENT 'ลองจิจูด',
  `note` varchar(255) DEFAULT NULL COMMENT 'หมายเหตุ',
  `update_by` bigint(20) DEFAULT NULL COMMENT 'ผู้แก้ไขล่าสุด',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_department`
--

CREATE TABLE `tb_department` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `dep_id` varchar(3) NOT NULL COMMENT 'รหัสแผนก',
  `dep_name` varchar(255) NOT NULL COMMENT 'ชื่อแผนก',
  `note` varchar(255) DEFAULT NULL COMMENT 'หมายเหตุ',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `web_login` varchar(255) DEFAULT NULL COMMENT 'สิทธิ์เข้าสู่ระบบ',
  `web_user` varchar(255) DEFAULT NULL COMMENT 'สิทธิ์จัดการผู้ใช้',
  `web_hospital` varchar(255) DEFAULT NULL COMMENT 'สิทธิ์จัดการโรงพยาบาล',
  `web_factory` varchar(255) DEFAULT NULL COMMENT 'สิทธิ์จัดการโรงกำจัดมูลฝอย',
  `web_tank` varchar(255) DEFAULT NULL COMMENT 'สิทธิ์จัดการถัง',
  `web_waste_type` varchar(255) DEFAULT NULL COMMENT 'สิทธิ์จัดการประเภทมูลฝอย',
  `web_transection` varchar(255) DEFAULT NULL COMMENT 'สิทธิ์จัดการรายการ',
  `web_qrcode` varchar(255) DEFAULT NULL COMMENT 'สิทธิ์จัดการ QR Code',
  `web_report` varchar(255) DEFAULT NULL COMMENT 'สิทธิ์ดูรายงาน'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_factory`
--

CREATE TABLE `tb_factory` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `shot_name` varchar(255) NOT NULL COMMENT 'ชื่อย่อโรงกำจัดมูลฝอย',
  `full_name` varchar(255) NOT NULL COMMENT 'ชื่อเต็มโรงกำจัดมูลฝอย',
  `factory_code` varchar(10) DEFAULT NULL COMMENT 'รหัสโรงกำจัดมูลฝอย',
  `address` varchar(255) DEFAULT NULL COMMENT 'ที่อยู่',
  `phone` varchar(100) DEFAULT NULL COMMENT 'เบอร์โทรศัพท์',
  `fax` varchar(100) DEFAULT NULL COMMENT 'เบอร์แฟกซ์',
  `latitude` varchar(50) DEFAULT NULL COMMENT 'ละติจูด',
  `longitude` varchar(50) DEFAULT NULL COMMENT 'ลองจิจูด',
  `note` varchar(255) DEFAULT NULL COMMENT 'หมายเหตุ',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `parent_zone_id` bigint(20) DEFAULT NULL COMMENT 'รหัสเขต',
  `update_by` bigint(20) DEFAULT NULL COMMENT 'ผู้แก้ไขล่าสุด'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_hospital`
--

CREATE TABLE `tb_hospital` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `hospital_name` varchar(255) NOT NULL COMMENT 'ชื่อโรงพยาบาล',
  `tel` varchar(100) DEFAULT NULL COMMENT 'เบอร์โทรศัพท์',
  `time_in` time DEFAULT NULL COMMENT 'เวลารับบริการ',
  `time_out` time DEFAULT NULL COMMENT 'เวลาปิดบริการ',
  `latitude` varchar(50) DEFAULT NULL COMMENT 'ละติจูด',
  `longitude` varchar(50) DEFAULT NULL COMMENT 'ลองจิจูด',
  `email011` varchar(255) DEFAULT NULL COMMENT 'อีเมลหลัก',
  `email012` varchar(255) DEFAULT NULL COMMENT 'อีเมลสำรอง',
  `email02` varchar(255) DEFAULT NULL COMMENT 'อีเมลเพิ่มเติม 1',
  `email03` varchar(255) DEFAULT NULL COMMENT 'อีเมลเพิ่มเติม 2',
  `email04` varchar(255) DEFAULT NULL COMMENT 'อีเมลเพิ่มเติม 3',
  `email05` varchar(255) DEFAULT NULL COMMENT 'อีเมลเพิ่มเติม 4',
  `zone_id` varchar(50) DEFAULT NULL COMMENT 'รหัสโซน',
  `hospital_code` varchar(50) DEFAULT NULL COMMENT 'รหัสโรงพยาบาล',
  `hospital_type` varchar(50) DEFAULT NULL COMMENT 'ประเภทโรงพยาบาล',
  `payment_type1` varchar(50) DEFAULT NULL COMMENT 'ประเภทการชำระเงิน 1',
  `payment_type2` varchar(50) DEFAULT NULL COMMENT 'ประเภทการชำระเงิน 2',
  `payment_type3` varchar(50) DEFAULT NULL COMMENT 'ประเภทการชำระเงิน 3',
  `note` text DEFAULT NULL COMMENT 'หมายเหตุ',
  `parent_zone_id` bigint(20) DEFAULT NULL COMMENT 'รหัสเขต',
  `old_hospital_id` bigint(20) DEFAULT NULL COMMENT 'รหัสโรงพยาบาลเดิม',
  `contract_id` bigint(20) DEFAULT NULL COMMENT 'รหัสสัญญา',
  `created_by` bigint(20) NOT NULL DEFAULT 0 COMMENT 'ผู้สร้าง',
  `updated_by` bigint(20) NOT NULL DEFAULT 0 COMMENT 'ผู้แก้ไขล่าสุด',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_hospital_contract`
--

CREATE TABLE `tb_hospital_contract` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `hospital_id` bigint(20) NOT NULL COMMENT 'รหัสโรงพยาบาล',
  `contract_no` varchar(50) NOT NULL COMMENT 'เลขที่สัญญา',
  `contract_name` varchar(255) NOT NULL COMMENT 'ชื่อสัญญา',
  `start_date` date NOT NULL COMMENT 'วันที่เริ่มสัญญา',
  `end_date` date NOT NULL COMMENT 'วันที่สิ้นสุดสัญญา',
  `contract_value` decimal(15,2) DEFAULT NULL COMMENT 'มูลค่าสัญญา',
  `payment_terms` varchar(255) DEFAULT NULL COMMENT 'เงื่อนไขการชำระเงิน',
  `contract_details` text DEFAULT NULL COMMENT 'รายละเอียดสัญญา',
  `status` varchar(50) NOT NULL DEFAULT 'active' COMMENT 'สถานะสัญญา',
  `created_by` bigint(20) NOT NULL COMMENT 'ผู้สร้าง',
  `update_by` bigint(20) DEFAULT NULL COMMENT 'ผู้แก้ไขล่าสุด',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `hos_id` bigint(20) NOT NULL,
  `weight` decimal(18,2) DEFAULT NULL,
  `start_weight` decimal(18,2) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `limit_month_kg` decimal(18,2) DEFAULT NULL,
  `alert_weight` decimal(18,2) DEFAULT NULL,
  `alert_day` decimal(18,2) DEFAULT NULL,
  `alert_at` date DEFAULT NULL,
  `updated_by` bigint(20) NOT NULL,
  `gen_from_date` date DEFAULT NULL,
  `gen_to_date` date DEFAULT NULL,
  `driver_id` bigint(20) DEFAULT NULL,
  `worker_id1` bigint(20) DEFAULT NULL,
  `worker_id2` bigint(20) DEFAULT NULL,
  `worker_id3` bigint(20) DEFAULT NULL,
  `worker_id4` bigint(20) DEFAULT NULL,
  `worker_id5` bigint(20) DEFAULT NULL,
  `car_id` bigint(20) DEFAULT NULL,
  `waste_type_id` bigint(20) DEFAULT NULL,
  `factory_id` bigint(20) DEFAULT NULL,
  `time_in` varchar(5) DEFAULT NULL,
  `time_out` varchar(5) DEFAULT NULL,
  `arr_chk` varchar(255) DEFAULT NULL,
  `completed` smallint(6) DEFAULT NULL,
  `warning` smallint(6) DEFAULT NULL,
  `tank_ids` varchar(50) DEFAULT NULL,
  `qty` int(11) DEFAULT NULL,
  `tankcar` varchar(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_itemgroup`
--

CREATE TABLE `tb_itemgroup` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `group_code` varchar(20) NOT NULL COMMENT 'รหัสกลุ่มสินค้า',
  `group_name` varchar(255) NOT NULL COMMENT 'ชื่อกลุ่มสินค้า',
  `description` text DEFAULT NULL COMMENT 'คำอธิบายกลุ่มสินค้า',
  `parent_group_id` bigint(20) DEFAULT NULL COMMENT 'รหัสกลุ่มสินค้าหลัก',
  `sort_order` int(11) NOT NULL DEFAULT 0 COMMENT 'ลำดับการเรียง',
  `update_by` bigint(20) DEFAULT NULL COMMENT 'ผู้แก้ไขล่าสุด',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_item_qrcde`
--

CREATE TABLE `tb_item_qrcde` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `item_code` varchar(50) NOT NULL COMMENT 'รหัสสินค้า',
  `item_name` varchar(255) NOT NULL COMMENT 'ชื่อสินค้า',
  `qrcode` varchar(50) DEFAULT NULL COMMENT 'รหัส QR Code',
  `barcode` varchar(50) DEFAULT NULL COMMENT 'รหัสบาร์โค้ด',
  `item_group_id` bigint(20) DEFAULT NULL COMMENT 'รหัสกลุ่มสินค้า',
  `price` decimal(10,2) DEFAULT NULL COMMENT 'ราคา',
  `unit` varchar(20) DEFAULT NULL COMMENT 'หน่วย',
  `description` text DEFAULT NULL COMMENT 'คำอธิบายสินค้า',
  `image_path` varchar(255) DEFAULT NULL COMMENT 'เส้นทางรูปภาพ',
  `update_by` bigint(20) DEFAULT NULL COMMENT 'ผู้แก้ไขล่าสุด',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_parent_zone`
--

CREATE TABLE `tb_parent_zone` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `parent_zone_code` varchar(50) DEFAULT NULL COMMENT 'รหัสเขต',
  `parent_zone_name` varchar(255) NOT NULL COMMENT 'ชื่อเขต',
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `update_by` bigint(20) NOT NULL DEFAULT 0 COMMENT 'ผู้แก้ไขล่าสุด'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_qrcode_pre_fix`
--

CREATE TABLE `tb_qrcode_pre_fix` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `prefix_code` varchar(10) NOT NULL COMMENT 'รหัส Prefix',
  `prefix_name` varchar(255) NOT NULL COMMENT 'ชื่อ Prefix',
  `description` varchar(255) DEFAULT NULL COMMENT 'คำอธิบาย',
  `current_number` int(11) NOT NULL DEFAULT 0 COMMENT 'หมายเลขปัจจุบัน',
  `number_length` int(11) NOT NULL DEFAULT 6 COMMENT 'ความยาวหมายเลข',
  `format` varchar(50) NOT NULL DEFAULT '{prefix}{number}' COMMENT 'รูปแบบ QR Code',
  `update_by` bigint(20) DEFAULT NULL COMMENT 'ผู้แก้ไขล่าสุด',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_supplier`
--

CREATE TABLE `tb_supplier` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sup_code` varchar(15) DEFAULT NULL COMMENT 'รหัสผู้จำหน่าย',
  `sup_name` varchar(50) NOT NULL COMMENT 'ชื่อผู้จำหน่าย',
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `update_by` bigint(20) NOT NULL DEFAULT 0 COMMENT 'ผู้แก้ไขล่าสุด'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_tank_qrcde`
--

CREATE TABLE `tb_tank_qrcde` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `tank_code` varchar(50) NOT NULL COMMENT 'รหัสถัง',
  `tank_name` varchar(255) NOT NULL COMMENT 'ชื่อถัง',
  `qrcode` varchar(50) DEFAULT NULL COMMENT 'รหัส QR Code',
  `capacity` decimal(10,2) DEFAULT NULL COMMENT 'ความจุ (ลิตร)',
  `material` varchar(100) DEFAULT NULL COMMENT 'วัสดุ',
  `color` varchar(50) DEFAULT NULL COMMENT 'สี',
  `note` varchar(255) DEFAULT NULL COMMENT 'หมายเหตุ',
  `update_by` bigint(20) DEFAULT NULL COMMENT 'ผู้แก้ไขล่าสุด',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_transaction`
--

CREATE TABLE `tb_transaction` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `doc_date` date NOT NULL COMMENT 'วันที่ทำรายการ',
  `ref_no` varchar(25) DEFAULT NULL COMMENT 'เลขที่อ้างอิง',
  `hospital_id` int(11) NOT NULL COMMENT 'รหัสโรงพยาบาล',
  `factory_id` int(11) NOT NULL COMMENT 'รหัสโรงกำจัดมูลฝอย',
  `driver_id` int(11) NOT NULL COMMENT 'รหัสคนขับรถ',
  `worker_id1` int(11) DEFAULT NULL COMMENT 'รหัสพนักงานคนที่ 1',
  `worker_id2` int(11) DEFAULT NULL COMMENT 'รหัสพนักงานคนที่ 2',
  `worker_id3` int(11) DEFAULT NULL COMMENT 'รหัสพนักงานคนที่ 3',
  `worker_id4` int(11) DEFAULT NULL COMMENT 'รหัสพนักงานคนที่ 4',
  `worker_id5` int(11) DEFAULT NULL COMMENT 'รหัสพนักงานคนที่ 5',
  `car_id` int(11) NOT NULL COMMENT 'รหัสรถ',
  `waste_type_id` int(11) NOT NULL COMMENT 'รหัสประเภทมูลฝอย',
  `tank_ids` varchar(50) DEFAULT NULL COMMENT 'รหัสถังที่ใช้ (คั่นด้วยจุลภาค)',
  `note` varchar(255) DEFAULT NULL COMMENT 'หมายเหตุ',
  `ref_transaction_id` bigint(20) DEFAULT NULL COMMENT 'รหัสรายการอ้างอิง',
  `created_by` int(11) NOT NULL COMMENT 'ผู้สร้างรายการ',
  `request_edit_by` int(11) DEFAULT NULL COMMENT 'ผู้ขอแก้ไข',
  `approve_edit_by` int(11) DEFAULT NULL COMMENT 'ผู้อนุมัติการแก้ไข',
  `edit_by` int(11) DEFAULT NULL COMMENT 'ผู้แก้ไข',
  `new_transaction_id` bigint(20) DEFAULT NULL COMMENT 'รหัสรายการใหม่หลังแก้ไข',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `time_in` varchar(6) DEFAULT NULL COMMENT 'เวลาขาเข้า (HHMMSS)',
  `time_out` varchar(6) DEFAULT NULL COMMENT 'เวลาขาออก (HHMMSS)',
  `tankcar` char(1) NOT NULL DEFAULT 'N' COMMENT 'รถถัง Y=ใช่ N=ไม่ใช่',
  `qty` int(11) NOT NULL DEFAULT 0 COMMENT 'จำนวน',
  `plan_id` bigint(20) DEFAULT NULL COMMENT 'รหัสแผน',
  `plan_group` varchar(20) DEFAULT NULL COMMENT 'กลุ่มแผน',
  `contract_id` int(11) DEFAULT NULL COMMENT 'รหัสสัญญา',
  `tn_contract_id` int(11) DEFAULT NULL COMMENT 'รหัสสัญญา TN',
  `update_by` bigint(20) DEFAULT NULL COMMENT 'ผู้แก้ไขล่าสุด'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_transaction_contract`
--

CREATE TABLE `tb_transaction_contract` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `contract_id` bigint(20) NOT NULL COMMENT 'รหัสสัญญา',
  `hos_id` bigint(20) NOT NULL COMMENT 'รหัสโรงพยาบาล',
  `tn_date` date NOT NULL COMMENT 'วันที่ทำรายการ',
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `can_use` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สามารถใช้งานได้ 0=ไม่สามารถ 1=สามารถ',
  `week` smallint(6) DEFAULT NULL COMMENT 'สัปดาห์',
  `updated_by` bigint(20) NOT NULL COMMENT 'ผู้แก้ไขล่าสุด',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'วันที่แก้ไขล่าสุด',
  `created_by` bigint(20) NOT NULL COMMENT 'ผู้สร้าง',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'วันที่สร้าง'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_transaction_dtl`
--

CREATE TABLE `tb_transaction_dtl` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `transaction_id` bigint(20) NOT NULL COMMENT 'รหัสรายการหลัก',
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `seq` smallint(6) NOT NULL COMMENT 'ลำดับรายการ',
  `waste_type_id` int(11) NOT NULL COMMENT 'รหัสประเภทมูลฝอย',
  `qr_id` bigint(20) NOT NULL COMMENT 'รหัส QR Code',
  `tank_weight` decimal(5,2) NOT NULL COMMENT 'น้ำหนักถัง (กิโลกรัม)',
  `waste_weight` decimal(7,2) NOT NULL COMMENT 'น้ำหนักมูลฝอย (กิโลกรัม)',
  `tank_waste_weight` decimal(7,2) NOT NULL COMMENT 'น้ำหนักรวมถังและมูลฝอย (กิโลกรัม)',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `qrcode` varchar(50) DEFAULT NULL COMMENT 'รหัส QR Code (ข้อความ)',
  `is_scan` varchar(1) DEFAULT NULL COMMENT 'สถานะการสแกน Y=สแกนแล้ว N=ยังไม่สแกน',
  `update_by` bigint(20) DEFAULT NULL COMMENT 'ผู้แก้ไขล่าสุด',
  `delete_at` timestamp NULL DEFAULT NULL COMMENT 'วันที่ลบ (Soft Delete)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_transaction_emp`
--

CREATE TABLE `tb_transaction_emp` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `tn_id` bigint(20) NOT NULL COMMENT 'รหัสรายการหลัก',
  `qr_id` bigint(20) NOT NULL COMMENT 'รหัส QR Code',
  `qr` varchar(50) NOT NULL COMMENT 'รหัส QR Code (ข้อความ)',
  `dt_group` varchar(15) NOT NULL COMMENT 'กลุ่มรายละเอียด',
  `update_by` bigint(20) NOT NULL COMMENT 'ผู้แก้ไขล่าสุด',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `latitude` varchar(25) DEFAULT NULL COMMENT 'ละติจูด',
  `longitude` varchar(25) DEFAULT NULL COMMENT 'ลองจิจูด',
  `chk_address` text DEFAULT NULL COMMENT 'ที่อยู่ที่ตรวจสอบ'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_transaction_manual`
--

CREATE TABLE `tb_transaction_manual` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `dt_group` varchar(5) NOT NULL COMMENT 'กลุ่มรายละเอียด',
  `group_id` bigint(20) NOT NULL COMMENT 'รหัสกลุ่ม',
  `seq` int(11) NOT NULL DEFAULT 0 COMMENT 'ลำดับ',
  `qrid` bigint(20) NOT NULL COMMENT 'รหัส QR Code',
  `waste_weight` decimal(7,2) NOT NULL COMMENT 'น้ำหนักมูลฝอย (กิโลกรัม)',
  `created_by` bigint(20) NOT NULL COMMENT 'ผู้สร้าง',
  `created_date` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'วันที่สร้าง',
  `updated_by` bigint(20) NOT NULL COMMENT 'ผู้แก้ไขล่าสุด',
  `updated_date` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'วันที่แก้ไขล่าสุด',
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `batch` varchar(50) DEFAULT NULL COMMENT 'รหัสแบทช์',
  `tn_dtl_id` bigint(20) DEFAULT NULL COMMENT 'รหัสรายละเอียดรายการหลัก'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_transaction_sign`
--

CREATE TABLE `tb_transaction_sign` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `transaction_id` bigint(20) NOT NULL COMMENT 'รหัสรายการหลัก',
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `seq` smallint(6) NOT NULL COMMENT 'ลำดับลายเซ็น',
  `sign_name` varchar(100) NOT NULL COMMENT 'ชื่อผู้เซ็น',
  `sign_image` varchar(255) NOT NULL COMMENT 'รูปภาพลายเซ็น',
  `latitude` varchar(25) DEFAULT NULL COMMENT 'ละติจูด',
  `longitude` varchar(25) DEFAULT NULL COMMENT 'ลองจิจูด',
  `chk_address` text DEFAULT NULL COMMENT 'ที่อยู่ที่ตรวจสอบ',
  `update_by` bigint(20) DEFAULT NULL COMMENT 'ผู้แก้ไขล่าสุด',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_user`
--

CREATE TABLE `tb_user` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `uname` varchar(50) NOT NULL COMMENT 'ชื่อผู้ใช้',
  `full_name` varchar(255) DEFAULT NULL COMMENT 'ชื่อ-นามสกุล',
  `phone` varchar(50) DEFAULT NULL COMMENT 'เบอร์โทรศัพท์',
  `email` varchar(50) DEFAULT NULL COMMENT 'อีเมล',
  `note` varchar(255) DEFAULT NULL COMMENT 'หมายเหตุ',
  `password` varchar(255) DEFAULT NULL COMMENT 'รหัสผ่าน',
  `user_img` varchar(255) DEFAULT NULL COMMENT 'รูปภาพผู้ใช้',
  `user_level` varchar(5) DEFAULT NULL COMMENT 'ระดับผู้ใช้',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_code` varchar(20) DEFAULT NULL COMMENT 'รหัสผู้ใช้',
  `qrcode` varchar(50) DEFAULT NULL COMMENT 'รหัส QR Code',
  `buy_id` bigint(20) DEFAULT NULL COMMENT 'รหัสการซื้อ',
  `update_by` bigint(20) DEFAULT NULL COMMENT 'ผู้แก้ไขล่าสุด',
  `gen_lot` varchar(20) DEFAULT NULL COMMENT 'รุ่น/ล็อต',
  `seq` int(11) DEFAULT NULL COMMENT 'ลำดับ',
  `old_uid` varchar(5) DEFAULT NULL COMMENT 'รหัสผู้ใช้เดิม'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tb_waste_type`
--

CREATE TABLE `tb_waste_type` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `inactive` smallint(6) NOT NULL DEFAULT 0 COMMENT 'สถานะการใช้งาน 0=ใช้งาน 1=หยุดใช้งาน',
  `waste_name` varchar(255) NOT NULL COMMENT 'ชื่อประเภทมูลฝอย',
  `note` varchar(255) DEFAULT NULL COMMENT 'หมายเหตุ',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `update_by` bigint(20) DEFAULT NULL COMMENT 'ผู้แก้ไขล่าสุด'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE `user_roles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) NOT NULL COMMENT 'รหัสผู้ใช้',
  `role_id` bigint(20) NOT NULL COMMENT 'รหัสบทบาท',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `audit_logs_user_id_index` (`user_id`),
  ADD KEY `audit_logs_action_index` (`action`),
  ADD KEY `audit_logs_model_type_index` (`model_type`),
  ADD KEY `audit_logs_model_id_index` (`model_id`),
  ADD KEY `audit_logs_created_at_index` (`created_at`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  ADD KEY `personal_access_tokens_expires_at_index` (`expires_at`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `roles_name_index` (`name`),
  ADD KEY `roles_inactive_index` (`inactive`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `tb_appversion`
--
ALTER TABLE `tb_appversion`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tb_appversion_app_name_index` (`app_name`),
  ADD KEY `tb_appversion_platform_index` (`platform`),
  ADD KEY `tb_appversion_is_latest_index` (`is_latest`),
  ADD KEY `tb_appversion_inactive_index` (`inactive`);

--
-- Indexes for table `tb_buyitem`
--
ALTER TABLE `tb_buyitem`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tb_buyitem_buy_no_index` (`buy_no`),
  ADD KEY `tb_buyitem_buy_date_index` (`buy_date`),
  ADD KEY `tb_buyitem_supplier_id_index` (`supplier_id`),
  ADD KEY `tb_buyitem_item_id_index` (`item_id`),
  ADD KEY `tb_buyitem_status_index` (`status`),
  ADD KEY `tb_buyitem_inactive_index` (`inactive`);

--
-- Indexes for table `tb_car`
--
ALTER TABLE `tb_car`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tb_car_car_no_index` (`car_no`),
  ADD KEY `tb_car_inactive_index` (`inactive`),
  ADD KEY `tb_car_qrcode_index` (`qrcode`);

--
-- Indexes for table `tb_checkin`
--
ALTER TABLE `tb_checkin`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tb_checkin_user_id_index` (`user_id`),
  ADD KEY `tb_checkin_transaction_id_index` (`transaction_id`),
  ADD KEY `tb_checkin_checkin_time_index` (`checkin_time`),
  ADD KEY `tb_checkin_inactive_index` (`inactive`);

--
-- Indexes for table `tb_department`
--
ALTER TABLE `tb_department`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tb_factory`
--
ALTER TABLE `tb_factory`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tb_hospital`
--
ALTER TABLE `tb_hospital`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tb_hospital_contract`
--
ALTER TABLE `tb_hospital_contract`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tb_hospital_contract_hospital_id_index` (`hospital_id`),
  ADD KEY `tb_hospital_contract_contract_no_index` (`contract_no`),
  ADD KEY `tb_hospital_contract_status_index` (`status`),
  ADD KEY `tb_hospital_contract_inactive_index` (`inactive`);

--
-- Indexes for table `tb_itemgroup`
--
ALTER TABLE `tb_itemgroup`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tb_itemgroup_group_code_index` (`group_code`),
  ADD KEY `tb_itemgroup_parent_group_id_index` (`parent_group_id`),
  ADD KEY `tb_itemgroup_sort_order_index` (`sort_order`),
  ADD KEY `tb_itemgroup_inactive_index` (`inactive`);

--
-- Indexes for table `tb_item_qrcde`
--
ALTER TABLE `tb_item_qrcde`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tb_item_qrcde_item_code_index` (`item_code`),
  ADD KEY `tb_item_qrcde_qrcode_index` (`qrcode`),
  ADD KEY `tb_item_qrcde_barcode_index` (`barcode`),
  ADD KEY `tb_item_qrcde_item_group_id_index` (`item_group_id`),
  ADD KEY `tb_item_qrcde_inactive_index` (`inactive`);

--
-- Indexes for table `tb_parent_zone`
--
ALTER TABLE `tb_parent_zone`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tb_qrcode_pre_fix`
--
ALTER TABLE `tb_qrcode_pre_fix`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tb_qrcode_pre_fix_prefix_code_index` (`prefix_code`),
  ADD KEY `tb_qrcode_pre_fix_inactive_index` (`inactive`);

--
-- Indexes for table `tb_supplier`
--
ALTER TABLE `tb_supplier`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tb_tank_qrcde`
--
ALTER TABLE `tb_tank_qrcde`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tb_tank_qrcde_tank_code_index` (`tank_code`),
  ADD KEY `tb_tank_qrcde_qrcode_index` (`qrcode`),
  ADD KEY `tb_tank_qrcde_inactive_index` (`inactive`);

--
-- Indexes for table `tb_transaction`
--
ALTER TABLE `tb_transaction`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_transaction_date_inactive` (`doc_date`,`inactive`),
  ADD KEY `idx_transaction_hospital_date` (`hospital_id`,`doc_date`),
  ADD KEY `idx_transaction_factory_date` (`factory_id`,`doc_date`),
  ADD KEY `idx_transaction_waste_type_date` (`waste_type_id`,`doc_date`),
  ADD KEY `idx_transaction_car_date` (`car_id`,`doc_date`),
  ADD KEY `idx_transaction_created_by_date` (`created_by`,`doc_date`),
  ADD KEY `idx_transaction_ref_no` (`ref_no`);

--
-- Indexes for table `tb_transaction_contract`
--
ALTER TABLE `tb_transaction_contract`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tb_transaction_contract_contract_id_index` (`contract_id`),
  ADD KEY `tb_transaction_contract_hos_id_index` (`hos_id`),
  ADD KEY `tb_transaction_contract_tn_date_index` (`tn_date`),
  ADD KEY `tb_transaction_contract_inactive_index` (`inactive`);

--
-- Indexes for table `tb_transaction_dtl`
--
ALTER TABLE `tb_transaction_dtl`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_transaction_dtl_transaction_inactive` (`transaction_id`,`inactive`),
  ADD KEY `idx_transaction_dtl_waste_type_inactive` (`waste_type_id`,`inactive`),
  ADD KEY `idx_transaction_dtl_qr_inactive` (`qr_id`,`inactive`),
  ADD KEY `idx_transaction_dtl_qrcode_inactive` (`qrcode`,`inactive`),
  ADD KEY `idx_transaction_dtl_scan_inactive` (`is_scan`,`inactive`);

--
-- Indexes for table `tb_transaction_emp`
--
ALTER TABLE `tb_transaction_emp`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tb_transaction_emp_tn_id_index` (`tn_id`),
  ADD KEY `tb_transaction_emp_qr_id_index` (`qr_id`),
  ADD KEY `tb_transaction_emp_inactive_index` (`inactive`),
  ADD KEY `tb_transaction_emp_dt_group_index` (`dt_group`);

--
-- Indexes for table `tb_transaction_manual`
--
ALTER TABLE `tb_transaction_manual`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tb_transaction_manual_dt_group_index` (`dt_group`),
  ADD KEY `tb_transaction_manual_group_id_index` (`group_id`),
  ADD KEY `tb_transaction_manual_qrid_index` (`qrid`),
  ADD KEY `tb_transaction_manual_inactive_index` (`inactive`),
  ADD KEY `tb_transaction_manual_tn_dtl_id_index` (`tn_dtl_id`);

--
-- Indexes for table `tb_transaction_sign`
--
ALTER TABLE `tb_transaction_sign`
  ADD PRIMARY KEY (`id`),
  ADD KEY `tb_transaction_sign_transaction_id_index` (`transaction_id`),
  ADD KEY `tb_transaction_sign_inactive_index` (`inactive`),
  ADD KEY `idx_transaction_sign_transaction_inactive` (`transaction_id`,`inactive`),
  ADD KEY `idx_transaction_sign_name_inactive` (`sign_name`,`inactive`);

--
-- Indexes for table `tb_user`
--
ALTER TABLE `tb_user`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `tb_waste_type`
--
ALTER TABLE `tb_waste_type`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_appversion`
--
ALTER TABLE `tb_appversion`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_buyitem`
--
ALTER TABLE `tb_buyitem`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_car`
--
ALTER TABLE `tb_car`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_checkin`
--
ALTER TABLE `tb_checkin`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_department`
--
ALTER TABLE `tb_department`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_factory`
--
ALTER TABLE `tb_factory`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_hospital`
--
ALTER TABLE `tb_hospital`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_hospital_contract`
--
ALTER TABLE `tb_hospital_contract`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_itemgroup`
--
ALTER TABLE `tb_itemgroup`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_item_qrcde`
--
ALTER TABLE `tb_item_qrcde`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_parent_zone`
--
ALTER TABLE `tb_parent_zone`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_qrcode_pre_fix`
--
ALTER TABLE `tb_qrcode_pre_fix`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_supplier`
--
ALTER TABLE `tb_supplier`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_tank_qrcde`
--
ALTER TABLE `tb_tank_qrcde`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_transaction`
--
ALTER TABLE `tb_transaction`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_transaction_contract`
--
ALTER TABLE `tb_transaction_contract`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_transaction_dtl`
--
ALTER TABLE `tb_transaction_dtl`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_transaction_emp`
--
ALTER TABLE `tb_transaction_emp`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_transaction_manual`
--
ALTER TABLE `tb_transaction_manual`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_transaction_sign`
--
ALTER TABLE `tb_transaction_sign`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_user`
--
ALTER TABLE `tb_user`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `tb_waste_type`
--
ALTER TABLE `tb_waste_type`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_roles`
--
ALTER TABLE `user_roles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
