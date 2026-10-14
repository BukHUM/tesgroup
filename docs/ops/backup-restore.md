# Backup & restore

- ฐานข้อมูล: `mariadb-dump --single-transaction --routines --triggers` ทุกวัน, เก็บ 30 วัน, เก็บนอกเครื่อง
- ไฟล์ upload (`storage/app/private`): sync ทุกวัน
- ทดสอบ restore อย่างน้อยเดือนละครั้ง และบันทึกผลที่นี่
