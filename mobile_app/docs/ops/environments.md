# สภาพแวดล้อม / flavor

| Flavor | Application ID / Bundle ID | API host | ไฟล์ dart-define | ใครใช้ |
|---|---|---|---|---|
| dev | `{{APP_ID}}.dev` | | `env/dev.json` | นักพัฒนา |
| staging | `{{APP_ID}}.staging` | | `env/staging.json` | QA, ผู้ทดสอบภายใน |
| prod | `{{APP_ID}}` | | `env/prod.json` | ผู้ใช้จริง |

- รัน: `flutter run --flavor dev --dart-define-from-file=env/dev.json`
- ค่าใน `env/*.json` ไม่ใช่ความลับ (ถูกฝังในแอป) — ความลับอยู่ฝั่งเซิร์ฟเวอร์หรือ CI secret store
- เวอร์ชัน Flutter ที่ใช้: ระบุใน CI และที่นี่ (อัปเดตทุกครั้งที่อัปเกรด)
