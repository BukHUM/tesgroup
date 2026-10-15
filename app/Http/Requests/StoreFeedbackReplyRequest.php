<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Models\FeedbackTicket;
use App\Support\FeedbackAttachmentRules;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

final class StoreFeedbackReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ticket = $this->routeTicket();

        return $ticket instanceof FeedbackTicket
            && ($this->user()?->can('reply', $ticket) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $ticket = $this->routeTicket();
        $rules = [
            'message' => ['nullable', 'string', 'max:5000'],
        ];

        if ($this->user()?->canManageFeedbackTickets()) {
            $rules['status'] = ['nullable', Rule::in(FeedbackTicket::statusKeys())];
            $rules['assigned_to'] = ['nullable', 'integer'];
        }

        return array_merge(
            $rules,
            FeedbackAttachmentRules::forTicket($ticket instanceof FeedbackTicket ? $ticket : null)
        );
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return array_merge([
            'message.max' => 'ข้อความยาวเกินไป',
            'attachments.max' => 'แนบได้ไม่เกิน 5 ไฟล์ต่อคำขอ (รวมไฟล์เดิม)',
        ], FeedbackAttachmentRules::messages());
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson() || $this->ajax()) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => collect($validator->errors())->flatten()->first() ?? 'ข้อมูลไม่ถูกต้อง',
                'errors' => $validator->errors(),
            ], 422));
        }

        parent::failedValidation($validator);
    }

    private function routeTicket(): ?FeedbackTicket
    {
        $ticket = $this->route('ticket') ?? $this->route('feedback_ticket') ?? $this->route('feedbackTicket');

        return $ticket instanceof FeedbackTicket ? $ticket : null;
    }
}
