<?php

namespace App\Http\Controllers;

use App\Exports\SpreadsheetExporter;
use App\Http\Controllers\Concerns\HandlesListExportAndBulk;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Models\Car;
use App\Models\Inverter;
use App\Models\Printer;
use App\Models\Scale;
use App\Models\TankQrcode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QrCodeController extends Controller
{
    use HandlesListExportAndBulk;
    use RedirectsToListIndex;

    private const LIST_QUERY_KEYS = ['page', 'per_page'];

    private const LIST_SESSION_KEY = 'qr-codes.index.last_query';
    /**
     * Display a listing of QR codes.
     */
    public function index(Request $request)
    {
        $this->rememberListQuery($request, self::LIST_SESSION_KEY);

        $stats = $this->qrCodeStats();

        $all = $this->getAllQRCodes();
        $perPage = $this->resolvePerPage($request, 20);
        $currentPage = max(1, (int) $request->input('page', 1));
        $items = $all->forPage($currentPage, $perPage)->values();
        $qrCodes = new LengthAwarePaginator(
            $items,
            $all->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        if ($redirect = $this->redirectIfListPageEmpty($qrCodes, $request, 'qr-codes.index')) {
            return $redirect;
        }

        return view('qr-codes.index', compact('stats', 'qrCodes'));
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->getAllQRCodes()->values()->map(fn (array $q, int $i) => [
            $i + 1,
            $q['qr_code'],
            $q['equipment_name'],
            $q['equipment_info'],
            $q['equipment_type'],
            $q['location'] ?? '',
            $q['status'] === 'active' ? 'ใช้งาน' : 'หยุดใช้งาน',
            $q['created_at']?->format('d/m/Y H:i') ?? '',
        ]);

        return SpreadsheetExporter::download(
            ['ลำดับ', 'QR Code', 'ประเภทอุปกรณ์', 'ข้อมูลอุปกรณ์', 'รหัสประเภท', 'ตำแหน่ง', 'สถานะ', 'วันที่สร้าง'],
            $rows,
            'QR_Code_'.now()->format('Y-m-d_His').'.xlsx',
            'QR Code'
        );
    }

    public function bulkAction(Request $request): JsonResponse
    {
        $request->validate([
            'action' => 'required|in:suspend,activate,delete',
            'items' => 'required|array|min:1|max:500',
            'items.*' => 'string',
        ]);

        $action = $request->input('action');
        $processed = 0;
        $skipped = [];

        foreach ($request->input('items', []) as $token) {
            if (! is_string($token) || ! str_contains($token, ':')) {
                continue;
            }
            $label = $token;

            try {
                if ($action === 'delete') {
                    $this->deleteQrToken($token);
                    $processed++;
                } else {
                    $inactive = $action === 'suspend' ? 1 : 0;
                    [$type, $id] = explode(':', $token, 2);
                    $id = (int) $id;
                    $ok = match ($type) {
                        'vehicle' => (bool) Car::whereKey($id)->update(['inactive' => $inactive]),
                        'tank' => (bool) TankQrcode::whereKey($id)->update(['inactive' => $inactive]),
                        'printer' => (bool) Printer::whereKey($id)->update(['status' => $inactive ? 'inactive' : 'active']),
                        'scale' => (bool) Scale::whereKey($id)->update(['status' => $inactive ? 'inactive' : 'active']),
                        'inverter' => (bool) Inverter::whereKey($id)->update(['status' => $inactive ? 'inactive' : 'active']),
                        default => false,
                    };
                    if ($ok) {
                        $processed++;
                    } else {
                        $skipped[] = ['id' => $token, 'name' => $label, 'reason' => 'ไม่พบข้อมูล'];
                    }
                }
            } catch (\RuntimeException $e) {
                $skipped[] = ['id' => $token, 'name' => $label, 'reason' => $e->getMessage()];
            } catch (\Throwable) {
                $skipped[] = ['id' => $token, 'name' => $label, 'reason' => 'เกิดข้อผิดพลาด'];
            }
        }

        $verb = match ($action) {
            'suspend' => 'ระงับ',
            'activate' => 'เปิดใช้งาน',
            'delete' => 'ลบ',
            default => $action,
        };
        if ($processed === 0) {
            return $this->respondAfterListMutation(
                $request,
                'qr-codes.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                'error',
                "ไม่สามารถ{$verb}รายการที่เลือกได้"
            );
        }

        $message = "{$verb}สำเร็จ {$processed} รายการ";
        if ($skipped !== []) {
            $message .= ' · ข้าม '.count($skipped).' รายการ';
        }

        $response = $this->respondAfterListMutation(
            $request,
            'qr-codes.index',
            self::LIST_SESSION_KEY,
            self::LIST_QUERY_KEYS,
            'success',
            $message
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
     * @return array{total: int, vehicles: int, tanks: int, printers: int, scales: int, inverters: int}
     */
    private function qrCodeStats(): array
    {
        $vehicles = Car::whereNotNull('qrcode')->where('qrcode', '!=', '')->count();
        $tanks = TankQrcode::where('inactive', 0)->count();
        $printers = Printer::whereNotNull('qr_code')->where('qr_code', '!=', '')->count();
        $scales = Scale::whereNotNull('qr_code')->where('qr_code', '!=', '')->count();
        $inverters = Inverter::whereNotNull('qr_code')->where('qr_code', '!=', '')->count();

        return [
            'vehicles' => $vehicles,
            'tanks' => $tanks,
            'printers' => $printers,
            'scales' => $scales,
            'inverters' => $inverters,
            'total' => $vehicles + $tanks + $printers + $scales + $inverters,
        ];
    }

    /**
     * Get all QR codes from all equipment types
     */
    private function getAllQRCodes(): Collection
    {
        $qrCodes = collect();

        // Get vehicle QR codes
        $vehicles = Car::whereNotNull('qrcode')
            ->where('qrcode', '!=', '')
            ->select('id', 'car_no', 'brand', 'model', 'qrcode', 'inactive', 'created_at')
            ->get();

        foreach ($vehicles as $vehicle) {
            $qrCodes->push([
                'id' => $vehicle->id,
                'bulk_key' => 'vehicle:'.$vehicle->id,
                'qr_code' => $vehicle->qrcode,
                'equipment_type' => 'vehicle',
                'equipment_name' => 'รถเก็บขน',
                'equipment_info' => ($vehicle->brand ? $vehicle->brand . ' ' : '') . ($vehicle->model ? $vehicle->model : '') . ' (' . $vehicle->car_no . ')',
                'location' => 'โรงพยาบาล',
                'status' => $vehicle->inactive ? 'inactive' : 'active',
                'created_at' => $vehicle->created_at,
                'icon' => 'fas fa-truck',
                'color' => 'green'
            ]);
        }

        // Get tank QR codes
        $tanks = TankQrcode::where('inactive', 0)
            ->select('id', 'qrcode', 'tank_code', 'tank_name', 'capacity', 'created_at')
            ->get();

        foreach ($tanks as $tank) {
            $qrCodes->push([
                'id' => $tank->id,
                'bulk_key' => 'tank:'.$tank->id,
                'qr_code' => $tank->qrcode,
                'equipment_type' => 'tank',
                'equipment_name' => 'ถังขยะ',
                'equipment_info' => $tank->tank_code . ' - ' . $tank->tank_name . ($tank->capacity ? ' (' . $tank->capacity . ' ลิตร)' : ''),
                'location' => 'โรงพยาบาล',
                'status' => 'active',
                'created_at' => $tank->created_at,
                'icon' => 'fas fa-drum',
                'color' => 'blue'
            ]);
        }

        // Get printer QR codes
        $printers = Printer::whereNotNull('qr_code')
            ->where('qr_code', '!=', '')
            ->select('id', 'qr_code', 'brand', 'model', 'hospital_id', 'status', 'created_at')
            ->get();

        foreach ($printers as $printer) {
            $qrCodes->push([
                'id' => $printer->id,
                'bulk_key' => 'printer:'.$printer->id,
                'qr_code' => $printer->qr_code,
                'equipment_type' => 'printer',
                'equipment_name' => 'ปริ๊นเตอร์',
                'equipment_info' => $printer->brand . ' ' . $printer->model,
                'location' => 'โรงพยาบาล',
                'status' => $printer->status,
                'created_at' => $printer->created_at,
                'icon' => 'fas fa-print',
                'color' => 'purple'
            ]);
        }

        // Get scale QR codes
        $scales = Scale::whereNotNull('qr_code')
            ->where('qr_code', '!=', '')
            ->select('id', 'qr_code', 'brand', 'model', 'max_capacity', 'hospital_id', 'status', 'created_at')
            ->get();

        foreach ($scales as $scale) {
            $qrCodes->push([
                'id' => $scale->id,
                'bulk_key' => 'scale:'.$scale->id,
                'qr_code' => $scale->qr_code,
                'equipment_type' => 'scale',
                'equipment_name' => 'เครื่องชั่งน้ำหนัก',
                'equipment_info' => $scale->brand . ' ' . $scale->model . ' (' . $scale->max_capacity . ' กก.)',
                'location' => 'โรงพยาบาล',
                'status' => $scale->status,
                'created_at' => $scale->created_at,
                'icon' => 'fas fa-weight',
                'color' => 'orange'
            ]);
        }

        // Get inverter QR codes
        $inverters = Inverter::whereNotNull('qr_code')
            ->where('qr_code', '!=', '')
            ->select('id', 'qr_code', 'brand', 'model', 'power_rating', 'hospital_id', 'status', 'created_at')
            ->get();

        foreach ($inverters as $inverter) {
            $qrCodes->push([
                'id' => $inverter->id,
                'bulk_key' => 'inverter:'.$inverter->id,
                'qr_code' => $inverter->qr_code,
                'equipment_type' => 'inverter',
                'equipment_name' => 'เครื่องแปลงไฟ',
                'equipment_info' => $inverter->brand . ' ' . $inverter->model . ' (' . $inverter->power_rating . ' W)',
                'location' => 'โรงพยาบาล',
                'status' => $inverter->status,
                'created_at' => $inverter->created_at,
                'icon' => 'fas fa-bolt',
                'color' => 'yellow'
            ]);
        }

        // Sort by created_at desc
        return $qrCodes->sortByDesc('created_at')->values();
    }

    /**
     * Show the form for creating a new QR code.
     */
    public function create()
    {
        return view('qr-codes.create');
    }

    /**
     * Store a newly created QR code.
     */
    public function store(Request $request)
    {
        // This would handle QR code creation logic
        // For now, redirect back to index
        return redirect()->to(route('qr-codes.index', [], false))
            ->with('success', 'QR Code created successfully');
    }

    /**
     * Display the specified QR code.
     */
    public function show($id)
    {
        return view('qr-codes.show', compact('id'));
    }

    /**
     * Show the form for editing the specified QR code.
     */
    public function edit($id)
    {
        return view('qr-codes.edit', compact('id'));
    }

    /**
     * Update the specified QR code.
     */
    public function update(Request $request, $id)
    {
        // This would handle QR code update logic
        return redirect()->to(route('qr-codes.index', [], false))
            ->with('success', 'QR Code updated successfully');
    }

    /**
     * Remove the specified QR code.
     */
    public function destroy(Request $request, string $id): RedirectResponse|JsonResponse
    {
        try {
            $wasActive = $this->deleteQrByCode(urldecode($id));
            $message = $wasActive
                ? 'ระงับ QR Code เรียบร้อยแล้ว'
                : 'ลบ QR Code ออกจากระบบเรียบร้อยแล้ว';

            return $this->respondAfterListMutation(
                $request,
                'qr-codes.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                'success',
                $message
            );
        } catch (\RuntimeException $e) {
            return $this->respondAfterListMutation(
                $request,
                'qr-codes.index',
                self::LIST_SESSION_KEY,
                self::LIST_QUERY_KEYS,
                'error',
                'ไม่สามารถลบได้: '.$e->getMessage()
            );
        }
    }

    /**
     * @return array{0: string, 1: \Illuminate\Database\Eloquent\Model}
     */
    private function resolveQrToken(string $token): array
    {
        if (! str_contains($token, ':')) {
            throw new \RuntimeException('รูปแบบรายการไม่ถูกต้อง');
        }

        [$type, $id] = explode(':', $token, 2);
        $model = match ($type) {
            'vehicle' => Car::find((int) $id),
            'tank' => TankQrcode::find((int) $id),
            'printer' => Printer::find((int) $id),
            'scale' => Scale::find((int) $id),
            'inverter' => Inverter::find((int) $id),
            default => null,
        };

        if (! $model) {
            throw new \RuntimeException('ไม่พบข้อมูล');
        }

        return [$type, $model];
    }

    /**
     * @return array{0: string, 1: \Illuminate\Database\Eloquent\Model}
     */
    private function resolveQrByCode(string $code): array
    {
        $code = trim($code);
        if ($code === '') {
            throw new \RuntimeException('ไม่พบ QR Code');
        }

        $car = Car::where('qrcode', $code)->first();
        if ($car) {
            return ['vehicle', $car];
        }

        $tank = TankQrcode::where('qrcode', $code)->first();
        if ($tank) {
            return ['tank', $tank];
        }

        $printer = Printer::where('qr_code', $code)->first();
        if ($printer) {
            return ['printer', $printer];
        }

        $scale = Scale::where('qr_code', $code)->first();
        if ($scale) {
            return ['scale', $scale];
        }

        $inverter = Inverter::where('qr_code', $code)->first();
        if ($inverter) {
            return ['inverter', $inverter];
        }

        throw new \RuntimeException('ไม่พบ QR Code');
    }

    private function deleteQrToken(string $token): bool
    {
        [$type, $model] = $this->resolveQrToken($token);

        return $this->deleteQrEntry($type, $model);
    }

    private function deleteQrByCode(string $code): bool
    {
        [$type, $model] = $this->resolveQrByCode($code);

        return $this->deleteQrEntry($type, $model);
    }

    /**
     * @return bool true = เพิ่งระงับ, false = ลบถาวร/เอาออกจากรายการ QR แล้ว
     */
    private function deleteQrEntry(string $type, $model): bool
    {
        if ($this->isQrEquipmentActive($type, $model)) {
            $this->softDeactivateQrEquipment($type, $model);

            return true;
        }

        $this->permanentlyRemoveQrEquipment($type, $model);

        return false;
    }

    private function isQrEquipmentActive(string $type, $model): bool
    {
        return match ($type) {
            'vehicle', 'tank' => (int) $model->inactive === 0,
            'printer', 'scale', 'inverter' => ($model->status ?? '') === 'active',
            default => false,
        };
    }

    private function softDeactivateQrEquipment(string $type, $model): void
    {
        match ($type) {
            'vehicle' => $model->update(['inactive' => 1, 'update_by' => auth()->id()]),
            'tank' => $model->update(['inactive' => 1]),
            'printer', 'scale', 'inverter' => $model->update(['status' => 'inactive']),
            default => throw new \RuntimeException('ประเภทอุปกรณ์ไม่รองรับ'),
        };
    }

    private function permanentlyRemoveQrEquipment(string $type, $model): void
    {
        match ($type) {
            'vehicle' => $this->permanentlyRemoveVehicleQr($model),
            'tank' => $model->delete(),
            'printer', 'scale', 'inverter' => $model->delete(),
            default => throw new \RuntimeException('ประเภทอุปกรณ์ไม่รองรับ'),
        };
    }

    private function permanentlyRemoveVehicleQr(Car $car): void
    {
        if ($car->transactions()->exists()) {
            $car->update(['qrcode' => null, 'update_by' => auth()->id()]);

            return;
        }

        $car->delete();
    }
}