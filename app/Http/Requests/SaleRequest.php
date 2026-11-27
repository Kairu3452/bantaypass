<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Record Sale form. Stock is checked again inside the database transaction
 * (SaleService), because stock can change between validation and saving.
 */
class SaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'customer_id' => ['nullable', 'integer', Rule::exists('customers', 'id')],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.config('bantaypass.max_quantity_per_sale')],
        ];
    }

    public function attributes(): array
    {
        return ['product_id' => 'pass type', 'customer_id' => 'visitor'];
    }

    public function messages(): array
    {
        return [
            'product_id.exists' => 'Choose an available pass type.',
            'customer_id.exists' => 'Choose a registered visitor, or leave it as walk-in.',
        ];
    }
}
