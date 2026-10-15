<x-equipment-print-qr-modal
    entity="vehicle"
    :action="route('vehicles.print-qr-pdf')"
    :routes="$parentZoneRoutes"
    :with-hospital="false"
    :route-required="true"
    :submit-disabled="true"
    help="เลือกสายงานเพื่อดาวน์โหลด PDF สติกเกอร์ QR ของรถเก็บขนที่ผูกสายงานนั้นและมี QR Code ไฟล์ A4 จัด 4×6 ต่อหน้า"
/>
