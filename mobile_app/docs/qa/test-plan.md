# แผนทดสอบ

| ระดับ | เครื่องมือ | อยู่ที่ | รันเมื่อ |
|---|---|---|---|
| Unit / widget | `flutter test` | `test/` | ทุกการเปลี่ยนแปลง + CI |
| Convention | `flutter test test/conventions` | `test/conventions/` | ทุกการเปลี่ยนแปลง + CI |
| Migration | เทสต์จาก `drift_dev make-migrations` | `test/drift/` | ทุกครั้งที่เปลี่ยน schema |
| Integration / performance | `flutter test integration_test` | `integration_test/` | ก่อน release (Android emulator + iOS simulator) |
| Manual | TalkBack, VoiceOver, text scale 2.0, คีย์บอร์ดบนแท็บเล็ต | — | ก่อน release |

อุปกรณ์อ้างอิงสำหรับงบประสิทธิภาพ: Android ระดับกลาง (ระบุรุ่น) + iPhone รุ่นเก่าสุดที่รองรับ (ระบุรุ่น)
