<?php

namespace App\Http\Requests\Api;

use App\Models\ApiKey;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A ticket submitted by an external website form. With an application key
 * the system/application comes from the key; an integration key holding
 * tickets:write names it by slug in the "application" field, may leave out
 * the requester, and may also set the priority and its own source and
 * external reference.
 */
class StoreExternalTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->attributes->has('application')) {
            return true;
        }

        return (bool) $this->apiKey()?->hasScope('tickets:write');
    }

    protected function failedAuthorization(): void
    {
        throw new AuthorizationException('This key does not have the tickets:write scope.');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:20000'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->withoutTrashed()],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,doc,docx,xls,xlsx,csv,txt,jpg,jpeg,png,webp', 'max:10240'],
        ];

        if ($this->isIntegration()) {
            // An integration may open a ticket nobody asked for, so the requester is optional.
            $rules['name'] = ['nullable', 'required_with:email', 'string', 'max:255'];
            $rules['email'] = ['nullable', 'email', 'max:255'];
            $rules['application'] = ['required', 'string', 'exists:applications,slug'];
            $rules['priority'] = ['nullable', 'string', 'exists:priorities,slug'];
            $rules['source'] = ['nullable', 'required_with:external_ref', 'string', 'alpha_dash', 'max:50'];
            $rules['external_ref'] = ['nullable', 'required_with:source', 'string', 'max:100'];
        }

        return $rules;
    }

    public function isIntegration(): bool
    {
        return (bool) $this->apiKey()?->isIntegration();
    }

    private function apiKey(): ?ApiKey
    {
        return $this->attributes->get('api_key');
    }
}
