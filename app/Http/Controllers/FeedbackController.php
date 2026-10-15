<?php

namespace App\Http\Controllers;

use App\Actions\CreateFeedbackTicket;
use App\Actions\ReplyFeedbackTicket;
use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Http\Requests\BulkDeleteFeedbackTicketsRequest;
use App\Http\Requests\MergeFeedbackTicketsRequest;
use App\Http\Requests\StoreFeedbackReplyRequest;
use App\Http\Requests\StoreFeedbackRequest;
use App\Models\FeedbackTicket;
use App\Models\FeedbackTicketAttachment;
use App\Models\User;
use App\Services\FeedbackNotificationService;
use App\Services\FeedbackTicketActivityService;
use App\Services\FeedbackTicketMergeService;
use App\Services\FeedbackTicketStaffService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class FeedbackController extends Controller
{
    use RedirectsToListIndex;

    public function __construct(
        protected FeedbackTicketActivityService $activityService,
        protected FeedbackNotificationService $notificationService,
        protected FeedbackTicketStaffService $staffService,
        protected FeedbackTicketMergeService $mergeService,
    ) {}

    public function create()
    {
        return view('feedback.create');
    }

    public function store(StoreFeedbackRequest $request, CreateFeedbackTicket $createFeedbackTicket): RedirectResponse|JsonResponse
    {
        $wantsJson = $request->expectsJson() || $request->ajax();
        $validated = $request->validated();
        $body = $request->sanitizedBody();
        $actor = $request->user();

        $result = $createFeedbackTicket->handle(
            $actor,
            [
                'type' => $validated['type'],
                'subject' => $validated['subject'],
                'priority' => $validated['priority'] ?? 'normal',
            ],
            $body,
            $request->file('attachments', [])
        );

        $ticket = $result['ticket'];

        if ($result['duplicate']) {
            if ($wantsJson) {
                return response()->json([
                    'success' => true,
                    'redirect' => route('feedback.show', $ticket, false),
                    'message' => 'พบคำขอเดียวกันที่เพิ่งส่งไปแล้ว (#'.$ticket->id.') — ไม่ได้สร้างเคสซ้ำ',
                ]);
            }

            return redirect()
                ->route('feedback.show', $ticket)
                ->with(
                    'info',
                    'พบคำขอเดียวกันที่เพิ่งส่งไปแล้ว (#'.$ticket->id.') — ไม่ได้สร้างเคสซ้ำ'
                );
        }

        if ($wantsJson) {
            return response()->json([
                'success' => true,
                'redirect' => route('feedback.show', $ticket, false),
                'message' => 'ส่งคำขอเรียบร้อยแล้ว คุณสามารถติดตามสถานะได้จากเมนู “คำขอของฉัน”',
            ]);
        }

        return redirect()
            ->route('feedback.show', $ticket)
            ->with('success', 'ส่งคำขอเรียบร้อยแล้ว คุณสามารถติดตามสถานะได้จากเมนู “คำขอของฉัน”');
    }

    public function mine(Request $request)
    {
        $userId = $request->user()->id;

        $query = FeedbackTicket::query()
            ->where('user_id', $userId)
            ->whereNull('merged_into_id')
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $tickets = $query->paginate(15)->withQueryString();

        $statusCounts = FeedbackTicket::query()
            ->where('user_id', $userId)
            ->whereNull('merged_into_id')
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('feedback.mine', compact('tickets', 'statusCounts'));
    }

    public function storeCheck(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
        ]);

        $ticket = FeedbackTicket::query()
            ->where('user_id', $request->user()->id)
            ->where('subject', $validated['subject'])
            ->whereNull('merged_into_id')
            ->where('created_at', '>=', now()->subMinutes(10))
            ->orderByDesc('id')
            ->first();

        if (! $ticket) {
            return response()->json(['saved' => false]);
        }

        return response()->json([
            'saved' => true,
            'redirect' => route('feedback.show', $ticket, false),
            'ticket_id' => $ticket->id,
        ]);
    }

    public function show(Request $request, FeedbackTicket $ticket)
    {
        $this->authorize('view', $ticket);

        if ($ticket->merged_into_id) {
            $ticket->loadMissing('mergedInto');

            return redirect()
                ->route('feedback.show', $ticket->merged_into_id)
                ->with('info', 'คำขอ #'.$ticket->id.' ถูกรวมเข้าเคสหลัก #'.$ticket->merged_into_id.' แล้ว');
        }

        $this->prepareTicketForDisplay($ticket);

        $canReply = $request->user()->can('reply', $ticket);
        $isAdmin = $request->user()->canManageFeedbackTickets();
        $canDeleteTickets = $request->user()->canDeleteFeedbackTickets();
        $assignableUsers = $isAdmin ? $this->staffService->assignableUsers() : collect();
        $mergedTickets = $isAdmin
            ? $ticket->mergedTickets()->with(User::identityEager())->get()
            : collect();
        $mergeCandidates = $isAdmin
            ? $this->mergeService->mergeCandidates($ticket->id)
            : collect();

        return view('feedback.show', compact(
            'ticket',
            'canReply',
            'isAdmin',
            'canDeleteTickets',
            'assignableUsers',
            'mergedTickets',
            'mergeCandidates'
        ));
    }

    public function reply(
        StoreFeedbackReplyRequest $request,
        FeedbackTicket $ticket,
        ReplyFeedbackTicket $replyFeedbackTicket
    ): RedirectResponse|JsonResponse {
        $wantsJson = $request->expectsJson() || $request->ajax();

        try {
            $result = $replyFeedbackTicket->handle(
                $request->user(),
                $ticket,
                $request->validated(),
                $request->file('attachments', [])
            );
        } catch (ValidationException $e) {
            if ($wantsJson) {
                return response()->json([
                    'success' => false,
                    'message' => collect($e->errors())->flatten()->first() ?? 'ข้อมูลไม่ถูกต้อง',
                    'errors' => $e->errors(),
                ], 422);
            }

            throw $e;
        }

        if ($wantsJson) {
            if (config('feedback.reply.fast_json_reload', true)) {
                return response()->json([
                    'success' => true,
                    'message' => 'บันทึกการอัปเดตเรียบร้อยแล้ว',
                    'reload' => true,
                ]);
            }

            return $this->jsonReplyResponse($request, $result['ticket'], $result['activity_ids_before']);
        }

        return $this->redirectAfterFormSave(
            $request,
            ['feedback.admin.index', 'feedback.show', 'feedback.mine', 'feedback.create'],
            $this->relativeRoute('feedback.show', $result['ticket']).'#reply',
            'บันทึกการอัปเดตเรียบร้อยแล้ว'
        );
    }

    public function replyCheck(Request $request, FeedbackTicket $ticket): JsonResponse
    {
        $this->authorize('view', $ticket);

        $activityCountBefore = max(0, (int) $request->query('activity_count', 0));
        $currentCount = $ticket->activities()->count();

        return response()->json([
            'saved' => $currentCount > $activityCountBefore,
            'activity_count' => $currentCount,
        ]);
    }

    protected function jsonReplyResponse(Request $request, FeedbackTicket $ticket, $activityIdsBefore): JsonResponse
    {
        $ticket->load([
            'attachments',
            User::identityEager('assignedToUser'),
            'activities' => fn ($query) => $query->with([User::identityEager(), 'attachments'])->orderBy('created_at'),
        ]);

        $idsBefore = collect($activityIdsBefore)->map(fn ($id) => (int) $id);

        $newActivities = $ticket->activities
            ->whereNotIn('id', $idsBefore)
            ->sortBy('created_at')
            ->values();

        $activitiesHtml = '';
        foreach ($newActivities as $activity) {
            $activitiesHtml .= view('feedback.partials.activity', [
                'activity' => $activity,
                'ticket' => $ticket,
            ])->render();
        }

        $lastActivity = $ticket->activities->sortByDesc('created_at')->first();
        $canReply = $request->user()->can('reply', $ticket);

        return response()->json([
            'success' => true,
            'message' => 'บันทึกการอัปเดตเรียบร้อยแล้ว',
            'activities_html' => $activitiesHtml,
            'activity_count' => $ticket->activities->count(),
            'last_activity_at' => $lastActivity?->created_at?->format('d/m/Y H:i'),
            'status' => $ticket->status,
            'ticket_status' => $ticket->status,
            'ticket_assignee' => $ticket->assigned_to ?? '',
            'status_label' => FeedbackTicket::statusLabel($ticket->status),
            'status_html' => view('feedback.partials.status-badge', compact('ticket'))->render(),
            'sidebar_border' => match ($ticket->status) {
                'pending' => 'border-l-amber-400',
                'in_progress' => 'border-l-blue-500',
                'resolved' => 'border-l-emerald-500',
                'closed' => 'border-l-gray-400',
                default => 'border-l-transparent',
            },
            'can_reply' => $canReply,
            'remaining_attachments' => max(0, 5 - $ticket->attachments->count()),
            'assignee_html' => view('feedback.partials.assignee-sidebar', compact('ticket'))->render(),
        ]);
    }

    public function downloadAttachment(Request $request, FeedbackTicketAttachment $attachment)
    {
        $attachment->load('ticket');
        $this->authorize('view', $attachment->ticket);

        if (! Storage::disk($attachment->disk)->exists($attachment->path)) {
            abort(404);
        }

        return Storage::disk($attachment->disk)->download(
            $attachment->path,
            $attachment->original_name
        );
    }

    public function destroyAttachment(Request $request, FeedbackTicketAttachment $attachment)
    {
        $this->authorize('delete', $attachment);

        if ($attachment->disk && $attachment->path) {
            Storage::disk($attachment->disk)->delete($attachment->path);
        }
        $attachment->delete();

        return back()->with('success', 'ลบไฟล์แนบแล้ว');
    }

    public function close(Request $request, FeedbackTicket $ticket): RedirectResponse
    {
        $this->authorize('close', $ticket);

        $user = $request->user();
        $statusFrom = $ticket->status;

        DB::transaction(function () use ($ticket, $user, $statusFrom) {
            $ticket->update([
                'status' => FeedbackTicket::STATUS_CLOSED,
                'updated_by' => $user->id,
            ]);
            $this->activityService->logStatusChange(
                $ticket,
                $user,
                $statusFrom,
                FeedbackTicket::STATUS_CLOSED
            );
        });

        $this->notificationService->statusChanged(
            $ticket->fresh(),
            $user,
            $statusFrom,
            FeedbackTicket::STATUS_CLOSED
        );

        return $this->redirectBackOrTo(
            $request,
            ['feedback.admin.index', 'feedback.show'],
            $this->relativeRoute('feedback.admin.index', $this->feedbackAdminIndexQuery($request)),
            'ปิดเคส #'.$ticket->id.' แล้ว — ข้อมูลยังอยู่ในระบบ'
        );
    }

    public function destroyBulk(BulkDeleteFeedbackTicketsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $tickets = FeedbackTicket::query()
            ->whereIn('id', $validated['ticket_ids'])
            ->withCount('mergedTickets')
            ->get();

        $deletedIds = [];
        $blockedIds = [];

        DB::transaction(function () use ($tickets, $request, &$deletedIds, &$blockedIds) {
            foreach ($tickets as $ticket) {
                if (! $request->user()->can('delete', $ticket)) {
                    continue;
                }

                if ($ticket->merged_tickets_count > 0) {
                    $blockedIds[] = $ticket->id;

                    continue;
                }

                $ticket->delete();
                $deletedIds[] = $ticket->id;
            }
        });

        if ($deletedIds === [] && $blockedIds !== []) {
            return $this->redirectToFeedbackAdminList(
                $request,
                'error',
                'ไม่สามารถลบได้ — เคส #'.implode(', #', $blockedIds).' มีเคสที่ถูกรวมเข้ามา กรุณาลบเคสย่อยก่อน'
            );
        }

        if ($deletedIds === []) {
            return $this->redirectToFeedbackAdminList($request, 'error', 'ไม่มีรายการที่ลบได้');
        }

        $message = 'ลบคำขอ #'.implode(', #', $deletedIds).' แล้ว ('.count($deletedIds).' รายการ)';
        if ($blockedIds !== []) {
            $message .= ' — ข้าม #'.implode(', #', $blockedIds).' (มีเคสที่ถูกรวมเข้ามา)';
        }

        return $this->redirectToFeedbackAdminList($request, 'success', $message);
    }

    public function destroy(Request $request, FeedbackTicket $ticket): RedirectResponse
    {
        $this->authorize('delete', $ticket);

        if ($ticket->mergedTickets()->exists()) {
            return $this->redirectToFeedbackAdminList(
                $request,
                'error',
                'ไม่สามารถลบได้ — มีเคสที่ถูกรวมเข้ามา กรุณาแยกหรือลบเคสย่อยก่อน'
            );
        }

        $ticketId = $ticket->id;

        DB::transaction(fn () => $ticket->delete());

        return $this->redirectToFeedbackAdminList(
            $request,
            'success',
            'ลบคำขอ #'.$ticketId.' แล้ว'
        );
    }

    public function adminIndex(Request $request)
    {
        $this->authorize('viewAny', FeedbackTicket::class);

        $query = FeedbackTicket::query()->with([User::identityEager(), 'logDedupe'])->orderByDesc('created_at');

        if (! $request->boolean('show_merged')) {
            $query->whereNull('merged_into_id');
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $tickets = $query->paginate(20)->withQueryString();

        $statusCounts = FeedbackTicket::query()
            ->whereNull('merged_into_id')
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $canDeleteTickets = $request->user()->canDeleteFeedbackTickets();

        return view('feedback.admin-index', compact('tickets', 'statusCounts', 'canDeleteTickets'));
    }

    public function merge(MergeFeedbackTicketsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $primary = FeedbackTicket::query()->findOrFail((int) $validated['primary_id']);

        try {
            $result = $this->mergeService->merge(
                $request->user(),
                $primary,
                $validated['ticket_ids']
            );
        } catch (ValidationException $e) {
            return redirect()
                ->to($this->relativeRoute('feedback.admin.index', $this->feedbackAdminIndexQuery($request)))
                ->withInput()
                ->withErrors($e->errors());
        }

        $ids = implode(', #', $result['merged_ids']);
        $message = 'รวมคำขอ #'.$ids.' เข้าเคสหลัก #'.$result['primary']->id.' เรียบร้อยแล้ว';
        $moduleRoutes = ['feedback.admin.index', 'feedback.show', 'feedback.mine'];

        $returnTo = $request->input('return_to');
        if (is_string($returnTo) && $returnTo !== '' && $this->isSafeModuleReturnUrl($returnTo, $moduleRoutes)) {
            return $this->redirectToRelative($this->relativeApplicationUrl($returnTo), 'success', $message);
        }

        // รวมจากหน้ารายละเอียดเคสหลัก — กลับไปเคสหลักให้เห็น timeline ที่รวมแล้ว
        if ((int) $request->input('primary_id') === (int) $result['primary']->id
            && count($result['merged_ids']) === 1) {
            return $this->redirectToRelative(
                $this->relativeRoute('feedback.show', $result['primary']),
                'success',
                $message
            );
        }

        return $this->redirectToRelative(
            $this->relativeRoute('feedback.admin.index', $this->feedbackAdminIndexQuery($request)),
            'success',
            $message
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function feedbackAdminIndexQuery(Request $request): array
    {
        $fromRequest = array_filter([
            'status' => $request->input('status'),
            'show_merged' => $request->boolean('show_merged') ? '1' : null,
            'page' => $request->input('page'),
        ], static fn ($v) => $v !== null && $v !== '');

        if ($fromRequest !== []) {
            return $fromRequest;
        }

        $returnTo = $request->input('return_to');
        if (! is_string($returnTo) || $returnTo === '') {
            return [];
        }

        $queryString = parse_url($returnTo, PHP_URL_QUERY);
        if (! is_string($queryString) || $queryString === '') {
            return [];
        }

        parse_str($queryString, $params);

        return array_filter([
            'status' => $params['status'] ?? null,
            'show_merged' => ! empty($params['show_merged']) ? '1' : null,
            'page' => $params['page'] ?? null,
        ], static fn ($v) => $v !== null && $v !== '');
    }

    private function redirectToFeedbackAdminList(
        Request $request,
        string $flashKey,
        string $message
    ): RedirectResponse {
        return $this->redirectBackOrTo(
            $request,
            ['feedback.admin.index', 'feedback.show', 'feedback.mine'],
            $this->relativeRoute('feedback.admin.index', $this->feedbackAdminIndexQuery($request)),
            $message,
            $flashKey
        );
    }

    public function adminEdit(Request $request, FeedbackTicket $ticket)
    {
        $this->authorize('update', $ticket);

        return redirect()->to($this->relativeRoute('feedback.show', $ticket).'#reply');
    }

    public function adminUpdate(
        StoreFeedbackReplyRequest $request,
        FeedbackTicket $ticket,
        ReplyFeedbackTicket $replyFeedbackTicket
    ): RedirectResponse|JsonResponse {
        return $this->reply($request, $ticket, $replyFeedbackTicket);
    }

    protected function prepareTicketForDisplay(FeedbackTicket $ticket): void
    {
        $ticket->load(['attachments', 'activities.attachments']);

        if ($ticket->activities->isEmpty()) {
            $this->activityService->backfillLegacyTimeline($ticket);
            $ticket->unsetRelation('activities');
            $ticket->load(['activities.attachments']);
        }

        $ticket->loadDisplayUsers();
    }
}
