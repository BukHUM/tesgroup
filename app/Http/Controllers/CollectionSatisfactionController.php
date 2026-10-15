<?php

namespace App\Http\Controllers;

use App\Services\CollectionSatisfactionReportService;
use App\Services\Reports\ReportsHubService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CollectionSatisfactionController extends Controller
{
    public function __construct(
        private readonly CollectionSatisfactionReportService $report,
        private readonly ReportsHubService $reportsHub,
    ) {}

    public function index(Request $request)
    {
        $startDate = $request->input('start_date', now()->format('Y-m-d'));
        $endDate = $request->input('end_date', now()->format('Y-m-d'));

        $request->merge([
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        $summary = $this->report->summary($request);
        $surveyCounts = $this->report->surveyStatusCounts($request);
        $knownTotal = $this->report->knownListTotal($request, $summary, $surveyCounts);
        $rows = $this->report->paginate($request, knownTotal: $knownTotal);
        $hospitals = $this->report->hospitalsForFilter();
        $hospitalsForDropdown = $hospitals->map(fn ($h) => [
            'id' => $h->id,
            'hospital_name' => $h->hospital_name,
        ])->values();
        $isPendingView = $this->report->isPendingView($request);
        $surveyStatus = $request->input('survey_status', 'rated');

        return view('collection-satisfaction.index', [
            'summary' => $summary,
            'surveyCounts' => $surveyCounts,
            'rows' => $rows,
            'hospitals' => $hospitals,
            'hospitalsForDropdown' => $hospitalsForDropdown,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'request' => $request,
            'isPendingView' => $isPendingView,
            'surveyStatus' => $surveyStatus,
            'catalog' => $this->reportsHub->catalog(),
            'activeReportId' => $this->reportsHub->activeCatalogId(page: 'satisfaction'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filename = 'collection-satisfaction-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($request) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, [
                'วันที่เก็บขน',
                'รหัสงาน',
                'โรงพยาบาล',
                'พนักงานขับรถ',
                'คะแนน',
                'ความคิดเห็น',
                'วันที่ประเมิน',
            ]);

            foreach ($this->report->exportRows($request) as $row) {
                fputcsv($out, [
                    $row->doc_date,
                    $this->report->displayRefNo($row->ref_no, (int) $row->transaction_id),
                    $row->hospital_name ?? '',
                    $row->driver_name ?? '',
                    $row->score,
                    $row->comment ?? '',
                    $row->submitted_at?->format('Y-m-d H:i:s') ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
