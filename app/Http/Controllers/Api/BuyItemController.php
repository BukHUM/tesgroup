<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\BuyItem;

class BuyItemController extends Controller
{
    /**
     * Get all buy items
     */
    public function index(Request $request)
    {
        $data = [];
        $msg = '';
        $success = 'true';
        
        try {
            $data = BuyItem::where('inactive', '=', 0)
                ->orderBy('buy_date', 'desc')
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
     * Save buy item data
     */
    public function saveDataBuyItem(Request $request)
    {
        $id = $request->id;
        $inactive = $request->inactive;
        $buy_date = $request->buy_date;
        $exp_date = $request->exp_date;
        $ref_doc_no = $request->ref_doc_no;
        $sup_id = $request->sup_id;
        $img1 = $request->img1;
        $img2 = $request->img2;
        $img3 = $request->img3;
        $img4 = $request->img4;
        $img5 = $request->img5;
        $note = $request->note;
        $group_data = $request->group_data;
        $tag_company_name = $request->tag_company_name;

        $user = $request->user();
        $created_by = $user->id;

        $success = '';
        $msg = '';

        DB::beginTransaction();
        try {
            if ($id == '') {
                $id = DB::table('tb_buyitem')->insertGetId([
                    'inactive' => $inactive,
                    'buy_date' => $buy_date,
                    'exp_date' => $exp_date,
                    'ref_doc_no' => $ref_doc_no,
                    'sup_id' => $sup_id,
                    'img1' => $img1,
                    'img2' => $img2,
                    'img3' => $img3,
                    'img4' => $img4,
                    'img5' => $img5,
                    'note' => $note,
                    'group_data' => $group_data,
                    'tag_company_name' => $tag_company_name,
                    'update_by' => $created_by,
                ]);
            } else {
                $buyItem = BuyItem::find($id);
                $buyItem->inactive = $inactive;
                $buyItem->buy_date = $buy_date;
                $buyItem->exp_date = $exp_date;
                $buyItem->ref_doc_no = $ref_doc_no;
                $buyItem->sup_id = $sup_id;
                $buyItem->img1 = $img1;
                $buyItem->img2 = $img2;
                $buyItem->img3 = $img3;
                $buyItem->img4 = $img4;
                $buyItem->img5 = $img5;
                $buyItem->note = $note;
                $buyItem->group_data = $group_data;
                $buyItem->tag_company_name = $tag_company_name;
                $buyItem->update_by = $created_by;
                $buyItem->save();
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
