<?php

namespace App\Http\Controllers;

use App\Services\HospitalLineIdSummaryService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class HospitalLineIdSummaryController extends Controller
{
    public function index(Request $request, HospitalLineIdSummaryService $service): View
    {
        $search = trim((string) $request->input('search', ''));
        $hospitalId = $request->filled('hospital_id') ? (int) $request->input('hospital_id') : null;
        $status = (string) $request->input('status', 'linked');
        if (! in_array($status, ['linked', 'pending', 'all'], true)) {
            $status = 'linked';
        }

        $summary = $service->summarize($search !== '' ? $search : null, $hospitalId, $status);
        $perPage = 40;
        $page = max(1, (int) $request->input('page', 1));
        $rows = $summary['rows'];
        $pageRows = $rows->forPage($page, $perPage)->values();
        $paginator = new LengthAwarePaginator(
            $pageRows,
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('hospitals.line-ids', [
            'rows' => $paginator,
            'stats' => $summary['stats'],
            'hospitals' => $service->hospitalOptions(),
            'filters' => [
                'search' => $search,
                'hospital_id' => $hospitalId,
                'status' => $status,
            ],
        ]);
    }
}
