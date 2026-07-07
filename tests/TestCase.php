<?php

namespace Tests;

use App\Support\SchemaCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $this->guardAgainstDestructiveDatabaseTesting();
        $this->applyTestingDatabaseEnvironment();
        parent::setUp();
        SchemaCache::reset();
    }

    /**
     * Override shell/.env DB before Laravel boots (Windows often has DB_DATABASE=tesgroup).
     */
    protected function applyTestingDatabaseEnvironment(): void
    {
        $safeDatabase = $this->testingEnv('TEST_SAFE_DATABASE');
        if ($safeDatabase === null) {
            return;
        }

        putenv('DB_DATABASE='.$safeDatabase);
        $_ENV['DB_DATABASE'] = $safeDatabase;
        $_SERVER['DB_DATABASE'] = $safeDatabase;

        $connection = $this->testingEnv('DB_CONNECTION');
        if ($connection !== null) {
            putenv('DB_CONNECTION='.$connection);
            $_ENV['DB_CONNECTION'] = $connection;
            $_SERVER['DB_CONNECTION'] = $connection;
        }
    }

    /**
     * Block RefreshDatabase from running against real dev/staging databases.
     *
     * @see docs/TESTING_DATABASE_SAFETY.md
     */
    protected function guardAgainstDestructiveDatabaseTesting(): void
    {
        if (! in_array(RefreshDatabase::class, class_uses_recursive(static::class), true)) {
            return;
        }

        $connection = (string) ($this->testingEnv('DB_CONNECTION') ?? '');
        if (! in_array($connection, ['mysql', 'mariadb'], true)) {
            return;
        }

        $allowedTestDatabase = $this->testingEnv('TEST_SAFE_DATABASE');
        if ($allowedTestDatabase !== null) {
            if (! str_ends_with($allowedTestDatabase, '_test')) {
                throw new RuntimeException(
                    "TEST_SAFE_DATABASE [{$allowedTestDatabase}] must end with _test. "
                    .'See docs/TESTING_DATABASE_SAFETY.md'
                );
            }

            return;
        }

        $database = (string) ($this->testingEnv('DB_DATABASE') ?? '');
        $forbidden = array_filter(array_map(
            'trim',
            explode(',', (string) ($this->testingEnv('TEST_FORBIDDEN_DATABASES') ?? 'tesgroup,staging_wtms_tha'))
        ));

        if ($database === '' || in_array($database, $forbidden, true)) {
            throw new RuntimeException(
                "Refusing RefreshDatabase on protected database [{$database}]. "
                .'Use tesgroup_test only — see docs/TESTING_DATABASE_SAFETY.md'
            );
        }

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Refusing RefreshDatabase on database [{$database}] — name must end with _test. "
                .'See docs/TESTING_DATABASE_SAFETY.md'
            );
        }
    }

    /** @return non-empty-string|null */
    private function testingEnv(string $key): ?string
    {
        $value = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        if ($value === false || $value === null || $value === '') {
            return null;
        }

        return (string) $value;
    }
}
