<?php

namespace App\Http\Controllers;

use App\Models\TankChangeRequest;
use App\Services\TankChangeRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TankChangeRequestController extends Controller
{
    public function __construct(
        private readonly TankChangeRequestService $requests,
    ) {}

    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'pending');
        if (! in_array($status, ['pending', 'approved', 'rejected', 'cancelled', 'all'], true)) {
            $status = 'pending';
        }

        $rows = $this->requests->adminList($status, 150);
        $pendingCount = $this->requests->pendingCount();
        $highlightId = (int) $request->query('highlight', 0);

        return view('tank-change-requests.index', compact('rows', 'status', 'pendingCount', 'highlightId'));
    }

    public function approve(TankChangeRequest $tankChangeRequest): RedirectResponse
    {
        $result = $this->requests->approve((int) $tankChangeRequest->id, (int) auth()->id());

        return redirect()
            ->back()
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function reject(Request $request, TankChangeRequest $tankChangeRequest): RedirectResponse
    {
        $validated = $request->validate([
            'reject_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $result = $this->requests->reject(
            (int) $tankChangeRequest->id,
            (int) auth()->id(),
            $validated['reject_reason'] ?? null,
        );

        return redirect()
            ->back()
            ->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
