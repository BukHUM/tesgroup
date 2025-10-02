<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Car;
use App\Models\TankQrcode;
use App\Models\Printer;
use App\Models\Scale;
use App\Models\Inverter;
use Illuminate\Support\Facades\DB;

class QrCodeController extends Controller
{
    /**
     * Display a listing of QR codes.
     */
    public function index()
    {
        // Calculate stats from actual data
        $stats = [
            'total' => $this->getTotalQRCodes(),
            'vehicles' => Car::whereNotNull('qrcode')->where('qrcode', '!=', '')->count(),
            'tanks' => TankQrcode::where('inactive', 0)->count(),
            'printers' => Printer::whereNotNull('qr_code')->where('qr_code', '!=', '')->count(),
            'scales' => Scale::whereNotNull('qr_code')->where('qr_code', '!=', '')->count(),
            'inverters' => Inverter::whereNotNull('qr_code')->where('qr_code', '!=', '')->count(),
        ];

        // Get actual QR code data
        $qrCodes = $this->getAllQRCodes();

        return view('qr-codes.index', compact('stats', 'qrCodes'));
    }

    /**
     * Get total QR codes count
     */
    private function getTotalQRCodes()
    {
        $vehicleCount = Car::whereNotNull('qrcode')->where('qrcode', '!=', '')->count();
        $tankCount = TankQrcode::where('inactive', 0)->count();
        $printerCount = Printer::whereNotNull('qr_code')->where('qr_code', '!=', '')->count();
        $scaleCount = Scale::whereNotNull('qr_code')->where('qr_code', '!=', '')->count();
        $inverterCount = Inverter::whereNotNull('qr_code')->where('qr_code', '!=', '')->count();

        return $vehicleCount + $tankCount + $printerCount + $scaleCount + $inverterCount;
    }

    /**
     * Get all QR codes from all equipment types
     */
    private function getAllQRCodes()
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
        return redirect()->route('qr-codes.index')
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
        return redirect()->route('qr-codes.index')
            ->with('success', 'QR Code updated successfully');
    }

    /**
     * Remove the specified QR code.
     */
    public function destroy($id)
    {
        // This would handle QR code deletion logic
        return redirect()->route('qr-codes.index')
            ->with('success', 'QR Code deleted successfully');
    }
}