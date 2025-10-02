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

## Best Practices

### 1. Query Optimization
- Use selective field loading
- Leverage computed columns for filtering
- Use appropriate indexes
- Cache expensive operations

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
