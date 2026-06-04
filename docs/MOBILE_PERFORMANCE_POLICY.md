# นโยบายประสิทธิภาพแอปมือถือ (WTMS Mobile)

เอกสารนี้สรุป **การวิเคราะห์** และ **เงื่อนไขการทำงานที่ตกลง** สำหรับ `mobile_app/` + API ที่แอปเรียกใช้  
เป้าหมายหลัก: แก้ pain point ของแอปเก่าที่ **ช้า / ค้าง / รอโหลดนาน** — ทุกการออกแบบใหม่ต้องยึด “เร็วที่ผู้ใช้รู้สึกได้” เป็นหลัก

**เอกสารที่เกี่ยวข้อง**

| เอกสาร | บทบาท |
|--------|--------|
| [`MOBILE_APP_UX_AND_OFFLINE_PLAN.md`](./MOBILE_APP_UX_AND_OFFLINE_PLAN.md) | แผน UX + ออฟไลน์/outbox (ระยะยาว) |
| [`MOBILE_CODE_REVIEW_PLAN.md`](./MOBILE_CODE_REVIEW_PLAN.md) | แผนรีวิวโค้ดทั้งแอป + ลำดับ refactor |
| [`MOBILE_BASELINE.md`](./MOBILE_BASELINE.md) | ตารางวัดประสิทธิภาพก่อน/หลัง (P0.3) |
| [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) | สัญญา endpoint |
| [`TRANSACTION_PERFORMANCE_GUIDE.md`](./TRANSACTION_PERFORMANCE_GUIDE.md) | index/cache ฝั่ง Laravel รายการขนส่ง |
| [`SECURITY_PERFORMANCE_CHECKLIST.md`](./SECURITY_PERFORMANCE_CHECKLIST.md) | checklist งานที่ทำแล้ว/ค้าง |
| [`.cursor/rules/mobile-performance.mdc`](../.cursor/rules/mobile-performance.mdc) | กฎสั้นสำหรับ AI เวลาแก้โค้ดมือถือ/API |
| [`MOBILE_TRANSACTION_CONTROLLER_TODO.md`](./MOBILE_TRANSACTION_CONTROLLER_TODO.md) | Checklist ปรับ `MobileTransactionController` / API list มือถือ |

---

## 1. วิเคราะห์สถานะปัจจุบัน

### 1.1 Pain point จากแอปเก่า (สาเหตุที่ต้องออกแบบใหม่)

| อาการ | สาเหตุทั่วไปในแอปเก่า | ทิศทางแก้ใน WTMS |
|--------|------------------------|------------------|
| เปิดหน้ารายการแล้วรอนาน | โหลด API ทุกครั้ง + ProgressDialog บังทั้งจอ + รอ GPS ก่อนเรียก API | แสดง cache ทันที, โหลดพื้นหลัง, ไม่บังจอ |
| กดปุ่มแล้วไม่รู้ว่าค้างหรือทำงาน | ไม่มี timeout / dialog ไม่ปิดเมื่อออกจากหน้า | timeout ชัด, ปิด overlay ด้วย root navigator |
| รีเฟรชแล้วค้าง | คำขอซ้อน + loading ค้าง | debounce, ไม่ใช้ loading เต็มจอสำหรับ list |
| Login ช้า | ส่ง `allpos` + `qr` ทั้งตารางในครั้งเดียว | แยก sync master หลัง login / cache + ETag |
| รายการช้า | SQL หนัก (subquery ต่อแถว, LIMIT ใหญ่, ไม่มี index) | API เฉพาะฟิลด์, index, cache server |

### 1.2 จุดคอขวดที่พบในโค้ดปัจจุบัน (พ.ค. 2026)

| จุด | รายละเอียด | ผลกระทบ |
|-----|------------|---------|
| `POST api/mobiletransection/hos` | ~~subquery ต่อแถว / 500 แถว~~ → **P3**: JOIN aggregate, กรองใน SQL, ไม่ส่ง `collection_schedule` เต็ม (เฉพาะวันนี้) | ยังมี `tank_ids` correlated — optimize ต่อได้ |
| Login `AuthController` | `allpos` (รพ.+โรงงาน+รถ) + `qr` (ถังทั้งระบบ) ในทุก login | payload ใหญ่, parse JSON ช้าบนมือถือ |
| `SharedPreferences` | เก็บ master เป็น JSON string ยาว | เขียน/อ่านช้า, ไม่เหมาะ query |
| GPS ก่อน API | เคยรอ `getCurrentPosition` ก่อนโหลดรายการ | ค้างบน emulator / ในอาคาร |
| `Services.showLoading` | default `true` — dialog กลางจอ | รู้สึกช้าแม้ API เร็ว |
| ไม่มี cache รายการ | ทุกเปิดหน้า = network เต็มรูปแบบ | ไม่ตรงเป้า “เร็วที่สุด” |
| Home stats | `GET gethomecollectionstats` แยก — ดี แต่ยังไม่มี cache ฝั่งแอป | รีเฟรช = รอ network |

### 1.3 สิ่งที่ทำแล้ว (baseline ดี)

- `AppApiClient` มี timeout (GET 45s / POST 90s) — ไม่ค้างเงียบ
- Home: debounce stats หลัง `Navigator.pop`, นาฬิกาไม่ `setState` ทั้งหน้า
- รายการเก็บขน: `showLoading = false`, GPS แยก + timeout 10s, กรอง/เรียงฝั่ง server
- `ProgressDialog` ปิดผ่าน `appRootNavigatorKey` + นับซ้อน
- Laravel: index/cache รายการขนส่ง (ดู `TRANSACTION_PERFORMANCE_GUIDE.md`)

---

## 2. หลักการออกแบบ (Performance-first)

1. **Perceived speed ก่อน absolute speed** — ผู้ใช้ต้องเห็นข้อมูล/ปุ่มภายใน ~300ms (จาก cache) แม้ network ยังไม่จบ  
2. **Cache-first สำหรับ read** — รายการ, สถิติหน้าแรก, master เบา (รหัส รพ.) แสดงจากเครื่องก่อน  
3. **Stale-while-revalidate** — แสดงของเก่าทันที แล้วอัปเดตเมื่อ API ตอบ (ไม่ล้างจอเป็นว่าง)  
4. **ไม่บังทั้งจอ** สำหรับ list / stats — ใช้ skeleton, inline spinner, `RefreshIndicator`  
5. **ไม่บล็อก UI ด้วย GPS** ก่อน read API — ส่งพิกัดเมื่อมี; เรียงระยะทางฝั่ง client ทีหลังได้  
6. **คำขอ write ต้องเร็วและชัด** — ปุ่มกดแล้ว feedback ทันที; ส่ง server แบบไม่ซ้ำ (idempotency)  
7. **Payload เล็ก** — เฉพาะฟิลด์ที่หน้าจอใช้; แยก endpoint master หนักออกจาก login  
8. **วัดก่อนปรับ** — บันทึกเวลาเปิดหน้า / ขนาด JSON / จำนวน query (ดู §6)

---

## 3. เงื่อนไขการทำงานที่ตกลง (MUST / SHOULD)

### 3.1 แอปมือถือ (MUST)

| # | เงื่อนไข |
|---|----------|
| M1 | หน้ารายการหลัก (เก็บขน / โรงงาน / เตรียมเช็คอิน) **ต้อง** วาดจาก cache/local ได้ภายใน 1 เฟรมหลังเปิดหน้า (ถ้ามีข้อมูลครั้งก่อน) |
| M2 | **ห้าม** ใช้ `ProgressDialog` / loading เต็มจอสำหรับโหลด list หรือรีเฟรชสถิติหน้าแรก (`showLoading = false` เป็นค่าเริ่มสำหรับ read) |
| M3 | **ห้าม** `await` GPS ก่อนเรียก API อ่านรายการ — GPS ทำคู่ขนานหรือหลัง response (timeout ≤ 10s) |
| M4 | ทุก API read ต้องมี **timeout** และแสดงข้อความ error / ปุ่มลองใหม่ — ไม่ค้างเงียบ |
| M5 | ออกจากหน้าระหว่างโหลด ต้อง **ปิด** loading overlay (`ProgressDialog.dismissAll` / root navigator) |
| M6 | Mutation (เช็คอิน, เริ่มเดินทาง, บันทึกถัง ฯลฯ) ต้องมี feedback ภายใน 100ms (ปุ่ม disabled / snackbar / สถานะบนปุ่ม) |
| M7 | Pull-to-refresh ต้อง **จบ** (complete `Future`) แม้ API ล้ม — ไม่หมุนค้าง |

### 3.2 แอปมือถือ (SHOULD)

| # | เงื่อนไข |
|---|----------|
| S1 | Background refresh ทุก **2–5 นาที** เมื่อแอป foreground และอยู่หน้ารายการ/หน้าแรก (ปรับตามแบต/ข้อมูล) |
| S2 | หลัง mutation สำเร็จ — invalidate cache เฉพาะ scope (รายการนั้น / วันนี้) แล้ว refresh เบา |
| S3 | Parse JSON ใหญ่ (>100KB) ใน **isolate** (`compute`) |
| S4 | รูปจาก API ใช้ cache + จำกัดความละเอียด (`cacheWidth`) |
| S5 | ลดการเรียก API ซ้ำเมื่อ `Navigator.pop` — debounce ≥ 400ms (มีแล้วที่ home) |

### 3.3 API / ฐานข้อมูล (MUST)

| # | เงื่อนไข |
|---|----------|
| A1 | List API ส่งเฉพาะคอลัมน์ที่ mobile ใช้ — **ไม่** ส่ง `collection_schedule` JSON เต็มใน response (ประมวลฝั่ง server แล้วส่ง `list_group`, `schedule_time_label`) |
| A2 | กรอง `doc_date` / สถานะ **ที่ SQL** ไม่ดึง 500 แถวมากรองใน PHP (ยกเว้น transition ชั่วคราว) |
| A3 | Subquery ต่อแถว (`sum_wg`, `tankhos`) ต้องมีแผนลด — materialized / join aggregate / คอลัมน์สรุปบน `tb_transaction` |
| A4 | Index สำหรับ `(inactive, completed_at, doc_date)`, `(hospital_id, doc_date)` ตาม `TRANSACTION_PERFORMANCE_GUIDE.md` |
| A5 | Login **ไม่** ส่ง `qr` ทั้งระบบใน response หลัก — แยก `GET /api/mobile/sync/qr` แบบ incremental หรือตาม `hospital_id` |

### 3.4 API / ฐานข้อมูล (SHOULD)

| # | เงื่อนไข |
|---|----------|
| A6 | `GET gethomecollectionstats` รองรับ `If-None-Match` / cache 5 นาที ฝั่ง server |
| A7 | `hos` list รองรับ query: `?date=YYYY-MM-DD&lat=&lng=` + `limit` สมเหตุสมผล (เช่น 100) |
| A8 | Redis/file cache สถิติหน้าแรกต่อ user/driver |

---

## 4. กลยุทธ์ Cache และการอัปเดต

### 4.1 ชั้นข้อมูล

| ชั้น | เทคโนโลยีแนะนำ | เก็บอะไร |
|------|----------------|----------|
| **Hot cache** | memory (ใน service) | รายการวันนี้ล่าสุด, stats หน้าแรก |
| **Persistent** | SQLite (`drift` / `sqflite`) | รายการเก็บขน/โรงงาน, outbox (อนาคต), เวลา sync ล่าสุด |
| **Prefs** | `SharedPreferences` | token flag, เวอร์ชัน cache, user id — **ไม่** เก็บ list ยาว |

### 4.2 TTL และความถี่ refresh (ค่าเริ่มต้นที่แนะนำ)

| ข้อมูล | แสดงครั้งแรก | TTL cache | Background refresh |
|--------|-------------|-----------|-------------------|
| สถิติหน้าแรก (`gethomecollectionstats`) | cache ถ้ามี | 2 นาที | เมื่อเปิดแอป / pull-to-refresh / กลับจากรายการ |
| รายการเก็บขน (`hos`) | cache ทันที | 3 นาที | เปิดหน้า + pull-to-refresh + หลังเช็คอิน/เดินทาง |
| รายการโรงงาน (`fac`) | cache ทันที | 3 นาที | เหมือน `hos` |
| `allpos` / รหัส รพ. | หลัง login ครั้งแรก | 24 ชม. | เมื่อ login สำเร็จ หรือ admin บังคับ sync |
| QR ถัง | ตาม รพ. ที่ทำงาน | 12 ชม. | lazy โหลดเมื่อเข้าสแกนถัง |
| Server time | — | 30 วินาที | หน้าแรกเท่านั้น |

### 4.3 ลำดับโหลดเมื่อเปิด “รายการเก็บขน” (เป้าหมาย)

```text
1) อ่าน SQLite/cache → setState ทันที (< 50ms)
2) แสดงแถบ “กำลังอัปเดต…” เล็ก ๆ (ไม่บังจอ)
3) POST hos (ไม่รอ GPS; ส่ง lat/lng ถ้ามีแล้ว)
4) merge ผล → setState; บันทึก cache
5) (ถ้ายังไม่มี GPS) เรียงระยะทางฝั่ง client เมื่อได้ตำแหน่ง
```

### 4.4 ความสดของข้อมูล (trade-off)

- งานภาคสนามยอมรับ **ข้อมูล stale 2–3 นาที** ถ้าเปิดหน้าเร็ว  
- หลัง **กดบันทึก** (mutation) ต้อง **fresh ทันที** สำหรับรายการนั้น  
- แสดง `อัปเดตล่าสุด: HH:mm` ใต้หัวข้อรายการ (optional แต่แนะนำ)

---

## 5. แผนดำเนินการเป็นช่วง

| เฟส | งาน | ผลที่วัดได้ |
|-----|-----|------------|
| **P0** (ทำแล้วบางส่วน) | ไม่บังจอ, GPS ไม่บล็อก, ปิด dialog ค้าง | ไม่ค้างหลังรีเฟรช |
| **P1** | SQLite cache รายการ `hos` + home stats + SWR (**ทำแล้ว**) | เปิดหน้า < 500ms จาก cache |
| **P2** | แยก login payload — `GET /api/mobile/sync/master-data` + cache 24 ชม. (**ทำแล้ว**) | login เร็วขึ้น; master โหลดพื้นหลัง |
| **P3** | ปรับ SQL + pagination + tank_ids JOIN aggregate — **ทำแล้ว** | API < 500ms ที่ staging |
| **P4** | Outbox ออฟไลน์ (start-departure / check-in / check-out) — **เฟส 1 ทำแล้ว** | กดบันทึกได้แม้ไม่มีเน็ต (คิวส่งทีหลัง) |
| **P4b** | QR incremental ตาม `hospital_id` — **ทำแล้ว** | login/master เบา; โหลด QR เฉพาะ รพ. ในรายการ |

---

## 6. เกณฑ์วัด (KPI)

| เมตริก | เป้า (มือถือกลาง, 4G/Wi‑Fi ปกติ) |
|--------|----------------------------------|
| เปิดหน้ารายการเก็บขน (มี cache) | ≤ 500ms ถึงรายการแรกบนจอ |
| เปิดหน้ารายการ (ไม่มี cache) | ≤ 3s ถึงรายการ (หรือข้อความ error) |
| กดปุ่ม mutation | ≤ 100ms มี feedback |
| ขนาด response `hos` | < 200KB typical วันนี้ |
| Login response | < 100KB (หลังแยก master) |
| API `hos` server | p95 < 800ms |

บันทึก baseline ใน [`MOBILE_BASELINE.md`](./MOBILE_BASELINE.md) (P0.3 ใน `SECURITY_PERFORMANCE_CHECKLIST.md`)

---

## 7. วางเอกสารที่ไหน — `docs` vs `.cursor`

| ที่ | ใส่อะไร |
|-----|---------|
| **`docs/`** (ไฟล์นี้) | วิเคราะห์เต็ม, TTL, KPI, แผนเฟส, สัญญา API/DB — **แหล่งความจริงสำหรับทีม** |
| **`.cursor/rules/`** | สรุป MUST สั้น ๆ + ลิงก์มา docs — **ให้ AI ไม่หลุดข้อกำหนดเวลาแก้โค้ด** |
| **`SECURITY_PERFORMANCE_CHECKLIST.md`** | checkbox งานรายสัปดาห์ |

**ไม่แนะนำ** ใส่เฉพาะใน `.cursor` โดยไม่มี `docs/` — ทีมคนไม่ใช้ Cursor จะไม่เห็น

---

## 8. Checklist สำหรับ PR / feature ใหม่

ก่อน merge ฟีเจอร์มือถือที่โหลดหรือบันทึกข้อมูล:

- [ ] เปิดหน้าครั้งที่สองเร็วขึ้นหรือไม่ (cache)?
- [ ] มี loading บังทั้งจอหรือไม่?
- [ ] GPS บล็อก read API หรือไม่?
- [ ] payload ใหญ่เกินจำเป็นหรือไม่?
- [ ] ออกจากหน้าระหว่างโหลดแล้วไม่ค้าง?
- [ ] mutation มี feedback ทันที?
- [ ] แตะ `routes/api.php` แล้ว **grep** `mobile_app/lib` + อัปเดต [`MOBILE_API_CONTRACT.md`](./MOBILE_API_CONTRACT.md) / STUBS?

---

*อัปเดต: 2026-06-04 — เพิ่ม cadence รีวิว route จาก Phase E ของ [`MOBILE_API_CLEANUP_AND_PERF_PLAN.md`](./MOBILE_API_CLEANUP_AND_PERF_PLAN.md)*
