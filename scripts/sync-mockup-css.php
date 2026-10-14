<?php

declare(strict_types=1);

/**
 * Copies resources/css/ui-kit.css into every mockup (docs/mockups/**\/*.html) between
 *   / * ui-kit:start * /  …  / * ui-kit:end * /
 * so mockups and the app always share the same tokens and component classes.
 *
 *   php scripts/sync-mockup-css.php          update mockups
 *   php scripts/sync-mockup-css.php --check  exit 1 if a mockup is out of date (CI)
 */

$root = dirname(__DIR__);
$css = trim((string) file_get_contents($root.'/resources/css/ui-kit.css'));
$check = in_array('--check', $argv, true);
$pattern = '#/\* ui-kit:start \*/.*?/\* ui-kit:end \*/#s';
$block = "/* ui-kit:start */\n".$css."\n/* ui-kit:end */";
$outdated = [];

$files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/docs/mockups', FilesystemIterator::SKIP_DOTS));

foreach ($files as $file) {
    if ($file->getExtension() !== 'html') {
        continue;
    }

    $html = (string) file_get_contents($file->getPathname());

    if (! preg_match($pattern, $html)) {
        continue;
    }

    $updated = preg_replace_callback($pattern, fn () => $block, $html);

    if ($updated !== $html) {
        $outdated[] = str_replace($root.'/', '', $file->getPathname());
        $check || file_put_contents($file->getPathname(), $updated);
    }
}

if ($check && $outdated !== []) {
    fwrite(STDERR, "Mockup CSS out of date — run: php scripts/sync-mockup-css.php\n  ".implode("\n  ", $outdated)."\n");
    exit(1);
}

echo $outdated === [] ? "Mockups in sync.\n" : 'Updated: '.implode(', ', $outdated)."\n";
