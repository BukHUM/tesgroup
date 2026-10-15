<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class BulkDeleteFeedbackTicketsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canDeleteFeedbackTickets() ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ticket_ids' => ['required', 'array', 'min:1'],
            'ticket_ids.*' => ['integer', 'distinct', 'exists:tb_feedback_tickets,id'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ticket_ids.required' => 'กรุณาเลือกคำขอที่จะลบ',
            'ticket_ids.min' => 'กรุณาเลือกคำขอที่จะลบอย่างน้อย 1 รายการ',
        ];
    }
}
