<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Middleware\DatabaseQueryLogging;
use App\Http\Middleware\PerformanceLogging;
use App\Support\QueryMonitor;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use ReflectionProperty;
use Tests\TestCase;

final class RequestDiagnosticsGatingTest extends TestCase
{
    #[Test]
    public function performance_logging_is_off_by_default_even_when_app_debug_is_true(): void
    {
        config(['app.debug' => true, 'project.perf_logging.enabled' => false]);

        $before = $this->dbListenCount();

        $middleware = new PerformanceLogging;
        $middleware->handle(Request::create('/diag-perf', 'GET'), fn () => new Response('ok'));

        $this->assertSame($before, $this->dbListenCount());
    }

    #[Test]
    public function database_query_logging_is_off_by_default_even_when_app_debug_is_true(): void
    {
        config(['app.debug' => true, 'project.db_query_logging.enabled' => false]);

        $before = $this->dbListenCount();

        $middleware = new DatabaseQueryLogging;
        $middleware->handle(Request::create('/diag-db', 'GET'), fn () => new Response('ok'));

        $this->assertSame($before, $this->dbListenCount());
    }

    #[Test]
    public function query_monitor_defaults_to_disabled(): void
    {
        $this->assertFalse((bool) config('project.query_monitor.enabled'));
        $this->assertInstanceOf(QueryMonitor::class, app(QueryMonitor::class));
    }

    private function dbListenCount(): int
    {
        $dispatcher = DB::getEventDispatcher();
        $prop = new ReflectionProperty($dispatcher, 'listeners');
        $prop->setAccessible(true);
        /** @var array<string, mixed> $listeners */
        $listeners = $prop->getValue($dispatcher);

        $queryListeners = $listeners['Illuminate\Database\Events\QueryExecuted'] ?? [];

        return is_array($queryListeners) ? count($queryListeners) : 0;
    }
}
