# ADR-0001: Table prefixes `tb_` and `corporate_`

- วันที่: 14 ต.ค. 2569
- สถานะ: ยอมรับแล้ว

## บริบท
AI Rules kit แนะนำ prefix เดียวผ่าน `APP_TABLE_PREFIX` แต่โปรเจกต์ WTMS มี schema เดิมที่ใช้ `tb_*` สำหรับโดเมนหลัก และ `corporate_*` สำหรับ CMS

## การตัดสินใจ
- `config('project.table_prefix')` = `tb_` (ค่าเริ่มต้น / `.env` `APP_TABLE_PREFIX`)
- `config('project.allowed_table_prefixes')` = `['tb_', 'corporate_']`
- ตารางใหม่ของโดเมนหลักใช้ `tb_`
- CMS ใช้ `corporate_` ต่อไปโดยไม่บังคับย้ายชื่อ

## ผลที่ตามมา
- `TablePrefixTest` อนุญาตทั้งสอง prefix
- ไม่ rename ตารางเดิมทั้งก้อน
