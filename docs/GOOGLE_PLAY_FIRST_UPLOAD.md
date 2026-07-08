# อัปโหลดแอป TES-WTMS ขึ้น Google Play ครั้งแรก

คู่มือทีละขั้นสำหรับทีมที่สร้างแอปใน Play Console แล้ว แต่ยังไม่เคยอัป `.aab` สำเร็จ

**แอปใน Console:** TES-WTMS (E-Manifest)  
**Package name (ต้องตรงทุกครั้ง):** `co.tonkla.teswtms`

เอกสารที่เกี่ยวข้อง: [ANDROID_EMULATOR_RUN.md](./ANDROID_EMULATOR_RUN.md) §12 (build AAB / keystore)

---

## ภาพรวม (อ่านก่อน)

| สิ่งที่ต้องมี | หมายเหตุ |
|---------------|----------|
| บัญชี Google Play Developer | จ่ายค่าลงทะเบียนครั้งเดียว (~$25) |
| แอปสร้างใน Play Console แล้ว | ได้ package name `co.tonkla.teswtms` ตอนสร้าง — **เปลี่ยนทีหลังไม่ได้** |
| ไฟล์ `.aab` ที่ build จากโปรเจกต์นี้ | ต้องใช้ `applicationId` เดียวกับใน Console |
| Keystore ลงนาม release | `android/key.properties` + `android/app/upload-keystore.jks` |

**ข้อผิดพลาดที่เจอบ่อย:** อัป `app-release.aab` แล้วขึ้น

> Your APK or Android App Bundle needs to have the package name **co.tonkla.teswtms**

แปลว่าในโค้ดยังเป็น `com.example.flutterapp` — ต้องแก้ `applicationId` แล้ว build ใหม่ (โปรเจกต์นี้ตั้งเป็น `co.tonkla.teswtms` แล้ว)

---

## ขั้นที่ 1 — ตรวจ package name ในโค้ด

เปิด `mobile_app/android/app/build.gradle.kts` ต้องเป็น:

```kotlin
namespace = "co.tonkla.teswtms"
// ...
applicationId = "co.tonkla.teswtms"
```

ถ้า Play Console สร้างแอปด้วยชื่อ package อื่น ต้องแก้โค้ดให้ตรงกับ Console (ไม่ใช่แก้ใน Console)

---

## ขั้นที่ 2 — Keystore (ครั้งแรกเท่านั้น)

ถ้ายังไม่มี `android/key.properties` และ `android/app/upload-keystore.jks`:

```powershell
cd c:\xampp\htdocs\tesgroup\mobile_app
powershell -ExecutionPolicy Bypass -File scripts\setup_android_release_signing.ps1
```

- เก็บรหัสจาก `android/KEYSTORE_CREDENTIALS.backup.txt` ไว้ปลอดภัย (ไม่ขึ้น git)
- **Keystore หาย = อัปเดตแอปเดิมบน Play ไม่ได้** — ต้องสร้างแอป listing ใหม่

ตั้ง JDK (ถ้า build ล้มตอน sign):

```powershell
flutter config --jdk-dir="C:\Program Files\Android\Android Studio\jbr"
```

---

## ขั้นที่ 3 — เพิ่มเลขเวอร์ชัน (ทุกครั้งที่อัปใหม่)

แก้ `mobile_app/pubspec.yaml`:

```yaml
version: 1.0.0+1
#        ^^^^^ ^^
#        ชื่อที่ user เห็น | versionCode (ต้องมากกว่าเวอร์ชันก่อนหน้าเสมอ)
```

ตัวอย่างอัปครั้งที่ 2: `1.0.1+2`

---

## ขั้นที่ 4 — Build ไฟล์ AAB

```powershell
cd c:\xampp\htdocs\tesgroup\mobile_app
flutter pub get
flutter build appbundle --release
```

ไฟล์ที่ได้:

`mobile_app\build\app\outputs\bundle\release\app-release.aab`

(ถ้า build ไม่ผ่าน ดู [ANDROID_EMULATOR_RUN.md](./ANDROID_EMULATOR_RUN.md) §12 แก้ `signReleaseBundle`)

**Production API (ถ้าไม่ใช้ staging):**

```powershell
flutter build appbundle --release --dart-define=API_BASE_URL=https://wtms.thaien.co.th/
```

---

## ขั้นที่ 5 — เข้า Play Console

1. เปิด [Google Play Console](https://play.google.com/console)
2. เลือกแอป **TES-WTMS (E-Manifest)**
3. เมนูซ้าย **Test and release** (ทดสอบและเผยแพร่)

---

## ขั้นที่ 6 — เลือกช่องทางทดสอบ (แนะนำครั้งแรก)

| ช่องทาง | เหมาะเมื่อ |
|---------|------------|
| **Internal testing** | ทีม 5–100 คน ทดสอบเร็ว ไม่ต้อง review นาน |
| **Open testing** | ให้คนทั่วไปเข้าร่วมทดสอบผ่านลิงก์ |
| **Production** | ขึ้นจริง — ต้องกรอก Store listing / นโยบายให้ครบก่อน |

**ครั้งแรกแนะนำ Internal testing** จนมั่นใจแล้วค่อย Open / Production

### 6.1 Internal testing (แนะนำ)

1. **Test and release** → **Internal testing**
2. แท็บ **Testers** → สร้างรายชื่ออีเมล (ทีมงาน)
3. แท็บ **Releases** → **Create new release**

### 6.2 Open testing (ตามภาพที่ใช้อยู่)

1. **Test and release** → **Testing** → **Open testing**
2. **Create new release**

---

## ขั้นที่ 7 — อัปโหลด AAB

ในหน้า **Create … release**:

1. ส่วน **App bundles** → ลาก `app-release.aab` ลงกล่อง หรือกด **Upload**
2. รอจนไม่มีข้อความสีแดง
   - ถ้าขึ้น package name ไม่ตรง → กลับ [ขั้นที่ 1](#ขั้นที่-1--ตรวจ-package-name-ในโค้ด) แล้ว build ใหม่
   - ถ้าขึ้น version code ซ้ำ → เพิ่มเลขหลัง `+` ใน `pubspec.yaml` แล้ว build ใหม่

---

## ขั้นที่ 8 — กรอก Release details

| ช่อง | ใส่อะไร |
|------|---------|
| **Release name** | ชื่อภายใน เช่น `1.0.0 (1)` หรือ `ทดสอบครั้งแรก` — ลูกค้าไม่เห็น |
| **Release notes** | ข้อความสั้น ๆ ว่ามีอะไรใหม่ (ภาษาไทยได้) เช่น `เวอร์ชันแรกสำหรับทดสอบ` |

กด **Next** (ถ้ายังเทา = ยังมี error ด้านบน หรือยังไม่ได้อัป AAB)

---

## ขั้นที่ 9 — Review และส่ง

1. ตรวจสรุป release
2. กด **Save** / **Start rollout to Internal testing** (หรือเทียบเท่า)
3. รอ Google ประมวลผล (Internal มักไม่กี่นาที–ชั่วโมง)

หลังเผยแพร่ Internal:

- คัดลอก **ลิงก์ทดสอบ** จากหน้า Internal testing
- ส่งให้ tester เปิดบนมือถือ Android (ต้องใช้ Gmail ที่อยู่ในรายชื่อ tester)

---

## ขั้นที่ 10 — ก่อนขึ้น Production (ยังไม่ต้องครบในวันแรก แต่ Play จะถามทีหลัง)

เมนู **Grow** / **Policy** มักต้องทำให้ครบก่อน Production:

- [ ] **Store listing** — ชื่อแอป, คำอธิบาย, ภาพหน้าจอ, ไอคอน
- [ ] **App content** — แบบสอบถามเนื้อหา, นโยบายความเป็นส่วนตัว (URL)
- [ ] **Target audience** — กลุ่มอายุ
- [ ] **Data safety** — ข้อมูลที่แอปเก็บ (ตำแหน่ง, กล้อง ฯลฯ)

Internal / Open testing มักอัปได้ก่อนบางส่วนยังไม่ครบ แต่ Production ต้องครบ

---

## เช็กลิสต์สั้น (copy ไปใช้)

```
[ ] applicationId = co.tonkla.teswtms
[ ] key.properties + upload-keystore.jks พร้อม
[ ] pubspec version เพิ่มแล้ว (ถ้าอัปซ้ำ)
[ ] flutter build appbundle --release สำเร็จ
[ ] อัป app-release.aab ใน Play Console ไม่มี error แดง
[ ] กรอก Release name + Release notes
[ ] กด Next → Save / Start rollout
[ ] ส่งลิงก์ทดสอบให้ทีม (Internal/Open)
```

---

## อัปเวอร์ชันถัดไป (ครั้งที่ 2 เป็นต้นไป)

1. แก้โค้ด / เพิ่ม `version` ใน `pubspec.yaml` (versionCode ต้องสูงขึ้น)
2. `flutter build appbundle --release`
3. Play Console → track เดิม (Internal/Open/Production) → **Create new release**
4. อัป AAB ใหม่ → release notes → rollout

**ใช้ keystore ชุดเดิมเสมอ** — เปลี่ยน keystore แล้ว Play จะไม่รับอัปเดตทับแอปเดิม

---

## อ้างอิง

- [Android App Bundle](https://developer.android.com/guide/app-bundle)
- [Play Console Help — Release app](https://support.google.com/googleplay/android-developer/answer/9859348)
