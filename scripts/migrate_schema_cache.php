<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$skip = [
    str_replace('\\', '/', realpath($root.'/app/Support/SchemaCache.php')),
];

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root.'/app')
);

$changed = [];

foreach ($iterator as $file) {
    if (! $file->isFile() || $file->getExtension() !== 'php') {
        continue;
    }

    $path = str_replace('\\', '/', $file->getPathname());
    if (in_array($path, $skip, true)) {
        continue;
    }

    $content = file_get_contents($path);
    if ($content === false) {
        continue;
    }

    if (! preg_match('/Schema::has(Table|Column)/', $content)
        && ! preg_match('/\\\\Illuminate\\\\Support\\\\Facades\\\\Schema::has/', $content)) {
        continue;
    }

    $original = $content;

    $content = preg_replace(
        '/\\\\Illuminate\\\\Support\\\\Facades\\\\Schema::has(Table|Column)/',
        'SchemaCache::has$1',
        $content,
    ) ?? $content;

    $content = preg_replace(
        '/Schema::has(Table|Column)/',
        'SchemaCache::has$1',
        $content,
    ) ?? $content;

    if (str_contains($content, 'SchemaCache::')
        && ! preg_match('/use App\\\\Support\\\\SchemaCache;/', $content)) {
        if (preg_match('/^namespace [^;]+;/m', $content, $m, PREG_OFFSET_CAPTURE)) {
            $insertPos = $m[0][1] + strlen($m[0][0]);
            $content = substr($content, 0, $insertPos)
                ."\n\nuse App\\Support\\SchemaCache;"
                .substr($content, $insertPos);
        }
    }

    if (preg_match('/use Illuminate\\\\Support\\\\Facades\\\\Schema;/', $content)
        && ! preg_match('/Schema::/', $content)) {
        $content = preg_replace(
            '/^use Illuminate\\\\Support\\\\Facades\\\\Schema;\\r?\\n/m',
            '',
            $content,
        ) ?? $content;
    }

    if ($content !== $original) {
        file_put_contents($path, $content);
        $changed[] = str_replace($root.'/', '', $path);
    }
}

echo count($changed)." files updated\n";
foreach ($changed as $relative) {
    echo $relative."\n";
}
