<?php

/**
 * อัปเดต hospital_code, ประเภทโรงพยาบาล, payment_type1 จาก SQL dump TES
 *
 * Dry run:
 *   php scripts/import-hospital-legacy-fields.php
 *
 * บันทึกจริง:
 *   php scripts/import-hospital-legacy-fields.php --execute
 *
 * ระบุไฟล์:
 *   php scripts/import-hospital-legacy-fields.php --execute --file=data-log/tb_hospital_202606071317.sql
 */

$args = array_slice($argv, 1);
$execute = in_array('--execute', $args, true);
$file = 'data-log/tb_hospital_202606071317.sql';

foreach ($args as $arg) {
    if (str_starts_with($arg, '--file=')) {
        $file = substr($arg, 7);
    }
}

$cmd = 'php artisan hospitals:import-legacy-sql '.escapeshellarg($file);
if ($execute) {
    $cmd .= ' --execute';
}

passthru($cmd, $exitCode);
exit($exitCode);
