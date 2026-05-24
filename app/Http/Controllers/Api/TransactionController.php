<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Transaction;
use App\Services\TransactionRefNoService;
use App\Support\TransactionRefNo;
use App\Models\TransactionDtl;
use App\Support\TransactionTables;

class TransactionController extends Controller
{
    /**
     * Add CORS headers to response
     */
    private function addCorsHeaders($response)
    {
        return $response
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-Requested-With, Accept, Origin')
            ->header('Access-Control-Allow-Credentials', 'true')
            ->header('Access-Control-Max-Age', '86400');
    }

    /**
     * Get all transactions
     */
    public function getTransactions(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        // Add CORS headers to all responses (including errors)
        $corsHeaders = [
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, POST, PUT, DELETE, OPTIONS',
            'Access-Control-Allow-Headers' => 'Content-Type, Authorization, X-Requested-With, Accept, Origin',
            'Access-Control-Allow-Credentials' => 'true'
        ];
        
        try {
            // Check if we have the required tables first
            $tablesExist = DB::select("SHOW TABLES LIKE 'tb_transaction'");
            if (empty($tablesExist)) {
                throw new \Exception("Table tb_transaction does not exist");
            }
            
            // Simple query to avoid memory issues (live + archive)
            $tx = TransactionTables::allTransactions();
            $data = DB::select("
                SELECT 
                    a.id,
                    a.ref_no as ord_id,
                    IFNULL(b.hospital_name,'') as hospital_name,
                    IFNULL(c.shot_name,'') as fac_name,
                    DATE_FORMAT(a.doc_date,'%Y-%m-%d') as ord_date,
                    'pending' as status,
                    a.hospital_id,
                    a.factory_id as fac_id,
                    a.created_by,
                    a.created_at,
                    a.updated_at
                FROM {$tx} a
                LEFT JOIN tb_hospital b ON a.hospital_id = b.id AND b.inactive = 0
                LEFT JOIN tb_factory c ON a.factory_id = c.id AND c.inactive = 0
                WHERE a.inactive = 0
                LIMIT 10
            ");
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
            
            // Return error with CORS headers
            return response()->json([
                'fnsuccess' => $success,
                'data' => $data,
                'message' => $msg,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ], 500)->withHeaders($corsHeaders);
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
        ], 200)->withHeaders($corsHeaders);
    }

    /**
     * Save transaction data
     */
    public function saveDataTransaction(Request $request)
    {
        $id = $request->id;
        $inactive = $request->inactive;
        $doc_date = $request->doc_date;
        $ref_no = $request->ref_no;
        $hospital_id = $request->hospital_id;
        $factory_id = $request->factory_id;
        $driver_id = $request->driver_id;
        $worker_id1 = $request->worker_id1;
        $worker_id2 = $request->worker_id2;
        $worker_id3 = $request->worker_id3;
        $worker_id4 = $request->worker_id4;
        $worker_id5 = $request->worker_id5;
        $car_id = $request->car_id;
        $waste_type_id = $request->waste_type_id;
        $tank_ids = $request->tank_ids;
        $note = $request->note;
        $ref_transaction_id = $request->ref_transaction_id;
        $request_edit_by = $request->request_edit_by;
        $approve_edit_by = $request->approve_edit_by;
        $edit_by = $request->edit_by;
        $new_transaction_id = $request->new_transaction_id;
        $time_in = $request->time_in;
        $time_out = $request->time_out;
        $tankcar = $request->tankcar;
        $qty = $request->qty;
        $plan_id = $request->plan_id;
        $plan_group = $request->plan_group;
        $contract_id = $request->contract_id;
        $tn_contract_id = $request->tn_contract_id;

        $user = $request->user();
        $created_by = $user->id;

        $success = '';
        $msg = '';

        DB::beginTransaction();
        try {
            if ($id == '') {
                $id = DB::table('tb_transaction')->insertGetId([
                    'inactive' => $inactive,
                    'doc_date' => $doc_date,
                    'ref_no' => $ref_no,
                    'hospital_id' => $hospital_id,
                    'factory_id' => $factory_id,
                    'driver_id' => $driver_id,
                    'worker_id1' => $worker_id1,
                    'worker_id2' => $worker_id2,
                    'worker_id3' => $worker_id3,
                    'worker_id4' => $worker_id4,
                    'worker_id5' => $worker_id5,
                    'car_id' => $car_id,
                    'waste_type_id' => $waste_type_id,
                    'tank_ids' => $tank_ids,
                    'note' => $note,
                    'ref_transaction_id' => $ref_transaction_id,
                    'created_by' => $created_by,
                    'request_edit_by' => $request_edit_by,
                    'approve_edit_by' => $approve_edit_by,
                    'edit_by' => $edit_by,
                    'new_transaction_id' => $new_transaction_id,
                    'time_in' => $time_in,
                    'time_out' => $time_out,
                    'tankcar' => $tankcar,
                    'qty' => $qty,
                    'plan_id' => $plan_id,
                    'plan_group' => $plan_group,
                    'contract_id' => $contract_id,
                    'tn_contract_id' => $tn_contract_id,
                    'update_by' => $created_by,
                ]);
                $created = Transaction::query()->find($id);
                if ($created) {
                    app(TransactionRefNoService::class)->assignIfEmpty($created);
                    $id = $created->id;
                }
            } else {
                $transaction = Transaction::find($id);
                $transaction->inactive = $inactive;
                $transaction->doc_date = $doc_date;
                $transaction->ref_no = $ref_no;
                $transaction->hospital_id = $hospital_id;
                $transaction->factory_id = $factory_id;
                $transaction->driver_id = $driver_id;
                $transaction->worker_id1 = $worker_id1;
                $transaction->worker_id2 = $worker_id2;
                $transaction->worker_id3 = $worker_id3;
                $transaction->worker_id4 = $worker_id4;
                $transaction->worker_id5 = $worker_id5;
                $transaction->car_id = $car_id;
                $transaction->waste_type_id = $waste_type_id;
                $transaction->tank_ids = $tank_ids;
                $transaction->note = $note;
                $transaction->ref_transaction_id = $ref_transaction_id;
                $transaction->request_edit_by = $request_edit_by;
                $transaction->approve_edit_by = $approve_edit_by;
                $transaction->edit_by = $edit_by;
                $transaction->new_transaction_id = $new_transaction_id;
                $transaction->time_in = $time_in;
                $transaction->time_out = $time_out;
                $transaction->tankcar = $tankcar;
                $transaction->qty = $qty;
                $transaction->plan_id = $plan_id;
                $transaction->plan_group = $plan_group;
                $transaction->contract_id = $contract_id;
                $transaction->tn_contract_id = $tn_contract_id;
                $transaction->update_by = $created_by;
                $transaction->save();
                if (trim((string) ($transaction->ref_no ?? '')) === '') {
                    app(TransactionRefNoService::class)->assignIfEmpty($transaction);
                }
            }
            DB::commit();
            $msg = 'update completed.';
            $success = 'true';
        } catch (\Throwable $e) {
            DB::rollback();
            $msg = 'error!!! ' . $e;
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'msg' => $msg,
            'id' => $id,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get transactions by day
     */
    public function getTransactionsByDAY(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $date = $request->date;
            $tbl = TransactionTables::allTransactions();
            $data = DB::select("
                SELECT * FROM {$tbl}
                WHERE doc_date = ? AND inactive = 0
            ", [$date]);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Save data transaction action
     */
    public function saveDataTransactionAction(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            // Implementation for saving transaction action
            $msg = 'Transaction action saved successfully';
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get cars
     */
    public function cars(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = DB::select("
                SELECT id, car_no, note
                FROM tb_car
                WHERE inactive = 0
            ");
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Get transactions detail
     */
    public function getTransactionsDetail(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $transactionId = $request->transaction_id;
            $data = DB::select("
                SELECT * FROM tb_transaction_dtl
                WHERE transaction_id = ? AND inactive = 0
            ", [$transactionId]);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Prepare data
     */
    public function prepareData(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = [
                'hospitals' => DB::select("SELECT id, hospital_name FROM tb_hospital WHERE inactive = 0"),
                'factories' => DB::select("SELECT id, shot_name FROM tb_factory WHERE inactive = 0"),
                'users' => DB::select("SELECT id, full_name FROM tb_user WHERE inactive = 0"),
                'cars' => DB::select("SELECT id, car_no FROM tb_car WHERE inactive = 0"),
                'waste_types' => DB::select("SELECT id, waste_name FROM tb_waste_type WHERE inactive = 0"),
            ];
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    /**
     * Search transactions for suggestions
     */
    public function searchTransactions(Request $request)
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
            
            $tx = TransactionTables::allTransactions();
            $transactions = DB::table($tx)
                ->select('id', 'ref_no')
                ->where('inactive', 0)
                ->where(function ($q) use ($query) {
                    $q->where('ref_no', 'like', "%{$query}%")
                        ->orWhere('id', 'like', "%{$query}%");
                })
                ->orderByDesc('id')
                ->limit((int) $limit)
                ->get()
                ->map(fn ($row) => [
                    'id' => $row->id,
                    'ref_no' => $row->ref_no,
                    'display_ref_no' => TransactionRefNo::display($row->ref_no, $row->id),
                ])
                ->all();
            
            // Transform data for frontend
            $data = array_map(function (array $transaction) {
                return [
                    'id' => $transaction['id'],
                    'ref_no' => $transaction['ref_no'],
                    'display_ref_no' => $transaction['display_ref_no'],
                    'type' => 'transaction',
                ];
            }, $transactions);
            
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

    /**
     * Get app version
     */
    public function getAppVersion()
    {
        try {
            $data = DB::select("select * from tb_appversion");
            return $data[0]->version_id ?? '1.0.0';
        } catch (\Throwable $e) {
            return '1.0.0';
        }
    }
}
