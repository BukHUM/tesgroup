<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesSettingsAccess;
use Illuminate\Foundation\Http\FormRequest;

final class UpdateNotificationRulesRequest extends FormRequest
{
    use AuthorizesSettingsAccess;

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'rules' => ['required', 'array'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rules.required' => 'ข้อมูลกฎไม่ถูกต้อง',
            'rules.array' => 'ข้อมูลกฎไม่ถูกต้อง',
        ];
    }

    /**
     * Normalize checkbox "enabled" flags the way the controller used to.
     *
     * @return array<string, mixed>
     */
    public function rulesPayload(): array
    {
        $input = $this->input('rules', []);
        if (! is_array($input)) {
            return [];
        }

        foreach ($input as $eventKey => $channels) {
            if (! is_array($channels)) {
                continue;
            }
            foreach ($channels as $channel => $row) {
                if (is_array($row)) {
                    $input[$eventKey][$channel]['enabled'] = isset($row['enabled']);
                }
            }
        }

        return $input;
    }
}
