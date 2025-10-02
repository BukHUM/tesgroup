<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Models\MyUser;
use App\Models\Department;

class UserController extends Controller
{
    /**
     * Get all users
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
               ,a.uname
               ,a.full_name
               ,a.phone
               ,a.email
               ,a.note
               ,a.user_img
               ,a.user_level
               ,a.user_code
               ,a.qrcode
               ,a.buy_id
               ,a.update_by
               ,a.gen_lot
               ,a.seq
               ,a.old_uid
               ,IFNULL(b.dep_name,'') as dep_name
               ,updated_at
                from		tb_user a
                left join	tb_department b on a.user_level = b.dep_id and b.inactive = 0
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
     * Get departments
     */
    public function getDepartment(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';

        try {
            $data = Department::select('dep_id', 'dep_name')
                ->where('inactive', '=', 0)
                ->orderBy('dep_id', 'asc')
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
     * Save user data
     */
    public function saveDataUser(Request $request)
    {
        $id = $request->id;
        $inactive = $request->inactive;
        $uname = $request->uname;
        $full_name = $request->full_name;
        $phone = $request->phone;
        $email = $request->email;
        $note = $request->note;
        $user_img = $request->user_img;
        $user_level = $request->user_level;
        $user_code = $request->user_code;
        $qrcode = $request->qrcode;
        $buy_id = $request->buy_id;
        $gen_lot = $request->gen_lot;
        $seq = $request->seq;
        $old_uid = $request->old_uid;
        $password = $request->password;

        $user = $request->user();
        $created_by = $user->id;

        $success = '';
        $msg = '';

        DB::beginTransaction();
        try {
            if ($id == '') {
                $id = DB::table('tb_user')->insertGetId([
                    'inactive' => $inactive,
                    'uname' => $uname,
                    'full_name' => $full_name,
                    'phone' => $phone,
                    'email' => $email,
                    'note' => $note,
                    'user_img' => $user_img,
                    'user_level' => $user_level,
                    'user_code' => $user_code,
                    'qrcode' => $qrcode,
                    'buy_id' => $buy_id,
                    'gen_lot' => $gen_lot,
                    'seq' => $seq,
                    'old_uid' => $old_uid,
                    'password' => Hash::make($password),
                    'update_by' => $created_by,
                ]);
            } else {
                $userModel = MyUser::find($id);
                $userModel->inactive = $inactive;
                $userModel->uname = $uname;
                $userModel->full_name = $full_name;
                $userModel->phone = $phone;
                $userModel->email = $email;
                $userModel->note = $note;
                $userModel->user_img = $user_img;
                $userModel->user_level = $user_level;
                $userModel->user_code = $user_code;
                $userModel->qrcode = $qrcode;
                $userModel->buy_id = $buy_id;
                $userModel->gen_lot = $gen_lot;
                $userModel->seq = $seq;
                $userModel->old_uid = $old_uid;
                if ($password != '') {
                    $userModel->password = Hash::make($password);
                }
                $userModel->update_by = $created_by;
                $userModel->save();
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
