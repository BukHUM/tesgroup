# Design system

Token อยู่ที่ `resources/css/ui-kit.css` (Tailwind v4 `@theme`) — ห้าม hard-code สีใน view

| หมวด | ค่า |
|---|---|
| ฟอนต์ | IBM Plex Sans Thai (self-host), body 15px, line-height 1.6+ |
| สี | neutral `ink-*` / `line` / `surface` + brand 1 สี + success/warning/danger/info |
| Radius | 6px (control), 8px (card) |
| Spacing | grid 4px |
| Focus | ring อย่างเดียว (`ring-2 ring-brand-600/30`) — border ไม่เปลี่ยน |
| Icon | ชุดเดียว (Lucide หรือ Heroicons) 16/20px |

## Components (`resources/views/components/ui/`)
input · select · textarea · button (`.btn`) · table / th / td · pagination · per-page · badge · modal · drawer · empty-state · flash

## ตารางตามขนาดจอ
| ขนาด | แสดง |
|---|---|
| < 640px | Lite card list (ฟิลด์ primary) + แตะเพื่อดูรายละเอียด |
| 640–767px | ตาราง: primary |
| 768–1023px | + secondary |
| ≥ 1024px | + tertiary (ครบทุกคอลัมน์) |

## สิ่งที่ห้ามใช้ (ดูแล้วรู้ว่า AI ทำ)
gradient ม่วง-น้ำเงิน, gradient text, glassmorphism, emoji ใน UI, ไอคอนประกาย/AI, การ์ด KPI 4 ใบหน้าตาเหมือนกัน, hero ใหญ่ในระบบหลังบ้าน, rounded-3xl ทุกอย่าง, ข้อความการตลาดลอย ๆ, animation ทุกจุด

## Sidebar (เมนูด้านซ้าย)
| หัวข้อ | กติกา |
|---|---|
| ที่มาของเมนู | `config/navigation.php` ที่เดียว (กรองตามสิทธิ์ `can`) |
| เมนูหลัก (กลุ่ม) | คลิกเพื่อขยาย/ย่อ, **ค่าเริ่มต้นปิดทุกกลุ่ม**, กลุ่มที่มีหน้าปัจจุบันเปิดอัตโนมัติ |
| จำสถานะ | เก็บใน DB ต่อผู้ใช้ (`{prefix}user_preferences`, key `sidebar`) — login ใหม่/เครื่องอื่นเห็นเหมือนเดิม, ผู้ใช้คนอื่นเห็นของตัวเอง |
| Scroll | เลื่อนได้แต่ไม่แสดง scrollbar (`scrollbar-none`) |
| ปุ่ม hamburger | ≥ 1024px สลับ **เต็ม (ไอคอน+ชื่อ) ↔ แถบไอคอน (w-16)** — ไม่ซ่อนเมนูทั้งหมด, จำต่อผู้ใช้ · < 1024px เปิดเป็น drawer + overlay, ปิดด้วย overlay / Esc / เลือกเมนู |
| แถบไอคอน | ทุกเมนูหลักและกลุ่มต้องมีไอคอนไม่ซ้ำกัน · ชี้/focus แล้วเห็นชื่อ (tooltip) · คลิกไอคอนกลุ่ม → flyout รายการย่อยข้างแถบ (ปิดด้วยคลิกนอก/Esc/เลือกเมนู) · กลุ่มของหน้าปัจจุบันไฮไลต์ |
| ไอคอน | SVG ชุดเดียว (Lucide) — ไม่ใช้ emoji |
| Active | พื้น `brand-50` + ตัวอักษร `brand-700`, `aria-current="page"` |

## หน้าตั้งค่า / หน้าที่มีหลายส่วนงาน
| ระดับ | รูปแบบ | กติกา |
|---|---|---|
| 1 | แถบ (`<x-ui.tabs>`) | 1 แถบ = 1 ส่วนหลัก, เลือกด้วย `?tab=` (ลิงก์ได้ / reload แล้วอยู่แถบเดิม), โหลดข้อมูลเฉพาะแถบที่เปิด |
| 2 | การ์ดย่อ/ขยาย (`<x-ui.panel>`) | ไม่มีแถบซ้อน, **ค่าเริ่มต้นย่อ**, จำสถานะต่อผู้ใช้ (`panels`), มี error แล้วเปิดเอง, badge สถานะแสดงแม้ย่อ, 1 panel = 1 ฟอร์ม |
| Hint | `<x-ui.hint>` | ทำไมต้องตั้งค่า → ลิงก์ไปเอา key (จาก `config/external_links.php`) → ขั้นตอนสั้น ๆ → ค่าที่ต้องคัดลอกกลับ (`<x-ui.copy-field>`) |

ตัวอย่าง Blade:
```blade
@php($tabs = ['general' => 'ทั่วไป', 'security' => 'ความปลอดภัย', 'integrations' => 'การเชื่อมต่อ'])
<x-ui.tabs :tabs="$tabs" :current="$tab" />

@if ($tab === 'integrations')
    <x-ui.panel key="settings.integrations.line" title="LINE Messaging API"
                description="ส่งแจ้งเตือนสถานะคำสั่งซื้อถึงลูกค้าผ่าน LINE OA"
                :fields="['line_channel_id', 'line_channel_secret', 'line_access_token']">
        <x-slot:status><span @class(['badge', 'badge-success' => $line->connected, 'badge-muted' => ! $line->connected])>{{ $line->connected ? 'เชื่อมต่อแล้ว' : 'ยังไม่ตั้งค่า' }}</span></x-slot:status>

        <x-ui.hint :links="['line-developers-console', 'line-messaging-api-docs']">
            <x-slot:why>ใช้ส่งข้อความจาก LINE OA ของร้าน ถ้าไม่ตั้งค่า ลูกค้าจะได้รับแจ้งทางอีเมลเท่านั้น</x-slot:why>
            <ol>
                <li>เข้า LINE Developers Console → เลือก Provider → สร้าง Channel แบบ Messaging API</li>
                <li>แท็บ Basic settings: คัดลอก Channel ID และ Channel secret</li>
                <li>แท็บ Messaging API: Issue Channel access token และวาง Webhook URL ด้านล่าง</li>
            </ol>
        </x-ui.hint>

        <x-ui.copy-field label="Webhook URL (คัดลอกไปวางใน LINE Developers)" :value="route('webhooks.line')" />

        <form method="POST" action="{{ route('settings.line.update') }}" class="space-y-4">
            @csrf @method('PUT')
            <x-ui.input name="line_channel_id" label="Channel ID" hint="ตัวเลข 10 หลัก" required />
            <x-ui.input name="line_channel_secret" label="Channel secret" type="password" hint="เว้นว่างถ้าไม่เปลี่ยน" />
            <button class="btn btn-primary">บันทึก</button>
        </form>
    </x-ui.panel>
@endif
```

## App shell: ความกว้างและแนว
| กติกา | รายละเอียด |
|---|---|
| เนื้อหาเต็มความกว้าง | `<main>` ห้ามมี `mx-auto max-w-*` — การ์ด/ตาราง/panel ยืดเต็มพื้นที่ข้าง sidebar |
| ขอบตรงกับ header | header และ main ใช้ `.page-gutter` ตัวเดียวกัน (`px-4 sm:px-6 lg:px-8`) → ขอบซ้ายหัวข้อตรงกับ breadcrumb, ขอบขวาเนื้อหาตรงกับเมนูผู้ใช้ |
| จำกัดความกว้างเฉพาะ element | ช่องกรอก `max-w-md`–`max-w-3xl`, ข้อความยาว `max-w-prose` — ชิดซ้ายเสมอ |

## เมนูผู้ใช้ (มุมขวาบน)
- ปุ่ม avatar (ตัวอักษรแรก) + ชื่อ → dropdown: ชื่อ + อีเมล, รายการจาก `config/user_menu.php` (โปรไฟล์, เปลี่ยนรหัสผ่าน, 2FA), เส้นคั่น, **ออกจากระบบ** (POST + CSRF) อยู่ล่างสุด
- **ไม่มีปุ่มออกจากระบบใน sidebar**
- คีย์บอร์ด: เปิดแล้ว focus รายการแรก, ↑/↓ เลื่อน, Esc ปิดและกลับไปที่ปุ่ม, คลิกนอกเมนู/Tab ปิด · จอเล็กแสดงแค่ avatar
