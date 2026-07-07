<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Exports\UsersExcelExport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use App\Imports\UsersExcelImport;
use App\Services\UserAvatarProcessor;
use App\Services\UserEmployeeQrService;
use App\Services\UserQrPdfExporter;
use App\Services\UserWorkRouteTransferService;
use App\Services\Mobile\MobileDeviceRegistrationRequestService;
use App\Services\Mobile\MobileStartWorkFactoryService;
use Symfony\Component\HttpFoundation\StreamedResponse;
use App\Models\User;
use App\Models\Department;
use App\Models\Factory;
use App\Models\MobileDeviceRegistrationRequest;
use App\Models\ParentZone;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Support\AuditLogRecorder;
use App\Support\UserIdentifierNormalizer;
use App\Support\MobileDeviceId;
use App\Support\MobileLoginMode;
use App\Support\UserWorkRoutePolicy;

class UserController extends Controller
{
    use RedirectsToListIndex;

    public function __construct(
        protected UserEmployeeQrService $employeeQrService,
        protected UserQrPdfExporter $userQrPdfExporter,
        protected UserWorkRouteTransferService $workRouteTransferService,
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = (new UsersExcelExport)->buildFilteredQuery($request);

        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [20, 40, 100], true)) {
            $perPage = 20;
        }

        $users = $query->orderBy('uname', 'asc')->paginate($perPage)->withQueryString();

        if ($users->isEmpty() && $users->currentPage() > 1) {
            return redirect()->to($this->relativeRoute('users.index', array_merge(
                $request->except('page'),
                ['page' => max(1, $users->lastPage())]
            )));
        }

        $sameUnameCounts = $this->sameUnameCountsForUsers(collect($users->items()));

        $cutoff = UsersExcelExport::newUsersCutoff();
        $statsRow = User::query()->toBase()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN inactive = 0 THEN 1 ELSE 0 END) as active')
            ->selectRaw('SUM(CASE WHEN inactive = 1 THEN 1 ELSE 0 END) as inactive')
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as new_users', [$cutoff])
            ->first();

        $stats = [
            'total' => (int) ($statsRow->total ?? 0),
            'active' => (int) ($statsRow->active ?? 0),
            'inactive' => (int) ($statsRow->inactive ?? 0),
            'new' => (int) ($statsRow->new_users ?? 0),
        ];

        // Get departments for filter dropdown
        $departments = Department::active()->orderBy('dep_name', 'asc')->get();
        $routeZones = $this->assignableWorkRouteZones();

        session(['users.index.last_query' => $request->query()]);

        $pendingDeviceRequests = app(MobileDeviceRegistrationRequestService::class)
            ->pendingRequests();

        return view('users.index', compact('users', 'stats', 'departments', 'routeZones', 'sameUnameCounts', 'pendingDeviceRequests'));
    }

    /**
     * คำขอลงทะเบียนเครื่องมือถือที่รออนุมัติ
     */
    public function deviceRegistrationRequests(Request $request)
    {
        $pendingDeviceRequests = app(MobileDeviceRegistrationRequestService::class)
            ->pendingRequests(100);
        $highlightId = (int) $request->query('highlight', 0);

        return view('users.device-registration-requests', compact('pendingDeviceRequests', 'highlightId'));
    }

    public function approveDeviceRegistrationRequest(
        Request $request,
        MobileDeviceRegistrationRequest $deviceRegistrationRequest,
    ): RedirectResponse {
        if ($deviceRegistrationRequest->status !== MobileDeviceRegistrationRequest::STATUS_PENDING) {
            return redirect()
                ->back()
                ->with('error', 'คำขอนี้ดำเนินการแล้ว');
        }

        $result = app(MobileDeviceRegistrationRequestService::class)->approve(
            (int) $deviceRegistrationRequest->id,
            (int) auth()->id(),
        );

        return redirect()
            ->back()
            ->with($result['fnsuccess'] ? 'success' : 'error', $result['message']);
    }

    public function rejectDeviceRegistrationRequest(
        Request $request,
        MobileDeviceRegistrationRequest $deviceRegistrationRequest,
    ): RedirectResponse {
        if ($deviceRegistrationRequest->status !== MobileDeviceRegistrationRequest::STATUS_PENDING) {
            return redirect()
                ->back()
                ->with('error', 'คำขอนี้ดำเนินการแล้ว');
        }

        $result = app(MobileDeviceRegistrationRequestService::class)->reject(
            (int) $deviceRegistrationRequest->id,
            (int) auth()->id(),
        );

        return redirect()
            ->back()
            ->with($result['fnsuccess'] ? 'success' : 'error', $result['message']);
    }

    /**
     * ส่งออกรายการพนักงานเป็น Excel (.xlsx) ตามตัวกรองปัจจุบัน
     */
    public function export(Request $request): StreamedResponse
    {
        $users = (new UsersExcelExport)->buildFilteredQuery($request)->get();
        $filename = 'พนักงาน_'.now()->format('Y-m-d_His').'.xlsx';

        return (new UsersExcelExport)->download($users, $filename);
    }

    public function importPreview(Request $request): JsonResponse
    {
        $payload = $this->parseUsersExcelUpload($request);
        $plan = $this->workRouteTransferService->buildImportPlan($payload, onlyChanged: true);
        $routeLabels = $this->workRouteLabelsById();

        $preview = collect($plan['planned'])
            ->take(25)
            ->map(function (array $item) use ($routeLabels) {
                $from = collect($item['from_routes'] ?? [])
                    ->map(fn ($id) => $routeLabels[(int) $id] ?? (string) $id)
                    ->values()
                    ->all();
                $to = collect($item['to_routes'] ?? [])
                    ->map(fn ($id) => $routeLabels[(int) $id] ?? (string) $id)
                    ->values()
                    ->all();

                return [
                    'user_code' => $item['user_code'] ?? '',
                    'uname' => $item['uname'] ?? '',
                    'full_name' => $item['full_name'] ?? '',
                    'from_routes' => $from,
                    'to_routes' => $to,
                    'missing_route_codes' => $item['missing_route_codes'] ?? [],
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'update_count' => count($plan['planned']),
            'skipped_same' => $plan['skipped_same'],
            'not_found' => $plan['not_found'],
            'skipped_no_routes' => $plan['skipped_no_routes'],
            'skipped_ambiguous' => $plan['skipped_ambiguous'],
            'unresolved_routes' => $plan['unresolved_routes'],
            'preview' => $preview,
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $payload = $this->parseUsersExcelUpload($request);
        $plan = $this->workRouteTransferService->buildImportPlan($payload, onlyChanged: true);

        if ($plan['planned'] === []) {
            $skipped = (int) $plan['skipped_same'];
            $notFound = (int) $plan['not_found'];
            $ambiguous = (int) $plan['skipped_ambiguous'];

            $message = "ไม่มีรายการที่ต้องอัปเดต (ตรงกับระบบแล้ว {$skipped} รายการ";
            if ($notFound > 0) {
                $message .= ", ไม่พบ {$notFound} รายการ";
            }
            if ($ambiguous > 0) {
                $message .= ", ข้อมูลซ้ำไม่ชัดเจน {$ambiguous} รายการ";
            }
            $message .= ')';

            return redirect()->route('users.index')->with('success', $message);
        }

        $stats = $this->workRouteTransferService->applyImportPlan($plan['planned']);
        $skipped = (int) $plan['skipped_same'];
        $notFound = (int) $plan['not_found'];
        $ambiguous = (int) $plan['skipped_ambiguous'];
        $unresolved = (int) $plan['unresolved_routes'];

        $message = "นำเข้าสายงานแล้ว {$stats['users']} คน ({$stats['links']} สาย)";
        if ($skipped > 0) {
            $message .= " · ข้ามที่ตรงแล้ว {$skipped} รายการ";
        }
        if ($notFound > 0) {
            $message .= " · ไม่พบ {$notFound} รายการ";
        }
        if ($ambiguous > 0) {
            $message .= " · ข้อมูลซ้ำไม่ชัดเจน {$ambiguous} รายการ";
        }
        if ($unresolved > 0) {
            $message .= " · สายไม่ตรงในระบบ {$unresolved} รายการ";
        }

        return redirect()->route('users.index')->with('success', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function parseUsersExcelUpload(Request $request): array
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx', 'max:10240'],
        ]);

        return (new UsersExcelImport)->parsePayloadFromPath(
            $request->file('file')->getRealPath()
        );
    }

    /**
     * @return array<int, string>
     */
    private function workRouteLabelsById(): array
    {
        return ParentZone::query()
            ->routes()
            ->active()
            ->get()
            ->mapWithKeys(fn (ParentZone $route) => [
                (int) $route->id => $route->routeCodeLabel(),
            ])
            ->all();
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $canAssignRoles = auth()->user()->canAssignUserRoles();
        $departments = $this->departmentsAssignableByActingUser();
        $roles = $this->rolesAssignableByActingUser();
        $routeZones = $this->assignableWorkRouteZones();
        $factories = $this->assignableFactories();

        return view('users.create', compact('departments', 'roles', 'routeZones', 'factories', 'canAssignRoles'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $this->mergeTrimmedUserIdentifiers($request);
        $depIds = $this->normalizedDepartmentIds($request);
        $requiresWorkRoutes = UserWorkRoutePolicy::departmentIdsRequireRoutes($depIds);

        $canAssignRoles = auth()->user()->canAssignUserRoles();
        $roleRules = $canAssignRoles
            ? [
                'required',
                'integer',
                Rule::exists(Role::class, 'id')->where(fn ($q) => $q->where('inactive', 0)),
            ]
            : ['nullable', 'integer'];

        $request->validate([
            'full_name' => 'nullable|string|max:255',
            'email' => 'nullable|string|email|max:50',
            'phone' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:255',
            'password' => 'required|string|min:8|confirmed',
            'role_id' => $roleRules,
            'department_ids' => 'required|array|min:1',
            'department_ids.*' => [
                'string',
                'max:10',
                Rule::exists(Department::class, 'dep_id')->where(fn ($q) => $q->where('inactive', 0)),
            ],
            'user_code' => ['required', 'string', 'max:20', Rule::unique('tb_user', 'user_code')],
            'inactive' => 'boolean',
            'mobile_training_mode' => 'boolean',
            ...$this->mobileFieldPolicyRules(),
            ...$this->mobileLoginFieldRules(),
            'avatar' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:15360',
            'route_zone_ids' => $requiresWorkRoutes ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            'route_zone_ids.*' => [
                'integer',
                Rule::exists('tb_parent_zone', 'id')->where(fn ($q) => $q->where(function ($qq) {
                    $qq->whereNotNull('parent_id')->orWhere('applies_all_regions', true);
                })->where('inactive', 0)),
            ],
            'factory_ids' => $requiresWorkRoutes ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            'factory_ids.*' => [
                'integer',
                Rule::exists('tb_factory', 'id')->where(fn ($q) => $q->where('inactive', 0)),
            ],
        ], [
            'user_code.required' => 'กรุณากรอกรหัสพนักงาน',
            'user_code.unique' => 'รหัสพนักงานนี้มีในระบบแล้ว',
            'department_ids.required' => 'กรุณาเลือกอย่างน้อยหนึ่งแผนก/ตำแหน่ง',
            'department_ids.min' => 'กรุณาเลือกอย่างน้อยหนึ่งแผนก/ตำแหน่ง',
            'role_id.required' => 'กรุณาเลือกบทบาท',
            'password.required' => 'กรุณากรอกรหัสผ่าน',
            'password.min' => 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร',
            'password.confirmed' => 'รหัสผ่านไม่ตรงกัน',
            'avatar.image' => 'ไฟล์รูปต้องเป็นรูปภาพ',
            'avatar.mimes' => 'รองรับเฉพาะ JPEG, PNG, GIF หรือ WebP',
            'avatar.max' => 'ขนาดไฟล์ก่อนประมวลผลต้องไม่เกิน 15MB',
            'route_zone_ids.required' => 'กรุณาเลือกอย่างน้อยหนึ่งสายงานสำหรับพนักงานเก็บขน/ขับรถ',
            'route_zone_ids.min' => 'กรุณาเลือกอย่างน้อยหนึ่งสายงานสำหรับพนักงานเก็บขน/ขับรถ',
            'factory_ids.required' => 'กรุณาเลือกอย่างน้อยหนึ่งโรงกำจัดสำหรับพนักงานเก็บขน/ขับรถ',
            'factory_ids.min' => 'กรุณาเลือกอย่างน้อยหนึ่งโรงกำจัดสำหรับพนักงานเก็บขน/ขับรถ',
        ]);

        if ($deptError = $this->validateAssignableDepartments($depIds)) {
            return $this->redirectBackOrTo(
                $request,
                ['users.index', 'users.edit', 'users.show', 'users.create'],
                $this->relativeRoute('users.create'),
                collect($deptError)->flatten()->first() ?? 'ข้อมูลไม่ถูกต้อง',
                'error'
            )->withInput()->withErrors($deptError);
        }

        try {
            $roleId = $this->resolveRoleIdForMutation($request);
        } catch (ValidationException $e) {
            return $this->redirectBackOrTo(
                $request,
                ['users.index', 'users.edit', 'users.show', 'users.create'],
                $this->relativeRoute('users.create'),
                collect($e->errors())->flatten()->first() ?? 'ข้อมูลไม่ถูกต้อง',
                'error'
            )->withInput()->withErrors($e->errors());
        }

        $routeIds = $this->validatedWorkRouteIds($request);
        $factoryIds = $this->validatedFactoryIds($request);

        $primaryDep = $depIds[0] ?? '';

        DB::beginTransaction();
        try {
            $user = User::create([
                'uname' => $request->user_code,
                'full_name' => $request->full_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'note' => $request->note,
                'password' => Hash::make($request->password),
                'user_level' => $primaryDep,
                'user_code' => $request->user_code,
                'inactive' => $request->has('inactive') ? 1 : 0,
                'mobile_training_mode' => $request->boolean('mobile_training_mode'),
                ...$this->mobileFieldPolicyFromRequest($request),
                'mobile_device_id' => MobileDeviceId::normalize($request->input('mobile_device_id')),
                'mobile_login_mode' => MobileLoginMode::normalize($request->input('mobile_login_mode')),
                'mobile_device_note' => $request->input('mobile_device_note'),
                'update_by' => auth()->id(),
            ]);

            $user->roles()->sync([$roleId]);
            $user->departments()->sync($depIds);
            $user->workRoutes()->sync($routeIds);
            $user->assignedFactories()->sync($factoryIds);

            if ($request->hasFile('avatar')) {
                $path = app(UserAvatarProcessor::class)->storeAndOptimize($request->file('avatar'), (int) $user->id);
                $user->forceFill(['user_img' => $path])->save();
            }

            $qrCode = $this->employeeQrService->assignIfEmpty($user->fresh());

            DB::commit();

            $user->refresh();
            AuditLogRecorder::recordUserCreate($user);
            AuditLogRecorder::recordWorkflow('generate_qr', 'users.store', $user, ['qrcode' => $qrCode]);

            return $this->redirectAfterFormSave(
                $request,
                ['users.index', 'users.edit', 'users.show', 'users.create'],
                $this->relativeRoute('users.show', $user),
                'เพิ่มผู้ใช้เรียบร้อยแล้ว (QR '.$qrCode.')'
            );
        } catch (\Throwable $e) {
            DB::rollback();
            if (isset($user) && $user->exists) {
                app(UserAvatarProcessor::class)->deleteForUserId((int) $user->id);
            }

            report($e);

            return $this->redirectBackOrTo(
                $request,
                ['users.index', 'users.edit', 'users.show', 'users.create'],
                $this->relativeRoute('users.create'),
                'เกิดข้อผิดพลาดในการเพิ่มผู้ใช้: '.$e->getMessage(),
                'error'
            )->withInput();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        $user->load(['department', 'departments', 'roles', 'workRoutes.parentZone', 'assignedFactories']);
        $departments = Department::active()->orderBy('dep_name', 'asc')->get();
        $startWorkFactory = app(MobileStartWorkFactoryService::class)->optionsForUser($user, null, forProfile: true);

        return view('users.show', compact('user', 'departments', 'startWorkFactory'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        $user->load(['department', 'departments', 'roles', 'workRoutes', 'assignedFactories']);

        if (! auth()->user()->canWebManageWebUser($user)) {
            abort(403, 'คุณไม่มีสิทธิ์แก้ไขบัญชีที่มีระดับสิทธิ์สูงกว่าบัญชีของคุณ');
        }

        $canAssignRoles = auth()->user()->canAssignUserRoles();
        $canAssignDepartments = auth()->user()->canAssignDepartmentsToUser($user);
        $canChangeAccountStatus = auth()->user()->canChangeAccountStatusForUser($user);
        $canChangeWorkRoutes = auth()->user()->canChangeWorkRoutesForUser($user);
        $canChangeMobileTrainingMode = auth()->user()->canChangeMobileTrainingModeForUser($user);
        $canChangeUserCode = auth()->user()->canChangeUserCodeForUser($user);
        $departments = $this->departmentsAssignableByActingUser($user);
        $roles = $this->rolesAssignableByActingUser();
        $routeZones = $this->assignableWorkRouteZones();
        $factories = $this->assignableFactories();
        $pendingDeviceRequest = app(MobileDeviceRegistrationRequestService::class)
            ->latestPendingForUser((int) $user->id);

        return view('users.edit', compact(
            'user',
            'departments',
            'roles',
            'routeZones',
            'factories',
            'canAssignRoles',
            'canAssignDepartments',
            'canChangeAccountStatus',
            'canChangeWorkRoutes',
            'canChangeMobileTrainingMode',
            'canChangeUserCode',
            'pendingDeviceRequest',
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {
        $user->loadMissing('roles');

        if (! auth()->user()->canWebManageWebUser($user)) {
            abort(403, 'คุณไม่มีสิทธิ์แก้ไขบัญชีที่มีระดับสิทธิ์สูงกว่าบัญชีของคุณ');
        }

        $this->mergeTrimmedUserIdentifiers($request);
        $this->enforceImmutablePrivilegeFields($request, $user);
        $this->mergeExistingDepartmentIdsIfMissing($request, $user);
        $depIds = $this->normalizedDepartmentIds($request);
        $requiresWorkRoutes = UserWorkRoutePolicy::departmentIdsRequireRoutes($depIds);

        $canAssignRoles = auth()->user()->canAssignUserRoles();
        $roleRules = $canAssignRoles
            ? [
                'required',
                'integer',
                Rule::exists(Role::class, 'id')->where(fn ($q) => $q->where('inactive', 0)),
            ]
            : ['nullable', 'integer'];

        $request->validate([
            'full_name' => 'nullable|string|max:255',
            'email' => 'nullable|string|email|max:50',
            'phone' => 'nullable|string|max:50',
            'note' => 'nullable|string|max:255',
            'password' => 'nullable|string|min:8|confirmed',
            'role_id' => $roleRules,
            'department_ids' => 'required|array|min:1',
            'department_ids.*' => [
                'string',
                'max:10',
                Rule::exists(Department::class, 'dep_id')->where(fn ($q) => $q->where('inactive', 0)),
            ],
            'user_code' => ['required', 'string', 'max:20', Rule::unique('tb_user', 'user_code')->ignore($user->id)],
            'inactive' => 'boolean',
            'mobile_training_mode' => 'boolean',
            ...$this->mobileFieldPolicyRules(),
            ...$this->mobileLoginFieldRules($user),
            'avatar' => 'nullable|image|mimes:jpeg,jpg,png,gif,webp|max:15360',
            'remove_avatar' => 'nullable|boolean',
            'route_zone_ids' => $requiresWorkRoutes ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            'route_zone_ids.*' => [
                'integer',
                Rule::exists('tb_parent_zone', 'id')->where(fn ($q) => $q->where(function ($qq) {
                    $qq->whereNotNull('parent_id')->orWhere('applies_all_regions', true);
                })->where('inactive', 0)),
            ],
            'factory_ids' => $requiresWorkRoutes ? ['required', 'array', 'min:1'] : ['nullable', 'array'],
            'factory_ids.*' => [
                'integer',
                Rule::exists('tb_factory', 'id')->where(fn ($q) => $q->where('inactive', 0)),
            ],
        ], [
            'user_code.required' => 'กรุณากรอกรหัสพนักงาน',
            'user_code.unique' => 'รหัสพนักงานนี้มีในระบบแล้ว',
            'department_ids.required' => 'กรุณาเลือกอย่างน้อยหนึ่งแผนก/ตำแหน่ง',
            'department_ids.min' => 'กรุณาเลือกอย่างน้อยหนึ่งแผนก/ตำแหน่ง',
            'role_id.required' => 'กรุณาเลือกบทบาท',
            'password.min' => 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร',
            'password.confirmed' => 'รหัสผ่านไม่ตรงกัน',
            'avatar.image' => 'ไฟล์รูปต้องเป็นรูปภาพ',
            'avatar.mimes' => 'รองรับเฉพาะ JPEG, PNG, GIF หรือ WebP',
            'avatar.max' => 'ขนาดไฟล์ก่อนประมวลผลต้องไม่เกิน 15MB',
            'route_zone_ids.required' => 'กรุณาเลือกอย่างน้อยหนึ่งสายงานสำหรับพนักงานเก็บขน/ขับรถ',
            'route_zone_ids.min' => 'กรุณาเลือกอย่างน้อยหนึ่งสายงานสำหรับพนักงานเก็บขน/ขับรถ',
            'factory_ids.required' => 'กรุณาเลือกอย่างน้อยหนึ่งโรงกำจัดสำหรับพนักงานเก็บขน/ขับรถ',
            'factory_ids.min' => 'กรุณาเลือกอย่างน้อยหนึ่งโรงกำจัดสำหรับพนักงานเก็บขน/ขับรถ',
        ]);

        if ($deptError = $this->validateAssignableDepartments($depIds, $user)) {
            return $this->redirectBackOrTo(
                $request,
                ['users.index', 'users.edit', 'users.show', 'users.create'],
                $this->relativeRoute('users.edit', $user),
                collect($deptError)->flatten()->first() ?? 'ข้อมูลไม่ถูกต้อง',
                'error'
            )->withInput()->withErrors($deptError);
        }

        try {
            $roleId = $this->resolveRoleIdForMutation($request, $user);
        } catch (ValidationException $e) {
            return $this->redirectBackOrTo(
                $request,
                ['users.index', 'users.edit', 'users.show', 'users.create'],
                $this->relativeRoute('users.edit', $user),
                collect($e->errors())->flatten()->first() ?? 'ข้อมูลไม่ถูกต้อง',
                'error'
            )->withInput()->withErrors($e->errors());
        }

        $routeIds = $this->validatedWorkRouteIds($request);
        $factoryIds = $this->validatedFactoryIds($request);

        $primaryDep = $depIds[0] ?? '';

        $user->loadMissing(['roles', 'departments', 'workRoutes', 'assignedFactories']);
        $userBefore = AuditLogRecorder::userSnapshot($user);

        DB::beginTransaction();
        try {
            $userData = [
                'uname' => $request->user_code,
                'full_name' => $request->full_name,
                'email' => $request->email,
                'phone' => $request->phone,
                'note' => $request->note,
                'user_level' => $primaryDep,
                'user_code' => $request->user_code,
                'inactive' => $request->has('inactive') ? 1 : 0,
                'mobile_training_mode' => $request->boolean('mobile_training_mode'),
                ...$this->mobileFieldPolicyFromRequest($request),
                'mobile_device_id' => MobileDeviceId::normalize($request->input('mobile_device_id')),
                'mobile_login_mode' => MobileLoginMode::normalize($request->input('mobile_login_mode')),
                'mobile_device_note' => $request->input('mobile_device_note'),
                'update_by' => auth()->id(),
            ];

            if ($request->filled('password')) {
                $userData['password'] = Hash::make($request->password);
            }

            $user->update($userData);

            $user->roles()->sync([$roleId]);
            $user->departments()->sync($depIds);
            $user->workRoutes()->sync($routeIds);
            $user->assignedFactories()->sync($factoryIds);

            DB::commit();

            try {
                $processor = app(UserAvatarProcessor::class);
                if ($request->hasFile('avatar')) {
                    $processor->deleteStoredAvatar($user);
                    $path = $processor->storeAndOptimize($request->file('avatar'), (int) $user->id);
                    $user->forceFill(['user_img' => $path])->save();
                } elseif ($request->boolean('remove_avatar')) {
                    $processor->deleteStoredAvatar($user);
                    $user->forceFill(['user_img' => null])->save();
                }
            } catch (\Throwable $e) {
                report($e);

                return redirect()
                    ->to($this->relativeRoute('users.edit', $user))
                    ->with('error', $e instanceof \RuntimeException
                        ? $e->getMessage()
                        : 'อัปโหลดรูปไม่สำเร็จ — ตรวจสอบ GD และสิทธิ์ storage บนเซิร์ฟเวอร์');
            }

            $user->refresh();
            $user->loadMissing(['roles', 'departments']);
            if ($request->filled('mobile_device_id')) {
                app(MobileDeviceRegistrationRequestService::class)
                    ->markApprovedForUserDevice($user, (int) auth()->id());
            }
            try {
                AuditLogRecorder::recordUserUpdate($user, $userBefore);
            } catch (\Throwable $e) {
                report($e);
            }

            if ($request->filled('password')) {
                AuditLogRecorder::recordPasswordChange($user);
            }

            return $this->redirectAfterFormSave(
                $request,
                ['users.index', 'users.edit', 'users.show', 'users.create'],
                $this->relativeRoute('users.show', $user),
                'อัปเดตข้อมูลผู้ใช้เรียบร้อยแล้ว'
            );
        } catch (\Throwable $e) {
            DB::rollback();

            report($e);

            return $this->redirectBackOrTo(
                $request,
                ['users.index', 'users.edit', 'users.show', 'users.create'],
                $this->relativeRoute('users.edit', $user),
                'เกิดข้อผิดพลาดในการอัปเดตข้อมูล: '.$e->getMessage(),
                'error'
            )->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, User $user): RedirectResponse|JsonResponse
    {
        $user->loadMissing('roles');

        if (! auth()->user()->canWebManageWebUser($user)) {
            return $this->respondAfterUserMutation($request, 'error', 'คุณไม่มีสิทธิ์ลบบัญชีนี้');
        }

        try {
            $user->loadMissing(['roles', 'departments']);
            $snapshot = AuditLogRecorder::userSnapshot($user);
            $this->deleteUserRecord($user);
            AuditLogRecorder::recordUserDelete($user, $snapshot);

            return $this->respondAfterUserMutation($request, 'success', 'ลบผู้ใช้เรียบร้อยแล้ว');
        } catch (\RuntimeException $e) {
            return $this->respondAfterUserMutation($request, 'error', $e->getMessage());
        } catch (\Exception $e) {
            return $this->respondAfterUserMutation($request, 'error', 'เกิดข้อผิดพลาดในการลบผู้ใช้: '.$e->getMessage());
        }
    }

    /**
     * ระงับ / เปิดใช้งาน / ลบ พนักงานหลายรายการจากหน้ารายการ
     */
    public function bulkAction(Request $request): JsonResponse
    {
        $request->validate([
            'action' => 'required|in:suspend,activate,delete',
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'integer|exists:tb_user,id',
        ]);

        $action = $request->input('action');
        $ids = array_values(array_unique(array_map('intval', $request->input('ids', []))));
        $actor = auth()->user();

        $users = User::with('roles')->whereIn('id', $ids)->get()->keyBy('id');

        $processed = 0;
        $skipped = [];

        foreach ($ids as $id) {
            $user = $users->get($id);
            if (! $user) {
                $skipped[] = ['id' => $id, 'name' => "#{$id}", 'reason' => 'ไม่พบข้อมูล'];

                continue;
            }

            $label = $user->display_name;

            if (! $actor->canWebManageWebUser($user)) {
                $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'ไม่มีสิทธิ์'];

                continue;
            }

            if ($action === 'delete' && (int) $user->id === (int) $actor->id) {
                $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'ไม่สามารถลบบัญชีของตนเอง'];

                continue;
            }

            if (in_array($action, ['suspend', 'activate'], true) && (int) $user->id === (int) $actor->id) {
                $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'ไม่สามารถเปลี่ยนสถานะบัญชีของตนเอง'];

                continue;
            }

            if (in_array($action, ['suspend', 'activate'], true) && ! $actor->canChangeAccountStatusForUser($user)) {
                $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'ไม่มีสิทธิ์เปลี่ยนสถานะ'];

                continue;
            }

            try {
                if ($action === 'suspend') {
                    if ((int) $user->inactive === 1) {
                        $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'ระงับอยู่แล้ว'];

                        continue;
                    }
                    $user->update(['inactive' => 1, 'update_by' => $actor->id]);
                } elseif ($action === 'activate') {
                    if ((int) $user->inactive === 0) {
                        $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'ใช้งานอยู่แล้ว'];

                        continue;
                    }
                    $user->update(['inactive' => 0, 'update_by' => $actor->id]);
                } else {
                    $this->deleteUserRecord($user);
                }

                $processed++;
            } catch (\RuntimeException $e) {
                $skipped[] = ['id' => $id, 'name' => $label, 'reason' => $e->getMessage()];
            } catch (\Throwable $e) {
                $skipped[] = ['id' => $id, 'name' => $label, 'reason' => 'เกิดข้อผิดพลาด'];
            }
        }

        $actionLabels = [
            'suspend' => 'ระงับ',
            'activate' => 'เปิดใช้งาน',
            'delete' => 'ลบ',
        ];
        $verb = $actionLabels[$action] ?? $action;

        if ($processed === 0) {
            return $this->respondAfterUserMutation(
                $request,
                'error',
                "ไม่สามารถ{$verb}รายการที่เลือกได้".($skipped !== [] ? ' (ข้าม '.count($skipped).' รายการ)' : '')
            );
        }

        $message = "{$verb}สำเร็จ {$processed} รายการ";
        if ($skipped !== []) {
            $message .= ' · ข้าม '.count($skipped).' รายการ';
        }

        AuditLogRecorder::recordBulk('users', $action, $processed, $ids, $skipped);

        $response = $this->respondAfterUserMutation(
            $request,
            'success',
            $message,
            adjustPageAfterDelete: $action === 'delete'
        );
        if ($response instanceof JsonResponse) {
            $data = $response->getData(true);
            $data['processed'] = $processed;
            $data['skipped'] = $skipped;

            return response()->json($data, 200);
        }

        return $response;
    }

    /**
     * @throws \RuntimeException
     */
    protected function deleteUserRecord(User $user): void
    {
        if ($user->isAdmin() && User::countWebAdmins() <= 1) {
            throw new \RuntimeException('ไม่สามารถลบผู้ดูแลระบบคนสุดท้ายได้');
        }

        app(UserAvatarProcessor::class)->deleteForUserId((int) $user->id);
        $user->roles()->detach();
        $user->workRoutes()->detach();
        $user->assignedFactories()->detach();
        $user->delete();
    }

    /**
     * สายงานระดับสาย (ภายใต้ภูมิภาค) สำหรับมอบหมายให้พนักงาน
     *
     * @return \Illuminate\Support\Collection<int, ParentZone>
     */
    protected function assignableWorkRouteZones()
    {
        return ParentZone::query()
            ->routes()
            ->active()
            ->with(['parentZone', 'thailandProvinces'])
            ->orderBy('parent_zone_name')
            ->get();
    }

    /**
     * @return list<int>
     */
    protected function validatedWorkRouteIds(Request $request): array
    {
        $raw = $request->input('route_zone_ids', []);
        if (! is_array($raw)) {
            return [];
        }

        $ids = collect($raw)
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $validIds = ParentZone::query()
            ->whereIn('id', $ids)
            ->routes()
            ->active()
            ->pluck('id');

        if ($validIds->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'route_zone_ids' => 'มีรายการสายงานที่ไม่ถูกต้องหรือไม่ใช่ระดับสายที่ใช้งาน',
            ]);
        }

        return $validIds->map(fn ($id) => (int) $id)->all();
    }

    /**
     * @return \Illuminate\Support\Collection<int, Factory>
     */
    protected function assignableFactories()
    {
        return Factory::query()
            ->active()
            ->with(['parentZone.parentZone', 'regions'])
            ->orderByRaw('COALESCE(NULLIF(full_name, \'\'), NULLIF(shot_name, \'\'), id)')
            ->get();
    }

    /**
     * @return list<int>
     */
    protected function validatedFactoryIds(Request $request): array
    {
        $raw = $request->input('factory_ids', []);
        if (! is_array($raw)) {
            return [];
        }

        $ids = collect($raw)
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return [];
        }

        $validIds = Factory::query()
            ->whereIn('id', $ids)
            ->active()
            ->pluck('id');

        if ($validIds->count() !== $ids->count()) {
            throw ValidationException::withMessages([
                'factory_ids' => 'มีรายการโรงกำจัดที่ไม่ถูกต้องหรือไม่ได้ใช้งาน',
            ]);
        }

        return $validIds->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Toggle user status
     */
    public function toggleStatus(User $user)
    {
        $user->loadMissing('roles');

        if (! auth()->user()->canChangeAccountStatusForUser($user)) {
            return response()->json([
                'success' => false,
                'message' => 'คุณไม่มีสิทธิ์เปลี่ยนสถานะบัญชีนี้',
            ], 403);
        }

        if (! auth()->user()->canWebManageWebUser($user)) {
            return response()->json([
                'success' => false,
                'message' => 'คุณไม่มีสิทธิ์เปลี่ยนสถานะบัญชีนี้',
            ], 403);
        }

        try {
            $user->update([
                'inactive' => $user->inactive == 0 ? 1 : 0,
                'update_by' => auth()->id()
            ]);
            
            $status = $user->inactive == 0 ? 'เปิดใช้งาน' : 'ระงับ';
            
            return response()->json([
                'success' => true,
                'message' => "{$status}ผู้ใช้เรียบร้อยแล้ว",
                'inactive' => $user->inactive
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * AJAX search for suggestions
     */
    public function search(Request $request)
    {
        $query = $request->get('q', '');
        
        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $users = User::with(['department', 'departments'])
            ->where(function($q) use ($query) {
                $q->where('uname', 'like', "%{$query}%")
                  ->orWhere('full_name', 'like', "%{$query}%")
                  ->orWhere('email', 'like', "%{$query}%")
                  ->orWhere('phone', 'like', "%{$query}%")
                  ->orWhere('user_code', 'like', "%{$query}%")
                  ->orWhere('note', 'like', "%{$query}%");
            })
            ->where('inactive', 0) // Only show active users in suggestions
            ->limit(10)
            ->get();

        $sameUnameCounts = $this->sameUnameCountsForUsers($users);

        $suggestions = $users->map(function ($user) use ($sameUnameCounts) {
            $totalWithUname = (int) ($sameUnameCounts[$user->uname] ?? 1);
            $otherPositionsCount = max(0, $totalWithUname - 1);

            return [
                'name' => $user->display_name,
                'uname' => $user->uname,
                'email' => $user->email,
                'user_code' => $user->user_code,
                'phone' => $user->phone,
                'user_level' => $user->user_level,
                'status' => $user->status_text,
                'department' => $user->departments->isNotEmpty()
                    ? $user->departments->pluck('dep_name')->implode('、')
                    : ($user->department ? $user->department->dep_name : 'ไม่ระบุแผนก'),
                'other_positions_count' => $otherPositionsCount,
                'url' => route('users.show', $user->id)
            ];
        });

        return response()->json($suggestions);
    }

    /**
     * @return list<string>
     */
    protected function sortedDepartmentIdSetForUser(User $user): array
    {
        $user->loadMissing('departments');
        $ids = $user->departments->pluck('dep_id')->map(fn ($d) => (string) $d)->unique()->sort()->values()->all();

        if ($ids === [] && $user->user_level !== null && trim((string) $user->user_level) !== '') {
            return [(string) trim((string) $user->user_level)];
        }

        return $ids;
    }

    /**
     * @return list<string>
     */
    protected function normalizedDepartmentIds(Request $request): array
    {
        $raw = (array) $request->input('department_ids', []);

        return array_values(array_unique(array_filter(array_map(static function ($id) {
            if ($id === null || $id === '') {
                return null;
            }

            return (string) $id;
        }, $raw))));
    }

    protected function mergeTrimmedUserIdentifiers(Request $request): void
    {
        $userCode = $request->filled('user_code')
            ? UserIdentifierNormalizer::userCode($request->input('user_code'))
            : null;

        $request->merge([
            'user_code' => $userCode,
            'uname' => $userCode ?? '',
        ]);
    }

    /**
     * กันกรณี POST ไม่ส่ง department_ids (เช่น checkbox ถูก disabled) ให้คงค่าเดิมของผู้ใช้
     */
    protected function mergeExistingDepartmentIdsIfMissing(Request $request, User $user): void
    {
        $raw = $request->input('department_ids');
        if (is_array($raw) && count(array_filter($raw, fn ($id) => $id !== null && $id !== '')) > 0) {
            return;
        }

        $user->loadMissing('departments');
        $existing = $user->departments->pluck('dep_id')->map(fn ($id) => (string) $id)->all();
        if ($existing === [] && $user->user_level) {
            $existing = [(string) $user->user_level];
        }

        if ($existing !== []) {
            $request->merge(['department_ids' => $existing]);
        }
    }

    /**
     * บทบาทที่ผู้ใช้ปัจจุบันสามารถมอบให้ผู้อื่นได้
     *
     * @return \Illuminate\Support\Collection<int, Role>
     */
    protected function rolesAssignableByActingUser()
    {
        $actor = auth()->user();
        if (! $actor || ! $actor->canAssignUserRoles()) {
            return collect();
        }

        $roles = Role::where('inactive', 0)->orderByDesc('hierarchy_level')->orderBy('name')->get();

        if ($actor->isAdmin()) {
            return $roles;
        }

        return $roles->filter(fn (Role $role) => $actor->canAssignWebRole($role))->values();
    }

    /**
     * @return \Illuminate\Support\Collection<int, Department>
     */
    protected function departmentsAssignableByActingUser(?User $forUser = null)
    {
        $actor = auth()->user();
        $departments = Department::active()->orderBy('dep_name', 'asc')->get();

        if (! $actor) {
            return collect();
        }

        if ($forUser) {
            $forUser->loadMissing('departments');
            $departments = $departments
                ->concat($forUser->departments)
                ->unique('dep_id')
                ->sortBy('dep_name')
                ->values();
        }

        $existingDeptIds = $forUser
            ? $forUser->departments->pluck('dep_id')->map(fn ($id) => (string) $id)->all()
            : [];

        return $departments
            ->filter(function (Department $department) use ($actor, $existingDeptIds, $forUser) {
                if ($forUser && ! $actor->canAssignDepartmentsToUser($forUser)) {
                    return in_array((string) $department->dep_id, $existingDeptIds, true);
                }

                if (in_array((string) $department->dep_id, $existingDeptIds, true)) {
                    return true;
                }

                return $actor->canSelectDepartmentForUser($department);
            })
            ->values();
    }

    /**
     * กัน privilege escalation เมื่อแก้ไขตัวเองหรือไม่มีสิทธิ์ — บังคับค่าเดิมก่อน validate
     */
    protected function enforceImmutablePrivilegeFields(Request $request, User $user): void
    {
        $actor = auth()->user();
        if (! $actor) {
            return;
        }

        $user->loadMissing(['roles', 'departments', 'workRoutes', 'assignedFactories']);

        if (! $actor->canAssignDepartmentsToUser($user)) {
            $request->merge(['department_ids' => $this->sortedDepartmentIdSetForUser($user)]);
        }

        if (! $actor->canChangeUserCodeForUser($user)) {
            $request->merge(['user_code' => $user->user_code]);
        }

        if (! $actor->canChangeAccountStatusForUser($user)) {
            $request->request->remove('inactive');
            if ((int) $user->inactive === 1) {
                $request->merge(['inactive' => '1']);
            }
        }

        if (! $actor->canChangeWorkRoutesForUser($user)) {
            $request->merge([
                'route_zone_ids' => $user->workRoutes->pluck('id')->map(fn ($id) => (int) $id)->all(),
                'factory_ids' => $user->assignedFactories->pluck('id')->map(fn ($id) => (int) $id)->all(),
            ]);
        }

        if (! $actor->canChangeMobileTrainingModeForUser($user)) {
            $request->merge([
                'mobile_training_mode' => $user->mobile_training_mode ? '1' : '0',
            ]);
        }
    }

    /**
     * @param  list<string>  $depIds
     * @return array<string, list<string>>|null
     */
    protected function validateAssignableDepartments(array $depIds, ?User $forUser = null): ?array
    {
        $actor = auth()->user();
        if (! $actor) {
            return ['department_ids' => ['ไม่มีสิทธิ์']];
        }

        $allowed = $this->departmentsAssignableByActingUser($forUser)->pluck('dep_id')->map(fn ($id) => (string) $id)->all();
        $invalid = array_values(array_diff($depIds, $allowed));
        if ($invalid === []) {
            return null;
        }

        return ['department_ids' => ['มีแผนก/ตำแหน่งที่คุณไม่มีสิทธิ์เลือก: '.implode(', ', $invalid)]];
    }

    /**
     * @throws ValidationException
     */
    protected function resolveRoleIdForMutation(Request $request, ?User $existing = null): int
    {
        $actor = auth()->user();
        if (! $actor) {
            throw ValidationException::withMessages(['role_id' => ['ไม่มีสิทธิ์']]);
        }

        if ($actor->canAssignUserRoles() && $request->filled('role_id')) {
            $role = Role::query()->whereKey((int) $request->role_id)->where('inactive', 0)->first();
            if (! $role || ! $actor->canAssignWebRole($role)) {
                throw ValidationException::withMessages([
                    'role_id' => ['คุณไม่มีสิทธิ์กำหนดบทบาทนี้'],
                ]);
            }

            return (int) $role->id;
        }

        if ($existing) {
            $existing->loadMissing('roles');
            $currentId = (int) ($existing->roles->first()->id ?? 0);
            if ($currentId > 0) {
                return $currentId;
            }
        }

        $fallback = Role::query()
            ->where('inactive', 0)
            ->where('name', 'ผู้ใช้งาน')
            ->first();

        if ($fallback && ! $actor->isPrivilegedWebRole($fallback)) {
            return (int) $fallback->id;
        }

        throw ValidationException::withMessages([
            'role_id' => ['คุณไม่มีสิทธิ์กำหนดบทบาท — ติดต่อผู้ดูแลระบบ'],
        ]);
    }

    /**
     * นับจำนวนแถวต่อ uname ทั้งระบบ — ใช้แทน query ใน loop หน้า users (ลด N+1)
     *
     * @param  Collection<int, User>  $users
     * @return array<string, int>
     */
    protected function sameUnameCountsForUsers(Collection $users): array
    {
        $unames = $users->pluck('uname')->map(fn ($u) => trim((string) $u))->filter()->unique()->values();
        if ($unames->isEmpty()) {
            return [];
        }

        return User::query()
            ->whereIn('uname', $unames->all())
            ->selectRaw('uname, COUNT(*) as cnt')
            ->groupBy('uname')
            ->pluck('cnt', 'uname')
            ->map(fn ($c) => (int) $c)
            ->all();
    }

    protected function respondAfterUserMutation(
        Request $request,
        string $flashKey,
        string $message,
        ?bool $adjustPageAfterDelete = null
    ): RedirectResponse|JsonResponse {
        $adjustPage = $adjustPageAfterDelete ?? ($flashKey === 'success');
        $redirectUrl = $this->buildUsersIndexRedirectUrl($request, adjustPageAfterDelete: $adjustPage);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => $flashKey === 'success',
                'message' => $message,
                'redirect' => $redirectUrl,
            ], $flashKey === 'success' ? 200 : 422);
        }

        return redirect()->to($redirectUrl)->with($flashKey, $message);
    }

    /**
     * กลับหน้ารายการพนักงาน พร้อมคง page / filter
     */
    protected function redirectToUsersIndex(string $flashKey, string $message): RedirectResponse
    {
        return redirect()->to(
            $this->buildUsersIndexRedirectUrl(request(), adjustPageAfterDelete: $flashKey === 'success')
        )->with($flashKey, $message);
    }

    /**
     * @return array<string, mixed>
     */
    protected function usersIndexListParams(Request $request): array
    {
        $params = array_filter(
            $request->only(['page', 'per_page', 'search', 'status', 'department']),
            static fn ($value) => $value !== null && $value !== ''
        );

        if ($params === []) {
            $saved = session('users.index.last_query', []);
            if (is_array($saved)) {
                $params = array_filter(
                    array_intersect_key($saved, array_flip(['page', 'per_page', 'search', 'status', 'department'])),
                    static fn ($value) => $value !== null && $value !== ''
                );
            }
        }

        return $params;
    }

    protected function buildUsersIndexRedirectUrl(Request $request, bool $adjustPageAfterDelete = false): string
    {
        $returnTo = $request->input('return_to');
        if (is_string($returnTo) && $returnTo !== '' && $this->isSafeModuleReturnUrl($returnTo, ['users.index', 'users.edit', 'users.show', 'users.create'])) {
            if (! $adjustPageAfterDelete) {
                return $returnTo;
            }

            $parsed = parse_url($returnTo);
            $query = [];
            if (! empty($parsed['query'])) {
                parse_str($parsed['query'], $query);
            }
            $params = $this->adjustUsersIndexPageParams($query);

            return route('users.index', $params);
        }

        $params = $this->usersIndexListParams($request);
        if ($adjustPageAfterDelete) {
            $params = $this->adjustUsersIndexPageParams($params);
        }

        return route('users.index', $params);
    }

    /**
     * @param  array<string, mixed>  $params
     * @return array<string, mixed>
     */
    protected function adjustUsersIndexPageParams(array $params): array
    {
        $page = (int) ($params['page'] ?? 1);
        if ($page <= 1) {
            return $params;
        }

        $perPage = (int) ($params['per_page'] ?? 20);
        if (! in_array($perPage, [20, 40, 100], true)) {
            $perPage = 20;
        }

        $query = User::query();
        if (! empty($params['search'])) {
            $search = $params['search'];
            $query->where(function ($q) use ($search) {
                $q->where('uname', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('user_code', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%");
            });
        }
        if (! empty($params['status'])) {
            if ($params['status'] === 'active') {
                $query->where('inactive', 0);
            } elseif ($params['status'] === 'inactive') {
                $query->where('inactive', 1);
            } elseif ($params['status'] === 'new') {
                $query->where('created_at', '>=', UsersExcelExport::newUsersCutoff());
            }
        }
        if (! empty($params['department'])) {
            $dep = $params['department'];
            $query->where(function ($q) use ($dep) {
                $q->where('user_level', $dep)
                    ->orWhereHas('departments', function ($q2) use ($dep) {
                        $q2->where('tb_department.dep_id', $dep);
                    });
            });
        }

        $total = $query->count();
        $lastPage = max(1, (int) ceil($total / $perPage));
        if ($page > $lastPage) {
            $params['page'] = $lastPage;
        }

        return $params;
    }

    public function printQrPdf(Request $request)
    {
        $validated = $request->validate([
            'department' => 'nullable|string|max:10|exists:tb_department,dep_id',
            'status' => 'nullable|in:active,inactive,all',
            'mobile_only' => 'nullable|boolean',
        ]);

        $departmentId = isset($validated['department']) && $validated['department'] !== ''
            ? (string) $validated['department']
            : null;
        $status = $validated['status'] ?? 'active';
        $mobileOnly = $request->boolean('mobile_only', true);

        $users = $this->userQrPdfExporter->usersForPrint($departmentId, $mobileOnly, $status);

        if ($users->isEmpty()) {
            return redirect()
                ->to($this->relativeRoute('users.index'))
                ->with('error', 'ไม่พบพนักงานที่มี QR Code ตามเงื่อนไขที่เลือก');
        }

        $departmentLabel = $this->userQrPdfExporter->departmentLabel($departmentId);
        $filterParts = [];
        if ($mobileOnly) {
            $filterParts[] = 'เฉพาะบทบาทที่ login มือถือได้';
        }
        if ($status !== 'active') {
            $filterParts[] = 'สถานะ: '.$status;
        }

        $meta = [
            'department_label' => $departmentLabel,
            'filter_label' => $filterParts !== [] ? implode(' · ', $filterParts) : null,
            'printed_at' => now()->timezone('Asia/Bangkok')->format('d/m/Y H:i'),
        ];

        try {
            return $this->userQrPdfExporter->downloadPdf($users, $meta);
        } catch (\Throwable $e) {
            report($e);

            return redirect()
                ->to($this->relativeRoute('users.index'))
                ->with('error', 'สร้างไฟล์ PDF ไม่สำเร็จ: '.$e->getMessage());
        }
    }

    public function generateQR(User $user): JsonResponse
    {
        $this->authorizeUserQrMutation($user);

        $before = (string) ($user->qrcode ?? '');
        $code = $this->employeeQrService->assignIfEmpty($user->fresh());
        $user->refresh();

        AuditLogRecorder::recordWorkflow('generate_qr', 'users.generate-qr', $user, [
            'qrcode' => $code,
            'previous_qrcode' => $before !== '' ? $before : null,
        ]);

        return response()->json([
            'success' => true,
            'qrcode' => $user->qrcode,
            'message' => $before === '' ? 'สร้าง QR Code เรียบร้อยแล้ว' : 'มี QR Code อยู่แล้ว',
        ]);
    }

    public function rotateQR(User $user): JsonResponse
    {
        $this->authorizeUserQrMutation($user);

        $previous = (string) ($user->qrcode ?? '');
        $code = $this->employeeQrService->rotate($user->fresh());
        $user->refresh();

        AuditLogRecorder::recordWorkflow('rotate_qr', 'users.rotate-qr', $user, [
            'qrcode' => $code,
            'previous_qrcode' => $previous !== '' ? $previous : null,
        ]);

        return response()->json([
            'success' => true,
            'qrcode' => $user->qrcode,
            'message' => 'ออกบัตร QR ใหม่เรียบร้อยแล้ว',
        ]);
    }

    public function printQR(User $user): JsonResponse
    {
        $this->authorizeUserQrMutation($user);

        $code = $this->employeeQrService->assignIfEmpty($user->fresh());
        $user->refresh();

        AuditLogRecorder::recordWorkflow('print_qr', 'users.print-qr', $user, ['qrcode' => $code]);

        return response()->json([
            'success' => true,
            'qrcode' => $user->qrcode,
            'full_name' => $user->full_name,
            'user_code' => $user->user_code,
            'message' => 'พร้อมพิมพ์ QR Code',
        ]);
    }

    /**
     * Clear registered mobile device binding for a user.
     */
    public function clearMobileDevice(Request $request, User $user): RedirectResponse
    {
        $user->loadMissing('roles');

        if (! auth()->user()->canWebManageWebUser($user)) {
            abort(403, 'คุณไม่มีสิทธิ์แก้ไขบัญชีนี้');
        }

        $user->tokens()->delete();
        $user->update([
            'mobile_device_id' => null,
            'update_by' => auth()->id(),
        ]);

        return redirect()
            ->route('users.show', $user)
            ->with('success', 'ล้างการผูกเครื่องมือถือเรียบร้อยแล้ว');
    }

    /** @return array<string, mixed> */
    protected function mobileFieldPolicyRules(): array
    {
        return [
            'mobile_allow_outside_factory_checkin' => 'nullable|in:inherit,0,1',
            'mobile_show_all_start_work_factories' => 'nullable|in:inherit,0,1',
        ];
    }

    /**
     * @return array{
     *   mobile_allow_outside_factory_checkin: ?bool,
     *   mobile_show_all_start_work_factories: ?bool
     * }
     */
    protected function mobileFieldPolicyFromRequest(Request $request): array
    {
        return [
            'mobile_allow_outside_factory_checkin' => $this->parseTriStateMobileOverride(
                $request->input('mobile_allow_outside_factory_checkin'),
            ),
            'mobile_show_all_start_work_factories' => $this->parseTriStateMobileOverride(
                $request->input('mobile_show_all_start_work_factories'),
            ),
        ];
    }

    protected function parseTriStateMobileOverride(mixed $value): ?bool
    {
        $raw = is_string($value) ? trim($value) : $value;
        if ($raw === null || $raw === '' || $raw === 'inherit') {
            return null;
        }

        return filter_var($raw, FILTER_VALIDATE_BOOLEAN);
    }

    /** @return array<string, mixed> */
    protected function mobileLoginFieldRules(?User $ignoreUser = null): array
    {
        $ignoreUserId = $ignoreUser?->id;

        return [
            'mobile_device_id' => [
                'nullable',
                'string',
                'max:'.MobileDeviceId::MAX_LENGTH,
                'regex:'.MobileDeviceId::VALIDATION_PATTERN,
                function (string $attribute, mixed $value, \Closure $fail) use ($ignoreUserId): void {
                    $duplicate = MobileDeviceId::duplicateAssignmentMessage(
                        is_string($value) ? $value : null,
                        $ignoreUserId !== null ? (int) $ignoreUserId : null,
                    );
                    if ($duplicate !== null) {
                        $fail($duplicate);
                    }
                },
            ],
            'mobile_login_mode' => ['required', Rule::in(MobileLoginMode::all())],
            'mobile_device_note' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function authorizeUserQrMutation(User $user): void
    {
        if (! auth()->user()->canWebManageWebUser($user)) {
            abort(403, 'คุณไม่มีสิทธิ์จัดการ QR ของบัญชีนี้');
        }
    }

}