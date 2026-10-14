# รันแอป Flutter บน Android Emulator (Windows)

สรุปคำสั่งที่ใช้บ่อยหลังติดตั้ง Android Studio + AVD แล้ว

## 1. เข้าโฟลเดอร์โปรเจกต์

```powershell
cd c:\xampp\htdocs\tesgroup\mobile_app
```

## 2. ดึง dependency (ครั้งแรก / หลังแก้ `pubspec.yaml`)

```powershell
flutter pub get
```

## 3. ดูรายชื่อ emulator ที่มี

```powershell
flutter emulators
```

## 4. เปิด Android Emulator

ใช้ **Id** จากคำสั่งด้านบน (ตัวอย่าง: `Medium_Phone_API_36.1`):

```powershell
flutter emulators --launch Medium_Phone_API_36.1
```

หรือเปิดจาก **Android Studio → Device Manager** แล้วกด Play ที่ AVD

## 5. ตรวจว่า Flutter เห็นเครื่อง

รอให้หน้าจอ emulator ขึ้นครบ แล้วรัน:

```powershell
flutter devices
```

ควรมีอุปกรณ์ประเภท `android` / `mobile` (เช่น `sdk gphone...`)

## 6. รันแอปบน emulator

```powershell
flutter run
```

ถ้ามีหลาย device (เช่น Chrome + Android) ให้ระบุชัด:

```powershell
flutter run -d android
```

หรือใช้ **device id** จาก `flutter devices`:

```powershell
flutter run -d emulator-5554
```

## 7. ต่อ API

### Staging (ค่าเริ่มต้นของแอป)

แอปชี้ **`https://staging.wtms.thaien.co.th/`** โดยอัตโนมัติ (emulator / เครื่องจริงที่มีเน็ต) — รัน `flutter run` ได้เลยถ้าทดสอบกับ staging

```powershell
flutter run -d android
```

### Local XAMPP บน PC (emulator + แก้ 404 / Failed host lookup)

### `tesgroup.local` บน emulator

**emulator ไม่ใช้ไฟล์ hosts ของ Windows** และมัก **resolve `.local` ไม่ได้** จึงขึ้น `Failed host lookup` — ต้องใช้ **`10.0.2.2`** แทน `localhost` / ชื่อ vhost

### ทำไมได้ `404 Not Found` จาก Apache

ถ้าใช้ `http://10.0.2.2/` อย่างเดียว คำขอจะไปที่ **document root เริ่มต้นของ XAMPP** (เช่น `htdocs`) ไม่ได้ชี้เข้า **`public` ของ Laravel** — เลยได้หน้า 404 ของ Apache

โปรเจกต์นี้อยู่ที่ `c:\xampp\htdocs\tesgroup` ดังนั้นบน emulator ให้ใช้ฐาน URL แบบมี path ถึง `public` (ลงท้าย `/`):

```powershell
flutter run -d android --dart-define=API_BASE_URL=http://10.0.2.2/tesgroup/public/
```

จากนั้นแอปจะเรียกเช่น `http://10.0.2.2/tesgroup/public/api/auth/login` ซึ่งตรงกับ route ของ Laravel

ถ้าโฟลเดอร์ใต้ `htdocs` ไม่ใช่ชื่อ `tesgroup` ให้เปลี่ยนส่วน path ให้ตรงกับที่เปิดในเบราว์เซอร์บน PC (แล้วเปลี่ยนโฮสต์เป็น `10.0.2.2`)

### พอร์ตไม่ใช่ 80

```powershell
flutter run -d android --dart-define=API_BASE_URL=http://10.0.2.2:8080/tesgroup/public/
```

### เครื่อง Android จริง

ใช้ **IP LAN ของ PC** แทน `10.0.2.2` และให้ไฟร์วอลล์ยอมรับพอร์ตนั้น เช่น:

`--dart-define=API_BASE_URL=http://192.168.1.10/tesgroup/public/`

### Chrome / desktop บน PC

ใช้ vhost ได้ตามเดิม เช่น `http://tesgroup.local/` (ค่าเริ่มต้นใน `api_config.dart`)

รายละเอียดเพิ่มใน `lib/config/api_config.dart` และ `README.md` ของโฟลเดอร์ `mobile_app`

## 8. Emulator ค้าง / ไม่ตอบสนอง — รีบูตยังไง

ลองตามลำดับจากเบาไปหนัก (ไม่ต้องรีสตาร์ท PC)

### วิธีที่ 1: Reboot ผ่าน ADB (เร็วที่สุด)

เปิด PowerShell แล้วรัน (ใช้ได้เมื่อ `flutter devices` ยังเห็น emulator)

**ถ้า `adb` ไม่อยู่ใน PATH** (ขึ้น `adb is not recognized`) ใช้ path เต็มแทน:

```powershell
$adb = "$env:LOCALAPPDATA\Android\Sdk\platform-tools\adb.exe"
& $adb devices
& $adb reboot
```

หรือเพิ่ม `platform-tools` ใน PATH **เฉพาะเซสชัน PowerShell นี้**:

```powershell
$env:Path += ";$env:LOCALAPPDATA\Android\Sdk\platform-tools"
adb devices
adb reboot
```

ถ้า `adb` ใช้ได้แล้ว:

```powershell
adb devices
adb reboot
```

ถ้ามีหลายเครื่อง ให้ระบุ serial จาก `adb devices` (เช่น `emulator-5554`):

```powershell
adb -s emulator-5554 reboot
```

รอ 1–2 นาที แล้วรัน `flutter devices` อีกครั้ง

### วิธีที่ 2: ปิด emulator แล้วเปิดใหม่

```powershell
# ถ้า adb ไม่อยู่ใน PATH:
& "$env:LOCALAPPDATA\Android\Sdk\platform-tools\adb.exe" emu kill
# หรือหลังเพิ่ม PATH แล้ว:
adb emu kill
```

หรือปิดหน้าต่าง emulator แล้วเปิดใหม่:

```powershell
flutter emulators --launch Medium_Phone_API_36.1
```

(เปลี่ยน `Medium_Phone_API_36.1` เป็น Id จาก `flutter emulators`)

### วิธีที่ 3: Cold Boot (เมื่อ reboot แล้วยังค้าง)

ใน **Android Studio → Device Manager** → คลิกเมนู ⋮ ที่ AVD → **Cold Boot Now**

หรือปิด emulator ก่อน แล้วใน Device Manager เลือก **Wipe Data** เฉพาะกรณีข้อมูลในเครื่องจำลองเสียหนัก (จะลบแอป/ข้อมูลใน emulator)

### วิธีที่ 4: บังคับปิด process (ค้างจน UI ไม่ขยับ)

1. ปิด `flutter run` ในเทอร์มินัล (กด `q` หรือ `Ctrl+C`)
2. เปิด **Task Manager** → จบงานชื่อประมาณ `qemu-system-x86_64.exe` หรือ `Android Emulator`
3. เปิด emulator ใหม่ด้วย `flutter emulators --launch ...`

### หลังรีบูต — รันแอปใหม่

```powershell
cd c:\xampp\htdocs\tesgroup\mobile_app
flutter devices
flutter run -d android --dart-define=API_BASE_URL=http://10.0.2.2/tesgroup/public/
```

ถ้า `flutter run` ค้างที่ "Waiting for connection" ให้กด `R` (hot restart) หรือ `Ctrl+C` แล้วรันคำสั่งใหม่หลัง emulator boot เสร็จ

## 9. ทดสอบ GPS บน Emulator

แอปบล็อกเมื่อ **Settings → Location → Use location** ปิด หรือแอปยังไม่อนุญาตตำแหน่ง — **ไม่รอ**พิกัดสดก่อน login (emulator มักยังไม่มี fix จนกด SET LOCATION)

### เปิด / ปิด GPS (วิธีที่แนะนำ)

1. เปิด **Settings** ใน emulator (แอปเฟือง)
2. ไป **Location** → เปิด **Use location**
3. ตรวจว่าแอป **TES - WTMS** อนุญาตตำแหน่งแล้ว (While using the app)
4. กลับแอป → กด **ลองอีกครั้ง** บน dialog (หรือ hot restart `R`)

### ปิด GPS เพื่อทดสอบว่าบล็อก login

1. **Settings → Location** → ปิด **Use location**
2. กลับแอป → ควรขึ้น dialog **ต้องเปิด GPS / ตำแหน่ง** และ login ไม่ได้

### Extended Controls → Location (ใช้เมื่อต้องการพิกัดจำลอง)

ใช้สำหรับ **ใส่พิกัดปลอม** (เช็คอิน รพ. ฯลฯ) ไม่ใช่สวิตช์หลักเปิด-ปิด GPS:

| รายการ | ใช้ทำอะไร |
|--------|-----------|
| **Enable GPS signal** | จำลองสัญญาณดาวเทียม (เสริม) — **ไม่ต้องพึ่งตัวนี้เป็นหลัก** |
| **Saved points + SET LOCATION** | ส่งพิกัดจำลองเข้า emulator (เช่น 13.7907, 100.6101) |

ลำดับที่มักได้ผล:

1. เปิด **Use location** ใน Settings
2. Extended Controls → เลือก saved point → **SET LOCATION**
3. Hot restart แอป หรือกด **ลองอีกครั้ง**

### อาการที่พบบ่อย

| อาการ | แก้ |
|------|-----|
| Settings เปิด Location แล้ว แต่แอปยังเตือน | ตรวจสิทธิ์แอป **TES - WTMS** = While using the app แล้ว hot restart |
| หลังบ้านไม่มีพิกัดตอน login | Extended Controls → saved point → **SET LOCATION** (พิกัดส่งแบบ best-effort) |
| ปิด Extended Controls แล้วยัง login ได้ | ต้องปิด **Settings → Location → Use location** (ไม่ใช่แค่ Extended Controls) |

## 10. ทดสอบด้วย Super Admin (เห็นข้อมูลทั้งหมด)

ใช้บัญชีที่มีบทบาท **Admin** หรือ **System Admin** (ตั้งในเมนูบทบาทบนเว็บ)

| พฤติกรรม | พนักงานทั่วไป | Super Admin |
|----------|----------------|-------------|
| สถิติหน้าแรก | เฉพาะสายงาน/งานที่เกี่ยวข้อง | สถิติทั้งระบบ (`scoped: false`) |
| รายการเก็บขน | ตาม API (ไม่กรอง scope ที่ list ยังเป็นทั้งหมด) | เหมือนกัน — ไม่ถูกตัดใน SQL |
| เช็คอิน รพ. | ต้องอยู่ภายใน ~1 กม. + GPS | ข้ามระยะ + GPS (ใช้พิกัด รพ. สำรองได้) |
| บังคับสแกน QR เข้างาน | ถ้าไม่เช็คอินเกิน 15 ชม. | ไม่บังคับ — เมนูครบทันที |

หลัง login โปรไฟล์จะมี `mobile_super_user: 1` — ต้อง **hot restart** แอปหลัง deploy Laravel ล่าสุด

## 11. ติดตั้ง APK บนมือถือจริง (ไม่ใช่ emulator)

### Build

```powershell
cd c:\xampp\htdocs\tesgroup\mobile_app
flutter build apk --release
```

ไฟล์ที่ใช้ติดตั้ง:

`mobile_app\build\app\outputs\flutter-apk\app-release.apk`

(ทดสอบเร็ว: `flutter build apk --debug` → `app-debug.apk` ในโฟลเดอร์เดียวกัน)

### ถ้าแอป crash: `libflutter.so` … looked for arm64-v8a but only found x86_64

แปลว่า APK ที่ติดตั้งมี native lib **เฉพาะ x86_64** (สำหรับ emulator บน PC) แต่มือถือจริง (เช่น Xiaomi) ต้องการ **arm64-v8a**

| สาเหตุที่พบบ่อย | วิธีแก้ |
|------------------|--------|
| เอา APK จาก build ที่ระบุ `--target-platform android-x64` | build ใหม่ด้วย `flutter build apk --release` **โดยไม่ใส่** `--target-platform` |
| คัดลอกผิดไฟล์ / APK เก่าจาก emulator | ใช้ `app-release.apk` หลัง build ใหม่ แล้วถอนแอปเก่าก่อนติดตั้ง |

APK ขนาดเล็กลง (เฉพาะ CPU มือถือ):

```powershell
flutter build apk --release --split-per-abi
```

แล้วติดตั้งไฟล์ `build\app\outputs\flutter-apk\app-arm64-v8a-release.apk` (มือถือส่วนใหญ่)

### ไอคอนตอน Play Protect / ติดตั้ง ไม่ตรงกับที่คาด

หน้า **App scan recommended** แสดงไอคอนที่ **ฝังใน APK นั้น** — ไม่ได้สแกนแล้วเปลี่ยนไอคอนให้

| ที่เห็น | ความหมาย |
|--------|-----------|
| โลโก้ **TES WTMS** (น้ำเงิน/เขียว) | ตรง `pubspec.yaml` → `flutter_launcher_icons` จาก `images/logo_-_square-removebg-preview.png` |
| รถขยะสีแดง | ไฟล์เก่า `images/app_icon_wtms.png` — **ไม่ใช่** launcher ปัจจุบัน มักมาจาก APK ที่ build ก่อนเปลี่ยนไอคอน |

หลังแก้ไอคอน:

```powershell
cd c:\xampp\htdocs\tesgroup\mobile_app
dart run flutter_launcher_icons
flutter build apk --release --split-per-abi
```

ถอนแอปเก่า → ติดตั้ง `app-arm64-v8a-release.apk` ใหม่

## 12. Build อัปโหลด Google Play Store (AAB)

Google Play ต้องอัป **`.aab`** ไม่ใช่ APK

**อัปครั้งแรก / งงขั้นตอน Play Console:** อ่านคู่มือเต็ม → [GOOGLE_PLAY_FIRST_UPLOAD.md](./GOOGLE_PLAY_FIRST_UPLOAD.md)

**Package name ต้องตรงกับที่สร้างใน Play Console:** `co.tonkla.teswtms` (ตั้งใน `android/app/build.gradle.kts` แล้ว)

แอปมีค่า API เริ่มต้นใน `lib/config/api_config.dart` แล้ว (`https://staging.wtms.thaien.co.th/`) — **ไม่ต้องตั้ง env หรือรันสคริปต์** ถ้าใช้ staging ตามค่า default

### คำสั่ง

**ครั้งแรก (สร้าง keystore สำหรับ Play — ทำครั้งเดียว):**

```powershell
cd c:\xampp\htdocs\tesgroup\mobile_app
powershell -ExecutionPolicy Bypass -File scripts\setup_android_release_signing.ps1
```

เก็บรหัสผ่านจาก `android/KEYSTORE_CREDENTIALS.backup.txt` ไว้ปลอดภัย (ไฟล์นี้ไม่ขึ้น git)

**build อัป Play:**

```powershell
cd c:\xampp\htdocs\tesgroup\mobile_app
flutter pub get
flutter build appbundle --release
```

**ไฟล์อัป Play Console:**

`build\app\outputs\bundle\release\app-release.aab`

**ก่อนอัป release ใหม่:** เพิ่มเลขใน `pubspec.yaml` (เช่น `1.0.0+1` → `1.0.1+2`)

### อัปที่ไหน

Play Console → **Test and release** → (Internal testing หรือ Open testing) → Create new release → Upload `app-release.aab`  
รายละเอียดทีละขั้น: [GOOGLE_PLAY_FIRST_UPLOAD.md](./GOOGLE_PLAY_FIRST_UPLOAD.md)

### เปลี่ยน API (เช่น staging → production)

แก้ `defaultStagingRoot` ใน `api_config.dart` แล้ว build ใหม่ — หรือครั้งเดียว:

```powershell
flutter build appbundle --release --dart-define=API_BASE_URL=https://wtms.thaien.co.th/
```

### หมายเหตุ

- ติดตั้งมือถือตรง ๆ (ไม่ผ่าน Play): `flutter build apk --release` — ดู [§11](#11-ติดตั้ง-apk-บนมือถือจริง-ไม่ใช่-emulator)
- Release signing: `android/key.properties` + `android/app/upload-keystore.jks` (gitignore แล้ว)
- Package name สำหรับ Play: `co.tonkla.teswtms` (ต้องตรงกับแอปใน Console)

### แก้ `:app:signReleaseBundle` / `NullPointerException`

ข้อความนี้มักเกิดตอน **sign AAB ล้ม** แต่ Gradle ไม่บอกสาเหตุชัด (มักเป็น keystore / JDK / build ค้าง)

1. ตรวจว่ามีไฟล์ครบ:
   - `android/key.properties` (ดูจาก `key.properties.example`)
   - `android/app/upload-keystore.jks`
2. ตั้ง JDK ให้ Flutter ใช้ JBR ของ Android Studio (ห้ามใช้ Java 25 จาก PATH):
   ```powershell
   flutter config --jdk-dir="C:\Program Files\Android\Android Studio\jbr"
   flutter doctor -v
   ```
3. ล้าง build แล้ว build ใหม่:
   ```powershell
   cd c:\xampp\htdocs\tesgroup\mobile_app
   flutter clean
   flutter pub get
   flutter build appbundle --release
   ```
4. ถ้ายังล้ม — ดู error จริงจาก Gradle (ต้องใช้ JDK 21 จาก Android Studio):
   ```powershell
   $env:JAVA_HOME = "C:\Program Files\Android\Android Studio\jbr"
   cd android
   .\gradlew.bat :app:bundleRelease --stacktrace
   ```

ไฟล์สำเร็จ: `build\app\outputs\bundle\release\app-release.aab`

## 13. คำสั่งเสริม

| คำสั่ง | ใช้เมื่อ |
|--------|----------|
| `flutter doctor -v` | ตรวจ Android SDK, license, ปัญหา toolchain |
| `flutter clean` แล้ว `flutter pub get` | build แปลก / error ซ้ำหลังแก้ native/plugin |
| `flutter run --release` | ทดสอบโหมด release (ช้ากว่า debug) |
| `flutter build appbundle --release` | build `.aab` อัป Google Play |
| `flutter build apk --release` | build APK ติดตั้งมือถือตรง ๆ |
| `adb reboot` / `adb emu kill` | emulator ค้าง / ไม่ตอบสนอง |

## อ้างอิง

- [จัดการ AVD (Android)](https://developer.android.com/studio/run/managing-avds)
- [Flutter setup / troubleshooting](https://docs.flutter.dev/get-started/install/windows)
