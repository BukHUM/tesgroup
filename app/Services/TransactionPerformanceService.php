<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Hospital;
use App\Models\Factory;
use App\Models\WasteType;
use App\Models\User;
use App\Models\Car;
use App\Support\TransactionTables;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class TransactionPerformanceService
{
    /**
     * Get optimized transaction stats
     */
    public function getStats()
    {
        return Cache::remember('transaction_stats', config('transaction.cache.duration', 300), function () {
            $t = TransactionTables::allTransactions();

            return DB::table($t)->selectRaw('
                COUNT(*) as total,
                SUM(CASE WHEN inactive = 0 AND completed_at IS NULL THEN 1 ELSE 0 END) as pending,
                SUM(CASE WHEN inactive = 0 AND checked_in_at IS NOT NULL AND completed_at IS NULL THEN 1 ELSE 0 END) as in_progress,
                SUM(CASE WHEN inactive = 0 AND completed_at IS NOT NULL THEN 1 ELSE 0 END) as completed,
                SUM(CASE WHEN inactive = 1 THEN 1 ELSE 0 END) as cancelled
            ')->first();
        });
    }

    /**
     * Get cached hospitals
     */
    public function getHospitals()
    {
        return Cache::remember('hospitals_active', config('transaction.cache.duration', 300), function() {
            return Hospital::active()
                ->select('id', 'hospital_name')
                ->orderBy('hospital_name', 'asc')
                ->get()
                ->map(function($hospital) {
                    return [
                        'id' => $hospital->id,
                        'hospital_name' => $hospital->hospital_name
                    ];
                });
        });
    }

    /**
     * Get cached factories
     */
    public function getFactories()
    {
        return Cache::remember('factories_active', config('transaction.cache.duration', 300), function() {
            return Factory::active()
                ->select('id', 'full_name')
                ->orderBy('full_name', 'asc')
                ->get()
                ->map(function($factory) {
                    return [
                        'id' => $factory->id,
                        'full_name' => $factory->full_name
                    ];
                });
        });
    }

    /**
     * Get cached waste types
     */
    public function getWasteTypes()
    {
        return Cache::remember('waste_types_active', config('transaction.cache.duration', 300), function() {
            return WasteType::active()
                ->select('id', 'waste_name')
                ->orderBy('waste_name', 'asc')
                ->get()
                ->map(function($wasteType) {
                    return [
                        'id' => $wasteType->id,
                        'waste_name' => $wasteType->waste_name
                    ];
                });
        });
    }

    /**
     * Get cached users
     */
    public function getUsers()
    {
        return Cache::remember('users_active', config('transaction.cache.duration', 300), function() {
            return User::active()
                ->select('id', 'full_name', 'user_level')
                ->orderBy('full_name', 'asc')
                ->get()
                ->map(function($user) {
                    return [
                        'id' => $user->id,
                        'full_name' => $user->full_name,
                        'user_level' => $user->user_level
                    ];
                });
        });
    }

    /**
     * Get cached cars
     */
    public function getCars()
    {
        return Cache::remember('cars_active', config('transaction.cache.duration', 300), function() {
            return Car::active()
                ->select('id', 'car_no')
                ->orderBy('car_no', 'asc')
                ->get()
                ->map(function($car) {
                    return [
                        'id' => $car->id,
                        'car_no' => $car->car_no
                    ];
                });
        });
    }

    /**
     * Clear all transaction-related cache
     */
    public function clearCache()
    {
        $keys = config('transaction.cache.keys', []);
        
        foreach ($keys as $key) {
            Cache::forget($key);
        }
        
        return true;
    }

    /**
     * Get optimized transaction query builder
     */
    public function getOptimizedQuery()
    {
        return Transaction::select([
            'id', 'ref_no', 'doc_date', 'hospital_id', 'factory_id', 'waste_type_id',
            'time_in', 'time_out', 'inactive', 'qty', 'note', 'created_at', 'status'
        ])->with([
            'hospital:id,hospital_name',
            'factory:id,full_name', 
            'wasteType:id,waste_name',
            'details' => function($query) {
                $query->select('id', 'transaction_id', 'tank_waste_weight', 'inactive')
                      ->where('inactive', 0)
                      ->whereNull('delete_at');
            }
        ]);
    }

    /**
     * Get transaction with optimized relationships
     */
    public function getTransactionWithRelations($transactionId)
    {
        return Transaction::with([
            'hospital:id,hospital_name',
            'factory:id,full_name',
            'wasteType:id,waste_name',
            'driver:id,full_name',
            'car:id,car_no',
            'worker1:id,full_name',
            'worker2:id,full_name', 
            'worker3:id,full_name',
            'worker4:id,full_name',
            'worker5:id,full_name',
            'details' => function ($query) {
                $query->select('id', 'transaction_id', 'seq', 'waste_type_id', 'qr_id',
                    'tank_weight', 'waste_weight', 'tank_waste_weight',
                    'is_scan', 'inactive')
                    ->where('inactive', 0)
                    ->whereNull('delete_at')
                    ->with([
                        'wasteType:id,waste_name',
                        'tank:id,qrcode,tank_code',
                    ])
                    ->orderBy('seq');
            },
            'signatures' => function($query) {
                $query->select('id', 'transaction_id', 'seq', 'sign_image', 'sign_name',
                             'latitude', 'longitude', 'chk_address', 'created_at')
                      ->orderBy('seq');
            }
        ])->find($transactionId);
    }

    /**
     * Get transaction search results
     */
    public function searchTransactions($searchTerm, $limit = 10)
    {
        return Transaction::select([
            'id', 'ref_no', 'doc_date', 'hospital_id', 'factory_id', 'waste_type_id'
        ])->with([
            'hospital:id,hospital_name',
            'factory:id,full_name',
            'wasteType:id,waste_name'
        ])->where(function($q) use ($searchTerm) {
            $q->where('ref_no', 'like', "%{$searchTerm}%")
              ->orWhere('note', 'like', "%{$searchTerm}%")
              ->orWhereHas('hospital', function($q) use ($searchTerm) {
                  $q->where('hospital_name', 'like', "%{$searchTerm}%");
              })
              ->orWhereHas('factory', function($q) use ($searchTerm) {
                  $q->where('full_name', 'like', "%{$searchTerm}%");
              });
        })->orderBy('created_at', 'desc')->limit($limit)->get();
    }

    /**
     * Get database performance metrics
     */
    public function getPerformanceMetrics()
    {
        $metrics = [];
        
        // Get table sizes
        $metrics['table_sizes'] = DB::select("
            SELECT 
                table_name,
                ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'size_mb'
            FROM information_schema.tables 
            WHERE table_schema = DATABASE()
            AND table_name IN ('tb_transaction', 'tb_transaction_dtl', 'tb_transaction_sign')
            ORDER BY (data_length + index_length) DESC
        ");

        // Get index usage
        $metrics['index_usage'] = DB::select("
            SELECT 
                table_name,
                index_name,
                cardinality
            FROM information_schema.statistics 
            WHERE table_schema = DATABASE()
            AND table_name IN ('tb_transaction', 'tb_transaction_dtl', 'tb_transaction_sign')
            ORDER BY cardinality DESC
        ");

        return $metrics;
    }

    /**
     * Optimize database tables
     */
    public function optimizeTables()
    {
        $tables = ['tb_transaction', 'tb_transaction_dtl', 'tb_transaction_sign'];
        
        foreach ($tables as $table) {
            DB::statement("OPTIMIZE TABLE {$table}");
        }
        
        return true;
    }
}
