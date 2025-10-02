<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Car;

class CarController extends Controller
{
    /**
     * Get all cars
     */
    public function index(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = Car::where('inactive', '=', 0)
                ->orderBy('car_no', 'asc')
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
     * Save car data
     */
    public function saveDataCar(Request $request)
    {
        $id = $request->id;
        $inactive = $request->inactive;
        $car_no = $request->car_no;
        $note = $request->note;
        $qrcode = $request->qrcode;
        $buy_id = $request->buy_id;
        $mile_number = $request->mile_number;
        $gen_lot = $request->gen_lot;
        $seq = $request->seq;
        $car_approve_id = $request->car_approve_id;
        $car_approve_act = $request->car_approve_act;

        $user = $request->user();
        $created_by = $user->id;

        $success = '';
        $msg = '';

        DB::beginTransaction();
        try {
            if ($id == '') {
                $id = DB::table('tb_car')->insertGetId([
                    'inactive' => $inactive,
                    'car_no' => $car_no,
                    'note' => $note,
                    'qrcode' => $qrcode,
                    'buy_id' => $buy_id,
                    'mile_number' => $mile_number,
                    'gen_lot' => $gen_lot,
                    'seq' => $seq,
                    'car_approve_id' => $car_approve_id,
                    'car_approve_act' => $car_approve_act,
                    'update_by' => $created_by,
                ]);
            } else {
                $car = Car::find($id);
                $car->inactive = $inactive;
                $car->car_no = $car_no;
                $car->note = $note;
                $car->qrcode = $qrcode;
                $car->buy_id = $buy_id;
                $car->mile_number = $mile_number;
                $car->gen_lot = $gen_lot;
                $car->seq = $seq;
                $car->car_approve_id = $car_approve_id;
                $car->car_approve_act = $car_approve_act;
                $car->update_by = $created_by;
                $car->save();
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
