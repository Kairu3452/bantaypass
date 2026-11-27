<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validation for visitors (customers). Used for both create and update.
 */
class CustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $customer = $this->route('customer');

        return [
            'full_name' => ['required', 'string', 'min:2', 'max:100', "regex:/^[\pL\s.'-]+$/u"],
            'email' => [
                'required', 'string', 'email:rfc', 'max:100',
                Rule::unique('customers', 'email')->ignore($customer?->id),
            ],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^(\+63|0)9\d{9}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'full_name.regex' => 'The full name may only contain letters, spaces, periods, apostrophes, and hyphens.',
            'phone.regex' => 'Enter a Philippine mobile number, e.g. 09171234567 or +639171234567.',
            'email.unique' => 'A visitor with this email is already registered.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'full_name' => preg_replace('/\s+/', ' ', trim((string) $this->input('full_name'))),
            'email' => strtolower(trim((string) $this->input('email'))),
            'phone' => ($phone = preg_replace('/[\s-]/', '', (string) $this->input('phone'))) === '' ? null : $phone,
        ]);
    }
}
