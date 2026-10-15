# Verification — Source Code badge follows `.git` HEAD (2026-10-15)

## Question
หลัง pull แล้ว badge ค้าง (เช่น `0b14aea` / 13:14) — ต้องรัน `deploy:write-manifest` ทุกครั้งหรือไม่?

## Answer
เดิม badge อ่านแค่ `deploy.json` → ถ้า git hook ไม่ยิง (panel pull / reset) จะค้าง  
ตอนนี้ badge **อ่าน commit จากไฟล์ `.git`** เมื่อ manifest เก่า — **ไม่ต้องรัน manifest มือทุก pull** เพื่อให้เลข commit ตรง

## Tests
```
php artisan test --filter=DeployManifestTest
→ PASS 6 tests, 22 assertions
```
