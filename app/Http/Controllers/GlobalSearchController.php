<?php

namespace App\Http\Controllers;

use App\Services\GlobalSearchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GlobalSearchController extends Controller
{
    public function __construct(
        private readonly GlobalSearchService $search,
    ) {}

    /**
     * Dropdown suggestions for header global search.
     */
    public function search(Request $request): JsonResponse
    {
        $query = (string) $request->get('q', '');
        $limit = min((int) $request->get('limit', 10), 20);
        $user = $request->user();

        if ($user === null || mb_strlen(trim($query)) < 2) {
            return response()->json([
                'success' => true,
                'data' => [],
                'query' => $query,
                'total' => 0,
            ]);
        }

        $results = $this->search->search($user, $query, $limit);

        return response()->json([
            'success' => true,
            'data' => $results,
            'query' => $query,
            'total' => count($results),
        ]);
    }

    /**
     * Full results page linked from "ดูผลทั้งหมด".
     */
    public function index(Request $request): View
    {
        $query = trim((string) $request->get('q', ''));
        $user = $request->user();
        $results = [];

        if ($user !== null && mb_strlen($query) >= 2) {
            $results = $this->search->searchUncached($user, $query, 50);
        }

        return view('search.index', [
            'query' => $query,
            'results' => $results,
        ]);
    }
}
