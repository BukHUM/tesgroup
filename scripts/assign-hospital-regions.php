#!/usr/bin/env php
<?php

/**
 * ระบุภูมิภาคให้โรงพยาบาลจากจังหวัดในข้อความหรือพิกัด
 *
 * ตัวอย่าง:
 *   php scripts/assign-hospital-regions.php
 *   php scripts/assign-hospital-regions.php --limit=100 --no-geocode
 *   php scripts/assign-hospital-regions.php --execute
 */

$root = dirname(__DIR__);

if (! is_file($root.'/artisan')) {
    $err = \defined('STDERR') ? STDERR : fopen('php://stderr', 'w');
    fwrite($err, "ไม่พบ Laravel artisan ที่ {$root}\n");
    exit(1);
}

$args = array_slice($argv, 1);
$escaped = array_map(static fn (string $a): string => escapeshellarg($a), $args);
$cmd = 'php '.escapeshellarg($root.'/artisan').' hospitals:assign-regions';
if ($escaped !== []) {
    $cmd .= ' '.implode(' ', $escaped);
}

passthru($cmd, $exitCode);
exit($exitCode);
