<?php

namespace Tests\Unit;

use App\Http\Middleware\DatabaseQueryLogging;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class DatabaseQueryLoggingTest extends TestCase
{
    #[Test]
    public function write_queries_are_not_treated_as_duplicates(): void
    {
        $method = new ReflectionMethod(DatabaseQueryLogging::class, 'isIgnorableDuplicateQuery');
        $method->setAccessible(true);
        $middleware = new DatabaseQueryLogging;

        $this->assertTrue($method->invoke(
            $middleware,
            'insert into `tb_feedback_ticket_activities` (`user_id`, `type`) values (?, ?)'
        ));
        $this->assertTrue($method->invoke(
            $middleware,
            'insert into `tb_audit_logs` (`user_id`, `action`) values (?, ?)'
        ));
        $this->assertTrue($method->invoke(
            $middleware,
            'update `tb_feedback_tickets` set `status` = ? where `id` = ?'
        ));
        $this->assertFalse($method->invoke(
            $middleware,
            'select * from `tb_feedback_ticket_activities` where `id` = ? limit 1'
        ));
        $this->assertFalse($method->invoke(
            $middleware,
            'select * from `tb_parent_zone` where `inactive` = ?'
        ));
    }

    #[Test]
    public function duplicate_count_of_two_under_10ms_is_not_actionable(): void
    {
        $method = new ReflectionMethod(DatabaseQueryLogging::class, 'isActionableDuplicate');
        $method->setAccessible(true);
        $middleware = new DatabaseQueryLogging;

        $this->assertFalse($method->invoke($middleware, [
            'count' => 2,
            'total_time' => 0.77,
        ]));
        $this->assertTrue($method->invoke($middleware, [
            'count' => 3,
            'total_time' => 1.2,
        ]));
        $this->assertTrue($method->invoke($middleware, [
            'count' => 2,
            'total_time' => 12.5,
        ]));
    }
}
