<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation for pass types (products). Used for both create and update.
 */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('admin') ?? false;
    }

    public function rules(): array
    {
        $maxKb = config('bantaypass.images.max_kb');

        return [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99', 'decimal:0,2'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:100000'],
            'validity_hours' => ['required', 'integer', 'min:1', 'max:720'],
            'image' => [
                'nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp',
                "max:{$maxKb}", 'dimensions:min_width=200,min_height=150,max_width=8000,max_height=8000',
            ],
            'remove_image' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'name' => 'pass type name',
            'stock_quantity' => 'slots in stock',
            'validity_hours' => 'validity (hours)',
        ];
    }

    public function messages(): array
    {
        return [
            'image.mimes' => 'Upload a JPG, PNG, or WebP image only.',
            'image.mimetypes' => 'Upload a JPG, PNG, or WebP image only.',
            'image.max' => 'The image must be 2 MB or smaller.',
            'image.dimensions' => 'The image must be at least 200 × 150 pixels.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => trim((string) $this->input('name'))]);
    }
}
