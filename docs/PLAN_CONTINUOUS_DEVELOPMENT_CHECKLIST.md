# Checklist ติดตามแผนพัฒนาต่อเนื่อง

อ้างอิงแผนหลัก: [`PLAN_CONTINUOUS_DEVELOPMENT.md`](./PLAN_CONTINUOUS_DEVELOPMENT.md)

**อัปเดตล่าสุด:** พ.ค. 2026

---

## รอบที่ 1 — LINE + ประเมินใช้งานจริง

### Track A — LINE Production

- [ ] A.0 ติ๊ก Gate A1–A9 (หรือยอมรับ default)
- [ ] A.1 ตั้งค่า LINE token + webhook
- [ ] A.1 ทดสอบ `line:push-test`
- [ ] A.1 ผูกผู้รับ LINE รพ. ทดสอบ ≥ 3 แห่ง
- [ ] A.2 UAT กำลังเดินทาง + track
- [ ] A.2 UAT ใกล้ถึง
- [ ] A.2 UAT เช็คอิน / เช็คเอาท์
- [ ] A.2 UAT เปิดลิงก์ประเมิน + ส่งคะแนน
- [ ] A.2 UAT กรณีปิด LINE / ไม่มีผู้รับ
- [ ] A.3 Go-live production

### Track C — DB Production

- [ ] Backup + migrate production
- [ ] UAT Web + Mobile หลัง migrate
- [ ] schema-audit + explain baseline

---

## รอบที่ 2 — บริหารผลประเมิน

### Track B — ความพึงพอใจ

- [x] B.2 คอลัมน์สถานะประเมินในหน้ารายการเก็บขน
- [x] B.2 ฟิลเตอร์: ประเมินแล้ว / รอประเมิน / คะแนน ≤2
- [x] B.2 Badge สีตามคะแนน
- [x] B.3 หน้ารายงาน `/collection-satisfaction`
- [x] B.3 Export CSV
- [x] B.4 Auto feedback ticket เมื่อคะแนน ≤2
- [x] B.4 แจ้งเตือน `customer_satisfaction_low_score`
- [ ] B.1 Permission แยก `collection_satisfaction` (ใช้ `reports` ชั่วคราว)
- [ ] B.6 Unit/Feature tests ครบชุด
- [ ] B.5 รายงานรายสัปดาห์ (optional)

---

## รอบที่ 3 — ขยายและเสถียรภาพ

- [ ] ขยาย LINE ทุก รพ. ที่เปิดแจ้ง
- [ ] LIFF ประเมิน (optional)
- [ ] Badge LINE ในหน้ารายการ รพ.
- [ ] Mobile offline / performance ตามแผนแยก

---

## สรุปความคืบหน้า

| Track | เสร็จ | ทั้งหมด (โดยประมาณ) |
|-------|------|---------------------|
| A LINE go-live | 0 | 10 |
| B บริหารประเมิน | 7 | 9 |
| C DB production | 0 | 3 |
