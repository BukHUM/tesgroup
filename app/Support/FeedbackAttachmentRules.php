<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\FeedbackTicket;

final class FeedbackAttachmentRules
{
    /**
     * @return array<string, mixed>
     */
    public static function forTicket(?FeedbackTicket $ticket = null): array
    {
        if ($ticket === null) {
            $existing = 0;
        } elseif ($ticket->relationLoaded('attachments')) {
            $existing = $ticket->attachments->count();
        } else {
            $existing = $ticket->attachments()->count();
        }

        $remaining = max(0, 5 - $existing);

        return [
            'attachments' => ['nullable', 'array', 'max:'.$remaining],
            'attachments.*' => ['file', 'mimes:jpeg,jpg,png,gif,webp,pdf', 'max:15360'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            'attachments.max' => 'แนบได้ไม่เกิน 5 ไฟล์ต่อคำขอ',
            'attachments.*.mimes' => 'ไฟล์ต้องเป็นรูป (JPEG, PNG, GIF, WebP) หรือ PDF',
            'attachments.*.max' => 'แต่ละไฟล์ต้องไม่เกิน 5 MB',
        ];
    }
}
