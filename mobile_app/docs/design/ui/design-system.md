# Design system

แหล่งเดียว: `design/tokens.json` → `dart run scripts/sync_mockup_tokens.dart` → `lib/ui/theme/app_tokens.g.dart` + `docs/mockups/_shared/tokens.css`

## Token
- สี: กลาง `ink` 50–900 + แบรนด์ `brand` (teal เข้ม `#1f6f67`) + success / warning / danger / info — คู่สีข้อความผ่าน contrast ≥ 4.5:1
- Ring (focus เดียวของแอป): `brand.600` ความทึบ 35% กว้าง 3
- มุมโค้ง 6 / 8 · ระยะห่างตาราง 4 px · ฟอนต์ IBM Plex Sans Thai (ฝังในแอป) line-height 1.6
- Layout: sidebar 256 / rail 64, top bar 56, ช่องกรอก 448 / 576, จุดแบ่งจอ 640 / 768 / 1024 / 1280, gutter 16 / 24 / 32

## Widget ในชุด (`lib/ui/kit`, `lib/ui/shell`)
`AppTextField` · `AppButton` · `RingFocus` · `AppTable` · `AppPagination` · `AppTabs` · `AppPanel` + `AppBadge` · `AppHint` · `CopyField` · `SecretField` · `AppShell` · `AppSidebar` · `UserMenu` · `AppPage` / `AppGutter`

## ทำ / ห้ามทำ
- ทำ: พื้นเรียบ เส้นขอบ 1px แทนเงา, ลำดับความสำคัญด้วยขนาด/น้ำหนักตัวอักษร, ข้อความไทยจริง
- ห้าม: gradient ม่วง/ฟ้า/ชมพู, glass (`BackdropFilter`), emoji, ไอคอน sparkle, การ์ด KPI สำเร็จรูป 4 ใบ, pill ทุกปุ่ม, animation ทุกที่, สี seed ม่วงของ Material — รายการเต็มใน `.ai/rules/50-ui-ux.md`
