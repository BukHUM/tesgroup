<?php

namespace Tests\Concerns;

use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;

/**
 * RefreshDatabase that refuses to run migrate:fresh on non-_test MySQL databases.
 *
 * @see docs/TESTING_DATABASE_SAFETY.md
 */
trait SafeRefreshDatabase
{
    use RefreshDatabase {
        refreshDatabase as protected baseRefreshDatabase;
    }

    protected function refreshDatabase(): void
    {
        $this->assertRefreshDatabaseTargetIsSafe();
        $this->baseRefreshDatabase();
    }

    protected function assertRefreshDatabaseTargetIsSafe(): void
    {
        $default = (string) config('database.default');
        if (! in_array($default, ['mysql', 'mariadb'], true)) {
            return;
        }

        $database = (string) config("database.connections.{$default}.database");
        $forbidden = array_filter(array_map(
            'trim',
            explode(',', (string) env('TEST_FORBIDDEN_DATABASES', 'tesgroup,staging_wtms_tha'))
        ));

        if ($database === '' || in_array($database, $forbidden, true) || ! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Refusing migrate:fresh on database [{$database}]. "
                .'Use tesgroup_test — see docs/TESTING_DATABASE_SAFETY.md'
            );
        }
    }
}
