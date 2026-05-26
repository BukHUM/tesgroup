<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Hospital;
use App\Models\HospitalContract;
use App\Models\HospitalType;
use App\Services\HospitalContractPersonnelService;
use App\Services\HospitalContractTankService;
use App\Services\HospitalEmailSyncService;
use App\Services\HospitalTypeSyncService;
use App\Support\HospitalContractSql;
use App\Support\HospitalEmailPayload;
use App\Support\HospitalEmailSql;
use App\Support\TransactionPersonnelPayload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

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
            $email011 = HospitalEmailSql::legacyEmailSelect('a', 'email011');
            $email012 = HospitalEmailSql::legacyEmailSelect('a', 'email012');
            $email02 = HospitalEmailSql::legacyEmailSelect('a', 'email02');
            $email03 = HospitalEmailSql::legacyEmailSelect('a', 'email03');
            $email04 = HospitalEmailSql::legacyEmailSelect('a', 'email04');
            $email05 = HospitalEmailSql::legacyEmailSelect('a', 'email05');
            $hospitalType = HospitalEmailSql::hospitalTypeSelect('a');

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
               ,{$email011} as email011
               ,{$email012} as email012
               ,{$email02} as email02
               ,{$email03} as email03
               ,{$email04} as email04
               ,{$email05} as email05
               ,a.zone_id
               ,a.hospital_code
               ,{$hospitalType} as hospital_type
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
            if (Schema::hasTable('tb_hospital_type')) {
                $data = HospitalType::active()
                    ->orderBy('type_name')
                    ->get(['type_name as hospital_type']);
            } else {
                $data = collect();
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
        $hosId = (int) ($request->input('hos_id') ?: $request->input('hospital_id'));
        $data = [];
        $msg = '';
        $success = 'true';

        try {
            $c = 'c';
            $driver = HospitalContractSql::driverIdSelect($c);
            $w1 = HospitalContractSql::workerIdSelect($c, 1);
            $w2 = HospitalContractSql::workerIdSelect($c, 2);
            $w3 = HospitalContractSql::workerIdSelect($c, 3);
            $w4 = HospitalContractSql::workerIdSelect($c, 4);
            $w5 = HospitalContractSql::workerIdSelect($c, 5);
            $tanks = HospitalContractSql::tankIdsSelect($c);

            $data = DB::select("
                select
                        {$c}.id,
                        {$c}.contract_no,
                        {$c}.hospital_id as hos_id,
                        {$c}.weight,
                        {$c}.start_weight,
                        {$c}.note,
                        format({$c}.start_date,'yyyy-MM-dd') as start_date,
                        format({$c}.end_date,'yyyy-MM-dd') as end_date,
                        {$c}.limit_month_kg,
                        {$c}.alert_weight,
                        {$c}.alert_day,
                        format({$c}.alert_at,'yyyy-MM-dd') as alert_at,
                        {$c}.inactive,
                        {$c}.gen_from_date,
                        {$c}.gen_to_date,
                        {$driver} as driver_id,
                        {$w1} as worker_id1,
                        {$w2} as worker_id2,
                        {$w3} as worker_id3,
                        {$w4} as worker_id4,
                        {$w5} as worker_id5,
                        {$c}.car_id,
                        {$c}.waste_type_id,
                        {$c}.factory_id,
                        {$c}.time_in,
                        {$c}.time_out,
                        {$c}.arr_chk,
                        {$c}.completed,
                        {$c}.warning,
                        {$tanks} as tank_ids,
                        {$c}.qty,
                        {$c}.tankcar
                from    tb_hospital_contract {$c}
                where   {$c}.inactive = 0 and {$c}.hospital_id = ?
                order by {$c}.id desc
            ", [$hosId]);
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
     * Save hospital contract (Mobile).
     */
    public function saveDataContract(Request $request)
    {
        $user = $request->user();
        $createdBy = $user->id;

        $id = $request->id;
        $hosId = (int) ($request->input('hos_id') ?: $request->input('hospital_id'));
        $personnel = TransactionPersonnelPayload::fromRequest($request);
        $tankIds = $request->input('tank_ids');

        $success = '';
        $msg = '';

        DB::beginTransaction();
        try {
            $attrs = [
                'inactive' => (int) ($request->inactive ?? 0),
                'hospital_id' => $hosId,
                'contract_no' => $request->contract_no,
                'contract_name' => $request->contract_name ?? $request->contract_no,
                'start_date' => $request->start_date,
                'end_date' => $request->end_date,
                'weight' => $request->weight,
                'start_weight' => $request->start_weight,
                'note' => $request->note,
                'limit_month_kg' => $request->limit_month_kg,
                'alert_weight' => $request->alert_weight,
                'alert_day' => $request->alert_day,
                'alert_at' => $request->alert_at,
                'gen_from_date' => $request->gen_from_date,
                'gen_to_date' => $request->gen_to_date,
                'driver_id' => $personnel['driver_id'],
                'car_id' => $request->car_id,
                'waste_type_id' => $request->waste_type_id,
                'factory_id' => $request->factory_id,
                'time_in' => $request->time_in,
                'time_out' => $request->time_out,
                'arr_chk' => $request->arr_chk,
                'completed' => $request->completed,
                'warning' => $request->warning,
                'qty' => $request->qty,
                'tankcar' => $request->tankcar,
            ];

            if ($id === '' || $id === null) {
                $attrs['created_by'] = $createdBy;
                $contract = HospitalContract::create($attrs);
                $id = $contract->id;
            } else {
                $contract = HospitalContract::findOrFail($id);
                $attrs['updated_by'] = $createdBy;
                $contract->update($attrs);
            }

            $fresh = HospitalContract::find($id);
            if ($fresh) {
                app(HospitalContractPersonnelService::class)->afterSave($fresh, $personnel);
                app(HospitalContractTankService::class)->afterSave(
                    $fresh,
                    is_string($tankIds) ? $tankIds : null,
                );
            }

            DB::commit();
            $msg = 'update completed.';
            $success = 'true';
        } catch (\Throwable $e) {
            DB::rollBack();
            $msg = 'error!!! '.$e;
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
     * Transactions linked to a hospital contract.
     */
    public function getTransactionContract(Request $request)
    {
        $contractId = (int) $request->input('contract_id');
        $hosId = (int) ($request->input('hos_id') ?: $request->input('hospital_id'));
        $data = [];
        $msg = '';
        $success = 'true';

        try {
            $query = DB::table('tb_transaction')
                ->where('inactive', 0);

            if ($contractId > 0) {
                $query->where('contract_id', $contractId);
            }
            if ($hosId > 0) {
                $query->where('hospital_id', $hosId);
            }

            $data = $query
                ->orderByDesc('doc_date')
                ->orderByDesc('id')
                ->limit(500)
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
     * Get all zone IDs
     */
    public function getAllZoneId(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';

        try {
            $data = DB::select("
                select distinct zone_id
                from tb_hospital
                where inactive = 0
                  and zone_id not in ('') and zone_id is not null
                order by zone_id
            ");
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
                    'zone_id' => $zone_id,
                    'hospital_code' => $hospital_code,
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
                $hospital->zone_id = $zone_id;
                $hospital->hospital_code = $hospital_code;
                $hospital->payment_type1 = $payment_type1;
                $hospital->payment_type2 = $payment_type2;
                $hospital->payment_type3 = $payment_type3;
                $hospital->note = $note;
                $hospital->parent_zone_id = $parent_zone_id;
                $hospital->updated_by = $created_by;
                $hospital->updated_at = $this->getUpdateAT();
                $hospital->save();
            }

            $hospitalModel = Hospital::find($id);
            if ($hospitalModel) {
                app(HospitalTypeSyncService::class)->afterSave($hospitalModel, $hospital_type);
                app(HospitalEmailSyncService::class)->afterSave(
                    $hospitalModel,
                    HospitalEmailPayload::fromRequest($request),
                );
            }

            DB::commit();
            $msg = 'update completed.';
            $success = 'true';
        } catch (\Throwable $e) {
            DB::rollback();
            $msg = 'error!!! '.$e;
            $success = 'false';
        }

        return response()->json([
            'fnsuccess' => $success,
            'msg' => $msg,
            'id' => $id,
            'appver' => $this->getAppVersion(),
        ], 200);
    }

    public function getAppVersion()
    {
        $data = DB::select('select * from tb_appversion');
        $appver = $data[0]->version_id;

        return $appver;
    }

    public function getUpdateAT()
    {
        $updated_at = '';
        $tmp = DB::select('select getdate() as updated_at');
        foreach ($tmp as $d) {
            $updated_at = $d->updated_at;
            break;
        }

        return $updated_at;
    }
}
