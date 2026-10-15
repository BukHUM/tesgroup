# สถาปัตยกรรม — {{PROJECT_NAME}}

## แพลตฟอร์มและ stack
| ส่วน | เลือกใช้ | หมายเหตุ |
|---|---|---|
| Framework | Flutter 3.47+ (Dart 3.13+) | อัปเกรดด้วย `flutter upgrade` + `dart fix --apply` |
| Design system | `material_ui` (แยกจาก SDK ตั้งแต่ 3.47) | ห้าม `package:flutter/material.dart` |
| State / DI | flutter_riverpod 3 (ไม่ใช้ codegen) | provider ระดับ top-level |
| Routing | go_router | guard ด้วย `redirect`, ShellRoute → `AppShell` |
| ฐานข้อมูลในเครื่อง | drift (SQLite) ผ่าน drift_flutter | prefix `{{TABLE_PREFIX}}` |
| HTTP | dio ห่อด้วย `ApiClient` | https เท่านั้น, `/api/v1/` |
| ความลับ | flutter_secure_storage (`TokenStore`) | token เท่านั้น |
| เป้าหมาย | {{TARGETS}} | |
| Backend | {{BACKEND}} | ถ้าไม่มี: ค่าตั้งต่อผู้ใช้เก็บในเครื่อง |

## ชั้นของโค้ด (feature-first)
```
presentation (screens/widgets) → application (notifiers, use cases) → data (repository, DTO, DAO) → core
```
- ฟีเจอร์อยู่ใน `lib/features/<feature>/`; ของใช้ร่วมอยู่ใน `lib/core/` และ `lib/ui/`
- รายละเอียดกฎ: `.ai/rules/10-architecture.md`

## โมดูล / ฟีเจอร์
| ฟีเจอร์ | หน้าจอหลัก | ข้อมูล (API / ตาราง) | สถานะ |
|---|---|---|---|

## การเชื่อมต่อภายนอก
| ระบบ | ใช้ทำอะไร | ทาง (API ของเรา / SDK) | ADR |
|---|---|---|---|
