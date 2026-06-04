# สถานะ Mobile API endpoints (หลังแยก controller P3.2)

**อัปเดต:** 2026-06-04  
**อ้างอิง:** [`MOBILE_API_CLEANUP_AND_PERF_PLAN.md`](./MOBILE_API_CLEANUP_AND_PERF_PLAN.md) · [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md)

---

## แอปเรียกจาก `mobile_app/lib` (ต้องมี route)

| Controller | Method | Route (`api/...`) | เรียกจากแอป |
|------------|--------|-------------------|-------------|
| `MobileCollectionListController` | `getTransactionsHOS` | `mobiletransection/hos` | `hospitals.controller`, `checkinprepare` |
| `MobileCollectionListController` | `getTransactionsFAC` | `mobiletransection/fac` | `factory.controller` |
| `MobileCollectionListController` | `getFactoryAndCheckIN` | `mobiletransection/allfacAndCheckin` | `checkinprepare` |
| `MobileCollectionListController` | `getDateTimeServer` | `getdatetime` | `home_server_clock` |
| `MobileCollectionListController` | `getHomeCollectionStats` | `gethomecollectionstats` | `home_collection_stats_loader` |
| `MobileTransactionDetailController` | `getTransactionDTL` / save / del | `transectiondtl/...` | `hosptransection_*` |
| `MobileTransactionDetailController` | `saveTanknoScanQrcode` | `savetanknoscanqrcode` | `checkinprepare`, `change` |
| `MobileTransactionDetailController` | `saveTanknoScanQrcodeTankChange` | `tanknoscan/changeto` | `hosptransection` |
| `MobileTransactionDetailController` | `getTankScanForChange` | `mobiletankforchange` | `checkinprepare`, `change` |
| `MobileTransactionDetailController` | emp get/save/del | `transectionemp/...`, `addEmployeeToTransection` | `empscan` |
| `MobileTransactionSignatureController` | `saveSignature` | `transectiondtl/signature/save` | `signature_save` |
| `UserController` | `checkInQrCode` | `checkin` | `checkinprepare`, `scan` |
| `MobileLineController` | LINE flow | `mobile/transaction/...` | `line_departure_api` |
| `MobileFirstWeightController` | first weight ชุด | `firstweight/...` | `firstweight` |
| `MobileDamageController` | damage ชุด | `damage/binswaitapprove/...` | `damage`, `capture` |
| `MobileAuxiliaryDataController` | request change + local save | `requestchange/...`, `localstorage/data/save` | `reqchangepos`, `login_session` |
| `MobileMasterDataController` | sync | `mobile/sync/master-data`, `mobile/sync/qr` | `mobile_*_sync_service` |
| `MobileConfigController` | config | `mobile/config`, `mobile/config/public` | `mobile_config_service` |
| `MobileDocumentController` | `docA5` | `mobile/documents/a5` | `imagesdoca5`, `signature_save` |
| `MobileAppLogController` | `store` | `mobile/logs` | `mobile_server_log_sink` |
| `AuthController` | login / token | `auth/login`, `auth/getUserLogin` | `login`, `services` |

---

## ลบแล้ว (Phase C — 2026-06-04)

Route และ method ต่อไปนี้ถูกลบออกจาก `routes/api.php` และ controller แล้ว:

- `GET prepare`, `GET predata/parentzone/get`
- `POST searchtankqrcode`, `POST localstorage/data/get`
- `POST transectiondtl/signature/get`, `POST mobiletransaction/checkIn|saveSignature|getSignature|finish-factory`
- `POST mobile/transaction/finish-factory`, `POST mobiletransaction/finish-factory` (ซ้ำ)

แอปใช้แทน: `mobile/sync/master-data`, `transectionemp/get` + canvas, `api/checkin`, `transectiondtl/signature/save`

---

## พารามิเตอร์ list (hos)

| พารามิเตอร์ | ค่า | ผล |
|-------------|-----|-----|
| `include_hoscode` | `0` | ไม่ query `hoscode` |
| `include_stats` | `0` | ไม่คำนวณ `today_stats` |
| `refresh` | `1` | ล้าง server built-list cache |
