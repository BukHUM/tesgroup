<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Support\Navigation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateSidebarPreferenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            // Accordion sidebar: at most one top-level group expanded.
            'expanded' => ['present', 'array', 'max:1'],
            'expanded.*' => ['string', 'distinct', Rule::in(Navigation::groupKeys())],
            'collapsed' => ['required', 'boolean'],
        ];
    }

    /** @return array{expanded: list<string>, collapsed: bool} */
    public function preference(): array
    {
        return [
            'expanded' => array_values($this->validated('expanded')),
            'collapsed' => $this->boolean('collapsed'),
        ];
    }
}
