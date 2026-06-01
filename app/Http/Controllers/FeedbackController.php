<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\RedirectsToListIndex;
use App\Jobs\SendFeedbackReplyNotificationsJob;
use App\Jobs\SendFeedbackStoreNotificationsJob;
use App\Models\FeedbackTicket;
use App\Models\FeedbackTicketActivity;
use App\Models\FeedbackTicketAttachment;
use App\Models\User;
use App\Services\FeedbackAttachmentProcessor;
use App\Services\FeedbackNotificationService;
use App\Services\FeedbackTicketActivityService;
use App\Services\FeedbackTicketMergeService;
use App\Services\FeedbackTicketStaffService;
use App\Services\FeedbackTicketSubmissionGuard;
use App\Support\FeedbackAttachmentFilename;
use App\Support\FeedbackHtml;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class FeedbackController extends Controller
{
    use AuthorizesRequests;
    use RedirectsToListIndex;

    public function __construct(
        protected FeedbackTicketActivityService $activityService,
        protected FeedbackAttachmentProcessor $attachmentProcessor,
        protected FeedbackNotificationService $notificationService,
        protected FeedbackTicketStaffService $staffService,
        protected FeedbackTicketMergeService $mergeService,
        protected FeedbackTicketSubmissionGuard $submissionGuard,
    ) {}

    public function create()
    {
        return view('feedback.create');
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $wantsJson = $request->expectsJson() || $request->ajax();

        $request->merge([
            'body' => FeedbackHtml::stripEmbeddedImages((string) $request->input('body', '')),
        ]);

        $validated = $request->validate(array_merge([
            'type' => 'required|in:bug,feature',
            'subject' => 'required|string|max:255',
            'body' => 'required|string|max:10000',
            'priority' => 'nullable|in:low,normal,high',
        ], $this->attachmentValidationRules(null)), [
            'type.required' => 'กรุณาเลือกประเภท',
            'subject.required' => 'กรุณากรอกหัวข้อ',
            'body.required' => 'กรุณากรอกรายละเอียด',
            'body.max' => 'รายละเอียดยาวเกินไป — กรุณาแนบรูปเป็นสื่นไฟล์แทนการวางใน editor',
            'attachments.max' => 'แนบได้ไม่เกิน 5 ไฟล์ต่อคำขอ',
            'attachments.*.mimes' => 'ไฟล์ต้องเป็นรูป (JPEG, PNG, GIF, WebP) หรือ PDF',
            'attachments.*.max' => 'แต่ละไฟล์ต้องไม่เกิน 5 MB',
        ]);

        $body = FeedbackHtml::sanitize($validated['body']);
        if (FeedbackHtml::plainTextLength($body) < 1) {
            throw ValidationException::withMessages([
                'body' => ['กรุณากรอกรายละเอียด'],
            ]);
        }

        $actor = $request->user();
        $lock = $this->submissionGuard->acquireStoreLock(
            (int) $actor->id,
            $validated['type'],
            $validated['subject'],
            $body
        );

        $lock->block($this->submissionGuard->lockSeconds());

        try {
            $existing = $this->submissionGuard->findRecentDuplicate(
                (int) $actor->id,
                $validated['type'],
                $validated['subject'],
                $body
            );

            if ($existing) {
                if ($wantsJson) {
                    return response()->json([
                        'success' => true,
                        'redirect' => route('feedback.show', $existing, false),
                        'message' => 'พบคำขอเดียวกันที่เพิ่งส่งไปแล้ว (#'.$existing->id.') — ไม่ได้สร้างเคสซ้ำ',
                    ]);
                }

                return redirect()
                    ->route('feedback.show', $existing)
                    ->with(
                        'info',
                        'พบคำขอเดียวกันที่เพิ่งส่งไปแล้ว (#'.$existing->id.') — ไม่ได้สร้างเคสซ้ำ'
                    );
            }

            $ticket = null;

            DB::transaction(function () use ($request, $validated, $body, $actor, &$ticket) {
                $ticket = FeedbackTicket::create([
                    'user_id' => $actor->id,
                    'type' => $validated['type'],
                    'subject' => $validated['subject'],
                    'body' => $body,
                    'status' => FeedbackTicket::STATUS_PENDING,
                    'priority' => $validated['priority'] ?? 'normal',
                ]);

                $createdActivity = $this->activityService->logCreated($ticket);
                $this->persistUploadedFiles($ticket, $request->file('attachments', []), $actor, $createdActivity);
            });

            $this->dispatchStoreNotifications($ticket, $actor);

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
        } finally {
            $lock->release();
        }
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
            ? $ticket->mergedTickets()->with('user')->get()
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

    public function reply(Request $request, FeedbackTicket $ticket): RedirectResponse|JsonResponse
    {
        $this->authorize('reply', $ticket);

        $wantsJson = $request->expectsJson() || $request->ajax();
        $isAdmin = $request->user()->canManageFeedbackTickets();

        $rules = [
            'message' => 'nullable|string|max:5000',
        ];

        if ($isAdmin) {
            $rules['status'] = 'nullable|in:'.implode(',', FeedbackTicket::statusKeys());
            $rules['assigned_to'] = 'nullable|integer';
        }

        try {
            $validated = $request->validate(array_merge(
                $rules,
                $this->attachmentValidationRules($ticket)
            ), [
                'message.max' => 'ข้อความยาวเกินไป',
                'attachments.max' => 'แนบได้ไม่เกิน 5 ไฟล์ต่อคำขอ (รวมไฟล์เดิม)',
                'attachments.*.mimes' => 'ไฟล์ต้องเป็นรูป (JPEG, PNG, GIF, WebP) หรือ PDF',
                'attachments.*.max' => 'แต่ละไฟล์ต้องไม่เกิน 5 MB',
            ]);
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

        $message = trim($validated['message'] ?? '');
        $hasFiles = count(array_filter($request->file('attachments', []))) > 0;

        $submittedStatus = $isAdmin ? ($request->input('status') ?: null) : null;
        $statusWillChange = $submittedStatus && $submittedStatus !== $ticket->status;
        $newStatus = $statusWillChange ? $submittedStatus : null;

        $newAssignee = null;
        $assignmentChanged = false;
        if ($isAdmin && $request->filled('assigned_to')) {
            $newAssignee = (int) $request->input('assigned_to');
            if (! $this->staffService->isAssignableUser($newAssignee)) {
                throw ValidationException::withMessages([
                    'assigned_to' => ['ผู้รับมอบหมายต้องมีสิทธิ์จัดการคำขอ'],
                ]);
            }
            $assignmentChanged = (int) ($ticket->assigned_to ?? 0) !== $newAssignee;
        }

        if ($message === '' && ! $statusWillChange && ! $hasFiles && ! $assignmentChanged) {
            if ($wantsJson) {
                return response()->json([
                    'success' => false,
                    'message' => 'กรุณาพิมพ์ข้อความ เปลี่ยนสถานะ มอบหมาย หรือแนบไฟล์',
                    'errors' => ['message' => ['กรุณาพิมพ์ข้อความ เปลี่ยนสถานะ มอบหมาย หรือแนบไฟล์']],
                ], 422);
            }

            return back()
                ->withInput()
                ->withErrors(['message' => 'กรุณาพิมพ์ข้อความ เปลี่ยนสถานะ มอบหมาย หรือแนบไฟล์']);
        }

        $activityIdsBefore = $ticket->activities()->pluck('id');
        $user = $request->user();
        $statusFrom = $ticket->status;
        $statusChanged = false;
        $assignFrom = $ticket->assigned_to ? (int) $ticket->assigned_to : null;
        $attachmentFiles = $request->file('attachments', []);

        DB::transaction(function () use ($ticket, $message, $newStatus, $hasFiles, $user, &$statusChanged, $assignmentChanged, $newAssignee, $assignFrom, $attachmentFiles) {
            $commentActivity = null;

            if ($newStatus && $newStatus !== $ticket->status) {
                $from = $ticket->status;
                $ticket->update([
                    'status' => $newStatus,
                    'updated_by' => $user->id,
                ]);
                $this->activityService->logStatusChange($ticket, $user, $from, $newStatus);
                $statusChanged = true;
            }

            if ($message !== '') {
                $commentActivity = $this->activityService->logComment($ticket, $user, $message);
                if ($user->canManageFeedbackTickets()) {
                    $ticket->update([
                        'admin_note' => $message,
                        'updated_by' => $user->id,
                    ]);
                }
            }

            if ($hasFiles) {
                if (! $commentActivity) {
                    $commentActivity = $this->activityService->logComment($ticket, $user, '');
                }
                $this->persistUploadedFiles(
                    $ticket,
                    $attachmentFiles,
                    $user,
                    $commentActivity
                );
            }

            if ($assignmentChanged) {
                $ticket->update([
                    'assigned_to' => $newAssignee,
                    'updated_by' => $user->id,
                ]);
                $this->activityService->logAssigned($ticket, $user, $assignFrom, $newAssignee);
            }

            if (! $message && ! $newStatus && ! $hasFiles && ! $assignmentChanged) {
                $ticket->touch();
                $ticket->update(['updated_by' => $user->id]);
            }
        });

        $ticket->refresh();

        $hadReply = $message !== '' || $hasFiles;
        $this->dispatchReplyNotifications(
            $ticket,
            $user,
            $assignmentChanged,
            $assignFrom,
            $newAssignee,
            $statusChanged,
            $newStatus,
            $statusFrom,
            $hadReply,
            $isAdmin,
            $message,
            $hasFiles,
        );

        if ($wantsJson) {
            if (config('feedback.reply.fast_json_reload', true)) {
                return response()->json([
                    'success' => true,
                    'message' => 'บันทึกการอัปเดตเรียบร้อยแล้ว',
                    'reload' => true,
                ]);
            }

            return $this->jsonReplyResponse($request, $ticket, $activityIdsBefore);
        }

        return $this->redirectAfterFormSave(
            $request,
            ['feedback.admin.index', 'feedback.show', 'feedback.mine', 'feedback.create'],
            $this->relativeRoute('feedback.show', $ticket).'#reply',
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

    /**
     * แจ้งเตือนหลังสร้างเคส — รันใน request (ไม่ใช้ defer/afterResponse)
     * บน staging fastcgi_finish_request มักทำให้ defer ไม่รัน → ไม่มีกระดิ่ง/อีเมล/log
     */
    protected function dispatchStoreNotifications(FeedbackTicket $ticket, User $actor): void
    {
        try {
            app()->instance('notifications.after_response', true);

            (new SendFeedbackStoreNotificationsJob($ticket->id, $actor->id))
                ->handle(app(FeedbackNotificationService::class));

            Log::info('Feedback store notifications dispatched', [
                'ticket_id' => $ticket->id,
                'actor_id' => $actor->id,
            ]);
        } catch (\Throwable $e) {
            Log::error('Feedback store notifications failed', [
                'ticket_id' => $ticket->id,
                'actor_id' => $actor->id,
                'message' => $e->getMessage(),
            ]);
        } finally {
            app()->forgetInstance('notifications.after_response');
        }
    }

    protected function dispatchReplyNotifications(
        FeedbackTicket $ticket,
        User $user,
        bool $assignmentChanged,
        ?int $assignFrom,
        ?int $newAssignee,
        bool $statusChanged,
        ?string $newStatus,
        string $statusFrom,
        bool $hadReply,
        bool $isAdmin,
        string $message,
        bool $hasFiles,
    ): void {
        if (! $assignmentChanged && ! ($statusChanged && $newStatus) && ! $hadReply) {
            return;
        }

        $job = new SendFeedbackReplyNotificationsJob(
            $ticket->id,
            $user->id,
            $assignmentChanged,
            $assignFrom,
            $newAssignee,
            $statusChanged,
            $newStatus,
            $statusFrom,
            $hadReply,
            $isAdmin,
            $message,
            $hasFiles,
        );

        try {
            app()->instance('notifications.after_response', true);
            $job->handle(app(FeedbackNotificationService::class));
            Log::info('Feedback reply notifications dispatched', [
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
            ]);
        } catch (\Throwable $e) {
            Log::error('Feedback reply notifications failed', [
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'message' => $e->getMessage(),
            ]);
        } finally {
            app()->forgetInstance('notifications.after_response');
        }
    }

    protected function jsonReplyResponse(Request $request, FeedbackTicket $ticket, $activityIdsBefore): JsonResponse
    {
        $ticket->load([
            'attachments',
            'assignedToUser',
            'activities' => fn ($query) => $query->with(['user', 'attachments'])->orderBy('created_at'),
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

    public function destroyBulk(Request $request): RedirectResponse
    {
        if (! $request->user()->canDeleteFeedbackTickets()) {
            abort(403);
        }

        $validated = $request->validate([
            'ticket_ids' => 'required|array|min:1',
            'ticket_ids.*' => 'integer|distinct|exists:tb_feedback_tickets,id',
        ], [
            'ticket_ids.required' => 'กรุณาเลือกคำขอที่จะลบ',
            'ticket_ids.min' => 'กรุณาเลือกคำขอที่จะลบอย่างน้อย 1 รายการ',
        ]);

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

        $query = FeedbackTicket::query()->with(['user', 'logDedupe'])->orderByDesc('created_at');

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

    public function merge(Request $request): RedirectResponse
    {
        $this->authorize('merge', FeedbackTicket::class);

        $validated = $request->validate([
            'primary_id' => 'required|integer|exists:tb_feedback_tickets,id',
            'ticket_ids' => 'required|array|min:1',
            'ticket_ids.*' => 'integer|distinct|exists:tb_feedback_tickets,id',
        ], [
            'primary_id.required' => 'กรุณาเลือกเคสหลัก',
            'ticket_ids.required' => 'กรุณาเลือกเคสที่จะรวม',
            'ticket_ids.min' => 'กรุณาเลือกเคสที่จะรวมอย่างน้อย 1 รายการ',
        ]);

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

    public function adminUpdate(Request $request, FeedbackTicket $ticket)
    {
        return $this->reply($request, $ticket);
    }

    /**
     * @return array<string, mixed>
     */
    protected function attachmentValidationRules(?FeedbackTicket $ticket): array
    {
        $existing = $ticket ? $ticket->attachments()->count() : 0;
        $remaining = max(0, 5 - $existing);

        return [
            'attachments' => ['nullable', 'array', 'max:'.$remaining],
            'attachments.*' => ['file', 'mimes:jpeg,jpg,png,gif,webp,pdf', 'max:15360'],
        ];
    }

    /**
     * @param  array<int, UploadedFile|null>  $files
     */
    protected function persistUploadedFiles(
        FeedbackTicket $ticket,
        array $files,
        $user,
        ?FeedbackTicketActivity $activity = null
    ): void {
        $sequence = $ticket->attachments()->count();

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }

            try {
                $processed = $this->attachmentProcessor->process($file);
            } catch (\RuntimeException $e) {
                throw ValidationException::withMessages([
                    'attachments' => [$e->getMessage()],
                ]);
            }

            $sequence++;
            $storedName = FeedbackAttachmentFilename::make(
                (int) $ticket->id,
                $sequence,
                $processed['extension']
            );
            $path = 'feedback/'.$ticket->id.'/'.$storedName;
            Storage::disk('public')->put($path, $processed['contents']);

            $attachment = FeedbackTicketAttachment::create([
                'feedback_ticket_id' => $ticket->id,
                'feedback_ticket_activity_id' => $activity?->id,
                'disk' => 'public',
                'path' => $path,
                'original_name' => $storedName,
                'mime_type' => $processed['mime_type'],
                'size_bytes' => strlen($processed['contents']),
            ]);

            if (! $activity) {
                $this->activityService->logAttachmentAdded($ticket, $user, $attachment);
            }
        }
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
