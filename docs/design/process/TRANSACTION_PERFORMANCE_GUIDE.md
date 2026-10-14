# Transaction Performance Optimization Guide

## Overview
This guide explains the performance optimizations implemented for the transaction system to handle large datasets efficiently.

## Performance Improvements

### 1. Database Indexes
- **Composite Indexes**: Created for common query patterns
- **Single Column Indexes**: Added for frequently filtered columns
- **Text Search Indexes**: Optimized for LIKE queries

### 2. Query Optimization
- **Selective Loading**: Only load required fields
- **Eager Loading**: Optimized relationship loading
- **Query Caching**: Cache frequently accessed data

### 3. Computed Columns
- **Status Fields**: Pre-computed status for faster filtering
- **Date Fields**: Separate date-only column for faster date queries
- **Boolean Flags**: Pre-computed boolean fields for common conditions

### 4. Caching Strategy
- **Data Caching**: Cache reference data (hospitals, factories, etc.)
- **Stats Caching**: Cache computed statistics
- **Query Result Caching**: Cache expensive query results

## Commands

### Clear Transaction Cache
```bash
php artisan transaction:clear-cache
```

### Optimize Database
```bash
php artisan transaction:optimize-database
```

### Analyze Performance
```bash
php artisan transaction:optimize-database --analyze
```

## Configuration

### Cache Settings
Edit `config/transaction.php` to adjust cache duration and settings:

```php
'cache' => [
    'duration' => 300, // 5 minutes
    'enabled' => true,
],
```

### Performance Settings
```php
'performance' => [
    'pagination_size' => 15,
    'max_search_results' => 10,
    'optimize_queries' => true,
    'selective_loading' => true,
],
```

## Database Structure

### New Indexes Added
- `idx_transaction_status_created`
- `idx_transaction_status_timeout`
- `idx_transaction_status_times`
- `idx_transaction_hospital_date`
- `idx_transaction_factory_date`
- `idx_transaction_waste_date`
- `idx_transaction_driver_date`
- `idx_transaction_car_date`

### Computed Columns
- `status` (enum): pending, in_progress, completed, cancelled
- `is_completed` (boolean)
- `is_in_progress` (boolean)
- `is_pending` (boolean)
- `doc_date_only` (date)

## Performance Monitoring

### Metrics Available
- Table sizes
- Index usage statistics
- Query execution times
- Cache hit rates

### Monitoring Commands
```bash
# Get performance metrics
php artisan transaction:optimize-database --analyze

# Check table sizes
SELECT table_name, ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'size_mb'
FROM information_schema.tables 
WHERE table_schema = DATABASE()
AND table_name IN ('tb_transaction', 'tb_transaction_dtl', 'tb_transaction_sign');
```

## Phase 6 — Live vs unified view (พ.ค. 2026)

### เมื่อใช้ `tb_transaction` ตรงๆ (เร็วกว่า)

- หน้ารายการธุรกรรมช่วง `doc_date` ภายใน `TRANSACTION_LIVE_ONLY_WITHIN_DAYS` (ค่าเริ่มต้น 120 วัน)
- ไม่มี `search` และไม่ filter `status=overdue`

ตั้งค่าใน `.env`:

```env
TRANSACTION_PREFER_LIVE_TABLE=true
TRANSACTION_LIVE_ONLY_WITHIN_DAYS=120
```

### เมื่อต้องใช้ `vw_transaction_all`

- สถานะ **เกินกำหนด** (overdue) — รายการค้างอาจอยู่ใน archive
- ค้นหา `ref_no` / รพ. / โรงงาน ข้ามช่วงวัน
- รายงานย้อนหลังเกิน cutoff → ระบุ `doc_date` range แล้ว query view

Implementation: `TransactionUnifiedQueryService::resolveIndexTable()`

### Index ที่ลบแล้ว (Phase 6 migration)

- `idx_transaction_date_inactive` — ซ้อนกับ `idx_transaction_docdate_inactive_created_at` (live + archive)

ยัง**ไม่**ลบ: `idx_transaction_time_out`, `idx_transaction_factory_date`, `idx_transaction_dtl_qrcode_inactive` (ต้องวัดด้วย `EXPLAIN` ก่อน)

## Best Practices

### 1. Query Optimization
- Use selective field loading
- Leverage computed columns for filtering
- Use appropriate indexes
- Cache expensive operations
- Prefer live table for recent index listings (see Phase 6 above)

### 2. Caching Strategy
- Cache reference data
- Use appropriate cache durations
- Clear cache when data changes
- Monitor cache hit rates

### 3. Database Maintenance
- Regular table optimization
- Index maintenance
- Statistics updates
- Performance monitoring

## Troubleshooting

### Slow Queries
1. Check if indexes are being used
2. Analyze query execution plans
3. Consider query optimization
4. Check for missing indexes

### Cache Issues
1. Verify cache configuration
2. Check cache storage
3. Monitor cache hit rates
4. Clear cache if needed

### Performance Degradation
1. Run database optimization
2. Check table sizes
3. Analyze index usage
4. Monitor query performance

## Migration Notes

### Running Migrations
```bash
php artisan migrate
```

### Rollback
```bash
php artisan migrate:rollback
```

### Index Creation
Indexes are created automatically during migration. For large tables, this may take time.

## Support

For performance issues or questions:
1. Check this guide first
2. Run performance analysis commands
3. Review database metrics
4. Contact system administrator

## Version History

- **v1.0**: Initial performance optimization
- **v1.1**: Added computed columns and triggers
- **v1.2**: Enhanced caching strategy
- **v1.3**: Added performance monitoring tools
- **v1.4**: Report-layer performance (2026-07): SQL paginate for weight reports, live-table shortcut, hub snapshot cache (3 min), `idx_transaction_route_date`, daily weight rollup `tb_report_weight_daily` + `php artisan reports:rebuild-weight-daily`

## Reports performance (collection weights / hub)

### What changed
- **Weight summary / inspection / hospital detail**: aggregate in SQL; UI pagination uses `LIMIT/OFFSET` (not in-memory `forPage`).
- **Live table shortcut**: when the date range is within `transaction.unified_query.live_only_within_days` (default 120), reports query `tb_transaction` / `tb_transaction_dtl` instead of `vw_transaction_all`.
- **Date span caps**: without route/hospital filter, max **90** days; with either filter, max **366** days.
- **Reports hub**: `executiveSnapshot` cached 180 seconds (`reports_hub_snapshot_{from}_{to}`).
- **Index**: `(route_parent_zone_id, doc_date)` on live + archive.
- **Rollup**: optional `tb_report_weight_daily` — rebuild with `php artisan reports:rebuild-weight-daily --from=YYYY-MM-DD --to=YYYY-MM-DD`. Summary auto-uses rollup when coverage is complete and no narrow filters are set.

### EXPLAIN checklist
After deploy, run against MySQL (not production write path):

```sql
EXPLAIN SELECT ... FROM tb_transaction t
  WHERE t.inactive = 0 AND t.doc_date BETWEEN ? AND ?
    AND t.route_parent_zone_id = ?
  ...;
```

Expect range/ref on `idx_transaction_route_date` or `idx_transaction_docdate_inactive_created_at`. Prefer live table for recent ranges. Update `docs/QUERY_EXPLAIN_BASELINE.md` via `php artisan db:explain-baseline --write` when adding new report queries.
