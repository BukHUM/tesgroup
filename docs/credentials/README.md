# docs/credentials — เก็บ credential ที่ใช้งาน (ไม่ขึ้น git)

โฟลเดอร์นี้ใช้เก็บ credential ของโปรเจกต์ไว้ **บนเครื่องของเราเท่านั้น** ทุกไฟล์ในนี้ git ไม่เก็บ
ยกเว้น `README.md` กับ `.gitignore` (กันไว้ 2 ชั้น: `.gitignore` ในโฟลเดอร์นี้ + ที่ root ของโปรเจกต์)

## เก็บอะไรได้
- API key / secret ของผู้ให้บริการ (Google Cloud, LINE Developers, Firebase ฯลฯ)
- ไฟล์ service account (`*.json`), certificate / private key (`*.pem`, `*.p12`)
- รหัสเข้าระบบของแต่ละ environment (staging, production) และ `.env` สำรอง

## ตั้งชื่อไฟล์
`<environment>-<provider>-<ชื่อ>.<นามสกุล>` เช่น
- `production-google-maps.txt`
- `staging-line-messaging.env`
- `production-firebase-service-account.json`

ใน `docs/ops/environments.md` จดได้เฉพาะ **ชื่อไฟล์** ที่อยู่ในนี้ ห้ามจดค่า credential

## กติกา
1. ห้ามคัดลอกค่าจากโฟลเดอร์นี้ไปใส่ในโค้ด, `config/`, test, seeder, log, issue หรือแชท — แอปอ่านค่าจาก `.env` เท่านั้น
2. ส่ง credential ให้ทีมผ่าน password manager / secret manager ขององค์กร ห้ามส่งทางอีเมลหรือแชท
3. credential รั่วหรือสงสัยว่ารั่ว → **หมุน (rotate) ที่ต้นทางทันที** แล้วอัปเดตไฟล์ในนี้และ `.env`
4. ก่อน commit ตรวจว่าไม่มีไฟล์ในนี้หลุดเข้า git:
   ```bash
   git check-ignore -q docs/credentials/test.txt && echo "ignored OK"
   git ls-files docs/credentials   # ต้องเห็นแค่ .gitignore และ README.md
   ```
5. เครื่องมือ AI ถูกตั้งค่าไม่ให้อ่านโฟลเดอร์นี้ (`.cursorignore`, `.claude/settings.json`, `.aiexclude`) — ถ้าต้องใช้ค่า ให้คนคัดลอกไปใส่ `.env` เอง
