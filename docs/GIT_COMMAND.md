## 🔗 การเชื่อมต่อ Repository

### ⚠️ **คำเตือนความปลอดภัย:**
- **ห้ามเปิดเผย Personal Access Token** ในโค้ดที่ commit
- ใช้ environment variables หรือ credential manager แทน
- สร้าง token ใหม่หากสงสัยว่าถูกเปิดเผย

### 🔐 **วิธีที่ปลอดภัยกว่า:**

#### วิธีที่ 1: ใช้ SSH Key
```bash
# สร้าง SSH key (ถ้ายังไม่มี)
ssh-keygen -t ed25519 -C "your_email@example.com"

# เพิ่ม SSH key ไปยัง GitHub
# จากนั้นใช้ SSH URL
git remote add origin git@github.com:BukHUM/tesgroup.git
```

#### วิธีที่ 2: ใช้ GitHub CLI
```bash
# ติดตั้ง GitHub CLI
# จากนั้น login
gh auth login

# Clone repository
gh repo clone BukHUM/tesgroup
```

#### วิธีที่ 3: ใช้ Credential Manager
```bash
# Windows
git config --global credential.helper manager-core

# macOS
git config --global credential.helper osxkeychain

# Linux
git config --global credential.helper store
```

```bash

git init

# ดู remote repository ปัจจุบัน
git remote -v

# เชื่อมต่อ repository นี้ด้วย token (เปลี่ยน YOUR_TOKEN เป็น token จริง)
git remote add origin https://YOUR_TOKEN@github.com/BukHUM/tesgroup.git 

# ตรวจสอบการเชื่อมต่อ
git remote -v

# ตั้งค่า branch หลัก
git branch -M main

# เพิ่มไฟล์ทั้งหมด
git add .

# Commit ไฟล์แรก
git commit -m "Initial first commit"

git push -u origin main




php artisan optimize:clear

# หรือ clear แยกตามประเภท
php artisan cache:clear
php artisan config:clear
php artisan view:clear
php artisan route:clear
```

```

## 🛠️ การแก้ไขปัญหา

### ถ้าเจอ "fatal: not a git repository"
```bash
# เริ่มต้น git repository
git init

# เพิ่มไฟล์ทั้งหมด
git add .

# Commit ไฟล์แรก
git commit -m "Initial commit"

# เชื่อมต่อ repository นี้ด้วย token
git remote add origin https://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@github.com/BukHUM/somapapattana.git

# ตั้งค่า upstream branch
git branch -M main

# Push ไปยัง repository
git push -u origin main
```

### ถ้าเจอ "fatal: detected dubious ownership"
```bash
# แก้ไขปัญหา dubious ownership
git config --global --add safe.directory /www/wwwroot/staging.edusys.tonkla.co

# หรือใช้คำสั่งนี้สำหรับโฟลเดอร์ปัจจุบัน
git config --global --add safe.directory $(pwd)

# ตรวจสอบการตั้งค่า
git config --global --get-regexp safe.directory

# ตรวจสอบ remote repository
git remote -v
```

### ถ้าเจอ "destination path '.' already exists and is not an empty directory"
```bash
# ตรวจสอบว่าเป็น git repository หรือไม่
ls -la

# ถ้ามี .git folder อยู่แล้ว ให้เชื่อมต่อ remote
git remote add origin https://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@github.com/BukHUM/somapapattana.git

# ตรวจสอบ remote repository
git remote -v

# Pull ข้อมูลจาก repository
git pull origin main
```

### ถ้าเชื่อมต่อ Repository นี้ไม่ได้
```bash
# ตรวจสอบ remote repository
git remote -v

# ลบ remote repository เก่า
git remote remove origin

# เพิ่ม remote repository นี้ด้วย token
git remote add origin https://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@github.com/BukHUM/somapapattana.git

# ตรวจสอบการเชื่อมต่อ
git fetch origin

# ตั้งค่า upstream branch
git branch --set-upstream-to=origin/main main
```

### ถ้าเชื่อมต่อ Repository ไม่ได้ (ทั่วไป)
```bash
# ตรวจสอบ remote repository
git remote -v

# ลบ remote repository เก่า
git remote remove origin

# เพิ่ม remote repository ใหม่
git remote add origin https://github.com/username/repository-name.git

# ตรวจสอบการเชื่อมต่อ
git fetch origin

# ตั้งค่า upstream branch
git branch --set-upstream-to=origin/main main
```

### ถ้า Authentication ไม่ผ่าน (Repository นี้)
```bash
# ใช้ Personal Access Token สำหรับ repository นี้
git remote set-url origin https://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@github.com/BukHUM/somapapattana.git

# ตรวจสอบการเชื่อมต่อ
git fetch origin
```

### ถ้า Authentication ไม่ผ่าน (ทั่วไป)
```bash
# ใช้ Personal Access Token
git remote set-url origin https://username:token@github.com/username/repository-name.git

# หรือใช้ SSH
git remote set-url origin git@github.com:username/repository-name.git

# ตรวจสอบ SSH key
ssh -T git@github.com
```

### ถ้ามี Conflict
```bash
# ดู conflict
git status

# แก้ไขไฟล์ที่มี conflict แล้ว
git add .
git commit -m "Resolve merge conflicts"

# หรือยกเลิกการ merge
git merge --abort
```

### ถ้าต้องการ Rollback
```bash
# กลับไป commit ก่อนหน้า
git reset --hard HEAD~1

# หรือไปที่ commit เฉพาะ
git reset --hard <commit-hash>

# ดู commit history
git log --oneline -10
```

### ถ้า Pull ไม่ได้
```bash
# ดู remote repository
git remote -v

# เปลี่ยน remote URL (ถ้าจำเป็น)
git remote set-url origin <new-url>

# Force fetch
git fetch --all
git reset --hard origin/main
```

## 📋 คำสั่งที่ใช้บ่อย

### แก้ไข "destination path '.' already exists"
```bash
git remote add origin https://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@github.com/BukHUM/somapapattana.git && git pull origin main
```

### Clone Repository นี้ (ไม่สร้างโฟลเดอร์ใหม่)
```bash
git clone https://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@github.com/BukHUM/somapapattana.git .
```

### แก้ไข "dubious ownership" (somapapattana)
```bash
git config --global --add safe.directory $(pwd) && git remote add origin https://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@github.com/BukHUM/somapapattana.git
```

### แก้ไข "not a git repository" (somapapattana)
```bash
git init && git remote add origin https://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@github.com/BukHUM/somapapattana.git
```

### เชื่อมต่อ Repository นี้ (somapapattana)
```bash
git remote set-url origin https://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@github.com/BukHUM/somapapattana.git
```

### เชื่อมต่อ Repository (ใช้ครั้งแรก)
```bash
git remote -v && git fetch origin && git branch -a
```

### Pull อัพเดต (ใช้บ่อยที่สุด)
```bash
git pull origin main && php artisan optimize:clear
```

### ตรวจสอบสถานะ
```bash
git status && git log --oneline -3
```

### Force Pull (กรณีฉุกเฉิน)
```bash
git fetch origin && git reset --hard origin/main && php artisan optimize:clear
```

## ⚠️ ข้อควรระวัง

1. **Backup ก่อน pull** - ถ้ามีการแก้ไขไฟล์ใน server
2. **Check .env** - ตรวจสอบการตั้งค่าหลัง pull
3. **Restart web server** - หลัง pull (ถ้าจำเป็น)
4. **Check permissions** - ตรวจสอบสิทธิ์ไฟล์หลัง pull

## 🔧 คำสั่งเพิ่มเติม

### ดูข้อมูล Repository
```bash
# ดู remote repository
git remote -v

# ดู branch ทั้งหมด
git branch -a

# ดู commit history
git log --graph --oneline --all
```

### การจัดการ Branch
```bash
# สร้าง branch ใหม่
git checkout -b <branch-name>

# เปลี่ยน branch
git checkout <branch-name>

# ลบ branch
git branch -d <branch-name>
```

### การ Stash (เก็บการเปลี่ยนแปลงชั่วคราว)
```bash
# เก็บการเปลี่ยนแปลง
git stash

# ดู stash list
git stash list

# เอา stash กลับมา
git stash pop

# ลบ stash
git stash drop
```

## 🚀 การตั้งค่า Repository ใหม่

### ตั้งค่า Repository นี้ (somapapattana) - Clone ใหม่
```bash
# 1. Clone repository นี้ (ไม่สร้างโฟลเดอร์ใหม่)
git clone https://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@github.com/BukHUM/somapapattana.git .

# 2. ตั้งค่า branch หลัก
git branch -M main

# 3. Clear Laravel cache
php artisan optimize:clear
```

### ตั้งค่า Repository นี้ (somapapattana) - โฟลเดอร์มีไฟล์อยู่แล้ว
```bash
# 1. แก้ไขปัญหา dubious ownership (ถ้าเจอ)
git config --global --add safe.directory $(pwd)

# 2. เชื่อมต่อ remote repository
git remote add origin https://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@github.com/BukHUM/somapapattana.git

# 3. ตรวจสอบ remote repository
git remote -v

# 4. Pull ข้อมูลจาก repository
git pull origin main

# 5. Clear Laravel cache
php artisan optimize:clear
```

### ตั้งค่า Repository นี้ (somapapattana) - เชื่อมต่อกับโฟลเดอร์ที่มีอยู่
```bash
# 1. แก้ไขปัญหา dubious ownership (ถ้าเจอ)
git config --global --add safe.directory $(pwd)

# 2. เริ่มต้น git repository (ถ้ายังไม่มี)
git init

# 3. ดู remote repository ปัจจุบัน
git remote -v

# 4. ลบ remote repository เก่า (ถ้ามี)
git remote remove origin

# 5. เพิ่ม remote repository นี้ด้วย token
git remote add origin https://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@github.com/BukHUM/somapapattana.git

# 6. ตรวจสอบการเชื่อมต่อ
git fetch origin

# 7. ตั้งค่า upstream branch
git branch --set-upstream-to=origin/main main

# 8. Pull อัพเดตล่าสุด
git pull origin main

# 9. Clear Laravel cache
php artisan optimize:clear
```

### ตั้งค่า Repository ใหม่ทั้งหมด (ทั่วไป)
```bash
# 1. ดู remote repository ปัจจุบัน
git remote -v

# 2. ลบ remote repository เก่า (ถ้ามี)
git remote remove origin

# 3. เพิ่ม remote repository ใหม่
git remote add origin https://github.com/username/repository-name.git

# 4. ตรวจสอบการเชื่อมต่อ
git fetch origin

# 5. ตั้งค่า upstream branch
git branch --set-upstream-to=origin/main main

# 6. Pull อัพเดตล่าสุด
git pull origin main

# 7. Clear Laravel cache
php artisan optimize:clear
```

### ตรวจสอบการตั้งค่า
```bash
# ตรวจสอบ remote repository
git remote -v

# ตรวจสอบ branch
git branch -a

# ตรวจสอบ commit ล่าสุด
git log --oneline -3

# ตรวจสอบการเชื่อมต่อ
git fetch origin
```

---
**หมายเหตุ:** คำสั่งเหล่านี้ใช้สำหรับ server ปลายทางที่ต้องการ pull อัพเดตจาก repository หลัก
