<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * An event an integration reports on a ticket, e.g. WatchTowerX saying the
 * system recovered. The key's tickets:write scope is checked by api.scope.
 */
class StoreTicketEventRequest extends FormRequest
{
    public const TYPES = ['recovered', 'update'];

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
            'type' => ['required', 'in:'.implode(',', self::TYPES)],
            'message' => ['required', 'string', 'max:5000'],
            'occurred_at' => ['nullable', 'date'],
        ];
    }
}
