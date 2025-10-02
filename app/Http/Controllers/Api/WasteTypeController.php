<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\WasteType;

class WasteTypeController extends Controller
{
    /**
     * Get all waste types
     */
    public function index(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = WasteType::where('inactive', '=', 0)
                ->orderBy('waste_name', 'asc')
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
     * Save waste type data
     */
    public function saveDataWasteType(Request $request)
    {
        $id = $request->id;
        $inactive = $request->inactive;
        $waste_name = $request->waste_name;
        $note = $request->note;

        $user = $request->user();
        $created_by = $user->id;

        $success = '';
        $msg = '';

        DB::beginTransaction();
        try {
            if ($id == '') {
                $id = DB::table('tb_waste_type')->insertGetId([
                    'inactive' => $inactive,
                    'waste_name' => $waste_name,
                    'note' => $note,
                    'update_by' => $created_by,
                ]);
            } else {
                $wasteType = WasteType::find($id);
                $wasteType->inactive = $inactive;
                $wasteType->waste_name = $waste_name;
                $wasteType->note = $note;
                $wasteType->update_by = $created_by;
                $wasteType->save();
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
