# แผนรีวิวโค้ดแอปมือถือ (`mobile_app`)

เอกสารนี้เป็น **แผนรีวิวทั้งแอป** หลังยกเครื่องจากโค้ดเดิม — เป้าหมายคือโค้ดสะอาด ทำงานเร็วในภาพรวม และไม่หลุดข้อกำหนดประสิทธิภาพ

**อัปเดต:** 2026-06-03

---

## เอกสารที่เกี่ยวข้อง

| เอกสาร | บทบาท |
|--------|--------|
| [`MOBILE_PERFORMANCE_POLICY.md`](./MOBILE_PERFORMANCE_POLICY.md) | นโยบายเร็ว, cache, MUST/SHOULD, KPI |
| [`MOBILE_BASELINE.md`](./MOBILE_BASELINE.md) | ตารางวัดก่อน/หลัง (P0.3) |
| [`SECURITY_PERFORMANCE_CHECKLIST.md`](./SECURITY_PERFORMANCE_CHECKLIST.md) | checkbox งานรายสัปดาห์ |
| [`MOBILE_APP_UX_AND_OFFLINE_PLAN.md`](./MOBILE_APP_UX_AND_OFFLINE_PLAN.md) | UX + outbox ระยะยาว |
| [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) | สัญญา endpoint |
| [`MOBILE_COLLECTION_STATUS.md`](./MOBILE_COLLECTION_STATUS.md) | นิยามสถานะงานเก็บขน |
| [`TRANSACTION_PERFORMANCE_GUIDE.md`](./TRANSACTION_PERFORMANCE_GUIDE.md) | index/SQL ฝั่ง Laravel |
| [`.cursor/rules/mobile-performance.mdc`](../.cursor/rules/mobile-performance.mdc) | กฎสั้นสำหรับ AI |

---

## 1. สรุปภาพรวม

`mobile_app/` เป็นการ **อัปเกรดจากแอปเก่า** — โครงสร้างหลักยังเป็น Page + Controller + `Services` กลาง ปนกับชั้นใหม่ที่ดีแล้ว (`AppApiClient`, SQLite cache, outbox, master sync แยก)

**อาการที่ผู้ใช้รู้สึก:** บางหน้าเร็วขึ้นมาก (เช่น รายการเก็บขน) แต่ **ภาพรวมยังช้า** เพราะโมดูลอื่นและ pattern เดิมยังไม่ถูกรีวิวครบ

### 1.1 สาเหตุหลัก (วินิจฉัย)

| ชั้นปัญหา | อาการ | ตัวอย่างใน repo |
|-----------|--------|----------------|
| Legacy I/O | เปิดหน้า = รอ network / dialog | `Services.showLoading` default `true`; หลาย flow ยัง `getData`/`postData` แบบเก่า |
| God object | แก้ยาก ทดสอบยาก | `utils/services.dart`, `hospitals.page.dart` (~1,100+ บรรทัด), `hosptransection.page.dart` (~800+) |
| ข้อมูลซ้ำหลายทาง | ตัวเลขไม่ตรง / cache คนละแหล่ง | `today_stats` (hos) + นับจาก list + `HomeStatsCache` + `gethomecollectionstats` |
| Model แบบเก่า | parse ช้า, ไม่ type-safe | `HospitalsModel` เกือบทุกฟิลด์เป็น `String` |
| Cache ไม่เป็นระบบเดียว | บางหน้าเร็ว บางหน้าไม่ | SQLite (`MobileCacheStore`) ดีแล้ว แต่ยังมี prefs + logic กระจาย |
| Rebuild UI ใหญ่ | กดแล้วหน่วง | `setState` ทั้ง list / หน้าใหญ่ |
| API/SQL ฝั่ง server | รอบแรกช้าแม้แอปดี | `tank_ids`, payload ใหญ่, หน้าที่ยังไม่ cache |

### 1.2 สิ่งที่ทำแล้ว (baseline ดี — อย่าทิ้ง)

อ้าง [`MOBILE_PERFORMANCE_POLICY.md` §1.3 และ §5](./MOBILE_PERFORMANCE_POLICY.md):

- ไม่บังจอ / GPS ไม่บล็อก read (รายการเก็บขน)
- SQLite cache SWR รายการ `hos`/`fac` + home stats
- แยก login payload → `GET api/mobile/sync/master-data`
- Pagination `hos`/`fac`, QR incremental, outbox เฟส 1
- SQL mobile list: JOIN aggregate, กรองวันนี้ใน SQL

---

## 2. แผนที่สถาปัตยกรรม (เป้าหมาย)

```text
UI (Page บาง / Widget แยก)
    ↓
Repository ต่อโมดูล (hos / fac / stats / check-in)
    ↓
AppApiClient (timeout, auth)
    ↓
MobileCacheStore (SQLite)     Outbox (write เท่านั้น)
```

**หลักการรีวิว**

1. **วัดก่อนแก้** — P0.3 ใน [`SECURITY_PERFORMANCE_CHECKLIST.md`](./SECURITY_PERFORMANCE_CHECKLIST.md)
2. **Perceived speed ก่อน** — cache/SWR ก่อนแยกไฟล์ใหญ่
3. **แหล่งความจริงเดียว** — สถิติ hub = `today_stats` จาก `hos` (ไม่ผสม `HomeStatsCache` บนหน้าเดียวกัน)
4. **ไม่ big-bang** — รีวิวทีละโมดูล + `flutter test`
5. **Backend คู่ขนาน** — แอปเร็วแต่ SQL ช้า = ยังช้ารอบแรก

---

## 3. แผนที่โมดูล (`mobile_app/lib`)

| โมดูล | ไฟล์หลัก | สถานะโดยประมาณ | ความเสี่ยง / หมายเหตุ |
|--------|----------|----------------|----------------------|
| Login / session | `login/login.dart` | ปรับแล้วบางส่วน | payload, prefs, master sync |
| Home | `home/home1.dart` | ปรับแล้วบางส่วน | timer, หลาย API, debounce stats |
| รายการเก็บขน (hub) | `hospitals/*` | ปรับมาก | ไฟล์ใหญ่, stats หลายแหล่ง |
| โรงงาน | `factory/*` | ปรับบาง | ให้เทียบ pattern กับ `hos` |
| เช็คอิน / รายการ รพ. | `hosptransection/*` | legacy หนัก | dialog, GPS, QR, page ใหญ่ |
| สแกนถัง / พนักงาน | `empscan/*`, `change/*` | legacy | flow ซับซ้อน |
| เตรียมเช็คอิน | `checkinprepare/*` | legacy | controller สะกดผิด (`comtroller`) |
| น้ำหนัก / ความเสียหาย | `firstweight/*`, `damage/*` | legacy | Bluetooth, รูป |
| เอกสาร / พิมพ์ | `documents/*`, `printpos/*` | legacy | รูป, PDF, printer |
| ชั้นกลาง | `utils/services.dart` | ผสมใหม่/เก่า | HTTP + prefs + dialog + logging |
| Cache / sync | `cache/*`, `services/mobile_*` | ใหม่ | ขยายเป็น repository |

### 3.1 ไฟล์ใหญ่ที่ควรแยกก่อน (Phase 2)

| บรรทัดโดยประมาณ | ไฟล์ | ทิศทางแยก |
|-----------------|------|-----------|
| ~1,100+ | `hospitals/hospitals.page.dart` | stats panel / list / filter / navigation |
| ~~800+~~ ~170 | `hosptransection/hosptransection.page.dart` | **แยกแล้ว** → actions, table, sign, speed dial, loader |
| ~690+ | `home/home1.dart` | เมนู / stats / clock |
| ~580+ | `widgets/home_collection_stats_panel.dart` | แยก build + data layer |
| ~550+ | `utils/services.dart` | แยก ApiRepository + UI helpers |

---

## 4. Checklist รีวิวต่อหน้า/ต่อ PR

ใช้ร่วมกับ [`MOBILE_PERFORMANCE_POLICY.md` §8](./MOBILE_PERFORMANCE_POLICY.md):

- [ ] เปิดหน้าครั้งที่สองเร็วขึ้นหรือไม่ (cache)?
- [ ] มี loading บังทั้งจอหรือไม่? (`showLoading = false` สำหรับ read)
- [ ] GPS บล็อก read API หรือไม่?
- [ ] payload ใหญ่เกินจำเป็นหรือไม่?
- [ ] ออกจากหน้าระหว่างโหลดแล้วไม่ค้าง?
- [ ] mutation มี feedback ทันที (< 100ms)?
- [ ] สถิติ/สถานะมาจากแหล่งเดียว (ไม่ cache คนละ API โดยไม่ตั้งใจ)?
- [ ] มี unit test สำหรับ filter/derive ถ้าแตะ logic ธุรกิจ?

---

## 5. แผนดำเนินการเป็นช่วง

### Phase 0 — Baseline (3–5 วัน) **ทำก่อนทุกอย่าง**

| งาน | ผลลัพธ์ |
|-----|---------|
| บันทึก KPI ตาม [`MOBILE_PERFORMANCE_POLICY.md` §6](./MOBILE_PERFORMANCE_POLICY.md) | ตาราง: เปิด hos/fac/home/login (มี/ไม่มี cache) |
| DevTools Timeline หน้า top 5 | รู้ว่า jank จาก build หรือ JSON |
| ขนาด response ต่อ endpoint | `hos`, login, master, QR |
| `flutter analyze` + `mobile_app/tool/pub_outdated_snapshot.txt` | baseline CI |

**Gate:** มีตัวเลขก่อน/หลังทุก PR ที่อ้าง “เร็วขึ้น” — กรอกใน [`MOBILE_BASELINE.md`](./MOBILE_BASELINE.md) (รอบ `baseline-001`)

---

### Phase 1 — Audit โครงสร้าง (1 สัปดาห์)

- อัปเดตตาราง §3 เมื่อรีวิวแต่ละโมดูลเสร็จ
- ทำรายการ `getData`/`postData` ที่ยังไม่ตั้ง `showLoading = false`
- ทำรายการ cache key legacy (v1–v4) ที่ยังลบไม่หมด

---

### Phase 2 — Hot path ผู้ใช้จริง (2 สัปดาห์) **ผลลัพธ์สูงสุด**

ลำดับ flow:

```text
Login → Home → รวมรายการเก็บขน (hos) → รายละเอียด/เช็คอิน → สแกนถัง → โรงงาน (fac)
```

| ลำดับ | เป้า “เร็ว” | เป้า “สะอาด” |
|-------|-------------|----------------|
| 2.1 hos hub | SWR เดียว; stats จาก `today_stats` | แยก `hospitals.page.dart` |
| 2.2 fac | เท่า hos (cache + pagination) | รวม pattern กับ `HospitalService` |
| 2.3 home | ลด API ซ้ำหลัง `Navigator.pop` | refresh coordinator เดียว |
| 2.4 hosptransection | ปิด loading เต็มจอ | แยก controller จาก page |

---

### Phase 3 — รวมชั้น Network + Cache (1–2 สัปดาห์)

| # | งาน |
|---|------|
| 3.1 | ลด `Services()` หลาย instance → repository ต่อโมดูล |
| 3.2 | ไม่เก็บ list ยาวใน `SharedPreferences` — master ใน SQLite |
| 3.3 | รวม cache key + TTL ที่ `MobileCacheStore` |
| 3.4 | Stats: hub ใช้ `today_stats` ใน hos; deprecate `HomeStatsCache` บน hub |
| 3.5 | DTO typed — `HospitalsModel.fromJson` + ชนิดที่เหมาะสม |

---

### Phase 4 — UI / State (1–2 สัปดาห์)

| งาน | เหตุผล |
|-----|--------|
| แยก widget ที่ rebuild บ่อย | ลด jank |
| `ListView.builder` + key คงที่ | list ยาว |
| รูป: `cacheWidth` / `ResizeImage` | PF2.4 ใน checklist |
| state management ใหม่เฉพาะโมดูลใหม่ | ไม่ rewrite ทั้งแอป |

---

### Phase 5 — โมดูล legacy ที่เหลือ (ต่อเนื่อง)

| โมดูล | ทิศทาง |
|--------|--------|
| `checkinprepare`, `manual` | แยก service + test |
| `signature`, `documents` | isolate upload, compress |
| `printpos`, bluetooth | ไม่บล็อก UI |
| `firstweight`, `damage` | รีวิวทีละปุ่ม + outbox |

---

### Phase 6 — Backend คู่ขนาน

อ้าง [`TRANSACTION_PERFORMANCE_GUIDE.md`](./TRANSACTION_PERFORMANCE_GUIDE.md):

- ลด/เลิก correlated subquery (`tank_ids`)
- ETag / cache `gethomecollectionstats`
- Response เฉพาะฟิลด์ mobile
- Index + EXPLAIN บน staging

---

## 6. Quick wins (ทำได้ทันทีหลัง Phase 0)

1. สแกนทุก read list/stats — บังคับ `showLoading = false`
2. ยุบ stats hub — `today_stats` + derive จาก list; ไม่ใช้ `HomeStatsCache` บน hub
3. เก็บ `today_stats` ใน `HospitalListCache` — แสดงเมื่อออฟไลน์; ไม่ flash ตอน warm SWR
4. JSON > 100KB → `compute()` (หลังมี profile)
5. ลบ legacy cache keys ทีละเฟส (v1–v4)
6. ~~พิจารณา default `showLoading = false`~~ — **ทำแล้ว** ใน `utils/services.dart`

---

## 7. นิยาม “โค้ดสะอาด” ในโปรเจกต์นี้

| หลัก | เกณฑ์ผ่าน |
|------|-----------|
| Single responsibility | Page < ~400 บรรทัด หรือแยก part file ชัด |
| Single source of truth | สถิติ/สถานะจาก API contract เดียว |
| No silent blocking | ไม่ `await` GPS/dialog ก่อน read |
| Testable | repository + filter มี unit test (`mobile_app/test/`) |
| Observable | `อัปเดตล่าสุด HH:mm` + log ไม่รั่ว token |

---

## 8. สิ่งที่ไม่ควรทำ

- Rewrite ทั้งแอปเป็น architecture ใหม่ในครั้งเดียว
- เปลี่ยน UX flow ทุกหน้าพร้อม performance
- เพิ่ม cache ใหม่โดยไม่ลบแหล่งเก่า (เสี่ยงตัวเลขไม่ตรง)
- Optimize ทุกไฟล์ก่อนวัด baseline (P0.3)

---

## 9. การบริหารงาน

| กลไก | รายละเอียด |
|------|------------|
| PR template | checklist §4 + §8 ใน `MOBILE_PERFORMANCE_POLICY` |
| Module owner | 1 คนต่อโมดูลใน Phase 2 |
| รายสัปดาห์ | อัปเดต [`SECURITY_PERFORMANCE_CHECKLIST.md`](./SECURITY_PERFORMANCE_CHECKLIST.md) |
| Definition of Done | เปิดหน้าครั้งที่ 2 ≤ 500ms (มี cache) + test ผ่าน |

---

## 10. To-do ติดตามความคืบหน้า (อัปเดตเมื่อทำงาน)

| ลำดับ | งาน | สถานะ | หมายเหตุ |
|-------|-----|--------|----------|
| 0 | กรอก [`MOBILE_BASELINE.md`](./MOBILE_BASELINE.md) รอบ `baseline-001` | ค้าง (ทีหลัง) | ไม่บล็อก refactor |
| 1 | Hub: stats แหล่งเดียว (`today_stats`, ไม่ใช้ `HomeStatsCache` บน hub) | **เสร็จ** | `home_collection_stats_panel` `_isEmbeddedHub` |
| 2 | แยก `hospitals.page.dart` — list / gate / banner | **เสร็จ** | `hospitals_hub_list_ui.dart` |
| 3 | แยก `hospitals.page.dart` — ปุ่มในการ์ด | **เสร็จ** | `hospital_collection_detail_actions.dart` |
| 4 | แยก `hospitals.page.dart` — data / navigation (getData, QR, mutations) | **เสร็จ** | `hospitals_list_loader`, `hospitals_collection_actions`, `hospitals_qr_scan` |
| 5 | Quick win: `hosptransection` `showLoading=false` | **เสร็จ** | inline โหลด/บันทึก + controller |
| 6 | `empscan` / `change` showLoading | **เสร็จ** | inline โหลด/บันทึก |
| 7 | `factory` / `factorydtl` inline load | **เสร็จ** | ไม่ใช้ ProgressDialog เปิด DTL |
| 8 | `home1` — ตรวจแล้ว | **เสร็จ** | `showLoading=false` อยู่แล้ว |
| 9 | `checkinprepare` inline load + ไม่ใช้ `loadingService` | **เสร็จ** | banner โหลด + `saveDATA` `showLoading=false` |
| 10 | `firstweight` / `firstweight.hospital` inline load | **เสร็จ** | controller `showLoading=false` + banner รายการโรงพยาบาล |
| 11 | `manual` — ตรวจแล้ว | **เสร็จ** | ไม่มี `postData`/ProgressDialog ใน controller |
| 12 | Default `Services.showLoading = false` (ทุก API ที่ไม่ตั้งเอง) | **เสร็จ** | login ยังใช้ `loadingService` เฉพาะปุ่ม login |
| 13 | `damage` / `signature` / `documents` inline load | **เสร็จ** | ไม่ใช้ ProgressDialog โหลด list/เอกสาร |
| 14 | `reqchangepos` showLoading=false | **เสร็จ** | |
| 15 | ลบ dead code (manual, enterdata, scan_qr, geolocate) | **เสร็จ** | ~60+ บรรทัด comment/API เก่า |
| 16 | `InlineLoadingBanner` widget ร่วม | **เสร็จ** | ใช้ใน damage, checkinprepare, reqchangepos, signature |
| 17 | `reqchangepos` inline load + clear list ก่อนโหลด | **เสร็จ** | |
| 18 | แยก `hosptransection.page.dart` | **เสร็จ** | page ~170 บรรทัด + 7 ไฟล์ย่อย |
| 19 | อัปเดต §11 ตารางโมดูล | ต่อเนื่อง | |

---

## 11. บันทึกความคืบหน้าโมดูล

| โมดูล | วันที่รีวิว | สถานะ | หมายเหตุ |
|--------|------------|--------|----------|
| hospitals (hub) | 2026-06-03 | **เสร็จรอบ 1** | แยก UI + loader + actions |
| factory | 2026-06-03 | **เสร็จรอบ 1** | cache SWR + inline load |
| home1 | 2026-06-03 | **เสร็จรอบ 1** | stats/datetime ไม่บังจอ |
| hosptransection | 2026-06-03 | **เสร็จรอบ 1** | ไม่ใช้ ProgressDialog โหลด list |
| empscan / change | 2026-06-03 | **เสร็จรอบ 1** | inline โหลด/บันทึก |
| checkinprepare | 2026-06-03 | **เสร็จรอบ 1** | ลบ `loadingService` ใน `getdtFac` |
| firstweight | 2026-06-03 | **เสร็จรอบ 1** | hospital list banner; API ไม่บังจอ |
| manual | 2026-06-03 | **เสร็จรอบ 1** | ไม่มี API dialog ใน controller |
| damage / signature / documents | 2026-06-03 | **เสร็จรอบ 1** | inline + default showLoading |
| reqchangepos | 2026-06-03 | **เสร็จรอบ 1** | showLoading=false |
| services.dart | 2026-06-03 | **บางส่วน** | default showLoading=false; ยัง god-object ~600 บรรทัด |
| hosptransection | 2026-06-03 | **เสร็จรอบ 2** | แยก page/actions/UI/loader; ลบ dead code GPS/print เก่า |
| hosptransection (enterdata) | 2026-06-03 | **บางส่วน** | ลบ comment block เก่า |
| reqchangepos | 2026-06-03 | **เสร็จรอบ 2** | inline banner + โหลด async |
| login | | บางส่วน | master sync แยกแล้ว |

---

*แหล่งความจริงด้านประสิทธิภาพ: [`MOBILE_PERFORMANCE_POLICY.md`](./MOBILE_PERFORMANCE_POLICY.md) — เอกสารนี้เน้นแผนรีวิวและลำดับงาน refactor*
