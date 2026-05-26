<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DatabaseSchemaAuditCommandTest extends TestCase
{
    public function test_schema_audit_command_runs_on_mysql(): void
    {
        if (! in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('db:schema-audit integration requires MySQL.');
        }

        if (! Schema::hasTable('tb_transaction')) {
            $this->markTestSkipped('tb_transaction not present.');
        }

        $this->artisan('db:schema-audit', ['--json' => true])
            ->assertSuccessful();
    }

    public function test_phase1_foreign_keys_exist_on_mysql(): void
    {
        if (! in_array(config('database.default'), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('FK check requires MySQL.');
        }

        $database = config('database.connections.'.config('database.default').'.database');
        $fks = ['fk_tx_dtl_transaction', 'fk_tx_sign_transaction', 'fk_tx_hospital', 'fk_tx_car'];

        foreach ($fks as $name) {
            $row = \DB::selectOne(
                'SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
                 WHERE TABLE_SCHEMA = ? AND CONSTRAINT_NAME = ? AND CONSTRAINT_TYPE = ?',
                [$database, $name, 'FOREIGN KEY']
            );
            $this->assertNotNull($row, "Missing FK: {$name}");
        }
    }
}
