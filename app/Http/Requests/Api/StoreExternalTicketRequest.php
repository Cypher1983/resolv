<?php

namespace App\Http\Requests\Api;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A ticket submitted by an external website form. The system/application is
 * not part of the payload: it comes from the API key used to authenticate.
 */
class StoreExternalTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->has('application');
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name'          => ['required', 'string', 'max:255'],
            'email'         => ['required', 'email', 'max:255'],
            'subject'       => ['required', 'string', 'max:255'],
            'description'   => ['required', 'string', 'max:20000'],
            'category_id'   => ['nullable', 'integer', 'exists:categories,id'],
            'attachments'   => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'mimes:pdf,doc,docx,xls,xlsx,csv,txt,jpg,jpeg,png,webp', 'max:10240'],
        ];
    }
}
