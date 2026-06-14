# แผน Import รูปพนักงานจากระบบเดิม

เอกสารวิเคราะห์ความเป็นไปได้และแนวทางนำรูปโปรไฟล์พนักงานจากข้อมูล legacy (`data-log/`) เข้าระบบ WTMS ใหม่ — อ้างอิง CSV `tb_user` และโฟลเดอร์ `data-log/users`

**อัปเดต:** 2026-06-14  
**สถานะ:** มีคำสั่ง `users:import-legacy-avatars` แล้ว (ดู §5.1)

> **Git:** โฟลเดอร์ `data-log/` ถูก exclude ใน `.gitignore` — วาง `users.zip` / CSV ในเครื่อง local ไม่ push ขึ้น repo

---

## เอกสารที่เกี่ยวข้อง

| เอกสาร | บทบาท |
|--------|--------|
| [`DEPLOY_AVATAR_UPLOAD.md`](./DEPLOY_AVATAR_UPLOAD.md) | โครงสร้าง `user_avatars/` · GD · สิทธิ์ storage |
| [`USER_ACCOUNTS.md`](./USER_ACCOUNTS.md) | โครงสร้าง `tb_user` |
| [`EMPLOYEE_QR_PLAN.md`](./EMPLOYEE_QR_PLAN.md) | QR พนักงาน (แยกจากรูปโปรไฟล์) |

---

## สรุปผล (TL;DR)

| คำถาม | คำตอบ |
|--------|--------|
| **import รูปจากระบบเดิมได้ไหม?** | **ได้** — มี mapping ชัดจาก `tb_user.user_img` → ไฟล์ใน `data-log/users` |
| **ระบบใหม่รองรับแล้วหรือยัง?** | **รองรับแล้ว** — มีรูปแบบใหม่ (`user_avatars/{id}/avatar.jpg`) และ legacy (`img{id}/{filename}`) ใน `User::avatarStorageMeta()` |
| **สถานะปัจจุบันใน DB จริง** | มี `user_img` ใน DB 177 แถว (legacy ชื่อไฟล์) แต่ **ไฟล์ยังไม่อยู่ใน storage** → แสดงรูปไม่ได้ (resolved เพียง 2 จาก 181) |
| **ใน DB ปัจจุบัน import ได้กี่คน** | **175 คน** มีไฟล์รูปจริงใน `data-log/users` · 3 คนใช้ `icon_user_page.png` (placeholder) · ไม่ต้อง copy รูป |
| **ไฟล์ต้นทางครบไหม** | ใน CSV ทั้งหมด 532 แถวมี `user_img` · ไฟล์ตรงกับ CSV **530** · ขาด **2** ไฟล์ (user id 54, 184) |

**แนะนำ:** รันคำสั่ง import ที่ copy/แปลงรูปเข้า `storage/app/public` แล้วอัปเดต `user_img` เป็น path รูปแบบใหม่ผ่าน `UserAvatarProcessor` (ดู §5)

---

## 1. แหล่งข้อมูลระบบเดิม

### 1.1 CSV `data-log/tb_user_202606141600.csv`

คอลัมน์สำคัญสำหรับรูป:

| คอลัมน์ | ความหมาย |
|---------|----------|
| `id` | PK ผู้ใช้ — **ต้องตรงกับ `tb_user.id` ในระบบใหม่** |
| `user_img` | ชื่อไฟล์หรือชื่ออ้างอิงรูป (ไม่ใช่ path เต็ม) |
| `old_uid` | รหัสเก่า (prefix ในชื่อไฟล์แบบ flat เช่น `0002_...`) |
| `inactive` | สถานะใช้งาน |

ตัวอย่างรูปแบบ `user_img`:

```text
img1_68c3c7fea705b.jpeg          → รูปใน subfolder img{id}/
0002_2018_07_25_15_18_53.png     → รูป flat ที่ root ของ users/
icon_user_page.png               → ไอคอน default (ไม่ใช่รูปพนักงาน)
```

### 1.2 โฟลเดอร์ `data-log/users/`

สถิติ (สแกน 2026-06-14):

| รายการ | จำนวน |
|--------|--------|
| ไฟล์ทั้งหมด | **516** |
| ไฟล์ flat ที่ root (เช่น `0001_2018_...png`) | ~123 อ้างอิงใน CSV |
| subfolder `img{id}/` (เช่น `img1/`, `img20303/`) | หลายสิบโฟลเดอร์ |
| `icon_user_page.png` | มี (placeholder) |

**โครงสร้างไม่เป็นมาตรฐานเดียว:**

```text
data-log/users/
├── 0002_2018_07_25_15_18_53.png      ← flat (อ้างอิงโดย user_img ตรง ๆ)
├── icon_user_page.png
├── img1/
│   └── img1_68c3c7fea705b.jpeg       ← subfolder ตาม id
├── img20303/
│   └── img20303_61b314f30f7bf.jpg
└── ...
```

### 1.3 การจับคู่ CSV ↔ ไฟล์

กฎ resolve ไฟล์ต้นทาง (ใช้ซ้ำใน import):

1. ถ้า `user_img` = `icon_user_page.png` → **ไม่มีรูปพนักงาน** (ข้ามหรือเว้น `user_img` ว่าง)
2. ถ้า `user_img` ขึ้นต้น `img{digits}_` → ไฟล์อยู่ที่ `data-log/users/img{id}/{user_img}`
3. ถ้า `user_img` ขึ้นต้น `dddd_` (flat) → ไฟล์อยู่ที่ `data-log/users/{user_img}` (root)
4. ทางเลือกสำรอง → ลอง `data-log/users/img{id}/{user_img}`

ผลการตรวจ (ทั้ง CSV 533 แถว): **530 ตรง · 2 ขาด**

| user id | user_img ที่ขาดไฟล์ |
|---------|---------------------|
| 54 | `0055_2019_02_20_07_46_19.png` |
| 184 | `0185_2020_02_18_13_38_22.png` |

---

## 2. ระบบใหม่ — รูปพนักงานทำงานอย่างไร

### 2.1 คอลัมน์ DB

`tb_user.user_img` (nullable string) — เก็บ **relative path ใต้ disk `public`** หรือชื่อไฟล์ legacy

### 2.2 รูปแบบที่รองรับ (`User::avatarStorageMeta()`)

| รูปแบบ | ตัวอย่าง `user_img` | path ใน storage | แสดงผลเว็บ | แสดงผลมือถือ |
|--------|-------------------|-----------------|------------|--------------|
| **ใหม่ (แนะนำ)** | `user_avatars/42/avatar.jpg` | `storage/app/public/user_avatars/42/avatar.jpg` | route `users.avatar.show` | `api/auth/avatar-image` (auth) |
| **legacy** | `0002_2018_07_25_15_18_53.png` | `storage/app/public/img42/0002_....png` | `asset('storage/img42/...')` | `storage/img42/...` (ไม่ auth) |

โค้ดอ้างอิง:

```591:620:app/Models/User.php
    public function avatarStorageMeta(): ?array
    {
        $img = $this->user_img;
        // ...
        if (str_starts_with($img, 'user_avatars/'.$this->id.'/') && $disk->exists($img)) {
            return [
                'storage_path' => $img,
                'web_url' => route('users.avatar.show', $this, absolute: false),
                'mobile_url' => url('/api/auth/avatar-image'),
                'mobile_auth' => true,
            ];
        }

        $legacy = 'img'.$this->id.'/'.ltrim($img, '/');
        if ($disk->exists($legacy)) {
            return [
                'storage_path' => $legacy,
                'web_url' => asset('storage/'.$legacy),
                'mobile_url' => asset('storage/'.$legacy),
                'mobile_auth' => false,
            ];
        }

        return null;
    }
```

### 2.3 การอัปโหลดใหม่ (`UserAvatarProcessor`)

- บันทึกเป็น JPEG ที่ `user_avatars/{userId}/avatar.jpg`
- ย่อด้านยาวสูงสุด ~800px · บีบอัดไม่เกิน 1MB
- ใช้ GD (Imagick ช่วยย่อก่อน decode ถ้ามี)

### 2.4 สถานะ DB + storage ปัจจุบัน (local dev, 2026-06-14)

| รายการ | จำนวน |
|--------|--------|
| ผู้ใช้ใน `tb_user` | 188 |
| มี `user_img` ไม่ว่าง | 181 |
| รูปแบบใหม่ `user_avatars/...` | 4 |
| legacy ชื่อไฟล์ใน DB | 177 |
| `avatarStorageMeta()` resolve สำเร็จ | **2** |
| แสดงรูปไม่ได้ (มี `user_img` แต่ไม่มีไฟล์) | **179** |

**สาเหตุ:** ตอน migrate/seed ผู้ใช้ คอลัมน์ `user_img` ถูก copy จากระบบเดิมแล้ว แต่ **ยังไม่ได้ copy ไฟล์รูป** ไป `storage/app/public`

### 2.5 ความครอบคลุม CSV ↔ DB ปัจจุบัน

| รายการ | จำนวน |
|--------|--------|
| id ใน CSV | 533 |
| id ใน DB | 188 |
| id ตรงกัน | 179 |
| ใน DB + มี `user_img` ใน CSV | 178 |
| **import รูปจริงได้** (ไฟล์มีใน `data-log/users`) | **175** |
| placeholder `icon_user_page.png` | 3 |
| id ใน CSV แต่ไม่มีใน DB | 354 |

การ import รูป **ไม่ได้เพิ่มผู้ใช้** — ทำได้เฉพาะแถวที่ `tb_user.id` มีอยู่แล้วและตรงกับ CSV

---

## 3. แผนภาพ flow import

```mermaid
flowchart TD
  CSV[data-log/tb_user CSV]
  FILES[data-log/users]
  DB[(tb_user)]
  PROC[UserAvatarProcessor หรือ copy legacy]
  STORE[storage/app/public]

  CSV -->|user_img + id| MATCH{จับคู่ไฟล์}
  FILES --> MATCH
  DB -->|id ต้องมีใน DB| MATCH
  MATCH -->|พบรูป| PROC
  MATCH -->|icon / ไม่มีไฟล์| SKIP[ข้าม / user_img = null]
  PROC --> STORE
  PROC -->|อัปเดต user_img| DB
```

---

## 4. กลยุทธ์ import (เลือกหนึ่ง)

### 4.1 แนวทาง A — Copy legacy (เร็ว · ไม่แปลงรูป)

**ขั้นตอน:**

1. สำหรับแต่ละ user ที่มีรูปจริง:
   - flat file → copy ไป `storage/app/public/img{id}/{user_img}`
   - subfolder file → copy ไป `storage/app/public/img{id}/{user_img}`
2. **ไม่แก้** `user_img` ใน DB (คงชื่อไฟล์เดิม)
3. รัน `php artisan storage:link` บนเซิร์ฟเวอร์ (มือถือ legacy ใช้ URL `storage/img...`)

| ข้อดี | ข้อเสีย |
|------|---------|
| เร็ว · ไม่ต้อง GD | PNG/JPG คงขนาดเดิม · หลายไฟล์ใหญ่ |
| ไม่แตะ DB มาก | มือถือ legacy URL ไม่ auth · ต้องมี symlink |
| | รูปแบบไม่ unified กับ upload ใหม่ |

### 4.2 แนวทาง B — แปลงเป็นรูปแบบใหม่ (แนะนำ)

**ขั้นตอน:**

1. Resolve path ต้นทางจาก `data-log/users` (§1.3)
2. สร้าง `UploadedFile` ชั่วคราว หรือ feed binary เข้า `UserAvatarProcessor::storeAndOptimize()`
3. อัปเดต `user_img` = `user_avatars/{id}/avatar.jpg`
4. ลบ temp ถ้ามี

| ข้อดี | ข้อเสีย |
|------|---------|
| เหมือนรูปที่อัปโหลดผ่านเว็บ | ใช้ CPU (GD) · ช้ากว่า copy |
| เว็บ + มือถือใช้ auth route เดียวกัน | ต้องมี extension GD |
| ไฟล์เล็ก · JPEG มาตรฐาน | สี/คมชัดอาจเปลี่ยนเล็กน้อยจากต้นฉบับ |

**แนะนำใช้แนวทาง B** สำหรับ production — สอดคล้อง [`DEPLOY_AVATAR_UPLOAD.md`](./DEPLOY_AVATAR_UPLOAD.md) และ `UserController` ปัจจุบัน

### 4.3 แนวทาง C — Hybrid

- Copy legacy ก่อน (A) เพื่อให้เห็นรูปทันที
- รัน batch แปลงเป็น B ทีหลัง (off-peak)

---

## 5. แผน implement คำสั่ง Artisan (เสนอ)

### 5.1 คำสั่ง

วาง `data-log/users.zip` แล้วรัน (แตก zip อัตโนมัติถ้า `data-log/users` ยังไม่มีรูป):

```bash
# 1) ดูรายการก่อน (dry-run — ค่าเริ่มต้น)
php artisan users:import-legacy-avatars

# 2) import จริง — แปลงเป็น user_avatars/{id}/avatar.jpg
php artisan users:import-legacy-avatars --execute --only-missing

# ทดสอบทีละคน
php artisan users:import-legacy-avatars --user-id=1 --execute
```

| Option | คำอธิบาย |
|--------|----------|
| `--execute` | บันทึกรูปและอัปเดต DB (ไม่ใส่ = dry-run) |
| `--zip=` | default `data-log/users.zip` |
| `--source=` | default `data-log/users` |
| `--csv=` | default `data-log/tb_user_*.csv` ล่าสุด |
| `--from-db` | ใช้ `user_img` จาก DB แทน CSV |
| `--mode=copy\|optimize` | default `optimize` |
| `--user-id=` | จำกัด id เดียว (ทดสอบ) |
| `--only-missing` | ข้าม user ที่ `avatarStorageMeta()` สำเร็จแล้ว |
| `--force` | แทนที่รูปที่มีอยู่ |
| `--clear-icons` | ตั้ง `user_img=null` สำหรับ `icon_user_page.png` |

### 5.2 Logic หลัก (pseudocode)

```php
foreach (readCsv($csv) as $row) {
    $user = User::find($row['id']);
    if (!$user) { log skip_not_in_db; continue; }

    $src = resolveLegacyImagePath($sourceDir, (int)$row['id'], trim($row['user_img']));
    if ($src === null) { log skip_no_image; continue; }

    if ($dryRun) { log would_import; continue; }

    if ($mode === 'optimize') {
        $path = $processor->storeAndOptimize(new UploadedFile($src, ...), $user->id);
        $user->forceFill(['user_img' => $path])->save();
    } else {
        $dest = "img{$user->id}/".basename($src);
        Storage::disk('public')->put($dest, file_get_contents($src));
        // user_img คงชื่อเดิมใน DB ถ้ายังไม่ตรง
    }
}
```

### 5.3 การจัดการ edge case

| กรณี | การทำ |
|------|--------|
| `icon_user_page.png` | ไม่ import · ตั้ง `user_img = null` (optional `--clear-icons`) |
| ไฟล์ต้นทางหาย (id 54, 184) | log warning · ข้าม |
| user ใน DB แต่ไม่มีใน CSV | ไม่แตะ |
| รูป corrupt / GD ล้ม | log error · ข้ามแถว · ไม่ rollback ทั้ง batch |
| id ไม่ตรง (import user ใหม่ก่อน) | import รูปหลัง sync ผู้ใช้ |

### 5.4 Checklist หลัง import

```bash
php tools/check_db_user_images.php
php tools/check_avatar_user.php <uname>
php artisan storage:link   # ถ้าใช้ mode copy
php artisan system:check-upload
```

มือถือ: logout → login ใหม่ (ล้าง cache profile)

---

## 6. ความเสี่ยงและข้อจำกัด

| หัวข้อ | รายละเอียด |
|--------|------------|
| **Key การจับคู่** | อิง `tb_user.id` = `id` ใน CSV — ถ้า re-seed เปลี่ยน id ต้อง map ใหม่ |
| **ผู้ใช้ที่ยังไม่ import** | 354 id ใน CSV ไม่มีใน DB — รูปใน `data-log/users` ของคนเหล่านั้นรอจนมีแถวใน `tb_user` |
| **Symlink** | รูปแบบใหม่ไม่บังคับ symlink (serve ผ่าน controller) · legacy ต้องมี |
| **Content-Type** | API ส่ง avatar เป็น `image/jpeg` แม้ต้นฉบับ PNG — ใช้ mode optimize จะสม่ำเสมอ |
| **ข้อมูลส่วนบุคคล** | รูปพนักงานอยู่ใน `data-log/` — อย่า commit ไป public repo · จำกัดสิทธิ์โฟลเดอร์ |
| **GD บน production** | ตรวจ `php artisan system:check-upload` ก่อน batch ใหญ่ |

---

## 7. เครื่องมือวิเคราะห์ (มีใน repo)

| ไฟล์ | ใช้ทำ |
|------|--------|
| `tools/analyze_legacy_user_images.php` | สถิติ CSV ↔ ไฟล์ใน `data-log/users` |
| `tools/analyze_legacy_user_images_db_overlap.php` | สถิติ CSV ↔ DB ปัจจุบัน |
| `tools/check_db_user_images.php` | ตรวจ `avatarStorageMeta()` หลัง import |
| `tools/check_avatar_user.php` | ตรวจรายคนตาม `uname` |

---

## 8. ลำดับงานที่แนะนำ

1. **[ทำได้ทันที]** รัน `users:import-legacy-avatars --dry-run` (หลัง implement §5) เพื่อยืนยันตัวเลข 175 คน
2. **[ทำได้ทันที]** import รูป 175 คนใน DB ปัจจุบัน (`--mode=optimize --only-missing`)
3. **[ตามแผน user migration]** เมื่อเพิ่มพนักงานจาก CSV อีก 354 คน → รัน import อีกรอบด้วย `--only-missing`
4. **[ทางเลือก]** backfill 2 คนที่ไฟล์หาย — ขอรูปจากระบบเดิมหรือให้ HR อัปโหลดใหม่

---

## 9. สรุปคำตอบสำหรับทีม

> **เราสามารถ import ภาพจากระบบเดิมให้ตรงกับข้อมูลในระบบใหม่ได้** เพราะ `user_img` ใน CSV ชี้ไปยังไฟล์ใน `data-log/users` ได้ชัดเจน (ครบ ~99.6%) และระบบใหม่มี field + service รองรับแล้ว  
> ปัญหาปัจจุบันไม่ใช่ “โครงสร้างไม่รองรับ” แต่เป็น “**ยังไม่ได้ copy ไฟล์เข้า storage**” หลัง migrate ข้อมูลผู้ใช้  
> งานที่เหลือคือ **batch import** (แนะนำแปลงเป็น `user_avatars/{id}/avatar.jpg`) สำหรับผู้ใช้ที่มีอยู่ใน DB แล้ว **175 คน** และทำซ้ำเมื่อ import ผู้ใช้เพิ่มจาก CSV ชุดเต็ม
