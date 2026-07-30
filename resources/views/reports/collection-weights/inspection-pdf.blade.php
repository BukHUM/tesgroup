<!DOCTYPE html>
<html lang="th">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>ใบตรวจรับน้ำหนักมูลฝอย</title>
    <style>
        @font-face {
            font-family: 'thsarabun';
            font-style: normal;
            font-weight: normal;
            src: url('{{ $fontRegular }}') format('truetype');
        }
        @font-face {
            font-family: 'thsarabun';
            font-style: normal;
            font-weight: bold;
            src: url('{{ $fontBold }}') format('truetype');
        }
        @page {
            size: A4 portrait;
            margin: 10mm 8mm 14mm 8mm;
        }
        * { box-sizing: border-box; }
        body {
            font-family: thsarabun, DejaVu Sans, sans-serif;
            font-size: 11pt;
            font-weight: bold;
            color: #111;
            margin: 0;
            padding: 0;
            line-height: 1.2;
        }
        .header { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
        .header td { vertical-align: middle; padding: 0; }
        .logo { height: 40px; width: auto; max-width: 140px; }
        h1 {
            font-size: 15pt;
            font-weight: bold;
            margin: 0 0 2px;
            text-align: center;
        }
        .subtitle {
            text-align: center;
            font-size: 10.5pt;
            font-weight: bold;
            margin: 0 0 2px;
            color: #222;
            line-height: 1.25;
        }
        .subtitle.hospital {
            font-size: 12pt;
            margin: 2px 0 2px;
        }
        .subtitle.date { margin-bottom: 4px; }
        .subtitle.extra {
            font-size: 10pt;
            margin-bottom: 4px;
            color: #333;
        }
        .meta {
            font-size: 10.5pt;
            font-weight: bold;
            margin-bottom: 4px;
        }
        table.grid {
            width: 100%;
            border-collapse: collapse;
            font-size: 9.5pt;
            font-weight: bold;
        }
        table.grid th,
        table.grid td {
            border: 1px solid #333;
            padding: 0;
            vertical-align: middle !important;
        }
        table.grid th {
            background: #f0f0f0;
            font-weight: bold;
            text-align: center;
            font-size: 9pt;
        }
        table.grid .inner {
            width: 100%;
            border-collapse: collapse;
        }
        table.grid .inner td {
            border: none !important;
            padding: 3px 4px;
            vertical-align: middle !important;
            line-height: 1.2;
            font-size: 9.5pt;
            font-weight: bold;
        }
        table.grid th .inner td {
            font-size: 9pt;
            padding: 4px 3px;
            text-align: center;
        }
        .right { text-align: right; }
        .center { text-align: center; }
        .sig {
            width: 90%;
            margin: 16px auto 0;
            border-collapse: collapse;
            font-size: 11pt;
            font-weight: bold;
        }
        .sig td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding: 0 12px;
        }
        .sig .name {
            margin-top: 22px;
            font-weight: bold;
        }
        .sig .blank-line {
            display: block;
            width: 92%;
            margin: 28px auto 0;
            border-bottom: 1px dotted #111;
            height: 14px;
        }
        .sig .role { margin-top: 2px; font-weight: bold; }
    </style>
</head>
<body>
    <table class="header">
        <tr>
            <td style="width:22%">
                @if(!empty($logoSrc))
                    <img class="logo" src="{{ $logoSrc }}" alt="logo">
                @endif
            </td>
            <td style="width:56%; text-align:center">
                <h1>ใบตรวจรับน้ำหนักมูลฝอย</h1>
                @if(!empty($hospital_name))
                    <p class="subtitle hospital">{{ $hospital_name }}</p>
                @endif
                <p class="subtitle date">{{ $date_label ?? $filter_label }}</p>
                @if(!empty($extra_label))
                    <p class="subtitle extra">{{ $extra_label }}</p>
                @endif
            </td>
            <td style="width:22%">&nbsp;</td>
        </tr>
    </table>

    <p class="meta">
        ผู้จัดทำ: <strong>{{ $prepared_by }}</strong>
        @if(!empty($company_name))
            &nbsp;·&nbsp; {{ $company_name }}
        @endif
    </p>

    <table class="grid">
        <thead>
            <tr>
                <th style="width:5%" valign="middle"><table class="inner"><tr><td>ลำดับ</td></tr></table></th>
                <th style="width:9%" valign="middle"><table class="inner"><tr><td>วันที่</td></tr></table></th>
                <th style="width:13%" valign="middle"><table class="inner"><tr><td>เลขที่บันทึก</td></tr></table></th>
                <th style="width:9%" valign="middle"><table class="inner"><tr><td>เอกสารอ้างอิง</td></tr></table></th>
                <th style="width:9%" valign="middle"><table class="inner"><tr><td>นน.ถัง</td></tr></table></th>
                <th style="width:10%" valign="middle"><table class="inner"><tr><td>นน.มูลฝอย</td></tr></table></th>
                <th style="width:11%" valign="middle"><table class="inner"><tr><td>นน.ถัง+มูลฝอย</td></tr></table></th>
                <th style="width:15%" valign="middle"><table class="inner"><tr><td>พนง.ขับรถ</td></tr></table></th>
                <th style="width:19%" valign="middle"><table class="inner"><tr><td>หมายเหตุ</td></tr></table></th>
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $i => $row)
                @php
                    $fmt = function ($n) {
                        $v = (float) $n;
                        return abs($v) < 0.005 ? '—' : number_format($v, 2);
                    };
                    $date = $row->doc_date ? \Carbon\Carbon::parse($row->doc_date)->format('d/m/Y') : '—';
                    $ref = $row->ref_no ?? $row->transaction_id ?? '—';
                    $note = trim((string) ($row->note ?? $row->waste_name ?? ''));
                    if ($note === '') {
                        $note = '—';
                    }
                @endphp
                <tr>
                    <td class="center" valign="middle"><table class="inner"><tr><td class="center">{{ $i + 1 }}</td></tr></table></td>
                    <td class="center" valign="middle"><table class="inner"><tr><td class="center">{{ $date }}</td></tr></table></td>
                    <td valign="middle"><table class="inner"><tr><td>{{ $ref }}</td></tr></table></td>
                    <td class="center" valign="middle"><table class="inner"><tr><td class="center">{{ $row->reference_doc ?: '—' }}</td></tr></table></td>
                    <td class="right" valign="middle"><table class="inner"><tr><td class="right">{{ $fmt($row->tank_weight) }}</td></tr></table></td>
                    <td class="right" valign="middle"><table class="inner"><tr><td class="right">{{ $fmt($row->waste_weight) }}</td></tr></table></td>
                    <td class="right" valign="middle"><table class="inner"><tr><td class="right">{{ $fmt($row->total_weight) }}</td></tr></table></td>
                    <td valign="middle"><table class="inner"><tr><td>{{ $row->driver_name ?: '—' }}</td></tr></table></td>
                    <td valign="middle"><table class="inner"><tr><td>{{ $note }}</td></tr></table></td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="center" valign="middle"><table class="inner"><tr><td class="center">ไม่พบข้อมูลตามเงื่อนไข</td></tr></table></td>
                </tr>
            @endforelse
            @if($rows->isNotEmpty())
                @php
                    $fmt = function ($n) {
                        $v = (float) $n;
                        return abs($v) < 0.005 ? '—' : number_format($v, 2);
                    };
                @endphp
                <tr>
                    <td colspan="4" class="right" valign="middle"><table class="inner"><tr><td class="right"><strong>รวมน้ำหนัก</strong></td></tr></table></td>
                    <td class="right" valign="middle"><table class="inner"><tr><td class="right"><strong>{{ $fmt($totals['tank_weight'] ?? 0) }}</strong></td></tr></table></td>
                    <td class="right" valign="middle"><table class="inner"><tr><td class="right"><strong>{{ $fmt($totals['waste_weight'] ?? 0) }}</strong></td></tr></table></td>
                    <td class="right" valign="middle"><table class="inner"><tr><td class="right"><strong>{{ $fmt($totals['total_weight'] ?? 0) }}</strong></td></tr></table></td>
                    <td colspan="2" valign="middle"></td>
                </tr>
            @endif
        </tbody>
    </table>

    <table class="sig">
        <tr>
            <td>
                <div class="role">ผู้จัดทำ</div>
                <div class="name">{{ $prepared_by }}</div>
            </td>
            <td>
                <div class="role">ผู้ตรวจสอบ</div>
                <div class="blank-line">&nbsp;</div>
            </td>
        </tr>
    </table>
</body>
</html>
