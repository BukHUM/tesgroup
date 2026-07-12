<?php

/**
 * Convert PNG previews under public/images/mobile-settings/previews to JPG (~540px wide).
 *
 * @see docs/MOBILE_SETTINGS_PREVIEWS.md
 */
$dir = dirname(__DIR__).'/public/images/mobile-settings/previews';
if (! extension_loaded('gd')) {
    fwrite(STDERR, "GD not loaded\n");
    exit(1);
}

$files = glob($dir.'/*.png') ?: [];
if ($files === []) {
    echo "No PNG files in {$dir}\n";
    exit(0);
}

foreach ($files as $f) {
    $im = @imagecreatefrompng($f);
    if (! $im) {
        echo "fail {$f}\n";
        continue;
    }
    $w = imagesx($im);
    $h = imagesy($im);
    $nw = min(540, $w);
    $nh = (int) round($h * ($nw / $w));
    $out = imagecreatetruecolor($nw, $nh);
    imagecopyresampled($out, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
    $jpg = preg_replace('/\.png$/', '.jpg', $f);
    imagejpeg($out, $jpg, 82);
    imagedestroy($im);
    imagedestroy($out);
    unlink($f);
    echo 'ok '.basename($jpg)."\n";
}
