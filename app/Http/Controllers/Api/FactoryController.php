<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Factory;

class FactoryController extends Controller
{
    /**
     * Get all factories
     */
    public function index(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = Factory::all();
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
     * Save factory data
     */
    public function saveDataFactory(Request $request)
    {
        $id = $request->id;
        $inactive = $request->inactive;
        $shot_name = $request->shot_name;
        $full_name = $request->full_name;
        $factory_code = $request->factory_code;
        $address = $request->address;
        $phone = $request->phone;
        $fax = $request->fax;
        $latitude = $request->latitude;
        $longitude = $request->longitude;
        $note = $request->note;
        $parent_zone_id = $request->parent_zone_id;

        $user = $request->user();
        $created_by = $user->id;

        $success = '';
        $msg = '';

        DB::beginTransaction();
        try {
            if ($id == '') {
                $id = DB::table('tb_factory')->insertGetId([
                    'inactive' => $inactive,
                    'shot_name' => $shot_name,
                    'full_name' => $full_name,
                    'factory_code' => $factory_code,
                    'address' => $address,
                    'phone' => $phone,
                    'fax' => $fax,
                    'latitude' => $latitude,
                    'longitude' => $longitude,
                    'note' => $note,
                    'parent_zone_id' => $parent_zone_id,
                    'update_by' => $created_by,
                ]);
            } else {
                $factory = Factory::find($id);
                $factory->inactive = $inactive;
                $factory->shot_name = $shot_name;
                $factory->full_name = $full_name;
                $factory->factory_code = $factory_code;
                $factory->address = $address;
                $factory->phone = $phone;
                $factory->fax = $fax;
                $factory->latitude = $latitude;
                $factory->longitude = $longitude;
                $factory->note = $note;
                $factory->parent_zone_id = $parent_zone_id;
                $factory->update_by = $created_by;
                $factory->save();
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
