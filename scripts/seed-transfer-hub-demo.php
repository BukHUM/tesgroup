#!/usr/bin/env php
<?php

/**
 * สุ่มรายการเก็บขนปัจจุบันให้เป็นรายการส่งต่อ เพื่อทดสอบหน้า "คิวศูนย์พัก / ขนถ่าย"
 *
 * ตัวอย่าง:
 *   php scripts/seed-transfer-hub-demo.php                 (dry-run: สุ่ม 24 งาน กระจายหลายโรงพยาบาล/ศูนย์พัก)
 *   php scripts/seed-transfer-hub-demo.php --execute        (บันทึกจริง)
 *   php scripts/seed-transfer-hub-demo.php --count=40 --hub-count=8 --per-hospital=3 --execute
 *   php scripts/seed-transfer-hub-demo.php --undo           (ย้อนกลับค่าเดิม)
 */
$root = dirname(__DIR__);

if (! is_file($root.'/artisan')) {
    $err = \defined('STDERR') ? STDERR : fopen('php://stderr', 'w');
    fwrite($err, "ไม่พบ Laravel artisan ที่ {$root}\n");
    exit(1);
}

$args = array_slice($argv, 1);
$escaped = array_map(static fn (string $a): string => escapeshellarg($a), $args);
$cmd = 'php '.escapeshellarg($root.'/artisan').' transfer-hub:seed-demo';
if ($escaped !== []) {
    $cmd .= ' '.implode(' ', $escaped);
}

passthru($cmd, $exitCode);
exit($exitCode);
