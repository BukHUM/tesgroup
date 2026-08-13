<?php

namespace App\Http\Controllers;

use App\Models\CollectionCancelRequest;
use App\Models\User;
use App\Services\CollectionCancelRequestService;
use App\Services\Mobile\MobileHomeCollectionStatsCache;
use App\Support\CollectionCancelStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CollectionCancelRequestController extends Controller
{
    public function __construct(
        private readonly CollectionCancelRequestService $requests,
    ) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', CollectionCancelStatus::PENDING);
        if (! in_array($status, [...CollectionCancelStatus::ALL, 'all'], true)) {
            $status = CollectionCancelStatus::PENDING;
        }

        /** @var User $user */
        $user = $request->user();
        $rows = $this->requests->listForReviewer($user, $status);
        $pendingCount = $this->requests->pendingCountForUser($user);
        $highlightId = (int) $request->query('highlight', 0);

        return view('collection-cancel-requests.index', compact(
            'rows',
            'status',
            'pendingCount',
            'highlightId',
        ));
    }

    public function approve(Request $request, CollectionCancelRequest $collectionCancelRequest): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $result = $this->requests->approve((int) $collectionCancelRequest->id, $user);
        if ($result['ok']) {
            app(MobileHomeCollectionStatsCache::class)->forgetForUser((int) $user->id);
        }

        return redirect()
            ->back()
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function reject(Request $request, CollectionCancelRequest $collectionCancelRequest): RedirectResponse
    {
        $validated = $request->validate([
            'reject_reason' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $result = $this->requests->reject(
            (int) $collectionCancelRequest->id,
            $user,
            $validated['reject_reason'] ?? null,
        );
        if ($result['ok']) {
            app(MobileHomeCollectionStatsCache::class)->forgetForUser((int) $user->id);
        }

        return redirect()
            ->back()
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
