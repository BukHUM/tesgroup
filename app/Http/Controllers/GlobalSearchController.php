<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Support\TransactionTables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class GlobalSearchController extends Controller
{
    /**
     * Global search with suggestions and highlighting
     */
    public function search(Request $request)
    {
        $query = $request->get('q', '');
        $limit = min($request->get('limit', 10), 20); // Max 20 results
        
        if (strlen($query) < 2) {
            return response()->json([
                'success' => true,
                'data' => [],
                'query' => $query,
                'total' => 0
            ]);
        }

        // Cache key for search results
        $cacheKey = 'global_search_' . md5($query . '_' . $limit);
        
        // Cache for 5 minutes to improve performance
        $results = Cache::remember($cacheKey, 300, function () use ($query, $limit) {
            return $this->performSearch($query, $limit);
        });

        return response()->json([
            'success' => true,
            'data' => $results,
            'query' => $query,
            'total' => count($results)
        ]);
    }

    /**
     * Perform the actual search across all tables
     */
    private function performSearch($query, $limit)
    {
        $results = [];
        $searchTerm = '%' . $query . '%';
        
        // Search in Users
        $users = DB::table('tb_user')
            ->where('inactive', 0)
            ->where(function($q) use ($searchTerm) {
                $q->where('full_name', 'LIKE', $searchTerm)
                  ->orWhere('uname', 'LIKE', $searchTerm)
                  ->orWhere('email', 'LIKE', $searchTerm)
                  ->orWhere('phone', 'LIKE', $searchTerm);
            })
            ->select('id', 'full_name', 'uname', 'email', 'phone')
            ->limit(3)
            ->get()
            ->map(function($user) use ($query) {
                return [
                    'type' => 'user',
                    'id' => $user->id,
                    'title' => $this->highlightText($user->full_name ?: $user->uname, $query),
                    'subtitle' => $user->email ?: $user->uname,
                    'url' => route('users.show', $user->id),
                    'icon' => 'fas fa-user',
                    'icon_color' => 'text-blue-500'
                ];
            });

        // Search in Hospitals
        $hospitals = DB::table('tb_hospital')
            ->where('inactive', 0)
            ->where(function($q) use ($searchTerm) {
                $q->where('hospital_name', 'LIKE', $searchTerm)
                  ->orWhere('hospital_code', 'LIKE', $searchTerm)
                  ->orWhere('tel', 'LIKE', $searchTerm);
            })
            ->select('id', 'hospital_name', 'hospital_code', 'tel')
            ->limit(3)
            ->get()
            ->map(function($hospital) use ($query) {
                return [
                    'type' => 'hospital',
                    'id' => $hospital->id,
                    'title' => $this->highlightText($hospital->hospital_name, $query),
                    'subtitle' => $hospital->hospital_code ? $hospital->hospital_code . ' - ' . $hospital->tel : $hospital->tel,
                    'url' => route('hospitals.show', $hospital->id),
                    'icon' => 'fas fa-hospital',
                    'icon_color' => 'text-pink-500'
                ];
            });

        // Search in Factories
        $factories = DB::table('tb_factory')
            ->where('inactive', 0)
            ->where(function($q) use ($searchTerm) {
                $q->where('shot_name', 'LIKE', $searchTerm)
                  ->orWhere('factory_code', 'LIKE', $searchTerm)
                  ->orWhere('address', 'LIKE', $searchTerm);
            })
            ->select('id', 'shot_name', 'factory_code', 'address')
            ->limit(3)
            ->get()
            ->map(function($factory) use ($query) {
                return [
                    'type' => 'factory',
                    'id' => $factory->id,
                    'title' => $this->highlightText($factory->shot_name, $query),
                    'subtitle' => $factory->factory_code ? $factory->factory_code . ' - ' . $factory->address : $factory->address,
                    'url' => route('factories.show', $factory->id),
                    'icon' => 'fas fa-industry',
                    'icon_color' => 'text-orange-500'
                ];
            });

        // Search in Suppliers
        $suppliers = DB::table('tb_supplier')
            ->where('inactive', 0)
            ->where(function($q) use ($searchTerm) {
                $q->where('sup_name', 'LIKE', $searchTerm)
                  ->orWhere('sup_code', 'LIKE', $searchTerm);
            })
            ->select('id', 'sup_name', 'sup_code')
            ->limit(3)
            ->get()
            ->map(function($supplier) use ($query) {
                return [
                    'type' => 'supplier',
                    'id' => $supplier->id,
                    'title' => $this->highlightText($supplier->sup_name, $query),
                    'subtitle' => $supplier->sup_code,
                    'url' => route('suppliers.show', $supplier->id),
                    'icon' => 'fas fa-handshake',
                    'icon_color' => 'text-green-500'
                ];
            });

        // Search in Vehicles
        $vehicles = DB::table('tb_car')
            ->where('inactive', 0)
            ->where(function($q) use ($searchTerm) {
                $q->where('car_no', 'LIKE', $searchTerm)
                  ->orWhere('brand', 'LIKE', $searchTerm)
                  ->orWhere('model', 'LIKE', $searchTerm);
            })
            ->select('id', 'car_no', 'brand', 'model')
            ->limit(3)
            ->get()
            ->map(function($vehicle) use ($query) {
                return [
                    'type' => 'vehicle',
                    'id' => $vehicle->id,
                    'title' => $this->highlightText($vehicle->car_no, $query),
                    'subtitle' => $vehicle->brand . ' ' . $vehicle->model,
                    'url' => route('vehicles.show', $vehicle->id),
                    'icon' => 'fas fa-truck',
                    'icon_color' => 'text-blue-500'
                ];
            });

        // Search in Transactions (live + archive)
        $transactions = DB::table(TransactionTables::allTransactions())
            ->where('inactive', 0)
            ->where(function($q) use ($searchTerm) {
                $q->where('ref_no', 'LIKE', $searchTerm)
                  ->orWhere('note', 'LIKE', $searchTerm);
            })
            ->select('id', 'ref_no', 'note', 'doc_date')
            ->orderBy('doc_date', 'desc')
            ->limit(3)
            ->get()
            ->map(function($transaction) use ($query) {
                return [
                    'type' => 'transaction',
                    'id' => $transaction->id,
                    'title' => $this->highlightText($transaction->ref_no, $query),
                    'subtitle' => $transaction->note ? $transaction->note . ' - ' . $transaction->doc_date : $transaction->doc_date,
                    'url' => route('transactions.show', $transaction->id),
                    'icon' => 'fas fa-clipboard-list',
                    'icon_color' => 'text-purple-500'
                ];
            });

        // Search in Waste Types
        $wasteTypes = DB::table('tb_waste_type')
            ->where('inactive', 0)
            ->where('waste_name', 'LIKE', $searchTerm)
            ->select('id', 'waste_name')
            ->limit(3)
            ->get()
            ->map(function($wasteType) use ($query) {
                return [
                    'type' => 'waste_type',
                    'id' => $wasteType->id,
                    'title' => $this->highlightText($wasteType->waste_name, $query),
                    'subtitle' => 'ประเภทมูลฝอย',
                    'url' => route('waste-types.show', $wasteType->id),
                    'icon' => 'fas fa-trash',
                    'icon_color' => 'text-red-500'
                ];
            });

        // Combine all results
        $allResults = collect()
            ->merge($users)
            ->merge($hospitals)
            ->merge($factories)
            ->merge($suppliers)
            ->merge($vehicles)
            ->merge($transactions)
            ->merge($wasteTypes);

        // Limit total results
        return $allResults->take($limit)->values()->toArray();
    }

    /**
     * Highlight search terms in text
     */
    private function highlightText($text, $query)
    {
        if (empty($query) || empty($text)) {
            return $text;
        }

        $highlighted = preg_replace(
            '/(' . preg_quote($query, '/') . ')/i',
            '<mark class="bg-yellow-200 px-1 rounded">$1</mark>',
            $text
        );

        return $highlighted;
    }

    /**
     * Clear search cache (for admin use)
     */
    public function clearCache()
    {
        Cache::flush();
        
        return response()->json([
            'success' => true,
            'message' => 'Search cache cleared successfully'
        ]);
    }
}
