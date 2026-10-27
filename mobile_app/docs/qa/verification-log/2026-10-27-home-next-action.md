# Verification log: หน้าแรกแอป — การ์ดงานถัดไป + เมนูจัดกลุ่ม

- แผน: [`docs/plans/2026-10-27-home-next-action.md`](../../plans/2026-10-27-home-next-action.md)
- Mockup: [`docs/mockups/home-next-action/`](../../mockups/home-next-action/index.html) (อนุมัติ 27 ต.ค. 2569)
- วันที่: 27 ต.ค. 2569

## สิ่งที่เปลี่ยน
**เซิร์ฟเวอร์ (Laravel)**
- `MobileHomeNextActionSummary` (ใหม่): เพิ่ม `active_transfer_shipment` (เที่ยวที่ยังไม่ปิดของคนขับ) และ `end_day_pending_equipment` (นับเฉพาะตอนงานวันนี้ครบ) ใน `gethomecollectionstats` — แอปไม่ต้องเรียก API เพิ่ม
- `MobileHomeCollectionStatsCache`: cache key v6 → v7
- ชื่อเมนู/วิดเจ็ตในหน้าตั้งค่ามือถือ (`config/mobile.php`, `tab-home.blade.php`, `tab-menus.blade.php`) และข้อความไม่มีสิทธิ์ (`MobileMenuGate`) ใช้ชื่อเดียวกับแอป; เพิ่มข้อความไม่มีสิทธิ์ของเมนูส่งต่อ

**แอป (Flutter)**
- `home_next_action.dart`: เลือกการ์ดตามลำดับความสำคัญ (สแกนเข้างาน → งานค้าง → เที่ยวส่งต่อ → ความคืบหน้า → ปิดงาน → ไม่มีงาน)
- `home_next_action_card.dart`: การ์ด 6 แบบ + skeleton + โหลดไม่ได้
- `home_stats_controller.dart`: โหลดสถิติครั้งเดียว ใช้ร่วมกับตัวเลขบนเมนู; โหลดใหม่เมื่อกลับมาหน้าแรก
- `home_greeting_row.dart`: แทนการ์ดโปรไฟล์ + การ์ดนาฬิกา (ยังคุมด้วยวิดเจ็ต `employee_profile` / `server_clock`)
- `home_menu.dart`: เมนูจัดกลุ่ม ชื่อใหม่ สีไอคอนตามหน้าตั้งค่าบนเว็บ; การนำทางรวมไว้ใน `HomeMenuActions` (ใช้ร่วมกับการ์ด)
- `app_theme.dart`: `AppHomeColors` (สีโลโก้), `AppMenuColor` (สีต่อเมนู)
- `home_stats_cache.dart` / `home_collection_stats_loader.dart`: ฟิลด์ใหม่ + แก้ `hospitals_due` ที่ cache เดิมเก็บค่า `scheduled_due` ผิด

## ผลการตรวจ
| รายการ | ผล |
|---|---|
| `php artisan test -c phpunit.mysql.xml --filter=TransferHubFlowTest` (26 tests รวม `test_home_next_action_summary_returns_driver_active_shipment`) | ผ่าน |
| `php artisan test` ไฟล์สถิติหน้าแรก 5 ไฟล์ (`MobileHomeCollectionStats*`, `MobileBacklogStatsDriverComplete`, `MobileFactoryOpsBacklogScope`, `MobileMenuGate`) | 30 ผ่าน |
| `php artisan test --filter="Mobile\|SettingsMobile"` | 295 ผ่าน / 12 ล้ม — 12 ข้อเดิม ล้มก่อนงานนี้ (ตรวจด้วย stash ในงานก่อนหน้า) |
| `./vendor/bin/pint --test` ไฟล์ PHP ที่แก้ | ผ่าน |
| `flutter analyze lib` | 0 error; ไฟล์ใหม่ไม่มีคำเตือน (`home1.dart:296` เป็นโค้ดเดิม `_clock.fetchFromServer(context)`) |
| `dart format` ไฟล์ใหม่ทั้งหมด | จัดรูปแล้ว — ไฟล์เดิม (`home1.dart`, `app_theme.dart`, `home_stats_cache.dart`, loader) ไม่ผ่านตั้งแต่ HEAD จึงไม่จัดทั้งไฟล์ |
| `flutter test` | 449 ผ่าน / 2 ล้ม (ก่อนงาน: 426 / 3) — 2 ข้อ (`home_menu_parity`, `home_checkin_gate_banner`) pump `MyHome` ทั้งหน้าแล้วล้มที่ `MobileOfflineStatusBanner` เปิด sqflite ซึ่งไม่ได้ตั้งค่าใน test (ไม่มี `sqflite_common_ffi`) — สาเหตุเดิม; การ์ดและเมนูตรวจแทนด้วย `home_next_action_card_test.dart`, `home_menu_factory_visit_visibility_test.dart` |
| จอ 360 + ตัวอักษร 2 เท่า (widget test) | ผ่าน — พบและแก้ล้น 3 จุด (แถวตัวเลขความคืบหน้า, หัวกลุ่ม, ตัวเลขบนเมนู) |
| `pubspec.lock` / `.metadata` ไม่ถูกแก้โดย flutter | ผ่าน |
| ลองบนเครื่องจริง / build APK | **ยังไม่ได้ทำ** |

## ยังไม่ได้ทำ / ความเสี่ยง
- แถบโหมดฝึกอบรมบรรทัดเดียวตาม mockup — ยังใช้ `MobileDemoBanner` เดิม (ใช้หลายหน้า แยกงาน)
- รูปตัวอย่างในหน้าตั้งค่า (`public/images/mobile-settings/previews/home-*.jpg`) ต้องแคปใหม่หลังแอปขึ้น
- สถิติเซิร์ฟเวอร์ cache 2 นาที — แอปขอ `refresh=1` ทุกครั้งที่กลับมาหน้าแรกจากเมนู/การ์ด เพื่อไม่ให้การ์ดค้างสถานะเก่า
