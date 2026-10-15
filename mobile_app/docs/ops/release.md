# การ release

## เวอร์ชัน
- `pubspec.yaml` `version: x.y.z+build` — build number เพิ่มทุกครั้งที่อัปโหลด store; บันทึกใน `docs/changelog.md`

## ก่อน build
1. Verification เต็ม (AGENTS.md §3) + integration test บน emulator/simulator
2. Checklist `docs/security/owasp-checklist.md`
3. ตรวจขนาด: `flutter build appbundle --release --analyze-size` (งบใน `.ai/rules/60-performance.md`)

## Android
```bash
flutter build appbundle --release --flavor prod --obfuscate --split-debug-info=build/symbols --dart-define-from-file=env/prod.json
```
- Signing ตามคู่มือ Flutter (`android/key.properties` ซึ่ง git-ignore) ชี้ไป keystore ใน `docs/credentials/` บนเครื่อง หรือสร้างจาก CI secret
- ใช้ Play App Signing; upload key หาย/รั่ว → ขอ reset upload key ใน Play Console

## iOS (ต้องใช้ macOS)
```bash
flutter build ipa --release --flavor prod --obfuscate --split-debug-info=build/symbols --dart-define-from-file=env/prod.json
```
- certificate/profile จัดการโดย Xcode automatic signing หรือ CI — ไม่ commit `.p12`, `.p8`, `.mobileprovision`

## หลัง build
- อัปโหลด `build/symbols/` ไปยังเครื่องมือ crash report (เก็บเป็นความลับ ไม่ commit)
- อัปเดต privacy label (Play Data safety / App Store privacy) ถ้าการเก็บข้อมูลเปลี่ยน
- ปล่อยแบบทยอย (staged rollout) และดู crash-free sessions ≥ 99.5 %
