# ระบบจัดการการขนส่งมูลฝอย (TES Group - Waste Management System)

ระบบบริหารจัดการการขนส่งขยะมูลฝอยติดเชื้อแบบครบวงจร พัฒนาด้วยเทคโนโลยีเว็บ (Laravel) และแอปพลิเคชันมือถือ (Flutter) เพื่อเชื่อมโยงข้อมูลระหว่างโรงพยาบาล โรงกำจัดมูลฝอย และพนักงานขับรถขนส่งได้อย่างมีประสิทธิภาพ

---

## 🚀 ฟีเจอร์หลัก (Web Application)

### 🏥 ระบบโรงพยาบาล (Hospital Management)
- จัดการข้อมูลพื้นฐานและพิกัดตำแหน่ง (ละติจูด, ลองติจูด) ของโรงพยาบาล
- ตั้งค่าการแจ้งเตือนผ่านอีเมลตามประเภทเอกสาร (ตช.01/1 - ตช.05)
- กำหนดประเภทการชำระเงินและข้อมูลสำหรับการออกเอกสาร

### 🏭 ระบบโรงกำจัดมูลฝอย (Factory Management)
- บันทึกและจัดการข้อมูลโรงกำจัดมูลฝอย รวมถึงสถานที่ตั้งและเบอร์ติดต่อ
- จัดกลุ่มตามภูมิภาคและกำหนดพิกัดบนแผนที่

### 📋 ระบบสัญญาจ้างและแผนงาน (Contracts & Plans)
- บันทึกสัญญาจ้าง กำหนดปริมาณน้ำหนัก ระยะเวลา และเงื่อนไขการเก็บถัง
- วางแผนการเข้าจัดเก็บล่วงหน้า ระบุวัน สัปดาห์ และมอบหมายพนักงานขับรถ
- ระบบแจ้งเตือนเมื่อใกล้หมดสัญญาหรือน้ำหนักใกล้ครบกำหนด

### 🚛 ระบบการขนส่ง (Transportation Management)
- ติดตามสถานะการขนส่งแบบเรียลไทม์ (รอการขนส่ง, กำลังขนส่ง, เสร็จสิ้น, คงค้าง)
- จัดการข้อมูลรถเก็บขน เครื่องชั่งน้ำหนัก ปริ๊นเตอร์ และถังมูลฝอย
- บันทึกรายละเอียดการขนส่งจริงเทียบกับแผนงาน

### 📱 ระบบ QR Code (Asset Tracking)
- จัดการและสร้าง QR Code สำหรับถังมูลฝอยแต่ละใบ
- ตรวจสอบสถานะการใช้งาน ประวัติการชำรุด และการซื้อถังใหม่

### ⚙️ การตั้งค่าและดูแลระบบ (System & Support)
- **การจัดการผู้ใช้:** กำหนดสิทธิ์ 5 ระดับ (Admin, Manager, Hospital, Factory, Driver)
- **ตรวจสอบระบบ (System Health):** แดชบอร์ดตรวจสอบประสิทธิภาพเซิร์ฟเวอร์ ฐานข้อมูล และการใช้หน่วยความจำ
- **แจ้งปัญหา (Feedback & Tickets):** ระบบให้ผู้ใช้แจ้งปัญหาการใช้งานหรือขอฟีเจอร์ใหม่ พร้อมแนบไฟล์ภาพได้
- **รายงาน (Reports):** สรุปข้อมูลเชิงสถิติและการปฏิบัติงานรายเดือน

---

## 📱 ฟีเจอร์หลัก (Mobile Application)

แอปพลิเคชันสำหรับพนักงานขับรถและเจ้าหน้าที่ภาคสนาม เพื่อความสะดวกในการปฏิบัติงาน

- **เข้าสู่ระบบ:** ยืนยันตัวตนสำหรับพนักงานขับรถ
- **รายการงานประจำวัน:** ดูแผนการขนส่งและเส้นทางที่ได้รับมอบหมาย
- **สแกน QR Code:** สแกนถังมูลฝอยเพื่อบันทึกการรับ-ส่งถัง
- **บันทึกน้ำหนัก:** เชื่อมต่อและกรอกข้อมูลน้ำหนักขยะที่จุดรับ
- **Check-in / Check-out:** บันทึกเวลาและพิกัดเมื่อถึงโรงพยาบาลและโรงกำจัด
- **ลายเซ็นอิเล็กทรอนิกส์:** ลูกค้าสามารถเซ็นยืนยันการรับส่งผ่านแอปพลิเคชันได้ทันที

---

## 🛠 เทคโนโลยีที่ใช้

**Web Application (Backend & Frontend):**
- Laravel Framework (PHP)
- MySQL Database
- Vue.js + Quasar Framework (บางส่วน)
- Tailwind CSS v4 & Alpine.js (UI & Components)
- Chart.js & SweetAlert2

**Mobile Application:**
- Flutter (Dart)
- RESTful API (เชื่อมต่อกับ Backend Laravel)

---

## 🚀 การติดตั้งและใช้งานระบบ

### ส่วนที่ 1: Web Application (Laravel)

**ความต้องการของระบบ:** PHP 8.1+, Composer, Node.js, MySQL

1. **Clone Repository:**
   ```bash
   git clone [repository-url]
   cd tesgroup
   ```

2. **ติดตั้ง Dependencies:**
   ```bash
   composer install
   npm install
   ```

3. **ตั้งค่า Environment:**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *อย่าลืมเข้าไปแก้ไขการเชื่อมต่อฐานข้อมูล (`DB_*`) และกำหนด `APP_URL` ในไฟล์ `.env`*

4. **สร้างฐานข้อมูลและข้อมูลทดสอบ:**
   ```bash
   php artisan migrate:fresh --seed
   ```

5. **คอมไพล์ Assets:**
   ```bash
   npm run build
   ```

6. **เชื่อมโฟลเดอร์ public กับไฟล์อัปโหลด (สำคัญ):**
   ```bash
   php artisan storage:link
   ```
   คำสั่งนี้สร้าง **symlink** `public/storage` ชี้ไปที่ `storage/app/public` เพื่อให้ URL แบบ `/storage/...` (เช่น รูปถัง หรือ path ที่ใช้ `asset('storage/...')`) โหลดได้จากเว็บเซิร์ฟเวอร์

7. **เริ่มรันเซิร์ฟเวอร์:**
   ```bash
   php artisan serve
   ```
   *เข้าใช้งานผ่านเว็บบราวเซอร์ที่ `http://localhost:8000`*

### ส่วนที่ 2: Mobile Application (Flutter)

**ความต้องการของระบบ:** Flutter SDK, Android Studio / Xcode

1. **เข้าไปที่โฟลเดอร์ Mobile App:**
   ```bash
   cd mobile_app
   ```

2. **ติดตั้ง Packages:**
   ```bash
   flutter pub get
   ```

3. **ตั้งค่า API Endpoint:**
   ตรวจสอบและแก้ไขไฟล์ตั้งค่าในแอปให้ชี้ไปยัง `APP_URL` ของเซิร์ฟเวอร์ Laravel (เช่น ในโฟลเดอร์ `lib/config` หรือ `lib/constants.dart`)

4. **รันแอปพลิเคชัน:**
   ```bash
   flutter run
   ```

---

## 📂 ไฟล์อัปโหลดและ `storage:link` (local / staging / production)

ไฟล์ที่บันทึกผ่าน Laravel disk `public` จะอยู่ที่ **`storage/app/public`** แต่เบราว์เซอร์เข้าถึงผ่าน **`https://โดเมนของคุณ/storage/...`** ซึ่งอ่านจากโฟลเดอร์ **`public/storage`** เท่านั้น

### รันคำสั่งนี้เมื่อไหร่

รันจาก root ของโปรเจกต์ (โฟลเดอร์เดียวกับ `artisan`):

```bash
php artisan storage:link
```

ควรรันเมื่อ:

- ติดตั้งโปรเจกต์ครั้งแรกหลัง `git clone`
- deploy ขึ้นเซิร์ฟเวอร์ใหม่หรือ release ใหม่ ถ้า **`public/storage` ยังไม่มี** หรือไม่ใช่ symlink ที่ชี้ถูกต้อง
- พบอาการ **HTTP 404** เมื่อเปิด URL ลักษณะ `.../storage/user_avatars/...` หรือรูปอื่นที่เก็บใต้ `storage/app/public` แต่โหลดไม่ได้

ถ้า symlink มีอยู่แล้ว Laravel จะถามหรือข้ามได้ตามเวอร์ชัน — ไม่ทำให้ไฟล์เดิมหาย

### ถ้ายัง 404 หลังรันแล้ว

- ตรวจว่าไฟล์มีจริงใน `storage/app/public/...` บนเครื่องที่รันแอป
- บน nginx ตรวจว่าไม่ได้ตั้งค่าที่ **ห้ามตาม symbolic link** (เช่น `disable_symlinks` ใน context ที่กระทบ `public/`)
- หลัง deploy โค้ดใหม่ ถ้าใช้ OPcache แนะนำรีสตาร์ท PHP-FPM แล้วรัน `php artisan optimize:clear` ตามความจำเป็น

### รูปโปรไฟล์ผู้ใช้ (`user_avatars/`)

ในโค้ดปัจจุบัน รูปโปรไฟล์บางกรณีอาจถูกส่งผ่าน route ภายในแอป (ไม่ผ่าน `/storage/...` โดยตรง) เพื่อลดการพึ่ง symlink แต่ฟีเจอร์อื่นที่ยังใช้ `asset('storage/...')` ยังต้องมี **`php artisan storage:link`** บนเซิร์ฟเวอร์จริงอยู่ดี

### Laravel Telescope และ HTTP 500 หลังบันทึกข้อมูล

ถ้า log มี `insert into telescope_entries` และ error **`Field 'sequence' doesn't have a default value`** แปลว่าตาราง `telescope_entries` บน MySQL มีคอลัมน์ `sequence` แต่ **ไม่ใช่ AUTO_INCREMENT** (มักเกิดจาก import/สร้างตารางมือ หรือ schema ไม่ตรงกับ migration) — ไม่เกี่ยวกับฟอร์มโดยตรง แต่ Telescope พยายามบันทึกตอนจบ request แล้วล้ม

แนวทางแก้:

1. **รัน migration ล่าสุดของโปรเจกต์** (มี migration ซ่อม `sequence` ให้เป็น `AUTO_INCREMENT` สำหรับ MySQL/MariaDB)
2. **หรือ** บน staging/production ตั้ง `TELESCOPE_ENABLED=false` ใน `.env` ถ้าไม่ต้องการใช้ Telescope (ค่าเริ่มใน `config/telescope.php` จะเปิดเฉพาะเมื่อ `APP_ENV=local` ถ้าไม่ได้ตั้ง `TELESCOPE_ENABLED` ไว้)

---

## 👤 บัญชีผู้ใช้ทดสอบ

เมื่อรัน `--seed` สำเร็จ ระบบจะสร้างบัญชีทดสอบดังนี้ (รหัสผ่านสำหรับทุกบัญชีคือ `password`):

1. **Admin** - `admin@tesgroup.com`
2. **Manager** - `manager@tesgroup.com`
3. **Hospital Staff** - `hospital@tesgroup.com`
4. **Factory Staff** - `factory@tesgroup.com`
5. **Driver** - `driver@tesgroup.com`

---

## 📁 โครงสร้างโปรเจกต์โดยสังเขป

```text
tesgroup/
├── app/                  # ลอจิกหลักของ Web App (Controllers, Models, Policies)
├── database/             # โครงสร้างฐานข้อมูล (Migrations, Seeders)
├── mobile_app/           # โค้ดแอปพลิเคชันมือถือ (Flutter)
├── public/               # ไฟล์สาธารณะ (Images, CSS, JS, Favicon)
├── resources/            # ส่วนของ UI (Blade Views, CSS, JS)
├── routes/               # เส้นทาง API และ Web
└── tests/                # สคริปต์การทดสอบระบบ
```

---

## 🤝 การมีส่วนร่วมและการสนับสนุน

หากพบปัญหาการใช้งานหรือต้องการเสนอแนะฟีเจอร์ สามารถใช้งานเมนู **"แจ้งปัญหา / ขอฟีเจอร์"** ภายในระบบเว็บได้โดยตรง หรือติดต่อทีมงานผู้พัฒนา TES Group

**License:** MIT License