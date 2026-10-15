# env/ — ค่า `--dart-define-from-file` ต่อ flavor

- คัดลอก `dev.json.example` → `dev.json` (และ `staging`/`prod`) แล้วแก้ค่า — ไฟล์ `*.json` ถูก git-ignore
- **ห้ามใส่ความลับ** (API secret, client secret, password) — ค่าทุกค่าในนี้ถูกฝังในแอปและอ่านออกได้จากไฟล์ binary
- อ่านค่าผ่าน `AppConfig` เท่านั้น (`lib/core/config/app_config.dart`)
- รัน: `flutter run --dart-define-from-file=env/dev.json`
