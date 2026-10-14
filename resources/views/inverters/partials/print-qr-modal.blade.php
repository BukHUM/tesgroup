@php
    $help = 'สายงานและโรงพยาบาล<strong>ไม่บังคับ</strong> — ไม่เลือก = พิมพ์ทั้งหมด'
        .' หรือเลือก “เฉพาะที่ยังไม่ผูกสายงาน” จากรายการสายงาน'
        .' ไฟล์ PDF ขนาด A4 จัดสติกเกอร์ 4×6 ต่อหน้า';
@endphp
<x-equipment-print-qr-modal
    entity="inverter"
    :action="route('inverters.print-qr-pdf')"
    :routes="$parentZoneRoutes"
    :help="$help"
/>
