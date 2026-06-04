# อัปโหลดรูปพนักงานบน Production / Staging

เมื่อแก้รูปโปรไฟล์แล้วได้ **HTTP 500** เฉพาะบนเซิร์ฟเวอร์จริง (เช่น `staging.wtms.thaien.co.th`) แต่ local ใช้ได้ — ให้ตรวจตามลำดับนี้

## 1. รันคำสั่งตรวจบนเซิร์ฟเวอร์

```bash
cd /path/to/tesgroup
php artisan system:check-upload
php artisan config:clear
php artisan cache:clear
```

ถ้ามี error จะบอกเป็นข้อความภาษาไทย (GD, สิทธิ์ storage ฯลฯ)

## 2. ค่าใน `.env` ที่ต้องตรวจ

| ตัวแปร | แนะนำบน staging/production | หมายเหตุ |
|--------|------------------------------|----------|
| `APP_ENV` | `production` หรือ `staging` | |
| `APP_DEBUG` | **`false`** | ถ้า `true` ชั่วคราวจะเห็น error จริงใน log |
| `APP_URL` | `https://staging.wtms.thaien.co.th` | ต้องตรงโดเมนจริง (มี https) |
| `FILESYSTEM_DISK` | `local` | รูพนักงานใช้ disk `public` ในโค้ด ไม่ใช้ S3 |
| `TELESCOPE_ENABLED` | **`false`** | เปิดบน production อาจทำให้ error ตอนบันทึก request ที่มีไฟล์ใหญ่ |
| `SESSION_DRIVER` | `file` หรือ `database` | |
| `LOG_LEVEL` | `error` หรือ `warning` | |

ตัวอย่างส่วนที่ควรมีบน staging:

```env
APP_ENV=staging
APP_DEBUG=false
APP_URL=https://staging.wtms.thaien.co.th

FILESYSTEM_DISK=local
TELESCOPE_ENABLED=false
```

## 3. PHP (`php.ini`) บนเซิร์ฟเวอร์

```ini
extension=gd
upload_max_filesize = 20M
post_max_size = 22M
memory_limit = 256M
```

ระบบ **ย่อพิกเซลและบีบอัดอัตโนมัติ** — รูปใหญ่ (เช่น 6000×6000) จะไม่ถูกปฏิเสธ:

1. ถ้ามี **Imagick** → ย่อก่อนโหลดเข้า GD (แนะนำบน production)
2. ถ้ามีแค่ **GD** → เพิ่ม `memory_limit` ชั่วคราวแล้วย่อทันที
3. บันทึก JPEG ด้านยาวไม่เกิน ~800px ไฟล์ไม่เกิน 1MB

```bash
php -m | findstr -i imagick   # Windows
php -m | grep -i imagick     # Linux
```

รีสตาร์ท PHP-FPM / Apache หลังแก้

ตรวจว่า GD รองรับ WebP (ถ้าผู้ใช้อัปโหลด .webp):

```bash
php -r "print_r(array_filter(get_loaded_extensions(), fn($e)=>stripos($e,'gd')!==false));"
php -r "var_dump(function_exists('imagecreatefromwebp'));"
```

## 4. สิทธิ์โฟลเดอร์ (Linux)

```bash
cd /path/to/tesgroup
mkdir -p storage/app/public/user_avatars
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache
php artisan storage:link
```

แทน `www-data` ด้วย user ของ web server จริง (บาง host ใช้ `nginx`, `apache`)

## 5. ดู error จริงใน log

```bash
tail -n 80 storage/logs/laravel.log
```

ข้อความที่พบบ่อย:

- `PHP extension GD` — เปิด gd ใน php.ini
- `max_allowed_packet` — เพิ่มค่าใน MySQL หรือลดขนาด payload อัปโหลด
- `เขียนไฟล์รูปไม่สำเร็จ` — สิทธิ์ `storage/app/public`
- `POST Content-Length exceeds` — เพิ่ม `post_max_size`

## 6. ทดสอบรูปบนแอปมือถือ (signed URL)

```bash
php tools/check_avatar_user.php chrysoberyl.me
# คัดลอก signed_mobile_url ทั้งบรรทัด แล้ว:
curl -sI "https://staging.wtms.thaien.co.th/api/user-avatar/670411?expires=...&signature=..."
```

ต้องได้ **HTTP 200** และ `content-type: image/jpeg`

| ผล curl | แก้ |
|---------|-----|
| **401** JSON `Unauthorized` | deploy ล่าสุด: route อยู่ `routes/web.php` + `HandleApiAuthentication` ข้าม `api/user-avatar/` แล้ว `php artisan route:clear` |
| **403** Invalid signature | ใช้ URL เต็มจาก script (อย่าใส่ `...`) หรือ `php artisan config:clear` หลังแก้ `APP_URL` |

## 7. หลัง deploy โค้ดล่าสุด

```bash
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

## 8. หมายเหตุ

- รูปพนักงานเก็บที่ `storage/app/public/user_avatars/{user_id}/avatar.jpg`
- แสดงผ่าน route `users/{id}/avatar-image` ไม่จำเป็นต้องมี symlink `public/storage` แต่ symlink ยังแนะนำสำหรับไฟล์อื่น
- ข้อความ `Unsafe attempt to load URL` ใน Chrome Console มาจากหน้า error ของเบราว์เซอร์ ไม่ใช่สาเหตุหลัก
