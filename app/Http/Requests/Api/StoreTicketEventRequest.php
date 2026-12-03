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
            'external_ref' => ['required', 'string', 'max:100'],
            'body' => ['required', 'string', 'max:5000'],
            'internal' => ['sometimes', 'boolean'],
            'occurred_at' => ['required', 'date'],
        ];
    }

    /**
     * Events are internal notes unless the integration says otherwise.
     */
    public function isInternal(): bool
    {
        return $this->boolean('internal', true);
    }
}
