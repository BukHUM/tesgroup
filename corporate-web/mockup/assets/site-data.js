(function (global) {
    'use strict';

    var news = [
        {
            slug: 'expand-industrial',
            title: 'ขยายบริการครอบคลุมนิคมอุตสาหกรรม',
            date: 'มิ.ย. 2026',
            image: 'assets/news/news-company.jpg',
            imageAlt: 'ข่าวบริษัท TES',
            excerpt: 'TES เสริมกำลังขนส่งและระบบ WTMS รองรับโรงพยาบาลและโรงงานในพื้นที่ใหม่',
            body: 'Thai Environment System Co., Ltd. (TES) ขยายเครือข่ายบริการเก็บขนและกำจัดมูลฝอยติดเชื้อครอบคลุมนิคมอุตสาหกรรมเพิ่มเติม พร้อมเสริมระบบ WTMS (E-Manifest) สำหรับติดตามเส้นทางและออกเอกสารอิเล็กทรอนิกส์แบบเรียลไทม์'
        },
        {
            slug: 'safety-standards',
            title: 'มาตรฐานความปลอดภัยระดับสากล',
            date: 'พ.ค. 2026',
            image: 'assets/news/news-safety.jpg',
            imageAlt: 'มาตรฐานความปลอดภัย',
            excerpt: 'อัปเดตแนวปฏิบัติการจัดการมูลฝอยติดเชื้อให้สอดคล้องกับข้อกำหนดล่าสุด',
            body: 'TES ปรับปรุงแนวปฏิบัติด้าน PPE การบรรจุ และการขนส่งมูลฝอยติดเชื้อให้สอดคล้องมาตรฐานสากลและข้อกำหนดกระทรวงสาธารณสุขล่าสุด เพื่อความปลอดภัยของบุคลากรและชุมชน'
        },
        {
            slug: 'csr-environment',
            title: 'กิจกรรม CSR เพื่อสิ่งแวดล้อม',
            date: 'เม.ย. 2026',
            image: 'assets/news/news-csr.jpg',
            imageAlt: 'กิจกรรม CSR',
            excerpt: 'ร่วมกับชุมชนและพันธมิตรสร้างความตระหนักด้านการจัดการขยะอย่างยั่งยืน',
            body: 'TES จัดกิจกรรม CSR ร่วมกับโรงพยาบาลพันธมิตรและชุมชนใกล้เคียง เพื่อส่งเสริมการแยกขยะและการจัดการมูลฝอยติดเชื้ออย่างถูกต้อง สอดคล้องแนวคิด Energy for Environment'
        },
        {
            slug: 'staff-training',
            title: 'อบรมบุคลากรตามมาตรฐาน สธ.',
            date: 'มี.ค. 2026',
            image: 'assets/news/news-safety.jpg',
            imageAlt: 'อบรมบุคลากร',
            excerpt: 'ยกระดับทักษะทีมงานด้าน PPE และการจัดการมูลฝอยติดเชื้ออย่างปลอดภัย',
            body: 'ทีมงาน TES เข้ารับการอบรมตามแนวปฏิบัติกระทรวงสาธารณสุข ครอบคลุมการสวมใส่อุปกรณ์ป้องกัน การจัดเก็บชั่วคราว และการรายงานผ่านระบบ WTMS'
        },
        {
            slug: 'eastern-service-center',
            title: 'เปิดศูนย์บริการภาคตะวันออก',
            date: 'ก.พ. 2026',
            image: 'assets/news/news-company.jpg',
            imageAlt: 'ขยายศูนย์บริการ',
            excerpt: 'เสริมศูนย์เก็บขนและกำจัดมูลฝอยติดเชื้อ รองรับพันธมิตรในพื้นที่ EEC',
            body: 'TES เปิดศูนย์บริการภาคตะวันออกเพื่อรองรับโรงพยาบาลและโรงงานในพื้นที่ EEC ด้วยรถขนส่งมาตรฐาน BIO-HAZARD และระบบติดตาม GPS'
        },
        {
            slug: 'iso-renewal',
            title: 'ต่ออายุรับรอง ISO 9001 / 14001',
            date: 'ม.ค. 2026',
            image: 'assets/news/news-csr.jpg',
            imageAlt: 'รับรอง ISO',
            excerpt: 'TES รักษามาตรฐานระบบคุณภาพและสิ่งแวดล้อมต่อเนื่องจาก Intertek',
            body: 'บริษัทได้รับการต่ออายุรับรอง ISO 9001:2015 และ ISO 14001:2015 จาก Intertek ยืนยันความมุ่งมั่นด้านคุณภาพบริการและการจัดการสิ่งแวดล้อมอย่างต่อเนื่อง'
        }
    ];

    /** สถิติสรุปหน้าแรก (4 รายการ) */
    var publicStatsSummary = [
        { key: 'years_experience', value: 20, suffix: '+', label: 'ปีแห่งประสบการณ์', icon: 'history', hint: 'ให้บริการต่อเนื่อง' },
        { key: 'active_customers', value: 500, suffix: '+', label: 'ลูกค้าที่ใช้บริการ', icon: 'domain', hint: 'โรงพยาบาลและองค์กร' },
        { key: 'fleet_vehicles', value: 80, suffix: '+', label: 'รถเก็บขน', icon: 'local_shipping', hint: 'มาตรฐาน BIO-HAZARD' },
        { key: 'active_staff', value: 250, suffix: '+', label: 'บุคลากร', icon: 'groups', hint: 'ผ่านการอบรม' }
    ];

    /**
     * ภาพรวมการดำเนินงาน (operations.html)
     * Production: CorporatePublicStatsService + CorporateOperationsDashboardService
     */
    var operationsDashboard = {
        refreshSeconds: 300,
        updatedAtLabel: 'อัปเดตล่าสุด 10:42 น.',
        live: [
            { key: 'in_progress', value: 34, label: 'กำลังขนส่ง', hint: 'เที่ยวที่อยู่ระหว่างปฏิบัติการ', tone: 'live', icon: 'local_shipping' },
            { key: 'completed_today', value: 127, label: 'สำเร็จวันนี้', hint: 'เที่ยวที่ปิดงานแล้ว', tone: 'success', icon: 'check_circle' },
            { key: 'scheduled_today', value: 18, label: 'รอดำเนินการ', hint: 'เที่ยวที่วางแผนไว้วันนี้', tone: 'neutral', icon: 'schedule' },
            { key: 'completion_rate', value: 92, suffix: '%', label: 'อัตราสำเร็จวันนี้', hint: 'เทียบแผนงานวันนี้', tone: 'accent', icon: 'percent' },
            { key: 'active_vehicles_today', value: 42, label: 'รถออกปฏิบัติการ', hint: 'คัน (ปัดเศษ)', tone: 'neutral', icon: 'directions_bus' },
            { key: 'waste_tons_today', value: 48, suffix: '+', label: 'ตันขยะวันนี้', hint: 'น้ำหนักรวมโดยประมาณ', tone: 'accent', icon: 'scale' }
        ],
        annualHighlights: [
            { key: 'trips_completed_year', value: 12000, suffix: '+', label: 'เที่ยวขนสำเร็จ/ปี' },
            { key: 'waste_tons_year', value: 15000, suffix: '+', label: 'ตันขยะจัดการ/ปี' },
            { key: 'active_customers', value: 500, suffix: '+', label: 'ลูกค้าที่ใช้บริการ' },
            { key: 'fleet_vehicles', value: 80, suffix: '+', label: 'รถในระบบ' }
        ],
        charts: {
            monthlyTrips: {
                title: 'เที่ยวขนสำเร็จรายเดือน',
                subtitle: '6 เดือนย้อนหลัง (รวมทั้งระบบ)',
                labels: ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.'],
                values: [820, 910, 880, 960, 1020, 980]
            },
            monthlyWaste: {
                title: 'ปริมาณขยะติดเชื้อที่จัดการ',
                subtitle: 'ตัน/เดือน (ปัดเศษ)',
                labels: ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.'],
                values: [1180, 1240, 1210, 1290, 1350, 1310]
            },
            regionShare: {
                title: 'สัดส่วนงานตามภูมิภาค',
                subtitle: 'เปอร์เซ็นต์รวม (ไม่แสดงรายละเอียดลูกค้า)',
                labels: ['กรุงเทพฯ', 'ภาคกลาง', 'ภาคตะวันออก', 'ภาคเหนือ', 'ภาคตะวันตก', 'ภาคใต้', 'ภาคอีสาน'],
                values: [28, 22, 16, 12, 8, 7, 7]
            },
            serviceMix: {
                title: 'ประเภทลูกค้าที่ให้บริการ',
                subtitle: 'สัดส่วนโดยประมาณ',
                labels: ['โรงพยาบาล', 'คลินิก/ศูนย์', 'โรงงาน/นิคม', 'อื่น ๆ'],
                values: [62, 18, 14, 6]
            }
        },
        privacyNote: 'แสดงเฉพาะตัวเลขสรุปและกราฟรวม — ไม่เปิดเผยชื่อลูกค้า เส้นทาง รายได้ หรือตำแหน่งรถแบบเรียลไทม์'
    };

    var searchIndex = [
        { title: 'หน้าแรก — พันธมิตรด้านการจัดการมูลฝอยอย่างยั่งยืน', excerpt: 'TES ผู้เชี่ยวชาญเก็บขนและกำจัดมูลฝอยติดเชื้อ ISO WTMS', url: 'index.html#home', type: 'หน้า', keywords: 'tes หน้าแรก hero' },
        { title: 'ภาพรวมการดำเนินงาน — สถิติ WTMS', excerpt: 'สถานะขนส่งวันนี้ กราฟรายเดือน ภาพรวมการดำเนินงาน', url: 'operations.html', type: 'หน้า', keywords: 'สถิติ wtms dashboard กำลังขนส่ง realtime' },
        { title: 'ตัวเลขความน่าเชื่อถือ', excerpt: 'ลูกค้า รถ บุคลากร ปีประสบการณ์', url: 'index.html#stats', type: 'หน้า', keywords: 'สถิติ ลูกค้า รถ บุคลากร' },
        { title: 'เกี่ยวกับเรา', excerpt: 'Thai Environment System Co., Ltd. Energy for Environment', url: 'index.html#about', type: 'หน้า', keywords: 'เกี่ยวกับ บริษัท พันธกิจ' },
        { title: 'บริการ — เก็บขนและกำจัดมูลฝอยติดเชื้อ', excerpt: 'บริการครบวงจร ISO 9001 14001 WTMS E-Manifest', url: 'index.html#services', type: 'บริการ', keywords: 'บริการ ขยะติดเชื้อ wtms iso' },
        { title: 'กระบวนการทำงาน 4 ขั้นตอน', excerpt: 'รับเรื่อง เก็บขน กำจัด ตรวจวัดและรายงาน CEMS', url: 'index.html#process', type: 'กระบวนการ', keywords: 'กระบวนการ cems e-manifest' },
        { title: 'ข่าวสารทั้งหมด', excerpt: 'อัปเดตข่าวและกิจกรรมจาก TES', url: 'news.html', type: 'ข่าว', keywords: 'ข่าว กิจกรรม อัปเดต' },
        { title: 'ติดต่อเรา / ขอใบเสนอราคา', excerpt: '02-817-5950 mk-center@thaien.co.th LINE 0620424769', url: 'index.html#contact', type: 'ติดต่อ', keywords: 'ติดต่อ ใบเสนอราคา โทร line email' },
        { title: 'Company Profile (PDF)', excerpt: 'ดาวน์โหลดเอกสารแนะนำบริษัท', url: 'company-profiles.pdf', type: 'เอกสาร', keywords: 'pdf company profile โปรไฟล์' },
        { title: '1. บริการของ TES ครอบคลุมพื้นที่ใดบ้าง?', excerpt: 'กรุงเทพฯ ปริมณฑล ภาคกลาง ตะวันออก อีสาน ใต้', url: 'index.html#faq', type: 'FAQ', keywords: 'พื้นที่ บริการ faq' },
        { title: '2. ระบบ WTMS (E-Manifest) คืออะไร?', excerpt: 'ระบบบริหารจัดการขนส่งขยะติดเชื้อ QR E-Manifest', url: 'index.html#faq', type: 'FAQ', keywords: 'wtms e-manifest qr faq' },
        { title: '3. การจัดการมูลฝอยติดเชื้อตามกฎหมาย', excerpt: 'พ.ร.บ. สาธารณสุข ISO 9001 14001', url: 'index.html#faq', type: 'FAQ', keywords: 'กฎหมาย สาธารณสุข faq' },
        { title: '4. ขอใบเสนอราคาต้องทำอย่างไร?', excerpt: 'กรอกแบบฟอร์มหรือโทร 02-817-5950 ต่อ 317', url: 'index.html#faq', type: 'FAQ', keywords: 'ใบเสนอราคา faq' }
    ];

    news.forEach(function (item) {
        searchIndex.push({
            title: item.title,
            excerpt: item.excerpt,
            url: 'news-detail.html?slug=' + item.slug,
            type: 'ข่าว',
            keywords: item.title + ' ' + item.excerpt + ' ' + item.date
        });
    });

    global.TES_SITE_DATA = {
        news: news,
        publicStatsSummary: publicStatsSummary,
        operationsDashboard: operationsDashboard,
        searchIndex: searchIndex
    };
})(typeof window !== 'undefined' ? window : this);
