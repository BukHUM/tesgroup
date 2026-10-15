<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\FeedbackTicket;
use Illuminate\Foundation\Http\FormRequest;

final class MergeFeedbackTicketsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('merge', FeedbackTicket::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'primary_id' => ['required', 'integer', 'exists:tb_feedback_tickets,id'],
            'ticket_ids' => ['required', 'array', 'min:1'],
            'ticket_ids.*' => ['integer', 'distinct', 'exists:tb_feedback_tickets,id'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'primary_id.required' => 'กรุณาเลือกเคสหลัก',
            'ticket_ids.required' => 'กรุณาเลือกเคสที่จะรวม',
            'ticket_ids.min' => 'กรุณาเลือกเคสที่จะรวมอย่างน้อย 1 รายการ',
        ];
    }
}
