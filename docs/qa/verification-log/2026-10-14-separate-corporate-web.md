# Verification — Separate Corporate Web

**วันที่:** 14 ต.ค. 2569  
**ขอบเขต:** แยก Corporate Web ออกจาก WTMS ไป `c:\laragon\www\tesgroup-corporate`

## Commands run

| Check | Result |
|---|---|
| `php artisan about` (WTMS) | OK — boots without Filament |
| `php artisan route:list --path=public/corporate-stats` | 2 routes registered |
| `php artisan test --filter=PublicCorporateStatsTest` | 3 passed |
| `php artisan test --filter=NavigationConfigTest` | 1 passed (หลังเพิ่ม `blade-ui-kit/blade-heroicons`) |
| `php artisan test --filter=PanelPreferenceTest` | 7 passed (หลัง `view:clear`) |
| `php artisan test --filter=SidebarPreferenceTest` | 6 passed |
| `php artisan test --filter=TablePrefixTest` | 1 passed, 1 skipped (MariaDB) |
| `php artisan test --filter=PerPageTest` | 3 passed |
| `php artisan test --filter=ThaiDateTest` | 5 passed |
| `php artisan test --filter=TransactionUnifiedQueryServiceTest` | 11 passed |
| `npm run build` | OK — ไม่มี corporate entry ใน Vite |
| Corporate app `php artisan route:list --name=corporate` | 8 public routes + CMS |

## Notes

- ติดตั้ง `blade-ui-kit/blade-heroicons` ใน WTMS โดยตรง เพราะเดิมมากับ Filament (ใช้ใน navigation icons)
- `UserMenuTest` ล้มด้วย SQLite `MODIFY` จาก migration เดิม — ไม่เกี่ยวกับการแยก corporate
- Corporate ใหม่: stats เรียก `WTMS_API_URL` + fallback ค่า default เมื่อ API ไม่พร้อม

## Not verified / risks

- ยังไม่ได้รัน `migrate` บน DB จริงของ WTMS (drop `corporate_*` + strip `cms_*`) — รันบน staging ก่อน production
- Corporate CMS auth / Filament UI ยังต้อง smoke-test ด้วย `make:filament-user` ใน repo ใหม่
- ยังไม่ได้ตั้ง DNS / nginx แยกโดเมน production
