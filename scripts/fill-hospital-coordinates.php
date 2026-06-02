#!/usr/bin/env php
<?php

/**
 * ค้นหาและเติมพิกัดโรงพยาบาล (Google Places / OSM)
 *
 * ตัวอย่าง:
 *   php scripts/fill-hospital-coordinates.php
 *   php scripts/fill-hospital-coordinates.php --limit=50
 *   php scripts/fill-hospital-coordinates.php --provider=google --execute
 */

$root = dirname(__DIR__);

if (! is_file($root.'/artisan')) {
    $err = \defined('STDERR') ? STDERR : fopen('php://stderr', 'w');
    fwrite($err, "ไม่พบ Laravel artisan ที่ {$root}\n");
    exit(1);
}

$args = array_slice($argv, 1);
$escaped = array_map(static fn (string $a): string => escapeshellarg($a), $args);
$cmd = 'php '.escapeshellarg($root.'/artisan').' hospitals:fill-coordinates';
if ($escaped !== []) {
    $cmd .= ' '.implode(' ', $escaped);
}

passthru($cmd, $exitCode);
exit($exitCode);
