<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Filters for the integration ticket activity feed. since may go back at most
 * 24 hours; application takes a comma-separated list. The key's scope is
 * checked by the api.scope middleware before this runs.
 */
class ListTicketActivityRequest extends FormRequest
{
    public const MAX_HOURS = 24;

    public const MAX_LIMIT = 100;

    /** Allowance for a caller whose clock runs a little behind Resolv's. */
    private const CLOCK_SLACK_MINUTES = 5;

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
            'since' => ['nullable', 'date', 'after_or_equal:'.now()->subHours(self::MAX_HOURS)->subMinutes(self::CLOCK_SLACK_MINUTES)->toIso8601String()],
            'application' => ['nullable', 'array'],
            'application.*' => ['string', 'exists:applications,slug'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_LIMIT],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'since.after_or_equal' => 'since can go back at most '.self::MAX_HOURS.' hours.',
        ];
    }
}
