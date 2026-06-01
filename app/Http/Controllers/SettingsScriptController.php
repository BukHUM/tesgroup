<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Department;
use App\Support\ConsoleScriptRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use InvalidArgumentException;
use Symfony\Component\Console\Output\BufferedOutput;

class SettingsScriptController extends Controller
{
    public function index()
    {
        return view('settings.scripts.index', [
            'grouped' => ConsoleScriptRegistry::grouped(),
        ]);
    }

    public function show(string $slug)
    {
        $script = ConsoleScriptRegistry::findOrFail($slug);

        $viewData = [
            'script' => $script,
            'grouped' => ConsoleScriptRegistry::grouped(),
        ];

        if (($script['options_view'] ?? '') === 'delete-users-bulk') {
            $viewData['departments'] = Department::query()
                ->where('inactive', 0)
                ->orderBy('dep_name')
                ->get(['dep_id', 'dep_name']);
        }

        return view('settings.scripts.show', $viewData);
    }

    public function run(Request $request, string $slug): JsonResponse
    {
        try {
            $script = ConsoleScriptRegistry::findOrFail($slug);
        } catch (InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }

        $command = $script['command'] ?? null;
        if (! is_string($command) || $command === '') {
            return response()->json(['success' => false, 'message' => 'ไม่ได้กำหนดคำสั่งสำหรับสคริปต์นี้'], 422);
        }

        $options = array_merge(
            ['--no-interaction' => true],
            $this->buildCommandOptions($request, $script)
        );

        $this->ensureConsoleStreamsForWeb();

        $output = new BufferedOutput;
        $exitCode = Artisan::call($command, $options, $output);
        $log = trim($output->fetch());

        $executed = (bool) $request->boolean('execute');

        if ($executed && $exitCode === 0) {
            AuditLog::createLog('script_run', null, null, [
                'script' => $slug,
                'command' => $command,
                'options' => $this->auditSafeOptions($options),
                'user_id' => auth()->id(),
            ]);
        }

        return response()->json([
            'success' => $exitCode === 0,
            'executed' => $executed,
            'exit_code' => $exitCode,
            'output' => $log !== '' ? $log : ($exitCode === 0 ? 'เสร็จสิ้น' : 'คำสั่งจบด้วยรหัสข้อผิดพลาด'),
            'message' => $exitCode === 0
                ? ($executed ? 'รันสคริปต์และลบข้อมูลเรียบร้อย' : 'Dry run เสร็จสิ้น — ยังไม่มีการลบข้อมูล')
                : 'สคริปต์จบด้วยข้อผิดพลาด (exit '.$exitCode.')',
        ], $exitCode === 0 ? 200 : 422);
    }

    /**
     * @param  array<string, mixed>  $script
     * @return array<string, mixed>
     */
    protected function buildCommandOptions(Request $request, array $script): array
    {
        $view = $script['options_view'] ?? '';

        if ($view === 'delete-users-bulk') {
            $request->validate([
                'status' => 'required|array|min:1',
                'status.*' => 'in:active,inactive',
                'department' => 'required|array|min:1',
                'department.*' => 'string|max:20',
                'limit' => 'nullable|integer|min:1|max:5000',
                'include_admin' => 'nullable|boolean',
                'execute' => 'nullable|boolean',
            ]);

            $options = [
                '--status' => array_values($request->input('status', [])),
                '--department' => array_values($request->input('department', [])),
            ];

            if ($request->boolean('execute')) {
                $options['--execute'] = true;
            }
            if ($request->filled('limit')) {
                $options['--limit'] = (string) $request->integer('limit');
            }
            if ($request->boolean('include_admin')) {
                $options['--include-admin'] = true;
            }

            return $options;
        }

        if ($view === 'clear-hospital-routes') {
            $request->validate([
                'limit' => 'nullable|integer|min:1|max:5000',
                'include_inactive' => 'nullable|boolean',
                'execute' => 'nullable|boolean',
            ]);

            $options = [];

            if ($request->boolean('execute')) {
                $options['--execute'] = true;
            }
            if ($request->filled('limit')) {
                $options['--limit'] = (string) $request->integer('limit');
            }
            if ($request->boolean('include_inactive')) {
                $options['--include-inactive'] = true;
            }

            return $options;
        }

        throw new InvalidArgumentException('ยังไม่รองรับการรันสคริปต์นี้จากหน้าเว็บ');
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    protected function auditSafeOptions(array $options): array
    {
        $safe = $options;
        unset($safe['--execute'], $safe['--no-interaction']);

        return $safe;
    }

    /**
     * PHP-FPM / Apache ไม่มี STDIN/STDOUT/STDERR — Symfony Console อาจอ้างอิงเมื่อรัน Artisan จากเว็บ
     */
    protected function ensureConsoleStreamsForWeb(): void
    {
        if (! \defined('STDIN')) {
            \define('STDIN', \fopen('php://temp', 'r'));
        }
        if (! \defined('STDOUT')) {
            \define('STDOUT', \fopen('php://output', 'w'));
        }
        if (! \defined('STDERR')) {
            \define('STDERR', \fopen('php://stderr', 'w'));
        }
    }
}
