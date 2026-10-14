# เอกสารโครงการ

| โฟลเดอร์ | ใช้เก็บ |
|---|---|
| `requirements/` | ความต้องการ 1 ไฟล์ต่อ 1 ฟีเจอร์ (`REQ-001-*.md`) |
| `plans/` | ผลวิเคราะห์ + แผนงานทีละขั้น ก่อนลงโค้ด (`YYYY-MM-DD-*.md`) |
| `mockups/` | Mockup HTML ต่อฟีเจอร์ + `_shared/` ต้นแบบกลาง |
| `design/` | สถาปัตยกรรม, ฐานข้อมูล (ERD, data dictionary), API, design system |
| `design/process/` | เอกสารกระบวนการ / feature notes / แผนภาพกระบวนการ |
| `decisions/` | ADR — บันทึกการตัดสินใจทางเทคนิค |
| `security/` | Threat model, OWASP checklist |
| `ops/` | Environment, deploy, runbook, backup/restore, monitoring, คู่มือติดตั้ง |
| `qa/` | Test plan, verification log ของแต่ละงาน |
| `uat/` | เอกสารและชุดทดสอบ UAT ของโปรเจกต์ (ส่วนขยาย) |
| `checklists/` | Checklists งานเฉพาะ (ส่วนขยาย) |
| `credentials/` | **เฉพาะบนเครื่อง ไม่ขึ้น git** — API key, secret, service account, certificate ของแต่ละ environment (อ่านกติกาใน `credentials/README.md`) |
| `changelog.md` | การเปลี่ยนแปลงแต่ละ release |

ลำดับงาน: **requirement → plan → mockup (อนุมัติ) → code → verify → อัปเดตเอกสาร**
