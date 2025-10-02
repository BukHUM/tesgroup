<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\TransactionDtl;
use App\Models\Hospital;
use App\Models\Factory;
use App\Models\WasteType;
use App\Models\User;
use App\Models\Car;
use App\Services\TransactionPerformanceService;
use App\Http\Controllers\NotificationController;

class TransactionController extends Controller
{
    protected $performanceService;

    public function __construct(TransactionPerformanceService $performanceService)
    {
        $this->performanceService = $performanceService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // Default to today's date if no date filter is provided, but allow empty dates for search
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        
        // If no dates provided, use today as default
        if (!$startDate) {
            $startDate = now()->format('Y-m-d');
        }
        if (!$endDate) {
            $endDate = now()->format('Y-m-d');
        }
        
        // Optimize query with selective loading and proper indexing
        $query = Transaction::select([
            'id', 'ref_no', 'doc_date', 'hospital_id', 'factory_id', 'waste_type_id',
            'time_in', 'time_out', 'inactive', 'qty', 'note', 'created_at'
        ])->with([
            'hospital:id,hospital_name',
            'factory:id,full_name', 
            'wasteType:id,waste_name',
            'details' => function($query) {
                $query->select('id', 'transaction_id', 'tank_waste_weight', 'inactive')
                      ->where('inactive', 0)
                      ->whereNull('delete_at');
            }
        ]);

        // Filter by date range - show transactions between start and end date
        // Skip date filter if search is provided (to show all dates)
        if (!$request->filled('search')) {
            $query->whereBetween('doc_date', [$startDate, $endDate]);
        }

        // Search functionality with optimized queries
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('ref_no', 'like', "%{$search}%")
                  ->orWhere('id', 'like', "%{$search}%")
                  ->orWhereRaw("CONCAT('TN-', LPAD(id, 8, '0')) LIKE ?", ["%{$search}%"])
                  ->orWhere('note', 'like', "%{$search}%")
                  ->orWhereHas('hospital', function($q) use ($search) {
                      $q->where('hospital_name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('factory', function($q) use ($search) {
                      $q->where('full_name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('wasteType', function($q) use ($search) {
                      $q->where('waste_name', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by status with optimized index usage
        if ($request->filled('status')) {
            $status = $request->status;
            if ($status === 'pending') {
                $query->where('inactive', 0)->whereNull('time_in');
            } elseif ($status === 'in_progress') {
                $query->where('inactive', 0)->whereNotNull('time_in')->whereNull('time_out');
            } elseif ($status === 'completed') {
                // ใช้ time_out เป็นตัวกำหนดว่าเสร็จสิ้น
                $query->where('inactive', 0)->whereNotNull('time_out');
            } elseif ($status === 'overdue') {
                // รายการคงค้าง: วันที่ผ่านมาแล้วแต่ยังไม่เสร็จ
                $query->where('inactive', 0)
                      ->whereNull('time_out')
                      ->where('doc_date', '<', now()->format('Y-m-d'));
            } elseif ($status === 'cancelled') {
                $query->where('inactive', 1);
            }
        }

        // Filter by waste type
        if ($request->filled('waste_type')) {
            $query->where('waste_type_id', $request->waste_type);
        }

        // Filter by hospital
        if ($request->filled('hospital_id')) {
            $query->where('hospital_id', $request->hospital_id);
        }

        // Filter by factory
        if ($request->filled('factory_id')) {
            $query->where('factory_id', $request->factory_id);
        }

        // Order by created_at desc for better performance with index
        $transactions = $query->orderBy('created_at', 'desc')->paginate(15);
        
        // Use performance service for optimized data
        $stats = $this->performanceService->getStats();
        $hospitals = $this->performanceService->getHospitals();
        $factories = $this->performanceService->getFactories();
        $wasteTypes = $this->performanceService->getWasteTypes();
        $cars = $this->performanceService->getCars();

        return view('transactions.index', compact('transactions', 'stats', 'hospitals', 'factories', 'wasteTypes', 'cars', 'startDate', 'endDate', 'request'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Use cached data for better performance
        $hospitals = cache()->remember('hospitals_active', 300, function() {
            return Hospital::active()
                ->select('id', 'hospital_name')
                ->orderBy('hospital_name', 'asc')
                ->get()
                ->map(function($hospital) {
                    return [
                        'id' => $hospital->id,
                        'hospital_name' => $hospital->hospital_name
                    ];
                });
        });
        
        $factories = Factory::active()->select('id', 'full_name')->orderBy('full_name', 'asc')->get();
        
        $wasteTypes = WasteType::active()->select('id', 'waste_name')->orderBy('waste_name', 'asc')->get();
        
        $users = User::active()->select('id', 'full_name', 'user_level', 'uname', 'user_code')->orderBy('full_name', 'asc')->get();
        
        $cars = Car::active()->select('id', 'car_no')->orderBy('car_no', 'asc')->get();

        return view('transactions.create', compact('hospitals', 'factories', 'wasteTypes', 'users', 'cars'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'doc_date' => 'required|date',
            'hospital_id' => 'required|exists:tb_hospital,id',
            'factory_id' => 'required|exists:tb_factory,id',
            'driver_id' => 'required|exists:tb_user,id',
            'waste_type_id' => 'required|exists:tb_waste_type,id',
            'tankcar' => 'required|in:N,Y,X',
            'qty' => 'nullable|integer|min:0',
            'note' => 'nullable|string|max:255',
            'plan_id' => 'nullable|integer',
            'plan_group' => 'nullable|string|max:20',
            'contract_id' => 'nullable|integer',
            'tn_contract_id' => 'nullable|integer',
        ]);

        $transaction = Transaction::create([
            'doc_date' => $request->doc_date,
            'ref_no' => $request->ref_no,
            'hospital_id' => $request->hospital_id,
            'factory_id' => $request->factory_id,
            'driver_id' => $request->driver_id,
            'worker_id1' => $request->worker_id1,
            'worker_id2' => $request->worker_id2,
            'worker_id3' => $request->worker_id3,
            'worker_id4' => $request->worker_id4,
            'worker_id5' => $request->worker_id5,
            'car_id' => $request->car_id ?? 0,
            'waste_type_id' => $request->waste_type_id,
            'tank_ids' => $request->tank_ids,
            'note' => $request->note,
            'created_by' => auth()->id(),
            'time_in' => $request->time_in,
            'time_out' => $request->time_out,
            'tankcar' => $request->tankcar,
            'qty' => $request->qty ?? 0,
            'plan_id' => $request->plan_id,
            'plan_group' => $request->plan_group,
            'contract_id' => $request->contract_id,
            'tn_contract_id' => $request->tn_contract_id,
        ]);

        // Create transaction details if provided
        if ($request->has('details') && is_array($request->details)) {
            foreach ($request->details as $index => $detail) {
                if (!empty($detail['waste_type_id']) && !empty($detail['qr_id'])) {
                    TransactionDtl::create([
                        'transaction_id' => $transaction->id,
                        'seq' => $index + 1,
                        'waste_type_id' => $detail['waste_type_id'],
                        'qr_id' => $detail['qr_id'],
                        'tank_weight' => $detail['tank_weight'] ?? 0,
                        'waste_weight' => $detail['waste_weight'] ?? 0,
                        'tank_waste_weight' => ($detail['tank_weight'] ?? 0) + ($detail['waste_weight'] ?? 0),
                        'qrcode' => $detail['qrcode'] ?? null,
                        'is_scan' => $detail['is_scan'] ?? 'N',
                        'update_by' => auth()->id(),
                    ]);
                }
            }
        }

        // Create notification for new transaction
        $hospital = Hospital::find($transaction->hospital_id);
        $factory = Factory::find($transaction->factory_id);
        
        NotificationController::createGlobalNotification(
            'transaction_created',
            'รายการใหม่ถูกสร้าง',
            "รายการขนส่ง #{$transaction->ref_no} จาก {$hospital->hospital_name} ไป {$factory->full_name}",
            [
                'transaction_id' => $transaction->id,
                'ref_no' => $transaction->ref_no,
                'hospital_name' => $hospital->hospital_name,
                'factory_name' => $factory->full_name
            ]
        );

        return redirect()->route('transactions.index')->with('success', 'เพิ่มรายการเรียบร้อยแล้ว');
    }

    /**
     * Display the specified resource.
     */
    public function show(Transaction $transaction)
    {
        // Optimize loading with selective fields and relationships
        $transaction->load([
            'hospital:id,hospital_name',
            'factory:id,full_name',
            'wasteType:id,waste_name',
            'driver:id,full_name',
            'car:id,car_no',
            'worker1:id,full_name',
            'worker2:id,full_name', 
            'worker3:id,full_name',
            'worker4:id,full_name',
            'worker5:id,full_name',
            'details' => function($query) {
                $query->select('id', 'transaction_id', 'seq', 'waste_type_id', 'qr_id', 
                             'tank_weight', 'waste_weight', 'tank_waste_weight', 
                             'qrcode', 'is_scan', 'inactive')
                      ->where('inactive', 0)
                      ->whereNull('delete_at')
                      ->with('wasteType:id,waste_name')
                      ->orderBy('seq');
            },
        ]);
        
        return view('transactions.show', compact('transaction'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Transaction $transaction)
    {
        // Use cached data for better performance
        $hospitals = cache()->remember('hospitals_active', 300, function() {
            return Hospital::active()
                ->select('id', 'hospital_name')
                ->orderBy('hospital_name', 'asc')
                ->get()
                ->map(function($hospital) {
                    return [
                        'id' => $hospital->id,
                        'hospital_name' => $hospital->hospital_name
                    ];
                });
        });
        
        $factories = Factory::active()->select('id', 'full_name')->orderBy('full_name', 'asc')->get();
        
        $wasteTypes = WasteType::active()->select('id', 'waste_name')->orderBy('waste_name', 'asc')->get();
        
        $users = User::active()->select('id', 'full_name', 'user_level', 'uname', 'user_code')->orderBy('full_name', 'asc')->get();
        
        $cars = Car::active()->select('id', 'car_no')->orderBy('car_no', 'asc')->get();

        return view('transactions.edit', compact('transaction', 'hospitals', 'factories', 'wasteTypes', 'users', 'cars'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Transaction $transaction)
    {
        $request->validate([
            'doc_date' => 'required|date',
            'hospital_id' => 'required|exists:tb_hospital,id',
            'factory_id' => 'required|exists:tb_factory,id',
            'driver_id' => 'required|exists:tb_user,id',
            'waste_type_id' => 'required|exists:tb_waste_type,id',
            'tankcar' => 'required|in:N,Y,X',
            'qty' => 'nullable|integer|min:0',
            'note' => 'nullable|string|max:255',
            'plan_id' => 'nullable|integer',
            'plan_group' => 'nullable|string|max:20',
            'contract_id' => 'nullable|integer',
            'tn_contract_id' => 'nullable|integer',
        ]);

        // Check if time_out was just added (transaction completed)
        $wasCompleted = $transaction->time_out;
        
        $transaction->update([
            'doc_date' => $request->doc_date,
            'ref_no' => $request->ref_no,
            'hospital_id' => $request->hospital_id,
            'factory_id' => $request->factory_id,
            'driver_id' => $request->driver_id,
            'worker_id1' => $request->worker_id1,
            'worker_id2' => $request->worker_id2,
            'worker_id3' => $request->worker_id3,
            'worker_id4' => $request->worker_id4,
            'worker_id5' => $request->worker_id5,
            'car_id' => $request->car_id ?? 0,
            'waste_type_id' => $request->waste_type_id,
            'tank_ids' => $request->tank_ids,
            'note' => $request->note,
            'time_in' => $request->time_in,
            'time_out' => $request->time_out,
            'tankcar' => $request->tankcar,
            'qty' => $request->qty ?? 0,
            'plan_id' => $request->plan_id,
            'plan_group' => $request->plan_group,
            'contract_id' => $request->contract_id,
            'tn_contract_id' => $request->tn_contract_id,
            'update_by' => auth()->id(),
        ]);

        // Create notification if transaction was just completed
        if (!$wasCompleted && $request->time_out) {
            $hospital = Hospital::find($transaction->hospital_id);
            $factory = Factory::find($transaction->factory_id);
            $driver = User::find($transaction->driver_id);
            
            NotificationController::createGlobalNotification(
                'transaction_completed',
                'รายการเสร็จสิ้น (Admin)',
                "รายการ #{$transaction->ref_no} จาก {$hospital->hospital_name} เสร็จสิ้นแล้ว โดย Admin",
                [
                    'transaction_id' => $transaction->id,
                    'ref_no' => $transaction->ref_no,
                    'hospital_name' => $hospital->hospital_name,
                    'factory_name' => $factory->full_name,
                    'driver_name' => $driver->full_name,
                    'completed_at' => now()->format('Y-m-d H:i:s'),
                    'completed_by' => 'admin'
                ]
            );
        }

        return redirect()->route('transactions.index')->with('success', 'อัปเดตรายการเรียบร้อยแล้ว');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Transaction $transaction)
    {
        $transaction->delete();
        return redirect()->route('transactions.index')->with('success', 'ลบรายการเรียบร้อยแล้ว');
    }

    /**
     * Request edit approval
     */
    public function requestEdit(Request $request, Transaction $transaction)
    {
        $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        $transaction->update([
            'request_edit_by' => auth()->id(),
            'note' => $request->reason,
        ]);

        return redirect()->route('transactions.show', $transaction)->with('success', 'ส่งคำขอแก้ไขข้อมูลเรียบร้อยแล้ว');
    }

    /**
     * Approve edit request
     */
    public function approveEdit(Request $request, Transaction $transaction)
    {
        $request->validate([
            'approve_note' => 'nullable|string|max:500',
        ]);

        $transaction->update([
            'approve_edit_by' => auth()->id(),
            'note' => $request->approve_note ?? $transaction->note,
        ]);

        return redirect()->route('transactions.show', $transaction)->with('success', 'อนุมัติการแก้ไขข้อมูลเรียบร้อยแล้ว');
    }

    /**
     * Complete edit
     */
    public function completeEdit(Request $request, Transaction $transaction)
    {
        $request->validate([
            'doc_date' => 'required|date',
            'hospital_id' => 'required|exists:tb_hospital,id',
            'factory_id' => 'required|exists:tb_factory,id',
            'driver_id' => 'required|exists:tb_user,id',
            'waste_type_id' => 'required|exists:tb_waste_type,id',
            'tankcar' => 'required|in:N,Y,X',
            'qty' => 'nullable|integer|min:0',
            'note' => 'nullable|string|max:255',
            'plan_id' => 'nullable|integer',
            'plan_group' => 'nullable|string|max:20',
            'contract_id' => 'nullable|integer',
            'tn_contract_id' => 'nullable|integer',
        ]);

        $transaction->update([
            'doc_date' => $request->doc_date,
            'ref_no' => $request->ref_no,
            'hospital_id' => $request->hospital_id,
            'factory_id' => $request->factory_id,
            'driver_id' => $request->driver_id,
            'worker_id1' => $request->worker_id1,
            'worker_id2' => $request->worker_id2,
            'worker_id3' => $request->worker_id3,
            'worker_id4' => $request->worker_id4,
            'worker_id5' => $request->worker_id5,
            'car_id' => $request->car_id ?? 0,
            'waste_type_id' => $request->waste_type_id,
            'tank_ids' => $request->tank_ids,
            'note' => $request->note,
            'time_in' => $request->time_in,
            'time_out' => $request->time_out,
            'tankcar' => $request->tankcar,
            'qty' => $request->qty ?? 0,
            'plan_id' => $request->plan_id,
            'plan_group' => $request->plan_group,
            'contract_id' => $request->contract_id,
            'tn_contract_id' => $request->tn_contract_id,
            'edit_by' => auth()->id(),
            'update_by' => auth()->id(),
        ]);

        return redirect()->route('transactions.show', $transaction)->with('success', 'แก้ไขข้อมูลเรียบร้อยแล้ว');
    }

    /**
     * Add transaction detail
     */
    public function addDetail(Request $request, Transaction $transaction)
    {
        $request->validate([
            'waste_type_id' => 'required|exists:tb_waste_type,id',
            'qr_id' => 'required|integer',
            'tank_weight' => 'required|numeric|min:0',
            'waste_weight' => 'required|numeric|min:0',
            'qrcode' => 'nullable|string|max:50',
        ]);

        $detail = TransactionDtl::create([
            'transaction_id' => $transaction->id,
            'seq' => $transaction->details()->count() + 1,
            'waste_type_id' => $request->waste_type_id,
            'qr_id' => $request->qr_id,
            'tank_weight' => $request->tank_weight,
            'waste_weight' => $request->waste_weight,
            'tank_waste_weight' => $request->tank_weight + $request->waste_weight,
            'qrcode' => $request->qrcode,
            'is_scan' => 'N',
            'update_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'detail' => $detail,
            'message' => 'เพิ่มรายละเอียดเรียบร้อยแล้ว'
        ]);
    }

    /**
     * Update transaction detail
     */
    public function updateDetail(Request $request, Transaction $transaction, TransactionDtl $detail)
    {
        $request->validate([
            'waste_type_id' => 'required|exists:tb_waste_type,id',
            'qr_id' => 'required|integer',
            'tank_weight' => 'required|numeric|min:0',
            'waste_weight' => 'required|numeric|min:0',
            'qrcode' => 'nullable|string|max:50',
            'is_scan' => 'nullable|in:Y,N',
        ]);

        $detail->update([
            'waste_type_id' => $request->waste_type_id,
            'qr_id' => $request->qr_id,
            'tank_weight' => $request->tank_weight,
            'waste_weight' => $request->waste_weight,
            'tank_waste_weight' => $request->tank_weight + $request->waste_weight,
            'qrcode' => $request->qrcode,
            'is_scan' => $request->is_scan ?? 'N',
            'update_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'detail' => $detail,
            'message' => 'อัปเดตรายละเอียดเรียบร้อยแล้ว'
        ]);
    }

    /**
     * Delete transaction detail
     */
    public function deleteDetail(Transaction $transaction, TransactionDtl $detail)
    {
        $detail->update(['delete_at' => now()]);

        return response()->json([
            'success' => true,
            'message' => 'ลบรายละเอียดเรียบร้อยแล้ว'
        ]);
    }

    /**
     * Add signature to transaction
     */
    public function addSignature(Request $request, Transaction $transaction)
    {
        $request->validate([
            'sign_image' => 'required|string|max:25',
            'sign_name' => 'required|string|max:50',
            'latitude' => 'nullable|string|max:25',
            'longitude' => 'nullable|string|max:25',
            'chk_address' => 'nullable|string',
        ]);

        $signature = \App\Models\TransactionSign::create([
            'transaction_id' => $transaction->id,
            'seq' => $transaction->signatures()->count() + 1,
            'sign_image' => $request->sign_image,
            'sign_name' => $request->sign_name,
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'chk_address' => $request->chk_address,
            'update_by' => auth()->id(),
        ]);

        return response()->json([
            'success' => true,
            'signature' => $signature,
            'message' => 'เพิ่มลายเซ็นต์เรียบร้อยแล้ว'
        ]);
    }

    /**
     * Search for transactions (AJAX)
     */
    public function search(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $query = $request->get('q', '');
            $limit = $request->get('limit', 50);
            
            if (strlen($query) < 2) {
                return response()->json([
                    'fnsuccess' => $success,
                    'data' => [],
                    'message' => 'Query too short',
                ], 200);
            }
            
            // Search transactions by ref_no or id using Eloquent
            $transactions = Transaction::select('id', 'ref_no')
                ->where('inactive', 0)
                ->where(function($q) use ($query) {
                    $q->where('ref_no', 'LIKE', "%{$query}%")
                      ->orWhere('id', 'LIKE', "%{$query}%")
                      ->orWhereRaw("CONCAT('TN-', LPAD(id, 8, '0')) LIKE ?", ["%{$query}%"]);
                })
                ->orderBy('id', 'desc')
                ->limit($limit)
                ->get();
            
            // Transform data for frontend
            $data = $transactions->map(function($transaction) {
                $displayRefNo = $transaction->ref_no ?? 'TN-' . str_pad($transaction->id, 8, '0', STR_PAD_LEFT);
                
                return [
                    'id' => $transaction->id,
                    'ref_no' => $transaction->ref_no,
                    'display_ref_no' => $displayRefNo,
                    'type' => 'transaction'
                ];
            });
            
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
        ], 200);
    }
}
