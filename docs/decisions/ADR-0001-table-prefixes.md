# ADR-0001: Table prefix `tb_`

- วันที่: 14 ต.ค. 2569
- อัปเดต: 14 ต.ค. 2569 (แยก Corporate Web ออก)
- สถานะ: ยอมรับแล้ว

## บริบท
AI Rules kit แนะนำ prefix เดียวผ่าน `APP_TABLE_PREFIX` โปรเจกต์ WTMS ใช้ schema เดิม `tb_*` สำหรับโดเมนหลัก

เดิมมี `corporate_*` สำหรับ CMS ใน monorepo เดียวกัน — ย้ายไปแอป `tesgroup-corporate` แล้ว

## การตัดสินใจ
- `config('project.table_prefix')` = `tb_` (ค่าเริ่มต้น / `.env` `APP_TABLE_PREFIX`)
- `config('project.allowed_table_prefixes')` = `['tb_']`
- ตารางใหม่ของโดเมนหลักใช้ `tb_`
- Corporate CMS / public site อยู่ที่ repo `tesgroup-corporate` (ตาราง `corporate_*` ไม่ใช่ส่วนของ WTMS อีกต่อไป)

## ผลที่ตามมา
- `TablePrefixTest` ตรวจเฉพาะ prefix ที่อนุญาตใน WTMS
- Migration `2026_10_14_000000_drop_corporate_cms_tables` ลบตาราง CMS ที่ค้างใน DB WTMS
