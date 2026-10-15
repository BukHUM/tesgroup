<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\FeedbackAttachmentRules;
use App\Support\FeedbackHtml;
use Illuminate\Foundation\Http\FormRequest;

final class StoreFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'body' => FeedbackHtml::stripEmbeddedImages((string) $this->input('body', '')),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return array_merge([
            'type' => ['required', 'in:bug,feature'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:10000'],
            'priority' => ['nullable', 'in:low,normal,high'],
        ], FeedbackAttachmentRules::forTicket(null));
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return array_merge([
            'type.required' => 'กรุณาเลือกประเภท',
            'subject.required' => 'กรุณากรอกหัวข้อ',
            'body.required' => 'กรุณากรอกรายละเอียด',
            'body.max' => 'รายละเอียดยาวเกินไป — กรุณาแนบรูปเป็นสื่นไฟล์แทนการวางใน editor',
        ], FeedbackAttachmentRules::messages());
    }

    public function sanitizedBody(): string
    {
        return FeedbackHtml::sanitize((string) $this->validated('body'));
    }
}
