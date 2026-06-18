<?php

namespace App\Exports;

use App\Models\User;
use App\Support\UserIdentifierNormalizer;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UsersExcelExport
{
    /** ผู้ใช้ใหม่ = สร้างภายในช่วงเวลานี้ (สอดคล้องกับการ์ดสถิติ) */
    public static function newUsersCutoff(): Carbon
    {
        return now()->subMonth();
    }

    /**
     * @param  Collection<int, User>  $users
     */
    public function download(Collection $users, string $filename = 'users.xlsx'): StreamedResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('พนักงาน');

        $headers = [
            'ลำดับ',
            'ID',
            'รหัสพนักงาน',
            'ชื่อผู้ใช้',
            'ชื่อ-นามสกุล',
            'อีเมล',
            'เบอร์โทร',
            'แผนก/ตำแหน่ง',
            'สายงานที่ดูแล',
            'บทบาท',
            'สถานะ',
            'อัปเดตล่าสุด',
            'หมายเหตุ',
        ];

        foreach ($headers as $col => $label) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($col + 1).'1', $label);
        }

        $headerRange = 'A1:M1';
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '2563EB'],
            ],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $row = 2;
        $index = 1;
        foreach ($users as $user) {
            $sheet->fromArray([
                $index,
                $user->id,
                UserIdentifierNormalizer::employeeKey($user->user_code, $user->uname) ?? '',
                $user->uname,
                $user->full_name ?? '',
                $user->email ?? '',
                $user->phone ?? '',
                $this->formatDepartments($user),
                $this->formatWorkRoutes($user),
                $this->formatRoles($user),
                $user->status_text,
                $user->updated_at?->format('d/m/Y H:i') ?? '',
                $user->note ?? '',
            ], null, 'A'.$row);
            $row++;
            $index++;
        }

        foreach (range('A', 'M') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $sheet->freezePane('A2');
        if ($row > 2) {
            $sheet->setAutoFilter($headerRange.':M'.($row - 1));
        }

        return response()->streamDownload(
            static function () use ($spreadsheet) {
                $writer = new Xlsx($spreadsheet);
                $writer->save('php://output');
            },
            $filename,
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Cache-Control' => 'max-age=0',
            ]
        );
    }

    public function buildFilteredQuery(\Illuminate\Http\Request $request): Builder
    {
        $query = User::query()->with(['department', 'departments', 'roles', 'workRoutes']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('uname', 'like', "%{$search}%")
                    ->orWhere('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('user_code', 'like', "%{$search}%")
                    ->orWhere('note', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('inactive', 0);
            } elseif ($request->status === 'inactive') {
                $query->where('inactive', 1);
            } elseif ($request->status === 'new') {
                $query->where('created_at', '>=', static::newUsersCutoff());
            }
        }

        if ($request->filled('department')) {
            $dep = $request->department;
            $query->where(function ($q) use ($dep) {
                $q->where('user_level', $dep)
                    ->orWhereHas('departments', function ($q2) use ($dep) {
                        $q2->where('tb_department.dep_id', $dep);
                    });
            });
        }

        $routeIds = collect($request->input('work_route_ids', []))
            ->filter(fn ($v) => $v !== null && $v !== '')
            ->map(fn ($v) => (int) $v)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($routeIds !== []) {
            $query->whereHas('workRoutes', function ($q) use ($routeIds) {
                $q->whereIn('tb_parent_zone.id', $routeIds);
            });
        }

        return $query->orderBy('uname', 'asc');
    }

    private function formatDepartments(User $user): string
    {
        if ($user->departments->isNotEmpty()) {
            return $user->departments
                ->map(fn ($d) => "{$d->dep_id} - {$d->dep_name}")
                ->implode(', ');
        }

        if ($user->department) {
            return "{$user->department->dep_id} - {$user->department->dep_name}";
        }

        return '';
    }

    private function formatWorkRoutes(User $user): string
    {
        return $user->workRoutes
            ->sortBy(fn ($route) => $route->routeCodeLabel())
            ->map(fn ($route) => $route->routeCodeLabel())
            ->filter(fn ($label) => $label !== '—')
            ->unique()
            ->values()
            ->implode(', ');
    }

    private function formatRoles(User $user): string
    {
        return $user->roles
            ->where('inactive', 0)
            ->pluck('name')
            ->filter()
            ->implode(', ');
    }
}
