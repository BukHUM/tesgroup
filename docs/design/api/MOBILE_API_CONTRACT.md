# สัญญา API มือถือ — TES Group (ฉบับเฟส 0)

เอกสารคู่กับ `docs/MOBILE_APP_API_MIGRATION_PLAN.md`  
**เฟส 0:** ล็อก mapping เก่า → Laravel ตามที่มีใน `routes/api.php` (พ.ค. 2026)  
**เฟส 1 (บางส่วน — พ.ค. 2026):** เพิ่ม **legacy route aliases** ใน `routes/api.php`; HTTP จากแอปใหม่ผ่าน **`AppApiClient`** (`mobile_app/lib/api/app_api_client.dart`) + base จาก `ApiConfig` — **ไม่มี** Z.com / `getwwwAPI` / `host1` / `eqmPDF` ใน `mobile_app/lib/` แล้ว

---

## 0. หลักการและขอบเขต (ล็อกแล้ว)

| หัวข้อ | การตัดสินใจ |
|--------|-------------|
| **Z.com / `LocalwwwAPI`** | **ไม่ใช้** — ไม่พึ่ง dynamic host จาก `hostZCom` / `getwwwAPI` |
| **`eqmPDF` / `hostA5` แยกนอก Laravel** | **ไม่ใช้** — เอกสาร/PDF สำหรับมือถือต้องมาจาก Laravel (ดู §3) |
| **Base URL มือถือ** | `{ROOT}/api/...` โดย `ROOT` = `APP_URL` จาก `.env` (มี trailing `/` หรือไม่ก็ได้ แต่แอป Flutter ใช้ `ApiConfig.normalizedRoot()` + path `api/...` ดู `mobile_app/lib/config/api_config.dart`) |
| **ความเข้ากันได้ชั่วคราว** | Backend คืน `fnsuccess` (`true`/`false` หรือ boolean ในบาง test route) + `data` + `message` ตามที่ Flutter คุ้นเคย — ค่อยปรับเป็น JSON มาตรฐานเดียวในเฟส 1 ถ้าทีมล็อก |

---

## 1. มาตรฐานทั่วไป (ล็อกเบื้องต้น)

| หัวข้อ | ค่าที่ล็อก (ปัจจุบัน) |
|--------|------------------------|
| **Base** | `{API_BASE_URL}` ค่าเริ่มต้น `http://tesgroup.local/` + path เช่น `api/auth/login` → `http://tesgroup.local/api/auth/login` |
| **Auth หลังล็อกอิน** | `Authorization: Bearer {plainSanctumToken}` — แอปเก็บ `original_token` จาก response login (ดู `Services.getToken()`) |
| **Idempotency (mutation)** | Header `Idempotency-Key` สำหรับ `start-departure`, `check-in`, `check-out` และ **offline emergency ingest** (§2.2) — ซ้ำภายใน 24 ชม. คืน response เดิม |
| **Content-Type ขาเข้า (ปัจจุบันในแอป)** | `application/x-www-form-urlencoded` (body เป็น `Map` ใน `Services.postData`) — **แนะนำ** ย้ายเป็น `application/json` ในเฟส 1 เมื่อทีมล็อก |
| **รูปแบบ success ทั่วไป** | `{ "fnsuccess": "true"|true, "data": ..., "message": "..." }` |
| **`appver`** | มีใน response login และ `tokenAuthentication` จาก `AuthController::getAppVersion()` — นโยบายบังคับบน client ยังเปิดให้ตัดสินใจ |

### 1.1 ล็อกจากแอปมือถือ (เซิร์ฟเวอร์)

- **Route:** `POST /api/mobile/logs` (กลุ่ม `auth:sanctum` + throttle 90 req/นาที)
- **Content-Type:** `application/json`
- **Body (ย่อ):** `{ "events": [ { "level": "info|warning|error|...", "message": "...", "occurred_at": "ISO8601 (optional)", "extra": {} } ], "client": { "app_version", "package_name", "uname", "device", "location" } }`
- **ฝั่งเซิร์ฟเวอร์บันทึกเสมอ:** `user_id`, `server_uname` (จาก Sanctum), `ip`, `X-Forwarded-For`, `user_agent` รวมกับ payload จาก client ลงช่อง **`mobile_app`** → ไฟล์ `storage/logs/mobile-app-YYYY-MM-DD.log` (ดู `config/logging.php`, ปรับ `LOG_MOBILE_APP_LEVEL` / `LOG_MOBILE_APP_DAYS` ใน `.env`)

---

## 2. ตาราง mapping — path เดิมที่ Flutter ใช้ (`api/...`) → Laravel

พาธ Laravel ในคอลัมน์ **Laravel path** หมายถึงส่วนหลัง `api/` (กลุ่ม route ใน `routes/api.php` มี prefix `api` อัตโนมัติ)

**อัปเดตเฟส 1 (พ.ค. 2026):** ภายใต้ `auth:sanctum` มี **legacy alias** (`mobiletransection`, `transectiondtl`, `transectionemp`, …) ชี้ method เดียวกับ canonical.

**อัปเดต มิ.ย. 2026 (P3.2 + cleanup plan):** logic อยู่ที่ domain controller ด้านล่าง — ไม่ใช้ `MobileTransactionController` (ลบ facade แล้วใน Phase B)

| กลุ่ม path | Controller |
|------------|------------|
| `mobiletransection/hos`, `fac`, `allfacAndCheckin`, `getdatetime`, `gethomecollectionstats` | `MobileCollectionListController` |
| `transectiondtl/*`, `savetanknoscanqrcode`, `mobiletankforchange`, `tanknoscan/changeto`, `transectionemp/*`, `addEmployeeToTransection` | `MobileTransactionDetailController` |
| `transectiondtl/signature/*` | `MobileTransactionSignatureController` |
| `checkin` | `UserController::checkInQrCode` |
| `mobile/transaction/*` (LINE) | `MobileLineController` |
| `firstweight/*` | `MobileFirstWeightController` |
| `damage/*` | `MobileDamageController` |
| `requestchange/*`, `localstorage/data/save` | `MobileAuxiliaryDataController` |
| `mobile/sync/*` | `MobileMasterDataController` |
| `mobile/config*` | `MobileConfigController` |
| `mobile/documents/a5` | `MobileDocumentController` |
| `mobile/documents/receipt` | `MobileDocumentController` |
| `mobile/logs` | `MobileAppLogController` |
| `mobile/transfer-hub/*` | `MobileTransferHubController` |

**หมายเหตุ `getdatetime`:** แอปใช้ `api/getdatetime` — Laravel ประกาศ `GET /getdatetime`

### 2.x Transfer hub (ศูนย์พัก / ขนถ่าย) — ต.ค. 2026

| Method | Path | Auth | หมายเหตุ |
|--------|------|------|----------|
| `GET` | `/api/mobile/transfer-hub/yard-queue` | Sanctum | คิวตกค้างหน้าลาน (`yard`) + loads รอรวมเที่ยว (`unassigned_loads`) — กรองตามสายงานที่ผู้ใช้ดูแล (Admin เห็นทุกสาย) + hubs/cars |
| `POST` | `/api/mobile/transfer-hub/receive` | Sanctum | จบขาเก็บที่ศูนย์ (`hub_received_at`) — ไม่ตั้ง `completed_at` — นอกสายงาน → 422 |
| `POST` | `/api/mobile/transfer-hub/loads` | Sanctum | ถ่ายขึ้นทบ. (`loaded_onto_car_id`, `weight_kg`, optional `photo`) — นอกสายงาน → 422 |
| `GET` | `/api/mobile/transfer-hub/shipments` | Sanctum | รายการเที่ยวส่งต่อ |
| `POST` | `/api/mobile/transfer-hub/shipments` | Sanctum | สร้างเที่ยวจาก `load_ids` — คนขับ/หัว/พ่วงต้องผูกสายงานในภูมิภาคของปลายทาง มิฉะนั้น → 422 |
| `PATCH`/`POST` | `/api/mobile/transfer-hub/shipments/{id}` | Sanctum | `action`: `save` \| `depart` \| `arrive` \| `complete` (+ NON หัว/พ่วง) — ถ้าส่งปลายทาง/คนขับ/หัว/พ่วง ต้องผ่านกฎภูมิภาคเดียวกับการสร้าง → 422 |

**ประเภทรถ (`vehicle_kind`)** ค่าที่ส่งมาใน `cars[]` และ `unassigned_loads[]`:

| ค่า `vehicle_kind` | `vehicle_kind_label` (ภาษาไทย) |
|---|---|
| `pickup` | กระบะ |
| `truck_4w` | บรรทุก 4 ล้อ |
| `truck_6w` | บรรทุก 6 ล้อ |
| `head_10w` | สิบล้อ |
| `head` | หัวพ่วง |
| `trailer` | ตัวพ่วง |
| `truck` | รถทั่วไป |

แอปต้องแสดง `vehicle_kind_label` (ไม่แสดง `vehicle_kind` ดิบ) — ถ้าเป็น `null` ให้แสดงเฉพาะทะเบียน

Remote config menus: `menu_transfer_hub`, `menu_transfer_haul`
ลิสต์เก็บเปิดงานคนขับ: exclude TX ที่ `hub_received_at` แล้ว (`MobileOpenTransactionListQuery`)

| # | Path ที่ Flutter เรียกอยู่ (`apiUrl`) | Method (แอป) | Laravel path (canonical) | Auth | หมายเหตุ |
|---|----------------------------------------|----------------|---------------------------|------|-----------|
| 1 | `api/auth/login` | POST | `POST /auth/login` | ไม่ | สาธารณะ |
| 1b | `api/auth/login-imei` | POST | `POST /auth/login-imei` | ไม่ | **Implemented** — login ด้วย IMEI/รหัสเครื่อง (§4.6) |
| 2 | `api/auth/getUserLogin` | GET / POST | `GET|POST /auth/getUserLogin` | Sanctum | ตรวจ token; POST ส่ง device meta เพื่อหน้าสรุปโทรศัพท์ |
| 3 | `api/localstorage/data/save` | POST | `POST /localstorage/data/save` | Sanctum | มี `get` คู่กัน |
| 4 | `api/getdatetime` | GET | `GET /getdatetime` | ไม่ | สาธารณะ |
| 5 | `api/mobiletransection/allfacAndCheckin` | POST | `POST /mobiletransaction/allfacAndCheckin` (+ alias ชื่อเก่า) | Sanctum | **มี legacy alias** |
| 6 | `api/mobiletransection/hos` | POST | `POST /mobiletransaction/hos` (+ alias) | Sanctum | `MobileCollectionListController` — production ใช้กลุ่ม auth |
| 7 | `api/mobiletransection/fac` | POST | `POST /mobiletransaction/fac` (+ alias) | Sanctum | **มี legacy alias** |
| 8 | `api/mobiletankforchange` | POST | `POST /mobiletankforchange` | Sanctum | ชื่อตรง |
| 9 | `api/checkin` | POST | `POST /checkin` | Sanctum | `UserController::checkInQrCode` |
| 10 | `api/savetanknoscanqrcode` | POST | `POST /savetanknoscanqrcode` | Sanctum | ชื่อตรง |
| 11 | `api/transectiondtl/get` | POST | `POST /transactiondtl/get` (+ alias) | Sanctum | **มี legacy alias** |
| 12 | `api/transectiondtl/del` | POST | `POST /transactiondtl/del` (+ alias) | Sanctum | **มี legacy alias** |
| 13 | `api/transectiondtl/save` | POST | `POST /transactiondtl/save` (+ alias) | Sanctum | **มี legacy alias** |
| 14 | `api/tanknoscan/changeto` | POST | `POST /tanknoscan/changeto` | Sanctum | ชื่อตรง |
| 15 | `api/transectiondtl/signature/save` | POST | `POST /transactiondtl/signature/save` (+ alias) | Sanctum | **มี legacy alias** |
| 16 | `api/transectiondtl/signature/get` | POST | `POST /transactiondtl/signature/get` (+ alias) | Sanctum | **มี legacy alias** |
| 17 | `api/transectionemp/get` | POST | `POST /transactionemp/get` (+ alias) | Sanctum | **มี legacy alias** |
| 18 | `api/transectionemp/del` | POST | `POST /transactionemp/del` (+ alias) | Sanctum | **มี legacy alias** |
| 19 | `api/addEmployeeToTransection` | POST | `POST /addEmployeeToTransaction` (+ alias) | Sanctum | **มี legacy alias** |
| 20–24 | `api/damage/binswaitapprove/...` | POST | `POST /damage/binswaitapprove/...` | Sanctum | ชื่อตรงกับชุด `get` / `delete` / `save` / `image/get` / `image/save` |
| 25–29 | `api/firstweight/...` | POST | `POST /firstweight/...` | Sanctum | ชื่อตรง (รวมสะกด `hostpitals` ตามของเดิม) |
| 30–32 | `api/requestchange/...` | POST | `POST /requestchange/...` | Sanctum | ชื่อตรง |
| 33 | `api/gethomecollectionstats` | GET | `GET /gethomecollectionstats` | Sanctum | KPI เก็บขน (employee / work_routes scope) — widget `collection_stats` |
| 33b | `api/mobile/dashboard/executive` | GET | `GET /mobile/dashboard/executive` | Sanctum | BI ผู้บริหาร — widget `executive_overview`; query `period=today\|week\|month\|year` หรือ `start_date`+`end_date` · คืน revenue, complaint_count, weight/revenue trend |
| 34 | `api/mobile/sync/master-data` | GET | `GET /mobile/sync/master-data` | Sanctum | `allpos` เท่านั้น (`qr_deferred: true`) |
| 34b | `api/mobile/sync/qr` | POST | `POST /mobile/sync/qr` | Sanctum | `hospital_ids` (JSON array) → `qr` เฉพาะ รพ. |
| 34c | `api/mobiletransection/hos` / `fac` | POST | เหมือนเดิม | Sanctum | รองรับ `page`, `per_page` → `pagination.has_more`; **hos** เพิ่ม `include_hoscode` (`0`=ไม่ส่ง), `include_stats` (`0`=ไม่คำนวณ), `refresh` (`1`=ล้าง server list cache); built list cache 180s ต่อ user/วัน |
| 35 | `api/mobile/logs` | POST | `POST /mobile/logs` | Sanctum | JSON — ล็อกจากแอป → `storage/logs/mobile-app-*.log` (ดู §1.1) |

### 2.1 Field operations extension (มิ.ย. 2026)

OpenAPI: [`openapi.yaml`](./openapi.yaml)

| Path | Method | Controller | หมายเหตุ |
|------|--------|------------|----------|
| `mobile/transaction/{id}/photos` | GET/POST | `MobileTransactionCollectionController` | รูปหลักฐานก่อนยืนยัน (base64) |
| `mobile/transaction/{id}/photos/delete` | POST | เดียวกัน | ลบรูป |
| `mobile/transaction/{id}/customer-confirm/status` | GET | เดียวกัน | สถานะรูป/PIN/อุปกรณ์ |
| `mobile/transaction/{id}/customer-confirm/generate-pin` | POST | เดียวกัน | สร้าง PIN 6 หลัก (หมดอายุ 15 นาที) |
| `mobile/transaction/{id}/customer-confirm` | POST | เดียวกัน | ยืนยันด้วย PIN (`pin`) |
| `mobile/transaction/{id}/customer-confirm/verify-pin-for-signature` | POST | เดียวกัน | โหมดลายเซ็น: ตรวจ PIN ก่อนเปิดแผ่นเซ็น (ยังไม่ปิดงาน) |
| `mobile/transaction/{id}/customer-confirm/auto` | POST | เดียวกัน | ยืนยันอัตโนมัติ (โหมด none) |
| `mobile/transaction/{id}/customer-confirm/defer-portal` | POST | เดียวกัน | mark ให้ลูกค้ายืนยันพอร์ทัลทีหลัง (ต้องมี `allow_portal_defer`) |
| `mobile/transaction/{id}/equipment-on-truck` | POST | เดียวกัน | บันทึกหลังยืนยัน — gate เช็คเอาท์ |
| `mobile/transaction/{id}/bag-weigh` | POST | เดียวกัน | โหมด `tankcar=N` — บันทึก `bag_count` + `total_weight_kg` (แถวเดียว `01-0000000`) |
| `checkin/checkout` | POST | `UserController::checkOutQrCode` | สแกนบัตรออกงาน (`shift_direction=out`) |
| `mobile/factory-visit/*` | ต่างๆ | `MobileFactoryVisitController` | ชั่ง gross/tare ทั้งคัน (มีแล้ว) |
| `mobile/factory-visit/{id}/approve` | POST | เดียวกัน | อนุมัติรับมอบ — **บังคับ** `sign_name` + `base64`/`sign_image` (ลายเซ็น `fac` บันทึกทุก TN ที่อนุมัติ) |

**`POST mobile/factory-visit/{id}/approve`** — body (JSON หรือ form):

| ฟิลด์ | บังคับ | หมายเหตุ |
|------|--------|----------|
| `sign_name` | ใช่ | ชื่อตัวบรรจงเจ้าหน้าที่โรงกำจัด |
| `base64` หรือ `sign_image` | ใช่ (อย่างน้อยหนึ่ง) | PNG base64 (รองรับ prefix `data:image/...;base64,`) |
| `transaction_ids` | ไม่ | ถ้าไม่ส่ง = อนุมัติทุก TN ที่ยัง pending; ถ้าส่ง = เฉพาะที่เลือก |
| `latitude` / `longitude` / `chk_address` | ไม่ | พิกัด/ที่อยู่ตอนเซ็น (optional) |

ลายเซ็นเดียวกันถูก upsert เป็น `tb_transaction_sign.sign_type=fac` ทุก TN ที่อนุมัติในรอบนั้น → ต.ช. ใช้เป็น `fac_sign_src`
| `mobile/collection-cancel-requests` | POST | `MobileCollectionCancelRequestController` | พนักงานถึงหน้างานแล้วขอยกเลิก + เหตุผล → pending |
| `mobile/collection-cancel-requests` | GET | เดียวกัน | คิวฝ่ายปฏิบัติการโรง (สายงานตน) |
| `mobile/collection-cancel-requests/{id}/approve` | POST | เดียวกัน | อนุมัติ → `tb_transaction.inactive=1` |
| `mobile/collection-cancel-requests/{id}/reject` | POST | เดียวกัน | ปฏิเสธ — พนักงานทำรายการต่อได้ |
| Portal `transactions/{id}/confirm` | POST | `PortalTransactionConfirmController` | ลูกค้ายืนยัน PIN |
| Portal `transactions/{id}/receipt` | GET | เดียวกัน | ดู/พิมพ์ใบเสร็จหลังยืนยัน |

### 2.2 Offline / Emergency Sync (ร่าง — implement ตาม [`PLAN_OFFLINE_EMERGENCY_TRANSACTION.md`](./PLAN_OFFLINE_EMERGENCY_TRANSACTION.md))

แทนที่ legacy `POST api/localstorage/data/save` (blob → `tb_local_storage`) ด้วย ingest เป็น `tb_transaction` จริง

**สถานะ:** เอกสารล็อกแล้ว — **ยังไม่ implement** ใน `routes/api.php`

| Path | Method | Idempotent | Controller (เสนอ) | หมายเหตุ |
|------|--------|------------|-------------------|----------|
| `mobile/offline-transactions` | POST | ใช่ | `MobileOfflineTransactionController` | สร้างหัวรายการ |
| `mobile/offline-transactions/{clientTxnId}/weights` | POST | ใช่ | เดียวกัน | dtl ถัง หรือ bag-weigh |
| `mobile/offline-transactions/{clientTxnId}/photos` | POST | ใช่ | เดียวกัน | base64 ต่อรูป |
| `mobile/offline-transactions/{clientTxnId}/signatures` | POST | ใช่ | เดียวกัน | tes/hos/fac |
| `mobile/sync/pending-summary` | GET | — | `MobileOfflineTransactionController` | สรุปคิว (optional เฟส 2) |

**`clientTxnId`:** UUID v4 จาก mobile — map ไป `tb_transaction.offline_client_id`

**Header บังคับ (mutation):**

```
Idempotency-Key: offline-txn:{client_txn_id}:{step}
```

ตัวอย่าง step: `create`, `weights`, `photo:1`, `sign:tes`

**รูปแบบ Idempotency (reuse [`HandlesMobileIdempotency`](../app/Http/Concerns/HandlesMobileIdempotency.php)):**

- คีย์ซ้ำภายใน 24 ชม. → HTTP `200` + body เดิม (ไม่สร้างแถวใหม่)
- คีย์ว่างหรือยาวเกิน 128 ตัวอักษร → ไม่ใช้ cache (ประมวลผลปกติ)

#### `POST mobile/offline-transactions` (step: `create`)

**Request (JSON แนะนำ):**

```json
{
  "client_txn_id": "550e8400-e29b-41d4-a716-446655440000",
  "hospital_id": 12,
  "factory_id": 3,
  "car_id": 5,
  "driver_id": 10,
  "doc_date": "2026-07-07",
  "waste_type_id": 1,
  "tankcar": "Y",
  "qty": 0,
  "is_emergency_origin": true,
  "workers": { "1": 20, "2": 21 }
}
```

**Response สำเร็จ:**

```json
{
  "fnsuccess": "true",
  "message": "",
  "data": {
    "client_txn_id": "550e8400-e29b-41d4-a716-446655440000",
    "server_transaction_id": 123,
    "sync_status": "pending"
  }
}
```

**Response ซ้ำ (Idempotency-Key เดิม):** body เดิมกับครั้งแรก

#### `POST mobile/offline-transactions/{clientTxnId}/weights` (step: `weights`)

**Request — ถังปกติ (array):**

```json
{
  "lines": [
    {
      "qrcode": "01-0000123",
      "tank_weight": "12.50",
      "waste_weight": "88.00",
      "tank_waste_weight": "100.50",
      "is_scan": "Y"
    }
  ]
}
```

**Request — ถุง (`tankcar=N`):**

```json
{
  "bag_mode": true,
  "bag_count": 3,
  "total_weight_kg": 25.5
}
```

**Response:**

```json
{
  "fnsuccess": "true",
  "data": {
    "server_transaction_id": 123,
    "sync_status": "pending",
    "lines_count": 1
  }
}
```

#### `POST mobile/offline-transactions/{clientTxnId}/photos` (step: `photo:{seq}`)

**Request:** เหมือน `mobile/transaction/{id}/photos` — `base64`, `kind`

**Response:** `{ "fnsuccess": "true", "data": { "photo_id": 456 } }`

#### `POST mobile/offline-transactions/{clientTxnId}/signatures` (step: `sign:{type}`)

**Request:** เหมือน `transectiondtl/signature/save` — `sign_type`, `base64`, `sign_name`, GPS

#### ความสัมพันธ์กับ endpoint ปัจจุบัน (หลัง sync ครบ)

เมื่อได้ `server_transaction_id` แล้ว ใช้ flow ปกติ:

| Endpoint ปัจจุบัน | เมื่อใช้ |
|-------------------|----------|
| `mobile/transaction/{id}/customer-confirm/*` | สร้าง/ยืนยัน PIN (ออนไลน์) |
| `mobile/transaction/{id}/photos` | เพิ่มรูปออนไลน์ (ถ้าไม่ส่งผ่าน offline path) |
| `mobile/transaction/{id}/bag-weigh` | ชั่งถุงออนไลน์ |
| `mobile/documents/receipt` | สลิปหลังยืนยัน |

#### Legacy (deprecated หลัง cutover)

| Path | สถานะ |
|------|--------|
| `POST api/localstorage/data/save` | **Deprecated** — blob ไม่กลายเป็น transaction; ดู [`PLAN_OFFLINE_EMERGENCY_TRANSACTION.md`](./PLAN_OFFLINE_EMERGENCY_TRANSACTION.md) §10 |

---

## 3. ตาราง mapping — เอกสาร / รายงาน (แทน `eqmPDF`)

เดิม: GET `{hostA5}eqmPDF/DocA5/?no=...&doc=...` และ receipt แยก — **นโยบาย:** ไม่เชื่อมต่อหรือพร็อกซีไปยังระบบ `eqmPDF` เดิม รายงาน/เอกสารมือถือจะสร้างบน **Laravel ชุดใหม่** เท่านั้น

ปัจจุบัน: **`GET /api/mobile/documents/a5` (Sanctum)** — `MobileDocumentController` + `MobileDocA5PngService` … (ดูด้านล่าง)

**ใบเสร็จ thermal (58mm):** **`GET /api/mobile/documents/receipt?no=&variant=`** — `MobileReceiptThermalService` คืน JSON ฟิลด์เดียวกับ eqmPDF receipt (`HOS_NAME`, `DETAIL_WEIGHT`, `BASE64TES`/`BASE64HOS`, `QR_LINK` → Portal receipt, `RECEIPT_VARIANT`) + `preview_png_base64` (PNG จาก `ThermalReceiptPngService`)

- `variant=full` (default) — ฉบับเต็ม รายถัง/รายการทุกแถว
- `variant=summary` — ฉบับย่อ รวมจำนวน + น้ำหนักรวมเท่านั้น

| ลำดับ | ไฟล์ Flutter (อ้างอิง) | พฤติกรรมเดิม | Laravel route | รูปแบบ | สถานะ |
|--------|-------------------------|--------------|---------------|--------|--------|
| 1 | `signature/signature.page.dart` | โหลด PDF หลังลายเซ็น (DocA5) | `GET /api/mobile/documents/a5` (query: `no`, `doc`) | JSON `{ fnsuccess, data[] }` — `data` รายการ `{ URL, DOC }` | **PNG สรุป + ลายเซ็นใน DB (GD) — ยังไม่ใช่แบบฟอร์มทางการเต็ม** |
| 2 | `documents/imagesdoca5/imagesdoca5.controller.dart` | GET รูป/PDF ตาม doc | เดียวกับแถว 1 | เดียวกับแถว 1 | **เดียวกับแถว 1** |
| 3 | `printpos/printreceipt.dart` | Receipt thermal 58mm + Bluetooth | `GET /api/mobile/documents/receipt?no=` | JSON `{ fnsuccess, data: { thermal fields, preview_png_base64 } }` — `PrintReceipt` พิมพ์ ESC/POS ผ่าน `flutter_bluetooth_serial` + **แชร์ PNG** สำรอง | **เปิดแล้ว (UAT เครื่องพิมพ์จริงแนะนำ)** |

อ้างอิงโครงสร้างรายงานใน repo: `ReportController`, `routes/web.php` (`/reports`) — ข้อมูลต้นทางควรสอดคล้องตารางธุรกรรมเดียวกัน

---

## 4. ตัวอย่าง request/response (ล็อกบางส่วน)

### 4.1 `POST /api/auth/login`

- **Request (ปัจจุบัน):** form field `uname`, `password` (และพารามิเตอร์อื่นที่แอปส่ง)
- **Request (optional device meta):** `device_id`, `device_platform`, `os_version`, `os_sdk`, `device_model`, `device_brand`, `app_version` (เช่น `1.0.1 (2)`), `app_build` — เก็บที่ Sanctum token + last-seen เพื่อหน้าสรุปโทรศัพท์มือถือ แม้ยังไม่ผูก IMEI ในโปรไฟล์
- **Response สำเร็จ (รูปแบบจาก `AuthController::login`):** ประกอบด้วย `fnsuccess`, `message`, `user`, `tes_token`, `original_token`, `secret`, `allpos`, `qr`, `appver` — แอปควรใช้ **`original_token`** เป็น Bearer สำหรับ Sanctum
- **Planned (ยังไม่ implement):** ถ้า user มี `mobile_login_mode = imei` → ปฏิเสธ login ด้วย password; ดู [`MOBILE_IMEI_LOGIN_REQUIREMENTS.md`](./MOBILE_IMEI_LOGIN_REQUIREMENTS.md)

### 4.6 `POST /api/auth/login-imei` (implemented)

- **Auth:** ไม่ (สาธารณะ — เทียบเท่า login)
- **Request:** `device_id` (IMEI บน Android หรือรหัสเครื่องที่ admin ลงทะเบียนบน iOS), `device_platform` (`android` | `ios`)
- **Request (optional device meta):** `os_version`, `os_sdk`, `device_model`, `device_brand` (ยี่ห้อ เช่น samsung / OPPO), `app_version` — เก็บที่ Sanctum token เพื่อหน้าสรุปโทรศัพท์มือถือ
- **Logic:** ค้น user ที่ `mobile_device_id` ตรง + active + `canLoginMobile()` + `mobile_login_mode` ∈ {`imei`, `both`}
- **Response สำเร็จ:** เหมือน §4.1 (`fnsuccess`, `user`, `original_token`, `allpos`, `qr`, `appver`, …)
- **ข้อความ error:** IMEI ไม่ลงทะเบียน / โหมด username only / inactive — ดู requirement doc §5.2
- **Admin:** ตั้ง `mobile_device_id`, `mobile_login_mode` จาก `/users` (เมนู **ผู้ใช้และสิทธิ์**)

### 4.2 `GET|POST /api/auth/getUserLogin` (ภายใต้ Sanctum)

- **Header:** `Authorization: Bearer {original_token}`
- **Request (POST, optional):** `device_id`, `device_platform`, `os_version`, `os_sdk`, `device_model`, `device_brand`, `app_version` — อัปเดต token + last-seen เมื่อ restore session
- **Response:** `fnsuccess`, `user`, `allpos`, `qr`, `appver`

### 4.3 บันทึกธุรกรรม — พนักงาน (`POST .../transaction/save` หรือเทียบเท่า)

- **รองรับสองรูปแบบ (backward compatible):**
  - แบบเดิม: `worker_id1` … `worker_id5` + `driver_id`
  - แบบใหม่: `workers` เป็น JSON string หรือ array เช่น `{"1":101,"2":102}` คู่กับ `driver_id`
- เก็บใน `tb_transaction_worker` (ไม่มีคอลัมน์ `worker_id1–5` บนหัวรายการแล้ว)

### 4.4 Endpoint อื่น

เติมพารามิเตอร์ body และตัวอย่าง JSON ทีละแถวใน §2 เมื่อทีม backend ล็อกกับ `MobileTransactionController` / controller ที่เกี่ยวข้อง

### 4.5 ลายเซ็น (`POST .../signature/save` และ `.../signature/get`)

- **save — ขาเข้า (Flutter):** รองรับ **`transection_id`** หรือ `transaction_id`, **`base64`** หรือ `sign_image`, **`sign_type`** (`tes` | `hos` | `fac`), `sign_name`, `latitude`, `longitude`, `chk_address`  
- **save — พฤติกรรม:** อัปเดตแถวเดิมต่อคู่ `transaction_id` + `sign_type` (เมื่อมี `sign_type`); บันทึก **`time_out`** ของ `tb_transaction` เฉพาะเมื่อ `sign_type = fac` (ลายเซ็นโรงงาน); แจ้งเตือนรายการเสร็จสิ้นเฉพาะกรณี `fac`  
- **get — ขาเข้า:** **`transection_id`** หรือ `transaction_id`  
- **get — ขาออก (Flutter):** ฟิลด์ที่ราก JSON: **`base64_tes`**, **`base64_hos`**, **`base64_fac`**, **`total_waste_weight`** (ผลรวม `tank_waste_weight` จาก `tb_transaction_dtl`) และ `data` เป็นรายการแถวจาก `tb_transaction_sign`

---

## 5. ประวัติการแก้ contract

| วันที่ | ผู้แก้ | สรุปการเปลี่ยน |
|--------|--------|----------------|
| พ.ค. 2026 | ทีม repo | เฟส 0: เติม §0–§4 — mapping หลักกับ `routes/api.php` |
| พ.ค. 2026 | ทีม repo | `AuthController::tokenAuthentication` + `login` allPOS: SQL MySQL (`CONCAT` รถ); ลบ `useHostFromZCom*` / `hostZCom` จาก `services.dart` |
| พ.ค. 2026 | ทีม repo | DocA5 บน Laravel: `MobileDocA5PngService` (GD + THSarabunNew) คืน base64 PNG ต่อ `doc`; ไม่ใช้ eqmPDF |
| พ.ค. 2026 | ทีม repo | DocA5: เพิ่งโหลด `details` + `tb_transaction_sign` วาดลายเซ็นลง PNG + แสดง `sum(tank_waste_weight)` |
| พ.ค. 2026 | ทีม repo | ใบเสร็จ: `ImagesDocA5Page` → `PrintReceipt` จาก Laravel; ปุ่มแชร์ PNG ใบเสร็จ |
| พ.ค. 2026 | ทีม repo | `GET /api/mobile/documents/a5` คืน `appver`; Flutter `_skipAppVersionForUrl` รวม prefix `api/mobile/documents/` |
| มิ.ย. 2026 | ทีม repo | §4.6 + แถว mapping `login-imei` — login ด้วย IMEI |
| มิ.ย. 2026 | ทีม repo | `GET /api/mobile/config` → `home_layout` (widget + menus ต่อ role) · API enforce 403 ผ่าน `mobile.menu` middleware — ดู [`MOBILE_ROLE_DASHBOARD_PLAN.md`](./MOBILE_ROLE_DASHBOARD_PLAN.md) |
| มิ.ย. 2026 | ทีม repo | M6: `GET /api/mobile/dashboard/executive` + widget `executive_overview` (กราฟ BI บน Home ผู้บริหาร) |
| ก.ค. 2026 | ทีม repo | §2.2 Offline/Emergency Sync — ร่าง endpoint ingest + idempotency (ดู [`PLAN_OFFLINE_EMERGENCY_TRANSACTION.md`](./PLAN_OFFLINE_EMERGENCY_TRANSACTION.md)) |
| ก.ค. 2026 | ทีม repo | `bag-weigh` โหมดถุง `tankcar=N` |
| ส.ค. 2026 | ทีม repo | login ส่ง `device_brand` (optional) — หน้าสรุปโทรศัพท์มือถือ |
| ส.ค. 2026 | ทีม repo | `POST /auth/getUserLogin` + password login ส่ง device meta แม้ยังไม่ผูก IMEI |
| ส.ค. 2026 | ทีม repo | `app_version` เก็บแบบ `1.0.1 (2)` (version + build) |

---

## 5. LINE แจ้งลูกค้า + ติดตามตำแหน่ง

| Method | Path (canonical + alias) | Auth | หมายเหตุ |
|--------|--------------------------|------|----------|
| `POST` | `/api/line/webhook` | ไม่มี (verify `X-Line-Signature`) | Webhook จาก LINE |
| `POST` | `/api/mobile/transaction/start-departure` | `sanctum` | เริ่มเดินทาง → LINE กำลังจะไป |
| `POST` | `/api/mobiletransaction/start-departure` | `sanctum` | alias เดียวกัน |
| `POST` | `/api/mobile/transaction/report-location` | `sanctum` + throttle | พิกัด → อาจ LINE ใกล้ถึง |
| `POST` | `/api/mobile/transaction/check-in` | `sanctum` | ถึงหน้างาน → `checked_in_at` |
| `POST` | `/api/mobile/transaction/check-out` | `sanctum` | เช็คเอาท์ → `completed_at` + LINE ประเมิน |
| `POST` | `/api/mobiletransaction/report-location` | `sanctum` + throttle | alias เดียวกัน |
| `POST` | `/api/mobiletransaction/check-in` | `sanctum` | alias |
| `POST` | `/api/mobiletransaction/check-out` | `sanctum` | alias |

**Body `start-departure`:** `transaction_id` หรือ `transection_id`, optional `next_hospital_id`  
**Body `report-location`:** `transaction_id` หรือ `transection_id`, `latitude`, `longitude`  
**Response (ย่อ):** `{ "fnsuccess": "true"|"false", "message": "...", "line_sent": true|false, "track_url": "https://…/track/{token}", ... }`  

**Flutter:** ปุ่ม “กำลังเดินทางไป รพ.” ที่ `hospitals.page.dart` → `LineDepartureApi` / `DriverLocationTrackService` (ส่งพิกัดทุก **30 วินาที**)  
**ลูกค้า:** เปิด `track_url` จาก LINE → `GET /track/{token}` (ดู `docs/PLAN_LINE_REALTIME_DRIVER_TRACKING.md`)

**Survey:** `GET /survey/{token}` · `POST /api/public/survey/{token}` (คะแนน 1–5 + comment)  
LINE ประเมินส่งเมื่อ **เช็คเอาท์** เท่านั้น (ไม่ส่งจากลายเซ็น `hos`)

---

## 6. สิ่งที่ยังไม่ทำ (เฟส 1 ต่อจากนี้)

- (ทำแล้วบางส่วน) **`signature/save` + `signature/get`** — รองรับชื่อฟิลด์ Flutter (`transection_id`, `base64`, `sign_type`) และรูปแบบ response `get` ตามแอป (ดู §4.4)
- (ทำแล้ว) **DocA5 / ใบเสร็จ thermal / `appver`** — **`GET /api/mobile/documents/a5`** + **`GET /api/mobile/documents/receipt`**; `PrintReceipt` พิมพ์ ESC/POS 58mm ผ่าน `flutter_bluetooth_serial` + แชร์ PNG; Bluetooth thermal เปิดแล้ว (UAT เครื่องจริงแนะนำ)
- **ทางเลือก:** แก้ `apiUrl` ใน Flutter เป็นชื่อ canonical เพื่อลด alias ระยะยาว
- **Refactor `Services` ต่อ** — retry/logging/JSON body เป็นขั้นต่อไป
- **Implement** เอกสารที่เหลือใน §3 — PDF/แบบฟอร์มทางการเต็ม, หรือเปิด Bluetooth `printpos` เมื่อ dependency พร้อม
- **ทดสอบ** auth + transaction flow ครบบน Laravel + อุปกรณ์จริง
- (ทำแล้ว) **Flutter:** `start-departure` / `report-location` + ส่งพิกัดระหว่างทาง — รอ E2E บนเครื่อง + LINE credentials
- (ทำแล้ว) **แก้ `AuthController::tokenAuthentication`** — SQL แบบ MySQL เหมือน `login`; `allPOS` ใน `login` ใช้ `CONCAT` สำหรับทะเบียนรถ
