<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAttendeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // open registration per the brief
    }

    /**
     * @return array<string,mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'status' => ['nullable', 'in:interested,attending'],
            // Honeypot: real users never fill this hidden field.
            'website' => ['nullable', 'prohibited'],
        ];
    }
}
