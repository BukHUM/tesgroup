# docs/credentials/ — เฉพาะบนเครื่อง ห้ามขึ้น git

เก็บ: API key ของเครื่องมือ, keystore + รหัสผ่านสำหรับ signing, service-account JSON ของ store, ไฟล์ล็อกอินต่อสภาพแวดล้อม

- ป้องกัน 2 ชั้น: `.gitignore` ในโฟลเดอร์นี้ (`*`) + บรรทัดใน `.gitignore` หลัก (จาก `.gitignore.kit`)
- AI ทุกตัวห้ามเปิด อ่าน แสดงรายชื่อ สรุป หรือคัดลอกจากโฟลเดอร์นี้ (`.cursorignore`, `.aiexclude`, `.claude/settings.json`)
- ห้ามคัดลอกค่าไปไว้ในโค้ด, `env/*.json`, Gradle/Xcode, เทสต์, log, commit message, เอกสารอื่น หรือแชต
- ตรวจก่อน commit: `git check-ignore -q docs/credentials/probe.txt && git ls-files docs/credentials` (ต้องเห็นแค่ `.gitignore` กับ `README.md`)
- ถ้าเคย commit หลุด: เปลี่ยน (rotate) ที่ผู้ให้บริการก่อน แล้วค่อยล้างประวัติ git — ลบไฟล์อย่างเดียวไม่พอ
