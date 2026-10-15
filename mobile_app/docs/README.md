# เอกสารโปรเจกต์ {{PROJECT_NAME}}

| โฟลเดอร์ | ใช้ทำอะไร |
|---|---|
| `requirements/` | ความต้องการ 1 ไฟล์ต่อฟีเจอร์ (`REQ-001-*.md` จาก `_TEMPLATE.md`) |
| `plans/` | ผลวิเคราะห์ของเดิม + แผนทีละขั้นก่อนเขียนโค้ด (`YYYY-MM-DD-*.md`) |
| `mockups/` | mockup HTML (`_shared/` = token, ui-kit, ต้นแบบ shell/รายการ/ตั้งค่า; `_TEMPLATE/` = README ของฟีเจอร์) |
| `design/` | สถาปัตยกรรม, ฐานข้อมูลในเครื่อง (ERD + data dictionary), API ที่แอปเรียกใช้, design system |
| `decisions/` | ADR — เหตุผลการตัดสินใจทางเทคนิค |
| `security/` | threat model + checklist OWASP Mobile Top 10 / MASVS |
| `ops/` | flavor/สภาพแวดล้อม, การ release (signing, store), runbook, monitoring |
| `qa/` | แผนทดสอบ + บันทึกผลตรวจ (`verification-log/`) |
| `credentials/` | ⚠ เฉพาะบนเครื่อง ไม่ขึ้น git — AI ห้ามอ่าน |
| `changelog.md` | การเปลี่ยนแปลงที่ผู้ใช้เห็น ต่อเวอร์ชัน |

ลำดับงาน: requirement (`draft → analysed`) → plan (`planned`) → mockup อนุมัติ (`mockup-approved`) → โค้ด (`in-progress`) → verification log (`done`)
เอกสารเขียนภาษาไทย วันที่ในเอกสารใช้รูปแบบ `29 ก.ย. 2569`
