<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Hospital;
use App\Models\HospitalContract;
use App\Models\TransactionContract;

class HospitalController extends Controller
{
    /**
     * Get all hospitals
     */
    public function index(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = DB::select("
                select		
                a.id
               ,a.inactive
               ,a.hospital_name
               ,a.tel
               ,a.time_in
               ,a.time_out
               ,a.latitude
               ,a.longitude
               ,a.email011
               ,a.email012
               ,a.email02
               ,a.email03
               ,a.email04
               ,a.email05
               ,a.zone_id
               ,a.hospital_code
               ,a.hospital_type
               ,a.payment_type1
               ,a.payment_type2
               ,a.payment_type3
               ,a.note
               ,IFNULL(b.parent_zone_name,'') as parent_zone_name
               ,updated_at
               ,update_by
                from		tb_hospital a
                left join	tb_parent_zone b on a.parent_zone_id = b.id and b.inactive = 0
                where		a.inactive = 0            
            ");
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
     * Get hospital types
     */
    public function getHospitalType(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';

        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('tb_hospital_type')) {
                $data = \App\Models\HospitalType::active()
                    ->orderBy('type_name')
                    ->get(['type_name as hospital_type']);
            } else {
                $data = Hospital::select('hospital_type')
                    ->where('inactive', '=', 0)
                    ->where('hospital_type', '<>', '')
                    ->orderBy('hospital_type', 'asc')
                    ->groupBy('hospital_type')
                    ->get();
            }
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
     * Get hospital contracts
     */
    public function getHospitalContract(Request $request)
    {
        $user = $request->user();
        $created_by = $user->id;

        $hos_id = $request->hos_id;
        $data = [];
        $msg = '';
        $success = 'true';

        try {
            $data = DB::select("
                select
                        id,
                        contract_no,
                        hos_id,
                        weight,
                        start_weight,
                        note,
                        format(start_date,'yyyy-MM-dd') as start_date,
                        format(end_date,'yyyy-MM-dd') as end_date,
                        limit_month_kg,
                        alert_weight,
                        alert_day,
                        format(alert_at,'yyyy-MM-dd') as alert_at,
                        inactive,
                        gen_from_date,
                        gen_to_date,
                        driver_id,
                        worker_id1,
                        worker_id2,
                        worker_id3,
                        worker_id4,
                        worker_id5,
                        car_id,
                        waste_type_id,
                        factory_id,
                        time_in,
                        time_out,
                        arr_chk,
                        completed,
                        warning,
                        tank_ids,
                        qty,
                        tankcar
                from    tb_hospital_contract 
                where   inactive = 0 and hos_id = ? 
                order by id desc
            ", [$hos_id]);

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
     * Get all zone IDs
     */
    public function getAllZoneId(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';

        try {
            $sql = "
                select			distinct zone_id
                from			tb_hospital
                where			inactive = 0
                                and zone_id not in ('') and zone_id is not null
                order by		zone_id            
            ";
            $data = DB::select($sql);
        } catch (\Throwable $e) {
            $msg = $e->getMessage();
            $success = 'false';
            $data = [];
        }

        return response()->json([
            'fnsuccess' => $success,
            'data' => $data,
            'message' => $msg,
        ], 200);
    }

    /**
     * Get payment types
     */
    public function getPaymentType(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';

        try {
            $payment2 = Hospital::select('payment_type2 as payment_type')
                ->where('inactive', '=', 0)
                ->where('payment_type2', '<>', '')
                ->orderBy('payment_type2', 'asc')
                ->groupBy('payment_type2');
            $payment3 = Hospital::select('payment_type3 as payment_type')
                ->where('inactive', '=', 0)
                ->where('payment_type3', '<>', '')
                ->orderBy('payment_type3', 'asc')
                ->groupBy('payment_type3');
            
            $data = Hospital::select('payment_type1 as payment_type')
                ->where('inactive', '=', 0)
                ->where('payment_type1', '<>', '')
                ->orderBy('payment_type1', 'asc')
                ->groupBy('payment_type1')
                ->union($payment2)
                ->union($payment3)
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
     * Save hospital data
     */
    public function saveDataHospital(Request $request)
    {
        $user = $request->user();
        $created_by = $user->id;

        $id = $request->id;
        $inactive = $request->inactive;
        $hospital_name = $request->hospital_name;
        $tel = $request->tel;
        $latitude = $request->latitude;
        $longitude = $request->longitude;
        $email011 = $request->email011;
        $email012 = $request->email012;
        $email02 = $request->email02;
        $email03 = $request->email03;
        $email04 = $request->email04;
        $email05 = $request->email05;
        $zone_id = $request->zone_id;
        $hospital_code = $request->hospital_code;
        $hospital_type = $request->hospital_type;
        $payment_type1 = $request->payment_type1;
        $payment_type2 = $request->payment_type2;
        $payment_type3 = $request->payment_type3;
        $note = $request->note;
        $parent_zone_id = $request->parent_zone_id;

        $success = '';
        $msg = '';

        DB::beginTransaction();
        try {
            if ($id == '') {
                $id = DB::table('tb_hospital')->insertGetId([
                    'inactive' => $inactive,
                    'hospital_name' => $hospital_name,
                    'tel' => $tel,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'email011' => $email011,
                    'email012' => $email012,
                    'email02' => $email02,
                    'email03' => $email03,
                    'email04' => $email04,
                    'email05' => $email05,
                    'zone_id' => $zone_id,
                    'hospital_code' => $hospital_code,
                    'hospital_type' => $hospital_type,
                    'payment_type1' => $payment_type1,
                    'payment_type2' => $payment_type2,
                    'payment_type3' => $payment_type3,
                    'note' => $note,
                    'parent_zone_id' => $parent_zone_id,
                    'created_by' => $created_by,
                ]);
            } else {
                $hospital = Hospital::find($id);
                $hospital->inactive = $inactive;
                $hospital->hospital_name = $hospital_name;
                $hospital->tel = $tel;
                $hospital->latitude = $latitude;
                $hospital->longitude = $longitude;
                $hospital->email011 = $email011;
                $hospital->email012 = $email012;
                $hospital->email02 = $email02;
                $hospital->email03 = $email03;
                $hospital->email04 = $email04;
                $hospital->email05 = $email05;
                $hospital->zone_id = $zone_id;
                $hospital->hospital_code = $hospital_code;
                $hospital->hospital_type = $hospital_type;
                $hospital->payment_type1 = $payment_type1;
                $hospital->payment_type2 = $payment_type2;
                $hospital->payment_type3 = $payment_type3;
                $hospital->note = $note;
                $hospital->parent_zone_id = $parent_zone_id;
                $hospital->updated_by = $created_by;
                $hospital->updated_at = $this->getUpdateAT();
                $hospital->save();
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

    /**
     * Get update timestamp
     */
    public function getUpdateAT()
    {
        $updated_at = '';
        $tmp = DB::select("select getdate() as updated_at");
        foreach ($tmp as $d) {
            $updated_at = $d->updated_at;
            break;
        }
        return $updated_at;
    }
}
