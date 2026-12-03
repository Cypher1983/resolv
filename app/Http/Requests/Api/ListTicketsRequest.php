<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filters for the integration ticket list. status, priority and application
 * take comma-separated lists. The key's scope is checked by the api.scope
 * middleware before this runs.
 */
class ListTicketsRequest extends FormRequest
{
    private const LIST_FILTERS = ['status', 'priority', 'application'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (self::LIST_FILTERS as $filter) {
            if (is_string($this->input($filter))) {
                $this->merge([$filter => array_values(array_filter(array_map('trim', explode(',', $this->input($filter)))))]);
            }
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'array'],
            'status.*' => ['in:open,pending,resolved,closed'],
            'priority' => ['nullable', 'array'],
            'priority.*' => ['string', 'exists:priorities,slug'],
            'application' => ['nullable', 'array'],
            'application.*' => ['string', 'exists:applications,slug'],
            'sla' => ['nullable', 'in:at-risk,breached'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
