#!/usr/bin/env php
<?php

/**
 * ล้างข้อมูลหน้ารถปฏิบัติงาน / factory visit — เรียก Artisan factory-visits:clear-workflow
 *
 * ตัวอย่าง:
 *   php scripts/clear-factory-visit-workflow.php
 *   php scripts/clear-factory-visit-workflow.php --execute
 *   php scripts/clear-factory-visit-workflow.php --date=2026-06-12 --execute
 *   php scripts/clear-factory-visit-workflow.php --scope=date --date=2026-06-12 --execute
 */

$root = dirname(__DIR__);

if (! is_file($root.'/artisan')) {
    $err = \defined('STDERR') ? STDERR : fopen('php://stderr', 'w');
    fwrite($err, "ไม่พบ Laravel artisan ที่ {$root}\n");
    exit(1);
}

$args = array_slice($argv, 1);
$escaped = array_map(static fn (string $a): string => escapeshellarg($a), $args);
$cmd = 'php '.escapeshellarg($root.'/artisan').' factory-visits:clear-workflow';
if ($escaped !== []) {
    $cmd .= ' '.implode(' ', $escaped);
}

passthru($cmd, $exitCode);
exit($exitCode);
