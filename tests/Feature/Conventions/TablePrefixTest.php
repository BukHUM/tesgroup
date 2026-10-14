<?php

declare(strict_types=1);

namespace Tests\Feature\Conventions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use ReflectionClass;
use Tests\TestCase;

/**
 * Every project business table must use an allowed prefix (tb_ / corporate_).
 * Laravel / first-party tables listed in config('project.framework_tables') are exempt.
 */
final class TablePrefixTest extends TestCase
{
    public function test_all_models_use_a_prefixed_table(): void
    {
        $offending = [];

        foreach (File::allFiles(app_path('Models')) as $file) {
            $class = 'App\\Models\\'.str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());

            if (! class_exists($class)) {
                continue;
            }

            $reflection = new ReflectionClass($class);

            if ($reflection->isAbstract() || ! $reflection->isSubclassOf(Model::class)) {
                continue;
            }

            $table = $reflection->newInstanceWithoutConstructor()->getTable();

            if (! $this->isAllowed($table)) {
                $offending[] = "{$class} → {$table}";
            }
        }

        $this->assertSame([], $offending, "Models without prefixed table:\n".implode("\n", $offending));
    }

    public function test_database_tables_use_an_allowed_prefix_when_schema_is_available(): void
    {
        $driver = DB::connection()->getDriverName();

        if (! in_array($driver, ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Full schema prefix scan requires MariaDB/MySQL (avoid sqlite migration incompatibilities).');
        }

        $schema = DB::connection()->getDatabaseName();

        $offending = collect(Schema::getTables($schema))
            ->pluck('name')
            ->reject(fn (string $table): bool => $this->isAllowed($table))
            ->values()
            ->all();

        $this->assertSame([], $offending, 'Tables without prefix: '.implode(', ', $offending));
    }

    private function isAllowed(string $table): bool
    {
        if (Str::is((array) config('project.framework_tables'), $table)) {
            return true;
        }

        foreach ((array) config('project.allowed_table_prefixes', [config('project.table_prefix')]) as $prefix) {
            if (is_string($prefix) && $prefix !== '' && str_starts_with($table, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
