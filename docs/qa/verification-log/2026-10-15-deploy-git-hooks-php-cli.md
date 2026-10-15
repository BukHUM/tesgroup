# Verification — Deploy git hooks find PHP (2026-10-15)

## Problem
`deploy:install-git-hooks` ตั้ง hooks แล้ว แต่หลัง `git pull` badge ไม่อัปเดต — ต้องรัน `deploy:write-manifest` มือทุกครั้ง

## Cause
Hook เดิมใช้ `command -v php` แล้วเงียบจบเมื่อไม่เจอ — บน Windows/Laragon Git Bash มักไม่มี `php` ใน PATH

## Fix
- `scripts/git-hooks/.php-cli` เขียนตอน install (`PHP_BINARY`)
- `run-write-manifest.sh` / `.cmd` ใช้ path นั้น + log ที่ `storage/logs/deploy-manifest-hook.log`
- เพิ่ม `post-checkout` สำหรับ pull แบบ rebase
- install เขียน manifest ทันทีหนึ่งครั้ง

## Tests
```
php artisan deploy:install-git-hooks
→ PHP path บันทึก + manifest main@a654861

sh scripts/git-hooks/run-write-manifest.sh
→ เขียน deploy.json สำเร็จ

php artisan test --filter="/(InstallDeployGitHooksCommandTest|DeployManifestTest)/"
→ PASS 6 tests, 20 assertions
```
