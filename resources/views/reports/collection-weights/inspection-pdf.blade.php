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
        /*
         * TH Sarabun ใช้ line box ~1.46em ต่อ line-height 1.0 และวาง baseline ค่อนไปทางล่างของกล่อง
         * จึงต้องบีบ line-height และเพิ่ม padding-bottom เพื่อให้ตัวอักษรอยู่กลางแถวจริง
         */
        table.grid th,
        table.grid td {
            border: 1px solid #333;
            padding: 0 4px 2px;
            line-height: 0.95;
            vertical-align: middle;
        }
        table.grid th {
            background: #f0f0f0;
            font-weight: bold;
            text-align: center;
            font-size: 9pt;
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
                <th style="width:5%">ลำดับ</th>
                <th style="width:9%">วันที่</th>
                <th style="width:13%">เลขที่บันทึก</th>
                <th style="width:9%">เอกสารอ้างอิง</th>
                <th style="width:9%">นน.ถัง</th>
                <th style="width:10%">นน.มูลฝอย</th>
                <th style="width:11%">นน.ถัง+มูลฝอย</th>
                <th style="width:15%">พนง.ขับรถ</th>
                <th style="width:19%">หมายเหตุ</th>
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
                    <td class="center">{{ $i + 1 }}</td>
                    <td class="center">{{ $date }}</td>
                    <td>{{ $ref }}</td>
                    <td class="center">{{ $row->reference_doc ?: '—' }}</td>
                    <td class="right">{{ $fmt($row->tank_weight) }}</td>
                    <td class="right">{{ $fmt($row->waste_weight) }}</td>
                    <td class="right">{{ $fmt($row->total_weight) }}</td>
                    <td>{{ $row->driver_name ?: '—' }}</td>
                    <td>{{ $note }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="center">ไม่พบข้อมูลตามเงื่อนไข</td>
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
                    <td colspan="4" class="right"><strong>รวมน้ำหนัก</strong></td>
                    <td class="right"><strong>{{ $fmt($totals['tank_weight'] ?? 0) }}</strong></td>
                    <td class="right"><strong>{{ $fmt($totals['waste_weight'] ?? 0) }}</strong></td>
                    <td class="right"><strong>{{ $fmt($totals['total_weight'] ?? 0) }}</strong></td>
                    <td colspan="2"></td>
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
