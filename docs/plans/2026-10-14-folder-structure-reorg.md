# แผนงาน: จัดระเบียบโครงสร้างตาม AI Rules (ขอบเขต B)

- Requirement: (โครงสร้างเอกสาร / scaffolding — ไม่มี REQ แยก)
- Mockup: ไม่มี
- วันที่: 14 ต.ค. 2569 · สถานะ: ทำเสร็จแล้ว

## 1. สรุปความเข้าใจ
จัด `docs/` ให้ตรง Rule ย้ายไฟล์ root เข้าโฟลเดอร์มาตรฐาน สร้าง scaffolding ว่างใน `app/` และลบ `laravel-ai-rules-kit/` โดยไม่ย้ายโค้ดธุรกิจเดิม

## 2. วิเคราะห์สิ่งที่มีอยู่แล้ว
| สิ่งที่พบ | ไฟล์ / ตาราง | ตัดสินใจ | เหตุผล |
|---|---|---|---|
| โฟลเดอร์ docs มาตรฐาน | requirements, plans, mockups, design, … | ใช้ซ้ำ | มีครบแล้ว |
| ไฟล์ docs root ~87 ไฟล์ | PLAN_*, MOBILE_*, UI_* | ย้ายเข้าโฟลเดอร์ | ตาม 90-docs |
| app/Actions, Enums, Queries | ไม่มี | สร้างว่าง | ตาม AGENTS.md §4 |
| Controllers / Services เดิม | ~300 ไฟล์ | ไม่ย้าย | ขอบเขต B |

## 3. การเปลี่ยนแปลงฐานข้อมูล
ไม่มี

## 4. ขั้นตอนการทำงาน
| # | งาน | ไฟล์ที่แตะ | วิธี verify |
|---|---|---|---|
| 1 | credentials ignore + ย้ายไฟล์อ่อนไหว | `.gitignore`, `docs/credentials/` | `git check-ignore` |
| 2 | ย้าย docs root | `docs/**` | root เหลือ README + changelog |
| 3 | scaffolding app | `app/Actions` ฯลฯ | มี `.gitkeep` |
| 4 | ลบ kit + แก้ README | `laravel-ai-rules-kit/`, `README.md` | โฟลเดอร์หาย |
| 5 | verify | — | `php artisan about` |

## 5. ความปลอดภัย (OWASP)
ไฟล์ token / SQL dump อยู่ใน `docs/credentials/` ที่ git-ignore เท่านั้น

## 6. ประสิทธิภาพ
ไม่มีผลต่อ runtime

## 7. ความเสี่ยงและแผนถอยกลับ
ลิงก์ relative ใน docs เก่าอาจพัง — แก้เฉพาะ README; ย้อนกลับด้วย `git mv` กลับที่เดิม
