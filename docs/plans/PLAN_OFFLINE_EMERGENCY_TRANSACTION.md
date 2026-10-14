# แผน Offline Emergency Transaction — ทำรายการฉุกเฉิน

เอกสารหลักสำหรับออกแบบและ implement งานเก็บขนที่บันทึกบนเครื่องเมื่อเครือข่าย/server มีปัญหา แล้ว **sync กลับ** เป็น `tb_transaction` จริงเมื่อออนไลน์ได้

**เอกสารที่เกี่ยวข้อง**

| เอกสาร | บทบาท |
|--------|--------|
| [`MOBILE_APP_UX_AND_OFFLINE_PLAN.md`](./MOBILE_APP_UX_AND_OFFLINE_PLAN.md) | หลักการ outbox, แถบสถานะ, UX มือถือ |
| [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) | สัญญา endpoint offline (§2.2) |
| [`PORTAL_OFFLINE_UX.md`](./PORTAL_OFFLINE_UX.md) | UX ลูกค้า / portal |
| [`uat/OFFLINE_EMERGENCY_UAT.md`](./uat/OFFLINE_EMERGENCY_UAT.md) | UAT และ Definition of Done |

---

## 1. นิยามธุรกิจ

| คำ | ความหมาย |
|----|----------|
| **ทำรายการฉุกเฉิน** | งานเก็บขนที่พนักงานบันทึกบนเครื่องเมื่อเน็ตล่ม หรือ server ไม่ตอบ — เพื่อไม่ให้ขั้นตอนที่หน้างานขาด |
| **ไม่ใช่ technical mode แยก** | แอปใช้ connectivity + outbox อัตโนมัติ; เมนู “ฉุกเฉิน” คือ **ป้ายกำกับธุรกรรม** (`is_emergency_origin`) ไม่ใช่ architecture คนละชุด |

---

## 2. สถานะปัจจุบัน (as-is)

```mermaid
flowchart LR
  subgraph legacy [Legacy วันนี้]
    Manual[manual.page.dart]
    Prefs[SharedPreferences keyManualAddQRCODE]
    LoginDump[loginSendEnterDataManual]
    Blob[tb_local_storage]
    Manual --> Prefs --> LoginDump --> Blob
  end

  subgraph newOutbox [Outbox มีแล้ว]
    Outbox[mobile_outbox SQLite]
    Sync[MobileOutboxSyncService]
    LineAPI[departure check-in check-out]
    Outbox --> Sync --> LineAPI
  end

  Blob -.->|ไม่แปลง| Txn[tb_transaction]
```

| ชั้น | ไฟล์อ้างอิง | ปัญหา |
|------|-------------|--------|
| Manual UI | `mobile_app/lib/manual/manual.page.dart` | บันทึก local เท่านั้น |
| Legacy dump | `mobile_app/lib/login/login_session.dart` → `api/localstorage/data/save` | blob ไม่กลายเป็น transaction |
| Outbox | `mobile_app/lib/services/mobile_outbox_sync_service.dart` | ยังไม่ครอบคลุม manual/collection |
| Idempotency | `app/Http/Concerns/HandlesMobileIdempotency.php` | ใช้กับ LINE endpoints แล้ว |

**เป้าหมาย (to-be):** แทนที่ legacy blob ด้วย **OfflineTransactionDraft** + **outbox** → ingest เป็น `tb_transaction` → flow ปกติ (รูป, PIN, portal, สลิป)

---

## 3. ขอบเขตออฟไลน์

### 3.1 อนุญาตออฟไลน์ (เขียนลงเครื่อง + คิว outbox)

| ขั้นตอน | หมายเหตุ |
|---------|----------|
| เลือก รพ. / รถ / สายงาน | จาก cache master (`allpos`, `sync/qr`) |
| สแกน QR ถัง + ชั่งน้ำหนัก | รวม Bluetooth บนเครื่อง |
| ชั่งถุง (`tankcar=N`) | `bag_count` + `total_weight_kg` |
| ถ่ายรูปหลักฐาน | เก็บไฟล์ local ก่อน upload |
| ลายเซ็น TES | base64 ใน draft |
| ชั่งน้ำหนักครั้งแรก (first weight) | ถ้าอยู่ใน scope ฉุกเฉินเดียวกัน |

### 3.2 ต้องออนไลน์ หรือรอ sync หัวรายการก่อน

| ขั้นตอน | เหตุผล |
|---------|--------|
| Login / refresh token ครั้งแรก | ต้องมี Sanctum token |
| สร้าง PIN ลูกค้า (`customer-confirm/generate-pin`) | ต้องมี `transaction_id` บน server |
| ลูกค้ายืนยัน PIN (portal / mobile) | อ่านจาก `tb_transaction` |
| พิมพ์สลิป thermal ที่อ้าง `transaction_id` / portal receipt URL | ต้อง sync สำเร็จ |
| LINE departure / check-in (ถ้าไม่ได้ enqueue ไว้ก่อน) | มี outbox แล้ว — ใช้ pattern เดียวกัน |

### 3.3 อ่านออฟไลน์ (cache)

- รายการ master: รพ., รถ, ศูนย์, QR ถัง (ตาม TTL ใน [`MOBILE_PERFORMANCE_POLICY.md`](./MOBILE_PERFORMANCE_POLICY.md))
- รายการรอส่งบนเครื่อง (draft + outbox)

---

## 4. ตัวระบุหลัก: `client_txn_id`

| หัวข้อ | กฎ |
|--------|-----|
| รูปแบบ | UUID v4 (สร้างบนเครื่องตอนเริ่มงาน) |
| ความสัมพันธ์ | 1 `client_txn_id` → สูงสุด 1 `tb_transaction.id` |
| บันทึก server | คอลัมน์ `tb_transaction.offline_client_id` (unique เมื่อไม่ null) |
| Outbox | ทุก step ใช้ `client_txn_id` ใน path หรือ body |

---

## 5. State machine

### 5.1 ฝั่งเครื่อง (draft + outbox)

```mermaid
stateDiagram-v2
  [*] --> LocalDraft
  LocalDraft --> OutboxPending: enqueue_step
  OutboxPending --> Syncing: flush
  Syncing --> StepDone: server_200
  StepDone --> OutboxPending: next_step
  StepDone --> Synced: all_steps_done
  Syncing --> Failed: error_retryable
  Failed --> OutboxPending: manual_retry
  Synced --> CustomerReady: weights_photos_sign_ok
```

| สถานะ | คำอธิบาย |
|--------|----------|
| `local_draft` | มีข้อมูลใน SQLite draft ยังไม่ครบทุก step |
| `outbox_pending` | มีอย่างน้อย 1 แถว outbox รอส่ง |
| `syncing` | กำลัง flush |
| `synced` | ทุก step สำเร็จ มี `server_transaction_id` |
| `failed` | retry เกินกำหนด หรือ error ถาวร |
| `customer_ready` | sync ครบ + ผ่าน gate รูป/น้ำหนัก (ยังไม่ PIN) |

### 5.2 ฝั่ง server (`sync_status` บน `tb_transaction`)

| ค่า | ความหมาย |
|-----|----------|
| `null` | สร้างออนไลน์ปกติ |
| `pending` | รับ ingest แล้ว ยังไม่ครบ dtl/รูป |
| `synced` | ข้อมูลครบตามที่ mobile ส่ง |
| `failed` | ingest ล้มเหลว — รอแก้จาก TES |

---

## 6. ลำดับ sync (FIFO ต่อ `client_txn_id`)

| ลำดับ | Step key | Endpoint (สรุป) | Idempotency-Key |
|-------|----------|-----------------|-----------------|
| 1 | `create` | `POST mobile/offline-transactions` | `offline-txn:{uuid}:create` |
| 2 | `weights` | `POST mobile/offline-transactions/{id}/weights` | `offline-txn:{uuid}:weights` |
| 3 | `photos` | `POST mobile/offline-transactions/{id}/photos` (ซ้ำได้หลายครั้ง ต่อรูป) | `offline-txn:{uuid}:photo:{seq}` |
| 4 | `signatures` | `POST mobile/offline-transactions/{id}/signatures` | `offline-txn:{uuid}:sign:{type}` |
| 5 | (ออนไลน์) | `customer-confirm/*` ผ่าน `transaction_id` จริง | ใช้ endpoint ปัจจุบัน |

**กฎ:** step ถัดไปส่งได้เมื่อ step ก่อนหน้าได้ `server_transaction_id` (step 1) หรือ HTTP 200 + idempotent replay

---

## 7. Idempotency

- Header: `Idempotency-Key` (สูงสุด 128 ตัวอักษร)
- Implementation: [`HandlesMobileIdempotency`](app/Http/Concerns/HandlesMobileIdempotency.php) — cache 24 ชม. ต่อ user
- ซ้ำ key → คืน payload เดิม `200` ไม่สร้างแถวใหม่
- Mobile outbox: เก็บ `idempotency_key` ต่อแถว (มีใน `mobile_outbox` แล้ว)

---

## 8. นโยบาย conflict

| สถานการณ์ | นโยบาย |
|-----------|--------|
| Master data เปลี่ยนบน server (รพ./รถ) ระหว่างออฟไลน์ | **Server wins** — ingest ใช้ ID ที่ mobile ส่ง; ถ้า ID ไม่ valid คืน `422` + ให้แก้บนเครื่อง |
| สองเครื่องสร้างงานคนละ `client_txn_id` | อนุญาต — เป็นคนละ transaction |
| สองเครื่องใช้ `client_txn_id` เดียวกัน | ไม่ควรเกิด (UUID ต่อเครื่อง); ถ้าเกิด → แจ้ง admin |
| Admin แก้ transaction บนเว็บ ขณะ mobile ยังมี draft | Mobile flush ครั้งถัดไปได้ `409` — แสดงให้พนักงานติดต่อออฟฟิศ |

---

## 9. ฟิลด์ฐานข้อมูล (เสนอ)

Migration บน `tb_transaction`:

| คอลัมน์ | ชนิด | หมายเหตุ |
|---------|------|----------|
| `offline_client_id` | `char(36)` nullable, unique | UUID จาก mobile |
| `offline_synced_at` | `timestamp` nullable | เวลา sync ครบ |
| `sync_status` | `varchar(20)` nullable | `pending`, `synced`, `failed` |
| `is_emergency_origin` | `tinyint(1)` default 0 | มาจากเมนูฉุกเฉิน / offline path |

ตารางเสริม (optional เฟส 2): `tb_offline_ingest_log` — audit แต่ละ step + idempotency key

---

## 10. Migration จาก legacy

| รายการ | การดำเนินการ |
|--------|----------------|
| `keyManualAddQRCODE` (SharedPreferences) | deprecate หลัง UAT — อ่านครั้งสุดท้ายเพื่อ migrate ถ้ามีข้อมูลค้าง |
| `api/localstorage/data/save` | mark deprecated ใน contract; ไม่รับข้อมูลใหม่หลัง cutover |
| `tb_local_storage` | เก็บเป็น archive; ไม่ใช้เป็น source of truth |
| `loginSendEnterDataManual` | ลบหรือ no-op หลัง cutover |

---

## 11. Mobile — โครงสร้างที่เสนอ

| ชั้น | ไฟล์ (เสนอ) | บทบาท |
|------|-------------|--------|
| Draft store | `mobile_app/lib/offline/offline_transaction_draft_store.dart` | SQLite: draft + server_id mapping |
| Ingest API | `mobile_app/lib/offline/offline_transaction_api.dart` | เรียก endpoint §MOBILE_API_CONTRACT |
| Producer | ขยาย `MobileOutboxStore` / manual flow | enqueue แทน SharedPreferences |
| UI | แถบสถานะ + หน้า “รอส่ง” | ตาม [`MOBILE_APP_UX_AND_OFFLINE_PLAN.md`](./MOBILE_APP_UX_AND_OFFLINE_PLAN.md) §3.4 |

Outbox ที่มี: [`mobile_outbox_store.dart`](mobile_app/lib/cache/mobile_outbox_store.dart), [`mobile_outbox_sync_service.dart`](mobile_app/lib/services/mobile_outbox_sync_service.dart)

---

## 12. Backend — โครงสร้างที่เสนอ

| ชั้น | ไฟล์ (เสนอ) | บทบาท |
|------|-------------|--------|
| Controller | `MobileOfflineTransactionController` | REST ingest |
| Service | `OfflineTransactionIngestService` | สร้าง/อัปเดต transaction + dtl |
| Trait | `HandlesMobileIdempotency` | reuse |
| Presenter | ขยาย `PortalCollectionConfirmPresenter` | สถานะ sync สำหรับ portal |

---

## 13. นโยบาย outbox

| หัวข้อ | ค่าที่ล็อก |
|--------|------------|
| Retry สูงสุด | 5 ครั้ง (สอดคล้อง outbox ปัจจุบัน) |
| เก็บคิวสูงสุด | 14 วัน (แนะนำ) |
| ลำดับส่ง | FIFO ต่อ `client_txn_id` แล้วตาม step order |
| Token หมดอายุ | คิวค้าง; flush หลัง login ใหม่ |

---

## 14. Admin (TES) — งานรอ sync

หน้าเว็บ admin (เฟสหลัง implement): รายการ `sync_status=failed` หรือ `pending` เกิน N ชม. — **ไม่แสดงต่อลูกค้า portal**

---

## 15. ลำดับ implement (หลังเอกสารครบ)

| เฟส | งาน | อ้างอิง |
|-----|-----|---------|
| 1 | Migration + `OfflineTransactionIngestService` + endpoints | เอกสารนี้ §9, [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) §2.2 |
| 2 | Mobile draft SQLite + ขยาย outbox | §11 |
| 3 | แทนที่ manual blob + แถบสถานะ + หน้ารอส่ง | [`MOBILE_APP_UX_AND_OFFLINE_PLAN.md`](./MOBILE_APP_UX_AND_OFFLINE_PLAN.md) |
| 4 | Portal states | [`PORTAL_OFFLINE_UX.md`](./PORTAL_OFFLINE_UX.md) |
| 5 | UAT + ปิด legacy | [`uat/OFFLINE_EMERGENCY_UAT.md`](./uat/OFFLINE_EMERGENCY_UAT.md) |

---

## 16. Gate เริ่ม implement

เริ่มเขียนโค้ดเฟส 1 เมื่อครบ:

- [x] เอกสารนี้ (PLAN)
- [x] [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) §2.2
- [x] [`PORTAL_OFFLINE_UX.md`](./PORTAL_OFFLINE_UX.md)
- [x] [`uat/OFFLINE_EMERGENCY_UAT.md`](./uat/OFFLINE_EMERGENCY_UAT.md)
- [x] Checklist §5 ใน [`MOBILE_APP_UX_AND_OFFLINE_PLAN.md`](./MOBILE_APP_UX_AND_OFFLINE_PLAN.md)

---

## ประวัติ

| วันที่ | สรุป |
|--------|------|
| ก.ค. 2026 | ฉบับแรก — ล็อก state machine, client_txn_id, ขอบเขต, migration legacy |
