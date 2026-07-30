<?php

namespace App\Http\Controllers;

use App\Support\SchemaCache;

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Hospital;
use App\Services\GooglePlacesSearchService;
use App\Services\HospitalCoordinateFillJobService;
use App\Services\HospitalCoordinateFillService;
use App\Services\HospitalCoordinateScheduleService;
use App\Services\HospitalRegionAssignerService;
use App\Services\RegionAssignJobService;
use App\Support\ConsoleScriptRegistry;
use App\Support\ParentZoneRouteLookup;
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

        if (($script['options_view'] ?? '') === 'fill-hospital-coordinates') {
            $viewData['hospitalCoordinateStats'] = $this->hospitalCoordinateStats();
            $viewData['dryRunPreview'] = app(HospitalCoordinateFillJobService::class)
                ->previewSummaryForUser((int) auth()->id());
            $viewData['coordinateSchedule'] = app(HospitalCoordinateScheduleService::class)->get();
        }

        if (in_array($script['options_view'] ?? '', ['assign-hospital-regions', 'assign-factory-regions'], true)) {
            $entity = ($script['options_view'] ?? '') === 'assign-factory-regions' ? 'factory' : 'hospital';
            $regionJob = app(RegionAssignJobService::class);
            $viewData['regionAssignStats'] = $regionJob->statsForEntity($entity);
            $viewData['regionAssignEntity'] = $entity;
            $viewData['regionDryRunPreview'] = $regionJob->previewSummaryForUser((int) auth()->id(), $entity);
        }

        if (($script['options_view'] ?? '') === 'create-tanks-bulk') {
            $viewData['parentZoneRoutes'] = ParentZoneRouteLookup::routesForEquipmentIndexSelect();
            $viewData['hospitals'] = Hospital::active()
                ->select('id', 'hospital_name', 'parent_zone_id')
                ->orderBy('hospital_name')
                ->get()
                ->map(fn (Hospital $h) => [
                    'id' => $h->id,
                    'hospital_name' => $h->hospital_name,
                    'parent_zone_id' => $h->parent_zone_id,
                ]);
        }

        return view('settings.scripts.show', $viewData);
    }

    public function fillHospitalCoordinatesInit(
        Request $request,
        HospitalCoordinateFillJobService $jobService,
        GooglePlacesSearchService $placesSearch,
    ): JsonResponse {
        $request->validate([
            'provider' => 'nullable|in:auto,google,osm',
            'limit' => 'nullable|integer|min:1|max:50000',
            'preview' => 'nullable|integer|min:1|max:200',
            'max_calls' => 'nullable|integer|min:1|max:5000',
            'sleep' => 'nullable|integer|min:0|max:10000',
            'target' => 'nullable|in:missing_coords,missing_address,overwrite_all',
            'overwrite' => 'nullable|boolean',
            'include_inactive' => 'nullable|boolean',
            'execute' => 'nullable|boolean',
            'force_refresh' => 'nullable|boolean',
            'use_dry_run_cache' => 'nullable|boolean',
        ]);

        $target = $request->input('target');
        if (! is_string($target) || $target === '') {
            $target = $request->boolean('overwrite')
                ? HospitalCoordinateFillJobService::TARGET_OVERWRITE_ALL
                : HospitalCoordinateFillJobService::TARGET_MISSING_COORDS;
        }

        $result = $jobService->startJob([
            'execute' => $request->boolean('execute'),
            'force_refresh' => $request->boolean('force_refresh'),
            'use_dry_run_cache' => $request->boolean('use_dry_run_cache'),
            'provider' => $request->input('provider', 'auto'),
            'limit' => $request->filled('limit') ? $request->integer('limit') : null,
            'preview' => $request->integer('preview', 30),
            'max_calls' => $request->integer('max_calls', 200),
            'sleep' => $request->integer('sleep', 250),
            'target' => $target,
            'include_inactive' => $request->boolean('include_inactive'),
        ], (int) auth()->id(), $placesSearch);

        return response()->json($result, ($result['success'] ?? false) ? 200 : 422);
    }

    public function fillHospitalCoordinatesStep(
        Request $request,
        HospitalCoordinateFillJobService $jobService,
        HospitalCoordinateFillService $fillService,
    ): JsonResponse {
        $request->validate([
            'job_id' => 'required|string|uuid',
        ]);

        $result = $jobService->runStep(
            (string) $request->input('job_id'),
            (int) auth()->id(),
            $fillService,
        );

        return response()->json($result, ($result['success'] ?? false) ? 200 : 422);
    }

    public function fillHospitalCoordinatesStats(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'stats' => $this->hospitalCoordinateStats(),
        ]);
    }

    public function assignRegionsInit(
        Request $request,
        string $entity,
        RegionAssignJobService $jobService,
    ): JsonResponse {
        if (! in_array($entity, ['hospital', 'factory'], true)) {
            return response()->json(['success' => false, 'message' => 'ประเภทข้อมูลไม่ถูกต้อง'], 404);
        }

        $request->validate([
            'execute' => 'nullable|boolean',
            'use_dry_run_cache' => 'nullable|boolean',
            'update_changed_regions' => 'nullable|boolean',
        ]);

        $result = $jobService->startJob($entity, [
            'execute' => $request->boolean('execute'),
            'use_dry_run_cache' => $request->boolean('use_dry_run_cache'),
            'update_changed_regions' => $request->boolean('update_changed_regions'),
        ], (int) auth()->id());

        return response()->json($result, ($result['success'] ?? false) ? 200 : 422);
    }

    public function assignRegionsStep(
        Request $request,
        string $entity,
        RegionAssignJobService $jobService,
        HospitalRegionAssignerService $assigner,
    ): JsonResponse {
        if (! in_array($entity, ['hospital', 'factory'], true)) {
            return response()->json(['success' => false, 'message' => 'ประเภทข้อมูลไม่ถูกต้อง'], 404);
        }

        $request->validate([
            'job_id' => 'required|string|uuid',
        ]);

        $result = $jobService->runStep(
            (string) $request->input('job_id'),
            (int) auth()->id(),
            $assigner,
        );

        return response()->json($result, ($result['success'] ?? false) ? 200 : 422);
    }

    public function assignRegionsStats(string $entity, RegionAssignJobService $jobService): JsonResponse
    {
        if (! in_array($entity, ['hospital', 'factory'], true)) {
            return response()->json(['success' => false, 'message' => 'ประเภทข้อมูลไม่ถูกต้อง'], 404);
        }

        $stats = $jobService->statsForEntity($entity);
        if ($stats === null) {
            return response()->json(['success' => false, 'message' => 'ไม่พบข้อมูลสถิติ'], 404);
        }

        return response()->json([
            'success' => true,
            'stats' => $stats,
        ]);
    }

    public function fillHospitalCoordinatesSchedule(
        Request $request,
        HospitalCoordinateScheduleService $scheduleService,
    ): JsonResponse {
        $validated = $request->validate([
            'enabled' => 'required|boolean',
            'times' => 'nullable|array|max:24',
            'times.*' => 'required|string|max:8',
            'provider' => 'nullable|in:auto,google,osm',
            'limit_per_run' => 'nullable|integer|min:1|max:500',
            'max_calls' => 'nullable|integer|min:1|max:500',
            'sleep_ms' => 'nullable|integer|min:0|max:10000',
            'target' => 'nullable|in:missing_coords,missing_address,overwrite_all',
            'overwrite' => 'nullable|boolean',
            'include_inactive' => 'nullable|boolean',
        ]);

        $times = $scheduleService->normalizeTimes($validated['times'] ?? []);
        if ($request->boolean('enabled') && $times === []) {
            $rawCount = count($validated['times'] ?? []);

            return response()->json([
                'success' => false,
                'message' => $rawCount > 0
                    ? 'รูปแบบเวลาไม่ถูกต้อง — ใช้ 24 ชม. เช่น 09:00 หรือ 17:30 (สอดคล้องกับเวลาโรงพยาบาลและรายการเก็บขน)'
                    : 'เปิดอัปเดตอัตโนมัติแล้ว ต้องระบุเวลาอย่างน้อย 1 รอบ',
            ], 422);
        }

        $scheduleTarget = $validated['target'] ?? null;
        if (! is_string($scheduleTarget) || $scheduleTarget === '') {
            $scheduleTarget = $request->boolean('overwrite')
                ? HospitalCoordinateFillJobService::TARGET_OVERWRITE_ALL
                : HospitalCoordinateFillJobService::TARGET_MISSING_COORDS;
        }

        $saved = $scheduleService->save([
            'enabled' => $request->boolean('enabled'),
            'times' => $times,
            'provider' => $validated['provider'] ?? 'auto',
            'limit_per_run' => $validated['limit_per_run'] ?? 30,
            'max_calls' => $validated['max_calls'] ?? 30,
            'sleep_ms' => $validated['sleep_ms'] ?? 500,
            'target' => $scheduleTarget,
            'include_inactive' => $request->boolean('include_inactive'),
        ]);

        return response()->json([
            'success' => true,
            'message' => $saved['enabled']
                ? 'บันทึกตารางอัปเดตอัตโนมัติแล้ว ('.count($saved['times']).' รอบ/วัน)'
                : 'ปิดอัปเดตอัตโนมัติแล้ว',
            'schedule' => $saved,
        ]);
    }

    /**
     * @return array{
     *     missing_active: int,
     *     missing_all: int,
     *     with_coordinates_active: int,
     *     total_active: int,
     *     filled_pct: int,
     * }
     */
    private function hospitalCoordinateStats(): array
    {
        $missingActive = (int) Hospital::query()->where('inactive', 0)->withoutCoordinates()->count();
        $withActive = (int) Hospital::query()
            ->where('inactive', 0)
            ->withCoordinates()
            ->count();
        $missingAddressActive = SchemaCache::hasColumn('tb_hospital', 'address')
            ? (int) Hospital::query()->where('inactive', 0)->withCoordinates()->withoutAddress()->count()
            : 0;
        $missingAll = (int) Hospital::query()->withoutCoordinates()->count();
        $totalActive = max(1, $missingActive + $withActive);

        return [
            'missing_active' => $missingActive,
            'missing_address_active' => $missingAddressActive,
            'missing_all' => $missingAll,
            'with_coordinates_active' => $withActive,
            'total_active' => $totalActive,
            'filled_pct' => (int) round(($withActive / $totalActive) * 100),
        ];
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
                ? ($executed
                    ? match ($slug) {
                        'assign-hospital-regions', 'assign-factory-regions' => 'บันทึกภูมิภาคเรียบร้อย',
                        'fill-hospital-coordinates' => 'บันทึกพิกัดเรียบร้อย',
                        'create-tanks-bulk' => 'สร้างถังขยะเรียบร้อย',
                        'reset-equipment-status' => 'ล้างสถานะอุปกรณ์เรียบร้อย',
                        default => 'รันสคริปต์เรียบร้อย',
                    }
                    : 'Dry run เสร็จสิ้น — ยังไม่มีการแก้ไขข้อมูล')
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

        if ($view === 'clear-collection-transactions') {
            $request->validate([
                'include_inactive' => 'nullable|boolean',
                'skip_archive' => 'nullable|boolean',
                'execute' => 'nullable|boolean',
            ]);

            $options = [];

            if ($request->boolean('execute')) {
                $options['--execute'] = true;
            }
            if ($request->boolean('include_inactive')) {
                $options['--include-inactive'] = true;
            }
            if ($request->boolean('skip_archive')) {
                $options['--skip-archive'] = true;
            }

            return $options;
        }

        if ($view === 'clear-factory-visit-workflow') {
            $request->validate([
                'date' => 'nullable|date_format:Y-m-d',
                'scope' => 'nullable|in:demo,date',
                'all_dates' => 'nullable|boolean',
                'execute' => 'nullable|boolean',
            ]);

            $options = [
                '--scope' => $request->input('scope', 'demo'),
            ];

            if ($request->boolean('execute')) {
                $options['--execute'] = true;
            }
            if ($request->boolean('all_dates')) {
                $options['--all-dates'] = true;
            } elseif ($request->filled('date')) {
                $options['--date'] = (string) $request->input('date');
            }

            return $options;
        }

        if (in_array($view, ['assign-hospital-regions', 'assign-factory-regions'], true)) {
            $request->validate([
                'source' => 'nullable|in:both,text,coords',
                'limit' => 'nullable|integer|min:1|max:50000',
                'preview' => 'nullable|integer|min:1|max:200',
                'max_geocode' => 'nullable|integer|min:0|max:5000',
                'no_geocode' => 'nullable|boolean',
                'no_only_missing' => 'nullable|boolean',
                'overwrite_region' => 'nullable|boolean',
                'include_inactive' => 'nullable|boolean',
                'execute' => 'nullable|boolean',
            ]);

            $options = [
                '--source' => $request->input('source', 'both'),
                '--preview' => (string) $request->integer('preview', 30),
                '--max-geocode' => (string) $request->integer('max_geocode', 500),
            ];

            if ($request->boolean('execute')) {
                $options['--execute'] = true;
            }
            if ($request->filled('limit')) {
                $options['--limit'] = (string) $request->integer('limit');
            }
            if ($request->boolean('no_geocode')) {
                $options['--no-geocode'] = true;
            }
            if ($request->boolean('no_only_missing')) {
                $options['--no-only-missing'] = true;
            }
            if ($request->boolean('overwrite_region')) {
                $options['--overwrite-region'] = true;
            }
            if ($request->boolean('include_inactive')) {
                $options['--include-inactive'] = true;
            }

            return $options;
        }

        if ($view === 'fill-hospital-coordinates') {
            $request->validate([
                'provider' => 'nullable|in:auto,google,osm',
                'limit' => 'nullable|integer|min:1|max:50000',
                'preview' => 'nullable|integer|min:1|max:200',
                'max_calls' => 'nullable|integer|min:1|max:5000',
                'sleep' => 'nullable|integer|min:0|max:10000',
                'target' => 'nullable|in:missing_coords,missing_address,overwrite_all',
                'overwrite' => 'nullable|boolean',
                'include_inactive' => 'nullable|boolean',
                'execute' => 'nullable|boolean',
            ]);

            $target = $request->input('target');
            if (! is_string($target) || $target === '') {
                $target = $request->boolean('overwrite')
                    ? HospitalCoordinateFillJobService::TARGET_OVERWRITE_ALL
                    : HospitalCoordinateFillJobService::TARGET_MISSING_COORDS;
            }

            $options = [
                '--provider' => $request->input('provider', 'auto'),
                '--target' => $target,
                '--preview' => (string) $request->integer('preview', 30),
                '--max-calls' => (string) $request->integer('max_calls', 200),
                '--sleep' => (string) $request->integer('sleep', 250),
            ];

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

        if ($view === 'create-tanks-bulk') {
            $request->validate([
                'count' => 'required|integer|min:1|max:500',
                'route_parent_zone_id' => 'nullable|integer|exists:tb_parent_zone,id',
                'hospital_id' => 'nullable|integer|exists:tb_hospital,id',
                'execute' => 'nullable|boolean',
            ]);

            $options = [
                '--count' => (string) $request->integer('count'),
            ];

            if ($request->filled('route_parent_zone_id')) {
                $options['--route'] = (string) $request->integer('route_parent_zone_id');
            }
            if ($request->filled('hospital_id')) {
                $options['--hospital'] = (string) $request->integer('hospital_id');
            }
            if ($request->boolean('execute')) {
                $options['--execute'] = true;
            }

            return $options;
        }

        if ($view === 'reset-equipment-status') {
            $request->validate([
                'types' => 'required|array|min:1',
                'types.*' => 'in:tank,scale,printer,inverter,car',
                'limit' => 'nullable|integer|min:1|max:200',
                'execute' => 'nullable|boolean',
            ]);

            $options = [
                '--types' => array_values($request->input('types', [])),
                '--limit' => (string) $request->integer('limit', 20),
            ];

            if ($request->boolean('execute')) {
                $options['--execute'] = true;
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
