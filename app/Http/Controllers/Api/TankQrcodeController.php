<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\TankQrcode;

class TankQrcodeController extends Controller
{
    /**
     * Get all tank qrcodes
     */
    public function index(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = TankQrcode::where('inactive', '=', 0)
                ->orderBy('qrcode', 'asc')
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
     * Save tank qrcode data
     */
    public function saveDataTankQrcode(Request $request)
    {
        $id = $request->id;
        $inactive = $request->inactive;
        $tank_weight = $request->tank_weight;
        $qrcode = $request->qrcode;
        $buy_id = $request->buy_id;
        $gen_lot = $request->gen_lot;
        $seq = $request->seq;
        $hospital_id = $request->hospital_id;
        $status = $request->status;
        $onsite = $request->onsite;
        $number = $request->number;
        $tag_company_name = $request->tag_company_name;

        $user = $request->user();
        $created_by = $user->id;

        $success = '';
        $msg = '';

        DB::beginTransaction();
        try {
            if ($id == '') {
                $id = DB::table('tb_tank_qrcde')->insertGetId([
                    'inactive' => $inactive,
                    'tank_weight' => $tank_weight,
                    'qrcode' => $qrcode,
                    'buy_id' => $buy_id,
                    'gen_lot' => $gen_lot,
                    'seq' => $seq,
                    'hospital_id' => $hospital_id,
                    'status' => $status,
                    'onsite' => $onsite,
                    'number' => $number,
                    'tag_company_name' => $tag_company_name,
                    'update_by' => $created_by,
                ]);
            } else {
                $tankQrcode = TankQrcode::find($id);
                $tankQrcode->inactive = $inactive;
                $tankQrcode->tank_weight = $tank_weight;
                $tankQrcode->qrcode = $qrcode;
                $tankQrcode->buy_id = $buy_id;
                $tankQrcode->gen_lot = $gen_lot;
                $tankQrcode->seq = $seq;
                $tankQrcode->hospital_id = $hospital_id;
                $tankQrcode->status = $status;
                $tankQrcode->onsite = $onsite;
                $tankQrcode->number = $number;
                $tankQrcode->tag_company_name = $tag_company_name;
                $tankQrcode->update_by = $created_by;
                $tankQrcode->save();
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
