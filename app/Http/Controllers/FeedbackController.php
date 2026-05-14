<?php

namespace App\Http\Controllers;

use App\Models\FeedbackTicket;
use App\Models\FeedbackTicketAttachment;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FeedbackController extends Controller
{
    use AuthorizesRequests;

    public function create(Request $request)
    {
        return view('feedback.create', [
            'pageUrl' => $request->query('url', url()->previous()),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate(array_merge([
            'type' => 'required|in:bug,feature',
            'subject' => 'required|string|max:255',
            'body' => 'required|string|max:10000',
            'priority' => 'nullable|in:low,normal,high',
            'page_url' => 'nullable|string|max:500',
        ], $this->attachmentValidationRules(null)), [
            'type.required' => 'กรุณาเลือกประเภท',
            'subject.required' => 'กรุณากรอกหัวข้อ',
            'body.required' => 'กรุณากรอกรายละเอียด',
            'attachments.max' => 'แนบได้ไม่เกิน 5 ไฟล์ต่อคำขอ',
            'attachments.*.mimes' => 'ไฟล์ต้องเป็นรูป (JPEG, PNG, GIF, WebP) หรือ PDF',
            'attachments.*.max' => 'แต่ละไฟล์ต้องไม่เกิน 5 MB',
        ]);

        $ticket = null;

        DB::transaction(function () use ($request, $validated, &$ticket) {
            $ticket = FeedbackTicket::create([
                'user_id' => $request->user()->id,
                'type' => $validated['type'],
                'subject' => $validated['subject'],
                'body' => $validated['body'],
                'status' => FeedbackTicket::STATUS_PENDING,
                'page_url' => $validated['page_url'] ?? null,
                'priority' => $validated['priority'] ?? 'normal',
            ]);

            $this->persistUploadedFiles($ticket, $request->file('attachments', []));
        });

        return redirect()
            ->route('feedback.show', $ticket)
            ->with('success', 'ส่งคำขอเรียบร้อยแล้ว คุณสามารถติดตามสถานะได้จากเมนู “คำขอของฉัน”');
    }

    public function mine(Request $request)
    {
        $tickets = FeedbackTicket::query()
            ->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->paginate(15);

        return view('feedback.mine', compact('tickets'));
    }

    public function show(Request $request, FeedbackTicket $ticket)
    {
        $this->authorize('view', $ticket);

        $ticket->load(['user', 'updatedByUser', 'attachments']);

        return view('feedback.show', compact('ticket'));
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

    public function adminIndex(Request $request)
    {
        $this->authorize('viewAny', FeedbackTicket::class);

        $query = FeedbackTicket::query()->with('user')->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $tickets = $query->paginate(20)->withQueryString();

        return view('feedback.admin-index', compact('tickets'));
    }

    public function adminEdit(Request $request, FeedbackTicket $ticket)
    {
        $this->authorize('update', $ticket);

        $ticket->load(['user', 'attachments']);

        return view('feedback.admin-edit', compact('ticket'));
    }

    public function adminUpdate(Request $request, FeedbackTicket $ticket)
    {
        $this->authorize('update', $ticket);

        $validated = $request->validate(array_merge([
            'status' => 'required|in:pending,in_progress,closed',
            'admin_note' => 'nullable|string|max:5000',
        ], $this->attachmentValidationRules($ticket)), [
            'status.required' => 'กรุณาเลือกสถานะ',
            'attachments.max' => 'แนบได้ไม่เกิน 5 ไฟล์ต่อคำขอ (รวมไฟล์เดิม)',
            'attachments.*.mimes' => 'ไฟล์ต้องเป็นรูป (JPEG, PNG, GIF, WebP) หรือ PDF',
            'attachments.*.max' => 'แต่ละไฟล์ต้องไม่เกิน 5 MB',
        ]);

        DB::transaction(function () use ($request, $validated, $ticket) {
            $ticket->update([
                'status' => $validated['status'],
                'admin_note' => $validated['admin_note'] ?? null,
                'updated_by' => $request->user()->id,
            ]);

            $this->persistUploadedFiles($ticket, $request->file('attachments', []));
        });

        return redirect()
            ->route('feedback.admin.index')
            ->with('success', 'อัปเดตคำขอ #' . $ticket->id . ' เรียบร้อยแล้ว');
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
            'attachments.*' => ['file', 'mimes:jpeg,jpg,png,gif,webp,pdf', 'max:5120'],
        ];
    }

    /**
     * @param  array<int, UploadedFile|null>  $files
     */
    protected function persistUploadedFiles(FeedbackTicket $ticket, array $files): void
    {
        foreach ($files as $file) {
            if (! $file instanceof UploadedFile || ! $file->isValid()) {
                continue;
            }
            $path = $file->store('feedback/'.$ticket->id, 'public');
            FeedbackTicketAttachment::create([
                'feedback_ticket_id' => $ticket->id,
                'disk' => 'public',
                'path' => $path,
                'original_name' => Str::limit(basename($file->getClientOriginalName()), 200, ''),
                'mime_type' => $file->getMimeType(),
                'size_bytes' => $file->getSize(),
            ]);
        }
    }
}
