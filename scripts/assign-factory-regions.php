#!/usr/bin/env php
<?php

/**
 * ระบุภูมิภาคให้โรงกำจัดมูลฝอยจากจังหวัดในข้อความหรือพิกัด
 *
 * ตัวอย่าง:
 *   php scripts/assign-factory-regions.php
 *   php scripts/assign-factory-regions.php --limit=100 --no-geocode
 *   php scripts/assign-factory-regions.php --execute
 */

$root = dirname(__DIR__);

if (! is_file($root.'/artisan')) {
    $err = \defined('STDERR') ? STDERR : fopen('php://stderr', 'w');
    fwrite($err, "ไม่พบ Laravel artisan ที่ {$root}\n");
    exit(1);
}

$args = array_slice($argv, 1);
$escaped = array_map(static fn (string $a): string => escapeshellarg($a), $args);
$cmd = 'php '.escapeshellarg($root.'/artisan').' factories:assign-regions';
if ($escaped !== []) {
    $cmd .= ' '.implode(' ', $escaped);
}

passthru($cmd, $exitCode);
exit($exitCode);
