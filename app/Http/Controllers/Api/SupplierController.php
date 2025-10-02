<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Supplier;

class SupplierController extends Controller
{
    /**
     * Get all suppliers
     */
    public function index(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = Supplier::where('inactive', '=', 0)
                ->orderBy('sup_name', 'asc')
                ->get();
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
     * Save supplier data
     */
    public function saveDataSupplier(Request $request)
    {
        $id = $request->id;
        $inactive = $request->inactive;
        $sup_code = $request->sup_code;
        $sup_name = $request->sup_name;

        $user = $request->user();
        $created_by = $user->id;

        $success = '';
        $msg = '';

        DB::beginTransaction();
        try {
            if ($id == '') {
                $id = DB::table('tb_supplier')->insertGetId([
                    'inactive' => $inactive,
                    'sup_code' => $sup_code,
                    'sup_name' => $sup_name,
                    'update_by' => $created_by,
                ]);
            } else {
                $supplier = Supplier::find($id);
                $supplier->inactive = $inactive;
                $supplier->sup_code = $sup_code;
                $supplier->sup_name = $sup_name;
                $supplier->update_by = $created_by;
                $supplier->save();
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
     * Get app version
     */
    public function getAppVersion()
    {
        $data = DB::select("select * from tb_appversion");
        $appver = $data[0]->version_id;
        return $appver;
    }
}
