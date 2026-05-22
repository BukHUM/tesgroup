<?php

namespace App\Http\Controllers;

use App\Models\Hospital;
use App\Models\LineMessageLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LineMessageLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = LineMessageLog::query()
            ->with(['hospital:id,hospital_name', 'transaction:id,ref_no'])
            ->orderByDesc('sent_at');

        if ($request->filled('hospital_id')) {
            $query->where('hospital_id', (int) $request->input('hospital_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('message_type')) {
            $query->where('message_type', $request->input('message_type'));
        }

        if ($request->filled('transaction_id')) {
            $query->where('transaction_id', (int) $request->input('transaction_id'));
        }

        $logs = $query->paginate(50)->withQueryString();

        $hospitals = Hospital::query()
            ->where('inactive', 0)
            ->orderBy('hospital_name')
            ->get(['id', 'hospital_name']);

        return view('line-message-log.index', [
            'logs' => $logs,
            'hospitals' => $hospitals,
            'filters' => $request->only(['hospital_id', 'status', 'message_type', 'transaction_id']),
        ]);
    }
}
