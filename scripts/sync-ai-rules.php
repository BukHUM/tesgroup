<?php

declare(strict_types=1);

/**
 * Sync AI rules from the single source (.ai/rules/*.md) into each tool's folder:
 *   - Cursor       → .cursor/rules/*.mdc   (description, globs, alwaysApply)
 *   - Claude Code  → .claude/rules/*.md    (paths)
 *   - Antigravity  → .agents/rules/*.md    (trigger, description)
 * Codex reads AGENTS.md directly (which points to .ai/rules/).
 *
 * Usage:
 *   php scripts/sync-ai-rules.php          write generated files
 *   php scripts/sync-ai-rules.php --check  exit 1 if generated files are out of date (CI)
 */

const MARKER = 'GENERATED from .ai/rules/ by scripts/sync-ai-rules.php — do not edit.';

$root = dirname(__DIR__);
$sourceDir = $root.'/.ai/rules';
$checkOnly = in_array('--check', $argv, true);

$targets = [
    'cursor' => ['dir' => $root.'/.cursor/rules', 'ext' => 'mdc'],
    'claude' => ['dir' => $root.'/.claude/rules', 'ext' => 'md'],
    'antigravity' => ['dir' => $root.'/.agents/rules', 'ext' => 'md'],
];

/** @return array{meta: array<string, string>, body: string} */
function parseRule(string $path): array
{
    $content = str_replace("\r\n", "\n", (string) file_get_contents($path));

    if (! preg_match('/\A---\n(.*?)\n---\n(.*)\z/s', $content, $m)) {
        fwrite(STDERR, "Missing frontmatter: {$path}\n");
        exit(1);
    }

    $meta = [];
    foreach (explode("\n", $m[1]) as $line) {
        if (preg_match('/^(\w+):\s*(.*)$/', $line, $kv)) {
            $meta[$kv[1]] = trim($kv[2]);
        }
    }

    foreach (['description', 'globs', 'alwaysApply'] as $key) {
        if (! array_key_exists($key, $meta)) {
            fwrite(STDERR, "Missing '{$key}' in {$path}\n");
            exit(1);
        }
    }

    return ['meta' => $meta, 'body' => ltrim($m[2])];
}

/** @return list<string> */
function globList(string $globs): array
{
    return array_values(array_filter(array_map('trim', explode(',', $globs))));
}

function yamlString(string $value): string
{
    return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
}

/** @param array{meta: array<string, string>, body: string} $rule */
function render(string $tool, array $rule): string
{
    $meta = $rule['meta'];
    $always = $meta['alwaysApply'] === 'true';
    $globs = globList($meta['globs']);
    $note = '<!-- '.MARKER." -->\n\n";

    $front = match ($tool) {
        'cursor' => "description: {$meta['description']}\n"
            .'globs: '.implode(',', $globs)."\n"
            .'alwaysApply: '.($always ? 'true' : 'false')."\n",
        'claude' => $always || $globs === []
            ? ''
            : "paths:\n".implode('', array_map(fn ($g) => '  - '.yamlString($g)."\n", $globs)),
        'antigravity' => 'trigger: '.($always ? 'always_on' : 'model_decision')."\n"
            .'description: '.yamlString($meta['description'])."\n",
    };

    return ($front === '' ? '' : "---\n{$front}---\n\n").$note.$rule['body'];
}

$sources = glob($sourceDir.'/*.md') ?: [];
sort($sources);

if ($sources === []) {
    fwrite(STDERR, "No rules found in {$sourceDir}\n");
    exit(1);
}

$outdated = [];
$expected = [];

foreach ($sources as $source) {
    $rule = parseRule($source);
    $name = basename($source, '.md');

    foreach ($targets as $tool => $target) {
        $file = "{$target['dir']}/{$name}.{$target['ext']}";
        $expected[$file] = true;
        $content = render($tool, $rule);

        if (is_file($file) && file_get_contents($file) === $content) {
            continue;
        }

        $outdated[] = $file;

        if (! $checkOnly) {
            is_dir($target['dir']) || mkdir($target['dir'], 0775, true);
            file_put_contents($file, $content);
        }
    }
}

// Remove generated files whose source was deleted (never touches hand-written files).
foreach ($targets as $target) {
    foreach (glob("{$target['dir']}/*.{$target['ext']}") ?: [] as $file) {
        if (isset($expected[$file]) || ! str_contains((string) file_get_contents($file), MARKER)) {
            continue;
        }

        $outdated[] = $file;

        if (! $checkOnly) {
            unlink($file);
        }
    }
}

$relative = fn (string $f): string => ltrim(str_replace($root, '', $f), '/');

if ($checkOnly) {
    if ($outdated !== []) {
        fwrite(STDERR, "AI rules out of date — run: php scripts/sync-ai-rules.php\n  ".implode("\n  ", array_map($relative, $outdated))."\n");
        exit(1);
    }

    echo 'AI rules are in sync ('.count($sources)." sources).\n";
    exit(0);
}

echo $outdated === []
    ? "Nothing to update.\n"
    : 'Updated '.count($outdated)." file(s):\n  ".implode("\n  ", array_map($relative, $outdated))."\n";
