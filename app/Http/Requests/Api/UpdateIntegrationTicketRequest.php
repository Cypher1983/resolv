<?php

namespace App\Http\Requests\Api;

use App\Models\Priority;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * An integration changing a ticket on behalf of a Resolv staff member, named
 * by email in acting_as. The key's tickets:manage scope is checked by
 * api.scope; whether that person may update tickets, by the controller.
 */
class UpdateIntegrationTicketRequest extends FormRequest
{
    /** Closing emails the requester, so integrations stop at resolved. */
    public const STATUSES = ['open', 'pending', 'resolved'];

    /** The priorities the web app falls back to when none are set up. */
    private const DEFAULT_PRIORITIES = ['low', 'medium', 'high', 'urgent'];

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
            'acting_as' => ['required', 'email', 'max:255'],
            'status' => ['sometimes', Rule::in(self::STATUSES)],
            'priority' => ['sometimes', Rule::in($this->prioritySlugs())],
            // null unassigns, so the key being there is what counts.
            'assignee' => ['sometimes', 'nullable', 'email', 'max:255', function (string $attribute, mixed $value, \Closure $fail) {
                if ($value !== null && ! $this->staffByEmail($value)) {
                    $fail('Tickets can only be assigned to an admin or agent.');
                }
            }],
        ];
    }

    /**
     * @return list<\Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (! $this->hasAny(['status', 'priority', 'assignee'])) {
                    $validator->errors()->add('status', 'Send at least one of status, priority or assignee.');
                }
            },
        ];
    }

    /**
     * The staff member with this email, if there is one.
     */
    public function staffByEmail(string $email): ?User
    {
        $user = User::where('email', $email)->first();

        return $user?->isStaff() ? $user : null;
    }

    /**
     * @return list<string>
     */
    private function prioritySlugs(): array
    {
        $slugs = Priority::pluck('slug')->all();

        return $slugs !== [] ? $slugs : self::DEFAULT_PRIORITIES;
    }
}
