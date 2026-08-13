<?php

namespace App\Http\Controllers;

use App\Services\MobileDeviceSummaryService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class MobileDeviceSummaryController extends Controller
{
    public function index(Request $request, MobileDeviceSummaryService $service): View
    {
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'all');
        if (! in_array($status, ['all', 'online', 'imei', 'no_imei', 'bound', 'unbound'], true)) {
            $status = 'all';
        }

        $summary = $service->summarize($search !== '' ? $search : null, $status);
        $perPage = 40;
        $page = max(1, (int) $request->input('page', 1));
        $rows = $summary['rows'];
        $paginator = new LengthAwarePaginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('users.mobile-devices', [
            'rows' => $paginator,
            'stats' => $summary['stats'],
            'modelUsage' => $summary['model_usage'],
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }
}
