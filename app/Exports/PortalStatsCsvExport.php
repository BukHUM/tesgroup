<?php

namespace App\Exports;

use Symfony\Component\HttpFoundation\StreamedResponse;

class PortalStatsCsvExport
{
    /**
     * @param  list<array{month: string, total: int, completed: int, avg_score: ?float}>  $rows
     */
    public static function download(array $rows, string $hospitalName, int $months): StreamedResponse
    {
        $filename = 'portal-stats-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows, $hospitalName, $months) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['รายงานสถิติพอร์ทัลลูกค้า']);
            fputcsv($out, ['โรงพยาบาล', $hospitalName]);
            fputcsv($out, ['ช่วงเวลา', $months.' เดือนล่าสุด']);
            fputcsv($out, []);
            fputcsv($out, ['เดือน', 'งานถึงกำหนด', 'ยืนยันแล้ว', 'คะแนนเฉลี่ย']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row['month'],
                    $row['total'],
                    $row['completed'],
                    $row['avg_score'] !== null ? number_format($row['avg_score'], 2) : '',
                ]);
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
