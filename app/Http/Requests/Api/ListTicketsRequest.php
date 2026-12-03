<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filters for the integration ticket list. The key's scope is checked by
 * the api.scope middleware before this runs.
 */
class ListTicketsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'in:open,pending,resolved,closed'],
            'priority' => ['nullable', 'string', 'exists:priorities,slug'],
            'application' => ['nullable', 'string', 'exists:applications,slug'],
            'sla' => ['nullable', 'in:at-risk'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
