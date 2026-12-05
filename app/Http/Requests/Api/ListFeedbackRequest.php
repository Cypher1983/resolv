<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filters for the integration feedback list. application takes a
 * comma-separated list. The key's scope is checked by the api.scope
 * middleware before this runs.
 */
class ListFeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('application'))) {
            $this->merge(['application' => array_values(array_filter(array_map('trim', explode(',', $this->input('application')))))]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'application' => ['nullable', 'array'],
            'application.*' => ['string', 'exists:applications,slug'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
