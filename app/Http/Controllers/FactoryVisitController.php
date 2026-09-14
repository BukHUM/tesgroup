<?php

namespace App\Http\Controllers;

use App\Services\Factory\FactoryApprovalService;
use App\Services\Factory\FactoryTruckOperationsService;
use App\Services\Factory\FactoryVisitService;
use App\Services\Factory\FactoryVisitWeightAggregator;
use App\Services\Factory\FactoryWeighingService;
use App\Services\TransactionCollectionStatusService;
use App\Models\Transaction;
use App\Support\TransactionCollectionWebPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FactoryVisitController extends Controller
{
    public function __construct(
        private readonly FactoryVisitService $visits,
        private readonly FactoryTruckOperationsService $trucks,
        private readonly FactoryWeighingService $weighing,
        private readonly FactoryApprovalService $approval,
    ) {}

    public function index(Request $request): View
    {
        $date = $request->input('date', now()->format('Y-m-d'));
        $user = $request->user();
        $previewAll = $user && $user->isAdmin() && $request->boolean('all_routes');
        $routeIds = $previewAll ? null : ($user?->workRouteIds() ?? []);

        $lists = $this->trucks->indexTruckLists($date, $routeIds);

        return view('factory-visits.index', [
            'date' => $date,
            'trucks' => $lists['trucks'],
            'overdueTrucks' => $lists['overdueTrucks'],
            'previewAllRoutes' => $previewAll,
        ]);
    }

    public function truck(Request $request, int $car): View|RedirectResponse
    {
        $date = $request->input('date', now()->format('Y-m-d'));
        $factoryId = (int) $request->input('factory_id', 0);
        $user = $request->user();
        $routeIds = $user?->workRouteIds() ?? [];

        if ($factoryId <= 0) {
            return redirect()->route('factory-visits.index', ['date' => $date])
                ->with('error', 'ไม่พบโรงกำจัดของรถคันนี้');
        }

        try {
            $detail = $this->trucks->truckDetail($car, $factoryId, $date, $routeIds !== [] ? $routeIds : null);
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('factory-visits.index', ['date' => $date])
                ->with('error', $e->getMessage());
        }

        return view('factory-visits.truck', [
            'truck' => $detail,
            'date' => $date,
            'openWeighModal' => $request->boolean('weigh'),
        ]);
    }

    public function checkInAtFactory(Request $request, int $car): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $user && TransactionCollectionWebPolicy::canBulkCheckInAtFactory($user),
            403,
            'เฉพาะ Super Admin / Admin ที่เช็คอินแบบนี้ได้',
        );

        $request->validate([
            'factory_id' => 'required|integer|min:1',
            'date' => 'nullable|date_format:Y-m-d',
        ]);

        $date = $request->input('date', now()->format('Y-m-d'));
        $factoryId = (int) $request->factory_id;
        $routeIds = $user->workRouteIds() ?? [];

        try {
            $result = $this->trucks->bulkCheckInAtFactory(
                $car,
                $factoryId,
                $date,
                $routeIds !== [] ? $routeIds : null,
                (int) $user->id,
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            $result['ok'] ? 'success' : 'error',
            $result['message'],
        );
    }

    public function completeWeighingFromTruck(Request $request, int $car): RedirectResponse
    {
        $request->validate([
            'factory_id' => 'required|integer|min:1',
            'date' => 'nullable|date_format:Y-m-d',
            'gross_weight_kg' => 'required|numeric|min:0.01',
            'tare_weight_kg' => 'required|numeric|min:0.01',
        ]);

        if ((float) $request->tare_weight_kg >= (float) $request->gross_weight_kg) {
            return back()->with('error', 'น้ำหนักรถเปล่าต้องน้อยกว่าน้ำหนักชั่งทั้งหมด');
        }

        $date = $request->input('date', now()->format('Y-m-d'));

        try {
            $result = $this->visits->ensureVisitForWeighing(
                $car,
                (int) $request->factory_id,
                $date,
                (int) $request->user()->id,
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (! ($result['ok'] ?? false)) {
            return back()->with('error', $result['message'] ?? 'ไม่สามารถเริ่มชั่งได้');
        }

        $visitId = (int) ($result['visit']['id'] ?? 0);
        if ($visitId <= 0) {
            return back()->with('error', 'ไม่สามารถเริ่มบันทึกชั่งได้');
        }

        try {
            $model = $this->visits->findVisitOrFail($visitId);
            $this->weighing->completeWeighing(
                $model,
                (float) $request->gross_weight_kg,
                (float) $request->tare_weight_kg,
                (int) $request->user()->id,
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('factory-visits.truck', [
                'car' => $car,
                'factory_id' => (int) $request->factory_id,
                'date' => $date,
            ])
            ->with('success', 'บันทึกชั่งน้ำหนักแล้ว — รออนุมัติ');
    }

    public function startWeighing(Request $request, int $car): RedirectResponse
    {
        $request->validate([
            'factory_id' => 'required|integer|min:1',
            'date' => 'nullable|date_format:Y-m-d',
            'weight_kg' => 'required|numeric|min:0.01',
        ]);

        $date = $request->input('date', now()->format('Y-m-d'));

        try {
            $result = $this->visits->ensureVisitForWeighing(
                $car,
                (int) $request->factory_id,
                $date,
                (int) $request->user()->id,
            );
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        if (! ($result['ok'] ?? false)) {
            return back()->with('error', $result['message'] ?? 'ไม่สามารถเริ่มชั่งได้');
        }

        $visitId = (int) ($result['visit']['id'] ?? 0);

        if ($visitId <= 0) {
            return back()->with('error', 'ไม่สามารถเริ่มบันทึกชั่งได้');
        }

        try {
            $model = $this->visits->findVisitOrFail($visitId);
            $this->weighing->recordGross($model, (float) $request->weight_kg, (int) $request->user()->id);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('factory-visits.truck', [
                'car' => $car,
                'factory_id' => (int) $request->factory_id,
                'date' => $date,
            ])
            ->with('success', 'บันทึกชั่งรถมีของแล้ว');
    }

    public function show(Request $request, int $visit): RedirectResponse
    {
        try {
            $detail = $this->visits->show($visit);
        } catch (\InvalidArgumentException $e) {
            return redirect()->route('factory-visits.index')->with('error', $e->getMessage());
        }

        return redirect()->route('factory-visits.truck', [
            'car' => $detail['car_id'],
            'factory_id' => $detail['factory_id'],
            'date' => $detail['visit_date'] ?? now()->format('Y-m-d'),
        ]);
    }

    public function approve(Request $request, int $visit): RedirectResponse
    {
        $request->validate([
            'transaction_ids' => 'nullable|array',
            'transaction_ids.*' => 'integer|min:1',
            'sign_name' => 'required|string|max:255',
            'base64' => 'required_without:sign_image|string',
            'sign_image' => 'required_without:base64|string',
        ]);

        try {
            $model = $this->visits->findVisitOrFail($visit);
            if ($request->boolean('approve_all')) {
                $ids = null;
            } else {
                $ids = array_map('intval', $request->input('transaction_ids', []));
                if ($ids === []) {
                    return back()->with('error', 'กรุณาเลือกรายการที่จะอนุมัติ');
                }
            }
            $signImage = trim((string) ($request->input('sign_image') ?? $request->input('base64') ?? ''));
            $result = $this->approval->approve(
                $model,
                $ids,
                (int) $request->user()->id,
                trim((string) $request->input('sign_name', '')),
                $signImage,
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with(
            $result['ok'] ? 'success' : 'error',
            $result['message'],
        );
    }

    public function reopenForEdit(Request $request, int $visit, int $transaction): RedirectResponse
    {
        try {
            $model = $this->visits->findVisitOrFail($visit);
            $result = $this->approval->reopenForEdit($model, $transaction, (int) $request->user()->id);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        if (! ($result['ok'] ?? false)) {
            return back()->with('error', $result['message'] ?? 'เปิดแก้ไขไม่สำเร็จ');
        }

        return redirect()->to(route('transactions.edit', ['transaction' => $transaction], false));
    }

    public function updateCargoWeights(Request $request, int $visit, int $transaction): RedirectResponse
    {
        $request->validate([
            'details' => 'required|array|min:1',
            'details.*.qrcode' => 'nullable|string|max:50',
            'details.*.gross_weight' => 'required|numeric|min:0.01',
        ]);

        try {
            $model = $this->visits->findVisitOrFail($visit);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        $user = $request->user();
        $tx = Transaction::query()
            ->whereKey($transaction)
            ->where('inactive', 0)
            ->first();

        if ($tx === null) {
            return back()->with('error', 'ไม่พบรายการเก็บขน');
        }

        abort_unless(
            $user && TransactionCollectionWebPolicy::canPerformFactoryActions($user, $tx),
            403,
            'ไม่มีสิทธิ์แก้ไขน้ำหนักบรรทุก',
        );

        $inVisit = $model->visitTransactions()
            ->where('transaction_id', $transaction)
            ->exists();

        if (! $inVisit) {
            return back()->with('error', 'รายการนี้ไม่อยู่ในรอบรับรถของวันนี้');
        }

        if ($model->gross_weight_kg === null || $model->tare_weight_kg === null) {
            return back()->with('error', 'ยังไม่ได้บันทึกชั่งน้ำหนักรถ — แก้ไขน้ำหนักบรรทุกไม่ได้');
        }

        $detailRows = array_values(array_filter(
            $request->input('details', []),
            fn ($row) => is_array($row) && ($row['gross_weight'] ?? '') !== '',
        ));

        if ($detailRows === []) {
            return back()->with('error', 'กรุณาระบุน้ำหนักรวมถังอย่างน้อย 1 รายการ');
        }

        $tx->loadMissing('details');
        $before = [
            'sum_tank' => round((float) $tx->details->where('inactive', 0)->sum('tank_weight'), 2),
            'sum_waste' => round((float) $tx->details->where('inactive', 0)->sum('waste_weight'), 2),
            'sum_gross' => round((float) $tx->details->where('inactive', 0)->sum('tank_waste_weight'), 2),
        ];

        $result = app(TransactionCollectionStatusService::class)->updateFactoryCargoWeights(
            $tx,
            $detailRows,
            (int) $user->id,
        );

        if (($result['fnsuccess'] ?? '') !== 'true') {
            return back()->with('error', $result['message'] ?? 'บันทึกไม่สำเร็จ');
        }

        $tx->refresh()->load('details');
        $after = [
            'sum_tank' => round((float) $tx->details->where('inactive', 0)->sum('tank_weight'), 2),
            'sum_waste' => round((float) $tx->details->where('inactive', 0)->sum('waste_weight'), 2),
            'sum_gross' => round((float) $tx->details->where('inactive', 0)->sum('tank_waste_weight'), 2),
        ];

        app(\App\Services\TransactionEditHistoryService::class)->recordFactoryCargoEdit(
            $tx,
            $before,
            $after,
            (int) $user->id,
            (int) $model->id,
        );

        app(FactoryVisitWeightAggregator::class)
            ->refreshVisitTotals($model)
            ->save();

        return back()->with('success', $result['message'] ?? 'บันทึกน้ำหนักบรรทุกแล้ว');
    }

    public function weighGross(Request $request, int $visit): RedirectResponse
    {
        $request->validate(['weight_kg' => 'required|numeric|min:0.01']);

        try {
            $model = $this->visits->findVisitOrFail($visit);
            $this->weighing->recordGross($model, (float) $request->weight_kg, (int) $request->user()->id);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()
            ->route('factory-visits.truck', [
                'car' => (int) $model->car_id,
                'factory_id' => (int) $model->factory_id,
                'date' => $model->visit_date?->format('Y-m-d') ?? now()->format('Y-m-d'),
            ])
            ->with('success', 'บันทึกชั่งรถมีของแล้ว');
    }

    public function weighTare(Request $request, int $visit): RedirectResponse
    {
        $request->validate(['weight_kg' => 'required|numeric|min:0.01']);

        try {
            $model = $this->visits->findVisitOrFail($visit);
            $this->weighing->recordTare($model, (float) $request->weight_kg, (int) $request->user()->id);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'บันทึกชั่งรถเปล่าแล้ว');
    }

    public function markUnloaded(Request $request, int $visit): RedirectResponse
    {
        try {
            $model = $this->visits->findVisitOrFail($visit);
            $this->visits->markUnloaded($model, (int) $request->user()->id);
        } catch (\InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'บันทึกลงถังแล้ว');
    }
}
