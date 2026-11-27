<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyPassRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['token' => ['required', 'string', 'max:600']];
    }

    public function messages(): array
    {
        return ['token.required' => 'Scan the QR pass or paste its code.'];
    }
}
