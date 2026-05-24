# แผนพัฒนา: ตั้งค่าการแจ้งเตือน (Notification Settings) ในเมนูตั้งค่าระบบ

เอกสารนี้วิเคราะห์สถานะปัจจุบัน ออกแบบเป้าหมาย และกำหนด **ลำดับก่อน–หลัง** สำหรับเพิ่มฟังก์ชันกำหนดการแจ้งเตือน (อีเมล, LINE OA, ผู้รับ, ประเภทเหตุการณ์) ผ่าน UI ใน **ตั้งค่าระบบ** แทนการพึ่ง `.env` อย่างเดียว

**เอกสารที่เกี่ยวข้อง**

| เอกสาร | ความสัมพันธ์ |
|--------|----------------|
| [`NOTIFICATION_SYSTEM.md`](./NOTIFICATION_SYSTEM.md) | กระดิ่งในเว็บ (`tb_notifications`) — พนักงาน |
| [`LINE_HOSPITAL_COLLECTION_NOTIFICATIONS.md`](./LINE_HOSPITAL_COLLECTION_NOTIFICATIONS.md) | LINE ลูกค้าโรงพยาบาล — เก็บขนสำเร็จ/ใกล้ถึง |
| [`LINE_TEAM_SETUP.md`](./LINE_TEAM_SETUP.md) | ขั้นตอนตั้ง LINE OA ภายนอก |
| [`LINE_IMPLEMENTATION_TODO.md`](./LINE_IMPLEMENTATION_TODO.md) | To-do LINE เดิม (implement แล้วบางส่วน) |
| [`SYSTEM_HEALTH_MONITORING.md`](./SYSTEM_HEALTH_MONITORING.md) | แหล่งเหตุการณ์ “ระบบมีปัญหา” ในอนาคต |
| [`UI_STANDARD.md`](./UI_STANDARD.md) / [`UI_IMPLEMENTATION_GUIDE.md`](./UI_IMPLEMENTATION_GUIDE.md) | มาตรฐาน UI หน้าตั้งค่า |

**สถานะเอกสาร:** แผนงาน (ยังไม่ implement) — อัปเดต 2026-05-24

---

## สารบัญ

1. [เป้าหมายและขอบเขต](#1-เป้าหมายและขอบเขต)
2. [สถานะปัจจุบัน (As-Is)](#2-สถานะปัจจุบัน-as-is)
3. [ปัญหาและโอกาส](#3-ปัญหาและโอกาส)
4. [สถาปัตยกรรมเป้าหมาย (To-Be)](#4-สถาปัตยกรรมเป้าหมาย-to-be)
5. [การออกแบบข้อมูล](#5-การออกแบบข้อมูล)
6. [UI/UX ที่เสนอ](#6-uiux-ที่เสนอ)
7. [แคตตาล็อกเหตุการณ์ (Event Catalog)](#7-แคตตาล็อกเหตุการณ์-event-catalog)
8. [ลำดับพัฒนาแบบ Phase (ก่อน–หลัง)](#8-ลำดับพัฒนาแบบ-phase-ก่อนหลัง)
9. [รายการไฟล์ที่คาดว่าจะแตะ](#9-รายการไฟล์ที่คาดว่าจะแตะ)
10. [การย้ายจาก .env และ backward compatibility](#10-การย้ายจาก-env-และ-backward-compatibility)
11. [ความปลอดภัยและ PDPA](#11-ความปลอดภัยและ-pdpa)
12. [การทดสอบและ UAT](#12-การทดสอบและ-uat)
13. [ความเสี่ยงและข้อตัดสินใจที่ต้องตกลง](#13-ความเสี่ยงและข้อตัดสินใจที่ต้องตกลง)

---

## 1. เป้าหมายและขอบเขต

### 1.1 เป้าหมายหลัก (จากความต้องการ)

| # | ความต้องการ | รายละเอียด |
|---|-------------|------------|
| G1 | **อีเมล** | ตั้งค่า SMTP / From, เปิด–ปิดช่องทาง, ทดสอบส่ง |
| G2 | **เลือกผู้รับ** | กำหนดว่าแจ้งใคร (ตาม role / user / อีเมลภายนอก) |
| G3 | **เลือกประเภทเหตุการณ์** | เปิดเฉพาะ event ที่ต้องการ — ลดการรบกวนผู้ใช้ |
| G4 | **LINE ผ่าน UI** | ค่า `LINE_*` ที่ตั้งใน `.env` วันนี้ ให้แอดมินจัดการจากหน้าตั้งค่าได้ |
| G5 | **บริหารง่าย** | อยู่ในเมนู **ตั้งค่าระบบ** เหมือน Backup / Audit Log (subnav + การ์ดภาพรวม) |

### 1.2 ขอบเขตที่ **รวม** ในแผนนี้

- หน้า **ตั้งค่าการแจ้งเตือน** (`/settings/notifications`) ภายใต้ permission `settings`
- เก็บการตั้งค่าระดับระบบในฐานข้อมูล (ไม่ใช่ session)
- ชั้นกลาง **NotificationDispatcher** ตรวจกฎก่อนส่งทุกช่องทาง
- ย้าย credentials LINE OA + SMTP จาก `.env` มาเป็น **ค่าหลักใน DB** (`.env` เป็น fallback ตอน deploy ครั้งแรก)
- บันทึก **delivery log** สำหรับอีเมล (คล้าย `tb_line_message_log`)

### 1.3 ขอบเขตที่ **ไม่รวม** ใน Phase แรก (ทำทีหลังได้)

| รายการ | เหตุผล |
|--------|--------|
| SMS / Push mobile (FCM) | มี stub ใน `SettingsController::updateNotifications` แต่ยังไม่มี infra |
| การตั้งค่า LINE ผู้รับ **ต่อโรงพยาบาล** | มี UI อยู่แล้วที่หน้าโรงพยาบาล — ไม่ย้ายมารวม |
| แก้ logic กระดิ่งในเว็บให้เคารพกฎใหม่ทั้งหมด | Phase แรกโฟกัส **อีเมล + LINE credentials + กฎระดับระบบ**; กระดิ่งค่อย sync ใน Phase 6 |
| LINE Notify API (legacy) | โปรเจกต์ใช้ **LINE Messaging API** เท่านั้น |

---

## 2. สถานะปัจจุบัน (As-Is)

### 2.1 โมดูลตั้งค่าระบบ

```
/settings                    → ภาพรวม (การ์ด 6 ใบ)
/settings/backup             → สำรองข้อมูล
/settings/audit-log          → Audit + retention (tb_app_settings)
/settings/system-info        → ข้อมูลเซิร์ฟเวอร์
/settings/maintenance        → บำรุงรักษา
/settings/scripts            → สคริปต์ CLI
```

- **Navigation:** `resources/views/settings/partials/subnav.blade.php` + `layouts/partials/sidebar-nav.blade.php` (6 รายการเดียวกัน)
- **Controller:** `app/Http/Controllers/SettingsController.php`
- **Persistent settings:** `tb_app_settings` ผ่าน `AppSettingService` (ตอนนี้มี `audit_log_retention_days` เป็นหลัก)

### 2.2 ช่องทางแจ้งเตือนที่มีอยู่ — แยก 3 ระบบ

```mermaid
flowchart LR
    subgraph A [A: กระดิ่งเว็บ — พนักงาน]
        TN[tb_notifications]
        NC[NotificationController]
    end
    subgraph B [B: LINE — ลูกค้าโรงพยาบาล]
        LCN[LineCollectionNotificationService]
        LMS[LineMessagingService]
        REC[tb_hospital_line_recipient]
        LLOG[tb_line_message_log]
    end
    subgraph C [C: อีเมล]
        MAIL[config/mail.php + .env]
        NONE[ยังไม่มีการส่งจริง]
    end
    T1[Transaction / Feedback] --> TN
    T2[Departure / GPS / Check-out] --> LCN
    LCN --> LMS
```

| ช่องทาง | เก็บ config | ผู้รับ | Trigger หลัก |
|---------|-------------|--------|--------------|
| **กระดิ่งเว็บ** | ไม่มี preference | `user_id` ต่อคน / ตาม role ใน `FeedbackNotificationService` | สร้างรายการขนส่ง, check-in/out, feedback |
| **LINE OA** | `.env` → `config/line.php` | `tb_hospital_line_recipient` + toggle ต่อ `tb_hospital` | `departure`, `near_arrival`, `completed_survey`, `test` |
| **อีเมล** | `.env` → `config/mail.php` (`MAIL_MAILER=log`) | — | **ไม่มี** |

### 2.3 Stub ที่มีอยู่แล้วแต่ยังไม่ครบ

| ส่วน | สถานะ |
|------|--------|
| Route `POST /settings/notifications` (`settings.notifications`) | มี — เก็บ **session** เท่านั้น |
| `SettingsController::updateNotifications()` | fields: `email_notifications`, `sms_notifications`, `push_notifications`, `transaction_alerts`, `system_updates` |
| Blade form สำหรับ notifications | **ไม่มี** |
| Audit middleware | map `settings.notifications` → `settings_update` |

### 2.4 ตัวแปร `.env` ที่เกี่ยวข้อง (วันนี้)

**LINE (ย้ายมา UI ได้ตรงๆ)**

| ตัวแปร | ใช้ที่ |
|--------|--------|
| `LINE_CHANNEL_SECRET` | Webhook signature |
| `LINE_CHANNEL_ACCESS_TOKEN` | Push / profile API |
| `LINE_NEAR_DISTANCE_KM` | ระยะ “ใกล้ถึง” default |
| `LINE_WEBHOOK_ENABLED` | เปิด/ปิด webhook |
| `LINE_WEBHOOK_SKIP_SIGNATURE_VERIFY` | dev only |
| `LINE_WEB_TEST_DRIVER_LAT/LNG` | ทดสอบจากเว็บ |

**MAIL (ย้ายมา UI ได้)**

| ตัวแปร | หมายเหตุ |
|--------|----------|
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | SMTP |
| `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | ผู้ส่ง |
| `MAIL_SCHEME`, `MAIL_URL`, … | ตาม `config/mail.php` |

**ที่ควรคงใน `.env` (ไม่ย้าย UI)**

| ตัวแปร | เหตุผล |
|--------|--------|
| `TRACK_*`, `SURVEY_*` | พฤติกรรมแผนที่/ลิงก์ — ไม่ใช่ “notification” โดยตรง |
| `APP_KEY` | ใช้ encrypt ค่าลับใน DB |

---

## 3. ปัญหาและโอกาส

| ปัญหา | ผลกระทบ | ทิศทางแก้ |
|--------|---------|-----------|
| แก้ LINE/SMTP ต้อง SSH แก้ `.env` + `config:clear` | ช้า, เสี่ยงผิด production | UI + DB + encrypted secrets |
| ไม่มีกฎ “ส่งแค่ event X ให้ role Y” | สแปมกระดิ่ง / อีเมล (เมื่อมี) | ตารางกฎ `event × channel × recipients` |
| Session stub ไม่ persist | ตั้งค่าแล้วหายหลัง logout | ย้ายไป `tb_app_settings` / ตารางใหม่ |
| LINE log มีแล้ว แต่อีเมลไม่มี | debug ยาก | `tb_notification_delivery_log` |
| Backup / health ไม่แจ้งใคร | พลาด incident | event ใหม่ใน catalog |

---

## 4. สถาปัตยกรรมเป้าหมาย (To-Be)

### 4.1 หลักการออกแบบ

1. **แยก “credentials” กับ “กฎการส่ง”** — รหัส LINE / รหัส SMTP เก็บแยกจาก matrix event
2. **แยก “ลูกค้า (โรงพยาบาล)” กับ “พนักงาน/แอดมิน”** — LINE ลูกค้ายังจัดการที่ master โรงพยาบาล; หน้า settings เป็น **ระดับระบบ + แจ้งทีมงาน**
3. **Single entry point** — โค้ดเดิมเรียก `LineCollectionNotificationService` / (อนาคต) `Mail` ผ่าน `NotificationDispatcherService` ที่เช็คกฎก่อน
4. **Fail-safe** — ถ้าปิด channel หรือไม่มีผู้รับ → skip + log `skipped` (ไม่ throw ทำให้ transaction พัง)
5. **Config resolution:** `DB (encrypted)` → `env` → `config default`

### 4.2 แผนภาพชั้นบริการ

```mermaid
flowchart TB
    subgraph triggers [Business events]
        TX[Transaction lifecycle]
        FB[Feedback]
        BK[Backup / Maintenance]
        HL[LINE push failure]
        SH[System health]
    end

    subgraph core [ใหม่]
        ND[NotificationDispatcherService]
        NR[NotificationRuleRepository]
        CS[ChannelSettingsService]
    end

    subgraph channels [Channels]
        WEB[Web bell - existing]
        EM[EmailChannel - new]
        LN[LineChannel - refactor read config]
    end

    triggers --> ND
    ND --> NR
    ND --> CS
    ND --> WEB
    ND --> EM
    ND --> LN
    EM --> DLOG[tb_notification_delivery_log]
    LN --> LLOG[tb_line_message_log]
```

### 4.3 สิ่งที่ **ไม่เปลี่ยน** ใน Phase แรก

- Flow ลิงก์ `/track/{token}`, `/survey/{token}`
- การผูก LINE user ที่โรงพยาบาล + webhook `POST /api/line/webhook`
- ข้อความภาษาไทยใน `LineCollectionNotificationService` (แก้ได้ทีหลังเป็น template)

---

## 5. การออกแบบข้อมูล

### 5.1 ทางเลือก storage (ตัดสินใจแนะนำ)

| ข้อมูล | แนะนำ | เหตุผล |
|--------|--------|--------|
| SMTP / LINE secrets | ตาราง `tb_notification_channel_config` + **encrypt** ด้วย `Crypt::encryptString()` | ไม่เก็บ plaintext ใน `tb_app_settings`; rotate ได้ |
| กฎ event × channel | ตาราง `tb_notification_rules` | query/update ง่าย, ไม่ blob JSON ใหญ่ |
| ค่า default ระยะใกล้ถึง | `tb_app_settings` key `line_near_distance_km` | สอดคล้อง `audit_log_retention_days` |
| User preference (อนาคต) | `tb_user_notification_preferences` | แยกจากระดับระบบ |

### 5.2 Migration ร่าง: `tb_notification_channel_config`

```sql
-- ร่าง schema (ปรับตอน implement)
CREATE TABLE tb_notification_channel_config (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    channel VARCHAR(32) NOT NULL COMMENT 'email|line',
    config_key VARCHAR(64) NOT NULL COMMENT 'เช่น smtp_host, channel_access_token',
    config_value TEXT NULL COMMENT 'encrypt ถ้า is_secret=1',
    is_secret TINYINT(1) NOT NULL DEFAULT 0,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY uq_channel_key (channel, config_key)
);
```

**คีย์ที่เก็บ (email):** `enabled`, `mailer`, `host`, `port`, `username`, `password`, `encryption`, `from_address`, `from_name`

**คีย์ที่เก็บ (line):** `enabled`, `channel_secret`, `channel_access_token`, `near_distance_km`, `webhook_enabled`, `webhook_skip_signature_verify`, `web_test_driver_lat`, `web_test_driver_lng`

### 5.3 Migration ร่าง: `tb_notification_rules`

```sql
CREATE TABLE tb_notification_rules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    event_key VARCHAR(64) NOT NULL COMMENT 'เช่น transaction_created',
    channel VARCHAR(32) NOT NULL COMMENT 'web|email|line_staff',
    enabled TINYINT(1) NOT NULL DEFAULT 1,
    recipient_mode VARCHAR(32) NOT NULL DEFAULT 'none'
        COMMENT 'none|roles|users|permission|external_emails|hospital_line',
    recipient_payload JSON NULL COMMENT 'role_ids[], user_ids[], emails[]',
    created_at TIMESTAMP NULL,
    updated_at TIMESTAMP NULL,
    UNIQUE KEY uq_event_channel (event_key, channel)
);
```

> **หมายเหตุ:** `channel = line_staff` ใช้สำหรับแจ้งแอดมินทาง LINE (ถ้าต้องการในอนาคต) — **Phase 1–5 โฟกัส `web` + `email`**. LINE ลูกค้ายังใช้ `LineCollectionNotificationService` โดยตรง แต่อ่าน credentials จาก `ChannelSettingsService`

### 5.4 Migration ร่าง: `tb_notification_delivery_log`

```sql
CREATE TABLE tb_notification_delivery_log (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    channel VARCHAR(32) NOT NULL,
    event_key VARCHAR(64) NULL,
    recipient VARCHAR(255) NOT NULL COMMENT 'email หรือ line_user_id',
    subject VARCHAR(255) NULL,
    status VARCHAR(16) NOT NULL COMMENT 'sent|failed|skipped',
    error_message TEXT NULL,
    meta JSON NULL,
    created_at TIMESTAMP NULL,
    INDEX idx_channel_created (channel, created_at)
);
```

### 5.5 Service classes (ใหม่)

| Class | หน้าที่ |
|-------|---------|
| `ChannelSettingsService` | อ่าน/เขียน config ต่อ channel; merge env+DB; cache 5–60 นาที |
| `NotificationRuleService` | CRUD กฎ; `isEnabled(event, channel)` |
| `NotificationRecipientResolver` | แปลง `recipient_mode` + payload → รายการ email / user ids |
| `NotificationDispatcherService` | `dispatch(eventKey, context)` → เรียก channel ที่เปิด |
| `EmailNotificationChannel` | ส่ง Mailable; log delivery |
| `LineConfigBridge` | ให้ `LineMessagingService` อ่าน token จาก `ChannelSettingsService` แทน `config()` อย่างเดียว |

### 5.6 ขยาย `AppSettingService` (ทางเลือกเสริม)

สำหรับ flag ง่ายๆ ไม่ต้องมีตาราง:

- `notifications_master_enabled` (kill switch ทั้งระบบ)
- `email_notifications_enabled`
- `line_notifications_enabled` (ระดับ OA — ไม่ใช่ per hospital)

---

## 6. UI/UX ที่เสนอ

### 6.1 Navigation (เพิ่มรายการที่ 7)

| ตำแหน่ง | ข้อความ | Route |
|---------|---------|-------|
| Sidebar + subnav + การ์ดภาพรวม | **ตั้งค่าการแจ้งเตือน** | `settings.notifications` (GET) |

แก้ไฟล์:

- `resources/views/settings/partials/subnav.blade.php` — เพิ่มใน `$settingsNav`
- `resources/views/layouts/partials/sidebar-nav.blade.php` — เพิ่มลิงก์ย่อย
- `resources/views/settings/index.blade.php` — การ์ดใหม่ (ไอคอน `fa-bell`)

### 6.2 โครงหน้า `/settings/notifications`

ใช้ layout เดียวกับ Audit Log: header + subnav + การ์ดแยกส่วน

```
┌─────────────────────────────────────────────────────────────┐
│ ตั้งค่าการแจ้งเตือน                          [กลับภาพรวม] │
├─────────────────────────────────────────────────────────────┤
│ [ภาพรวม] [อีเมล] [LINE OA] [กฎเหตุการณ์] [ประวัติการส่ง]   │  ← sub-tabs ในหน้า (anchor หรือ query ?tab=)
└─────────────────────────────────────────────────────────────┘
```

#### แท็บ ภาพรวม

- สถานะช่องทาง: อีเมล ✓/✗, LINE ✓/✗, กระดิ่งเว็บ (ข้อความว่าจัดการที่แท็บกฎ)
- ปุ่ม **ทดสอบการเชื่อมต่อ** แยกอีเมล / LINE
- ลิงก์ไป [`LINE_TEAM_SETUP.md`](./LINE_TEAM_SETUP.md) สำหรับสร้าง Channel ครั้งแรก
- แสดง Webhook URL คัดลอกได้: `{APP_URL}/api/line/webhook`

#### แท็บ อีเมล (SMTP)

| ฟิลด์ | UI |
|-------|-----|
| เปิดใช้งานอีเมล | toggle |
| Mailer | select (`smtp`, `log` สำหรับ dev) |
| Host / Port | input |
| Encryption | select tls/ssl/none |
| Username / Password | input (password แสดง •••••• ถ้ามีค่าเดิม) |
| From address / name | input |
| ทดสอบส่ง | ปุ่ม + input อีเมลปลายทาง (default = อีเมลผู้ login) |

#### แท็บ LINE OA

| ฟิลด์ | UI |
|-------|-----|
| เปิดใช้งาน LINE | toggle |
| Channel secret | password field |
| Channel access token | password field (ยาว) |
| ระยะใกล้ถึง default (กม.) | number |
| เปิด webhook | toggle + คำเตือน production |
| ข้าม verify signature | toggle (แสดงเฉพาะเมื่อ `APP_DEBUG=true`) |
| พิกัดทดสอบเว็บ | lat/lng |
| ทดสอบ push | เลือกโรงพยาบาล → เรียก logic เดิม `sendTestToHospital` |

> **ไม่ย้าย** UI ผู้รับ LINE ต่อโรงพยาบาลมาที่นี่ — ใส่ลิงก์ “จัดการผู้รับที่หน้าโรงพยาบาล”

#### แท็บ กฎเหตุการณ์

ตาราง / matrix:

| เหตุการณ์ | กระดิ่งเว็บ | อีเมล | ผู้รับ |
|-----------|------------|-------|--------|
| รายการขนส่งใหม่ | ☑ | ☐ | เลือก role… |
| … | | | |

- กลุ่ม accordion: **การขนส่ง**, **Feedback**, **ระบบ**, **LINE (ลูกค้า)** — กลุ่มสุดท้ายเป็น **คำอธิบาย** + ลิงก์ไป hospital (เปิด/ปิดต่อ รพ. อยู่แล้ว)
- ปุ่ม **บันทึก** ทีละกลุ่ม หรือบันทึกทั้งหมด

#### แท็บ ประวัติการส่ง

- ตาราง filter: ช่องทาง, สถานะ, วันที่
- รวม LINE log เดิม (`tb_line_message_log`) แบบ read-only tab หรือลิงก์ไปหน้าเดิมถ้ามี

### 6.3 พฤติกรรม UX สำคัญ

- บันทึกแล้ว **invalidate cache** (`ChannelSettingsService`, `config` ไม่ต้อง rebuild .env)
- รหัสผ่าน / token: ถ้าเว้นว่างตอน save = **ไม่เปลี่ยนค่าเดิม**
- แสดง badge “ใช้ค่าจาก .env” ถ้ายังไม่เคยบันทึกใน DB (ช่วง migrate)
- ทุก POST ผ่าน audit (`settings_update` / event ใหม่ `notification_settings_update`)

---

## 7. แคตตาล็อกเหตุการณ์ (Event Catalog)

### 7.1 Phase แรก — แนะนำเปิดให้เลือกได้

| `event_key` | คำอธิบาย (TH) | Trigger ปัจจุบัน | ช่องทางที่แนะนำ |
|-------------|---------------|------------------|----------------|
| `transaction_created` | สร้างรายการขนส่งใหม่ | `TransactionController` | web, email (optional) |
| `transaction_checkin` | เช็คอินเก็บขน | `TransactionCollectionStatusService` | web |
| `transaction_completed` | เช็คเอาท์ / จบจุด | same + `MobileTransactionController` sign fac | web, email (optional) |
| `feedback_ticket_created` | คำขอ feedback ใหม่ | `FeedbackNotificationService` | web, email |
| `feedback_ticket_status` | เปลี่ยนสถานะ | same | web |
| `feedback_ticket_reply` | ตอบกลับในเคส | same | web |
| `backup_completed` | สำรองข้อมูลสำเร็จ | **ใหม่** — หลัง `BackupService` | email |
| `backup_failed` | สำรองข้อมูลล้มเหลว | **ใหม่** | email |
| `line_push_failed` | LINE ส่งไม่สำเร็จ (aggregate) | **ใหม่** — จาก `LineMessagingService` | email |
| `audit_log_pruned` | ลบ audit ตาม retention | **ใหม่** — optional, low priority | email (off by default) |

### 7.2 LINE ลูกค้า — จัดการแยก (ไม่อยู่ใน matrix email)

| เหตุการณ์ LINE | การควบคุมวันนี้ | หลัง implement |
|----------------|-----------------|----------------|
| `departure` | ส่งเมื่อ start departure | credentials จาก settings; เปิด/ปิดต่อ รพ. |
| `near_arrival` | GPS + `line_near_distance_km` | default km จาก settings |
| `completed_survey` | check-out | เหมือนเดิม |
| `test` | ปุ่มทดสอบที่ รพ. | เพิ่มปุ่มทดสอบที่ settings |

### 7.3 โหมดผู้รับ (`recipient_mode`)

| Mode | ใช้เมื่อ | Payload ตัวอย่าง |
|------|---------|------------------|
| `roles` | แจ้งทุกคนใน role | `{"role_ids":[1,3]}` |
| `users` | ระบุรายคน | `{"user_ids":[5,12]}` |
| `permission` | มีสิทธิ์ web | `{"permissions":["feedback_tickets","settings"]}` |
| `external_emails` | อีเมลนอกระบบ | `{"emails":["ops@company.com"]}` |
| `reporter` | feedback เท่านั้น | built-in ใน dispatcher |
| `feedback_managers` | feedback team | built-in (เหมือน `FeedbackNotificationService`) |
| `hospital_line` | LINE ลูกค้า | ไม่ผ่าน email matrix — ใช้ใน LINE service |

**Default แนะนำ (ลดการรบกวน):**

- อีเมล: เปิดเฉพาะ `backup_failed`, `line_push_failed` → ผู้มี permission `settings`
- กระดิ่ง: คงพฤติกรรมเดิม (feedback + transaction) จนกว่าจะ sync กฎใน Phase 6

---

## 8. ลำดับพัฒนาแบบ Phase (ก่อน–หลัง)

> **หลัก:** ทำ infrastructure + UI เก็บค่าก่อน → ค่อย wire เข้า business logic → สุดท้าย polish + user prefs

### Phase 0 — วางแผนและตกลง (1–2 วัน) ✅ เอกสารนี้

| ลำดับ | งาน | ผลลัพธ์ |
|-------|-----|---------|
| 0.1 | ตกลง event catalog Phase 1 | รายการ §7.1 |
| 0.2 | ตกลงว่า SMS/Push เลื่อนออก | ลด scope |
| 0.3 | ตกลง encryption + ใครแก้ settings ได้ | เฉพาะ `settings` permission |
| 0.4 | Review PDPA สำหรับเก็บ SMTP/LINE ใน DB | ดู §11 |

**ไม่ต้อง deploy**

---

### Phase 1 — โครงสร้างข้อมูลและ Config Bridge (3–5 วัน)

**เป้าหมาย:** อ่าน/เขียน settings ได้โดยไม่กระทบ flow เดิม

| ลำดับ | งาน | รายละเอียด |
|-------|-----|------------|
| 1.1 | Migration 3 ตาราง | §5.2–5.4 |
| 1.2 | `ChannelSettingsService` | get/set, encrypt secrets, cache forget |
| 1.3 | `config/notification.php` | event keys, labels TH, default rules seed |
| 1.4 | Seeder default rules | ปิดอีเมลเกือบทั้งหมด, เปิด web ตามปัจจุบัน |
| 1.5 | `LineMessagingService` refactor เล็กน้อย | อ่าน token ผ่าน bridge (fallback `env`) |
| 1.6 | Artisan `notification:import-env` | ย้ายค่าจาก `.env` เข้า DB ครั้งแรก (optional) |
| 1.7 | Unit tests | encrypt roundtrip, resolver, isEnabled |

**เกณฑ์ผ่าน:** `php artisan test` ผ่าน; LINE push เดิมยังทำงานด้วย env เหมือนเดิม

**พึ่งพา:** Phase 0

---

### Phase 2 — หน้า Settings UI โครงเปล่า (2–3 วัน)

| ลำดับ | งาน | รายละเอียด |
|-------|-----|------------|
| 2.1 | Route `GET /settings/notifications` | `SettingsNotificationController` หรือ method ใน `SettingsController` |
| 2.2 | Blade `settings/notifications.blade.php` | แท็บภาพรวม + placeholder |
| 2.3 | อัปเดต subnav + sidebar + index card | §6.1 |
| 2.4 | ลบ/แทนที่ session stub | redirect ไปหน้าใหม่แทน `updateNotifications` เดิม |
| 2.5 | Audit + permission | ตรวจ `settings` |

**เกณฑ์ผ่าน:** เข้าหน้าได้จาก sidebar; ภาพรวมแสดงสถานะ env/DB

**พึ่งพา:** Phase 1 (อ่านสถานะ)

---

### Phase 3 — UI + API ตั้งค่า LINE OA (3–4 วัน)

| ลำดับ | งาน | รายละเอียด |
|-------|-----|------------|
| 3.1 | Form แท็บ LINE | ฟิลด์ §6.2 |
| 3.2 | `POST settings/notifications/line` | validate, encrypt, audit |
| 3.3 | ปุ่มทดสอบ LINE | reuse `LineCollectionNotificationService::sendTestToHospital` |
| 3.4 | แสดง Webhook URL + สถานะ `LINE_WEBHOOK_ENABLED` | |
| 3.5 | อัปเดต `LineWebhookController` | อ่าน secret จาก bridge |
| 3.6 | เอกสาร deploy | อัปเดต `LINE_TEAM_SETUP.md` — บอกว่าตั้งใน UI ได้ |

**เกณฑ์ผ่าน:** เปลี่ยน token ใน UI แล้ว push test จากหน้า รพ. สำเร็จโดยไม่แก้ `.env`

**พึ่งพา:** Phase 1–2

---

### Phase 4 — UI + ส่งอีเมล SMTP (4–5 วัน)

| ลำดับ | งาน | รายละเอียด |
|-------|-----|------------|
| 4.1 | Form แท็บอีเมล | §6.2 |
| 4.2 | `POST settings/notifications/email` | |
| 4.3 | `EmailNotificationChannel` + Mailable ตัวอย่าง `TestNotificationMail` | |
| 4.4 | ปุ่ม “ส่งอีเมลทดสอบ” | log ใน `tb_notification_delivery_log` |
| 4.5 | Runtime mail config | `Mail::mailer()` ด้วยค่าจาก DB (ไม่เขียน `.env`) |
| 4.6 | Queue (optional) | ใช้ queue ถ้า `QUEUE_CONNECTION` ไม่ใช่ sync |

**เกณฑ์ผ่าน:** ส่งทดสอบถึง inbox จริง (หรือ Mailhog บน dev)

**พึ่งพา:** Phase 1–2

---

### Phase 5 — กฎเหตุการณ์และผู้รับ (5–7 วัน)

| ลำดับ | งาน | รายละเอียด |
|-------|-----|------------|
| 5.1 | `NotificationRuleService` + UI matrix | §6.2 แท็บกฎ |
| 5.2 | `NotificationRecipientResolver` | roles, users, permission, external |
| 5.3 | API โหลด users/roles สำหรับ multi-select | อาจใช้ endpoint มีอยู่จาก user management |
| 5.4 | Validation | ต้องมีผู้รับอย่างน้อย 1 ถ้าเปิด channel |
| 5.5 | Default presets | ปุ่ม “แนะนำสำหรับ production” / “เงียบ” |

**เกณฑ์ผ่าน:** บันทึกกฎแล้ว reload หน้าเห็นค่าเดิม

**พึ่งพา:** Phase 1–2

---

### Phase 6 — Wire Dispatcher เข้าระบบจริง (5–8 วัน)

| ลำดับ | งาน | รายละเอียด |
|-------|-----|------------|
| 6.1 | `NotificationDispatcherService` | |
| 6.2 | แทรกที่ `FeedbackNotificationService` | เช็คกฎก่อน `NotificationController::store` |
| 6.3 | แทรกที่ transaction events | created / checkin / completed |
| 6.4 | Backup success/fail | `SettingsController` / `BackupService` |
| 6.5 | LINE failed → email แอดมิน | hook ใน `LineMessagingService` เมื่อ `failed` |
| 6.6 | Feature flag | `notifications_dispatcher_enabled` ใน app_settings — ปิดได้ถ้า production พัง |

**เกณฑ์ผ่าน:** ปิด event ใน UI แล้วไม่ได้รับอีเมล/กระดิ่งสำหรับ event นั้น

**พึ่งพา:** Phase 4–5

> **หมายเหตุ:** Phase 6 กระทบพฤติกรรมผู้ใช้มากที่สุด — ควร deploy หลัง UAT และเปิด flag แบบค่อยเป็นค่อยไป

---

### Phase 7 — ประวัติการส่ง + ปรับปรุง (3–4 วัน)

| ลำดับ | งาน |
|-------|-----|
| 7.1 | แท็บ delivery log + filter |
| 7.2 | รวมลิงก์ดู `tb_line_message_log` (filter ตาม hospital) |
| 7.3 | Retention job ลบ log เก่า (เช่น 90 วัน) — คล้าย audit |

**พึ่งพา:** Phase 4, 6

---

### Phase 8 — User-level preferences (optional, 3–5 วัน)

| ลำดับ | งาน |
|-------|-----|
| 8.1 | ตาราง `tb_user_notification_preferences` |
| 8.2 | หน้าโปรไฟล์ผู้ใช้ / modal “การแจ้งเตือนของฉัน” |
| 8.3 | กฎ: ระดับระบบ AND ระดับผู้ใช้ (opt-out รายคน) |

**พึ่งพา:** Phase 6

---

### สรุปไทม์ไลน์ (ประมาณ)

| Phase | ระยะเวลาโดยประมาณ | สะสม |
|-------|-------------------|------|
| 0 | 1–2 วัน | 2 วัน |
| 1 | 3–5 วัน | 7 วัน |
| 2 | 2–3 วัน | 10 วัน |
| 3 | 3–4 วัน | 14 วัน |
| 4 | 4–5 วัน | 19 วัน |
| 5 | 5–7 วัน | 26 วัน |
| 6 | 5–8 วัน | 34 วัน |
| 7 | 3–4 วัน | 38 วัน |
| 8 | optional | +5 วัน |

*ทีม 1 คน full-stack — ปรับตามขนาดทีม*

### แผนภาพ dependency

```mermaid
flowchart TD
    P0[Phase 0 ตกลง scope]
    P1[Phase 1 DB + Services]
    P2[Phase 2 UI shell]
    P3[Phase 3 LINE UI]
    P4[Phase 4 Email UI]
    P5[Phase 5 Rules UI]
    P6[Phase 6 Dispatcher wire]
    P7[Phase 7 Logs]
    P8[Phase 8 User prefs]

    P0 --> P1
    P1 --> P2
    P2 --> P3
    P2 --> P4
    P1 --> P5
    P2 --> P5
    P3 --> P6
    P4 --> P6
    P5 --> P6
    P6 --> P7
    P6 --> P8
```

---

## 9. รายการไฟล์ที่คาดว่าจะแตะ

### 9.1 สร้างใหม่

| ไฟล์ | Phase |
|------|-------|
| `database/migrations/xxxx_create_notification_settings_tables.php` | 1 |
| `config/notification.php` | 1 |
| `app/Services/ChannelSettingsService.php` | 1 |
| `app/Services/NotificationRuleService.php` | 1 |
| `app/Services/NotificationRecipientResolver.php` | 5 |
| `app/Services/NotificationDispatcherService.php` | 6 |
| `app/Services/EmailNotificationChannel.php` | 4 |
| `app/Mail/TestNotificationMail.php` | 4 |
| `app/Mail/*` (ตาม event) | 6 |
| `app/Http/Controllers/SettingsNotificationController.php` | 2 |
| `resources/views/settings/notifications.blade.php` | 2 |
| `database/seeders/NotificationRuleSeeder.php` | 1 |
| `tests/Unit/ChannelSettingsServiceTest.php` | 1 |
| `tests/Feature/SettingsNotificationTest.php` | 3–6 |

### 9.2 แก้ไข

| ไฟล์ | การเปลี่ยน |
|------|------------|
| `routes/web.php` | routes notifications |
| `resources/views/settings/partials/subnav.blade.php` | เมนูใหม่ |
| `resources/views/layouts/partials/sidebar-nav.blade.php` | เมนูใหม่ |
| `resources/views/settings/index.blade.php` | การ์ด |
| `app/Services/LineMessagingService.php` | อ่าน config จาก bridge |
| `app/Http/Controllers/LineWebhookController.php` | secret จาก bridge |
| `app/Services/FeedbackNotificationService.php` | เรียก dispatcher (Phase 6) |
| `app/Http/Controllers/SettingsController.php` | ลบ/redirect session stub |
| `app/Http/Middleware/RecordHttpAudit.php` | event names |
| `.env.example` | คำอธิบายว่า UI override ได้ |
| `docs/LINE_TEAM_SETUP.md` | อัปเดตขั้นตอน |

---

## 10. การย้ายจาก .env และ backward compatibility

### 10.1 ลำดับการ migrate production

1. Deploy code Phase 1 (ยังไม่บังคับ UI)
2. รัน migration
3. รัน `php artisan notification:import-env` (หรือกดปุ่ม “นำเข้าจาก .env” ในหน้า settings ครั้งแรก)
4. ทดสอบ LINE + email บน staging
5. Deploy Phase 3–4 UI
6. **ค่อยลบ** token ออกจาก `.env` บน production (เก็บ comment fallback ไว้ใน `.env.example`)

### 10.2 กฎการ resolve ค่า

```
effective_value = db_value ?? env_value ?? config_default
```

- ถ้า `db_value` มีและไม่ว่าง → ใช้ DB
- ถ้าไม่มี → ใช้ `env()` เหมือนเดิม (zero downtime)

### 10.3 Cache

หลังบันทึก settings:

```php
Cache::forget('notification_channel:line');
Cache::forget('notification_channel:email');
// ไม่จำเป็นต้อง php artisan config:cache ใหม่สำหรับ MAIL_*
```

---

## 11. ความปลอดภัยและ PDPA

| หัวข้อ | แนวทาง |
|--------|--------|
| เก็บรหัสผ่าน SMTP / LINE token | `Crypt::encryptString` + ไม่ log ค่าเต็มใน audit |
| แสดงในฟอร์ม | แสดงเฉพาะ `••••••` + ปุ่ม “เปลี่ยน” |
| สิทธิ์เข้าถึง | `web.permission:settings` เท่านั้น |
| Audit | บันทึกว่า “อัปเดต LINE credentials” โดยไม่เก็บค่า |
| อีเมลผู้รับภายนอก | ต้องยินยอม/ตกลงภายในองค์กร; ไม่ส่ง PDPA ลูกค้าโรงพยาบาลทางอีเมลโดยไม่จำเป็น |
| Webhook skip signature | บังคับ `APP_DEBUG=true` ใน UI; ปิดบน production |
| Rate limit | ทดสอบส่งอีเมล/LINE จำกัด เช่น 5 ครั้ง/นาที/ผู้ใช้ |

อ้างอิง [`LINE_PDPA.md`](./LINE_PDPA.md) สำหรับข้อความ LINE ลูกค้า — ไม่เปลี่ยนใน Phase นี้

---

## 12. การทดสอบและ UAT

### 12.1 Unit / Feature tests

| กรณี | Phase |
|------|-------|
| Encrypt/decrypt secret | 1 |
| Resolve recipients by role | 5 |
| Rule disabled → dispatcher skip | 6 |
| Save LINE settings → push test 200 | 3 |
| Send test email | 4 |
| Password blank → keep old | 3–4 |

### 12.2 UAT checklist (manual)

- [ ] แอดมินเข้า `/settings/notifications` ได้; ผู้ไม่มีสิทธิ์ 403
- [ ] บันทึก SMTP แล้วส่งทดสอบถึง inbox
- [ ] บันทึก LINE token ใหม่แล้วทดสอบ push จากหน้าโรงพยาบาล
- [ ] Webhook ยังรับ event หลังเปลี่ยน channel secret
- [ ] ปิด `transaction_created` + email → สร้างรายการแล้วไม่ได้อีเมล
- [ ] Backup ล้มเหลว → ได้อีเมลตามกฎ (เมื่อ Phase 6)
- [ ] ค่าเดิมจาก `.env` ยังใช้ได้ก่อน import
- [ ] Audit log มีรายการแก้ settings

### 12.3 Regression

- Flow มือถือ: start departure, report location, check-out → LINE ลูกค้ายังได้
- กระดิ่ง header ยัง poll ได้
- ไม่กระทบ `settings/backup` และ audit retention

---

## 13. ความเสี่ยงและข้อตัดสินใจที่ต้องตกลง

| # | คำถาม | ตัวเลือก | แนะนำ |
|---|--------|----------|--------|
| D1 | เก็บ secret ใน DB หรือยังใช้ `.env` เป็นหลัก? | DB encrypt + env fallback | **DB + fallback** |
| D2 | กระดิ่งเว็บให้เคารพ matrix ทันทีหรือไม่? | ทันที / ค่อยเป็นขั้น | **Phase 6 ทีละ event** |
| D3 | อีเมล transaction ส่งทุกคนใน role หรือเฉพาะผู้ที่เกี่ยวข้องกับสายงาน? | ทั้ง role / filter โซน | **Phase 1 = role**; filter โซนทำทีหลัง |
| D4 | ใช้ queue สำหรับอีเมลหรือไม่? | sync / database queue | **queue ถ้า production มี worker** |
| D5 | ลบค่าใน `.env` เมื่อไหร่? | หลัง UAT staging | หลัง Phase 3–4 UAT |
| D6 | `line_staff` แจ้งแอดมินทาง LINE? | ทำ / เลื่อน | **เลื่อน** — ใช้อีเมลแทนใน Phase 6 |

---

## ภาคผนวก A — ความสัมพันธ์กับ stub เดิม

แทนที่ `SettingsController::updateNotifications` (session):

| Field เดิม | ทางใหม่ |
|------------|---------|
| `email_notifications` | แท็บอีเมล `enabled` + กฎ per event |
| `transaction_alerts` | `event_key` กลุ่ม transaction_* |
| `system_updates` | กลุ่ม backup / health |
| `sms_notifications` | Phase 8+ หรือตัดออก |
| `push_notifications` | Phase 8+ หรือตัดออก |

Route `POST settings/notifications` → แยกเป็น:

- `POST settings/notifications/email`
- `POST settings/notifications/line`
- `POST settings/notifications/rules`
- `POST settings/notifications/test-email`
- `POST settings/notifications/test-line`

---

## ภาคผนวก B — จุดเริ่ม implement ครั้งแรก (Quick start)

เมื่อพร้อมลงมือ ให้เริ่มที่ **Phase 1.1 → 1.2 → 2.1** ตามลำดับ:

1. สร้าง migration + `ChannelSettingsService`
2. เพิ่ม `GET /settings/notifications` + subnav
3. แสดงภาพรวมสถานะ (อ่าน env + DB ว่ามีค่าหรือยัง)

จากนั้นทำ **Phase 3 (LINE)** หรือ **Phase 4 (Email)** ตามความเร่งด่วนของทีม — ถ้าต้องการเลิกแก้ `.env` เร็ว ให้ทำ LINE ก่อน; ถ้าต้องการแจ้ง backup/error ให้ทำ Email ก่อน

---

*จัดทำจากการสำรวจ codebase: Settings module, LINE services, `NOTIFICATION_SYSTEM.md`, และ `.env.example` — สำหรับใช้เป็นแผนงานก่อนเริ่มพัฒนา*
