<?php

namespace App\Http\Controllers\Corporate;

use App\Http\Controllers\Controller;
use App\Services\Corporate\CorporateOperationsDashboardService;
use Illuminate\View\View;

class OperationsController extends Controller
{
    public function index(CorporateOperationsDashboardService $dashboard): View
    {
        return view('corporate.operations.index', [
            'dashboard' => $dashboard->forPublicPage(),
            'brand' => config('corporate.brand'),
        ]);
    }
}
