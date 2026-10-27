# แผน: Flutter AI Rules Kit — รับเข้าแบบขั้นต่ำ (ไม่กระทบหน้างาน) — 15 ต.ค. 2569

- Requirement: ไม่มี REQ แยก — งาน hygiene หลัง commit `dde142e9` (ใส่ kit ลง `mobile_app/`)
- สถานะ: **ดำเนินการแล้ว (15 ต.ค. 2569)** — รอ commit ตามที่ผู้ใช้ขอ
- แผน Cursor: `mobile_kit_adoption_e3c55344`

## 1. เข้าใจโจทย์

ชุด Flutter AI Rules Kit ถูก copy เข้าแอป WTMS จริง แต่แอปยังรันด้วย stack เดิม (`main.dart` → Login → เมนูหน้างาน)  
เป้าหมายรอบนี้: **ทำเฉพาะที่จำเป็น** เพื่อไม่ให้ rules/scaffold หลอก AI หรือพัง CI จนไปแก้โค้ดหน้าจอผิดทาง — **ผู้ใช้ปลายทางต้องไม่เจอ error ใหม่**

### สมมติฐาน

- Scaffold ใน `lib/core`, `lib/ui`, `lib/navigation`, `lib/app.dart`, `lib/bootstrap.dart` **ยังไม่ถูก import** จากโค้ด live
- ไม่ต้องเปลี่ยนพฤติกรรม APK / เมนู / API / cache ในรอบนี้

### นอกขอบเขต (ห้ามทำจนกว่าจะมีแผนแยก + อนุมัติ)

- เปลี่ยน UI / เมนู / theme ที่ผู้ใช้เห็น
- migrate ไป `material_ui`, Riverpod, go_router, drift, dio
- ไล่ปรับ ThaiDate / tokens / focus ring / ARB ทั้งแอป

## 2. ของเดิมที่มีอยู่

| ประเภท | ของเดิม (live) | ใช้ซ้ำ / ขยาย / สร้างใหม่ | เหตุผล |
|---|---|---|---|
| Entry | `lib/main.dart` → `MyApp` | ใช้ซ้ำ — ห้ามแตะ | เป็น entry จริงของหน้างาน |
| HTTP | `lib/api/AppApiClient` (`http`) | ใช้ซ้ำ — ห้ามแตะ | สัญญา mobile API + retry/outbox |
| Cache | `lib/cache` (`sqflite`) | ใช้ซ้ำ — ห้ามแตะ | offline / QR / outbox บนเครื่อง |
| Nav / เมนู | `Navigator` + `lib/home/home_menu.dart` | ใช้ซ้ำ — ห้ามแตะ | ทุกเมนูหน้างาน |
| Log | `AppFileLogger` → Laravel | ใช้ซ้ำ | กฎ repo `mobile-laravel-logging` |
| Rules kit | `.ai/rules/`, sync scripts, docs templates | เก็บไว้ | เป็นกฎ/เอกสาร ไม่เข้า binary |
| Kit scaffold Dart | เดิมอยู่ใต้ `lib/` | ย้ายไป `tool/kit_starter/` | ไม่ได้ใช้ + มี placeholder |

## 3. ขั้นตอน (ติดตามความคืบหน้า)

| # | ทำอะไร | ไฟล์หลัก | ตรวจอย่างไร | สถานะ |
|---|---|---|---|---|
| 1 | สรุปแผนนี้ใน `docs/plans` | `docs/plans/2026-10-15-kit-adoption-minimal.md` | ไฟล์มีและสถานะชัด | **เสร็จ** |
| 2 | ซ่อม `analysis_options.yaml` — exclude `old_version/**` + `tool/kit_starter/**`; ไม่ยก lint หน้าจอเดิมเป็น error | `analysis_options.yaml` | analyze ไม่ดึง old_version/kit; ไม่มี error จาก kit | **เสร็จ** |
| 3 | อัปเดต `AGENTS.md` §0 ให้ตรง stack จริง + ห้าม migrate | `AGENTS.md` | ระบุ flutterapp / http / sqflite / Navigator | **เสร็จ** |
| 4 | รวม `.gitignore.kit` → `.gitignore` | `.gitignore` (ลบ `.gitignore.kit`) | `git check-ignore` กับ `env/dev.json` | **เสร็จ** |
| 5 | ย้าย scaffold kit ออกจาก `lib/` → `tool/kit_starter/` | `tool/kit_starter/**` | ไม่มี `lib/core|ui|navigation` | **เสร็จ** |
| 6 | Verify ไม่กระทบผู้ใช้ | — | ดูตาราง §8 | **เสร็จ** |

## 4. ข้อมูล

- **ไม่มีการเปลี่ยน** schema / cache / migration ในรอบนี้

## 5. API ที่ใช้

- **ไม่มีการเปลี่ยน** endpoint หรือ client ในรอบนี้

## 6. ความปลอดภัย

- รวม gitignore สำหรับ `env/*.json`, keystore, `key.properties`, `build/symbols`
- ไม่เปิด/อ่าน `docs/credentials/`

## 7. ความเสี่ยง / ทางเลือกที่ไม่เลือก

| ความเสี่ยง | การลดความเสี่ยง |
|---|---|
| ย้ายไฟล์ผิด | ตรวจก่อนย้ายว่าไม่มี import จาก live |
| AI ยัง rewrite ตาม kit | เขียนห้ามชัดใน `AGENTS.md` §0 |
| ทำ Phase ปรับ UX | ตัดออกจากแผนนี้ |

## 8. การตรวจสอบ (ผลรันจริง)

| ตรวจ | ผล |
|---|---|
| Entry `lib/main.dart` → `MyApp` | คงเดิม |
| ไม่แตะ `lib/home`, `lib/api`, `lib/cache`, `pubspec.yaml` deps | diff ว่าง |
| ไม่มี kit deps ใน pubspec | ไม่มี dio/riverpod/go_router/drift/material_ui |
| `env/*.json` ignored | `mobile_app/.gitignore:53:/env/*.json` |
| `flutter analyze` | ~99 issues (info/warning ของโค้ดเดิม) — **0 error จาก kit / old_version** (เดิม ~12k) |
| `flutter test` smoke | `login_smoke`, `thai_date_format`, `token_secure_store`, `widget_test` — **ผ่าน 6** |
| `home_menu_parity_test` | ล้มจาก `databaseFactory not initialized` (sqflite ใน widget test) — **ปัญหาเดิมของเทสต์ ไม่เกี่ยวกับงานนี้** ไม่แก้ในรอบนี้เพื่อไม่แตะโค้ดหน้าจอ |

## Checklist ความคืบหน้า

- [x] เขียนแผนใน `docs/plans`
- [x] อนุมัติให้ดำเนินการข้อ 2–6
- [x] แก้ `analysis_options.yaml`
- [x] แก้ `AGENTS.md`
- [x] รวม gitignore
- [x] ย้าย kit scaffold ออกจาก `lib/` → `tool/kit_starter/`
- [x] Verify ผ่านครบ §8 (ยกเว้นเทสต์ sqflite ที่เป็นของเดิม)
