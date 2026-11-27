<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validation for staff accounts. Password is required on create and
 * optional on edit (blank = keep the current password).
 */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $maxKb = config('bantaypass.images.max_kb');

        return [
            'username' => [
                'required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($user?->id),
            ],
            'full_name' => ['required', 'string', 'min:2', 'max:100', "regex:/^[\pL\s.'-]+$/u"],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'password' => [
                $user ? 'nullable' : 'required',
                'confirmed',
                Password::min(8)->letters()->mixedCase()->numbers(),
                'max:72',
            ],
            'avatar' => [
                'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp',
                "max:{$maxKb}", 'dimensions:min_width=96,min_height=96,max_width=8000,max_height=8000',
            ],
            'remove_avatar' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.regex' => 'Use lowercase letters, numbers, dots, dashes, or underscores only.',
            'full_name.regex' => 'The full name may only contain letters, spaces, periods, apostrophes, and hyphens.',
            'avatar.mimes' => 'Upload a JPG, PNG, or WebP image only.',
            'avatar.mimetypes' => 'Upload a JPG, PNG, or WebP image only.',
            'avatar.max' => 'The avatar must be 2 MB or smaller.',
            'avatar.dimensions' => 'The avatar must be at least 96 × 96 pixels.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => strtolower(trim((string) $this->input('username'))),
            'full_name' => preg_replace('/\s+/', ' ', trim((string) $this->input('full_name'))),
        ]);
    }
}
