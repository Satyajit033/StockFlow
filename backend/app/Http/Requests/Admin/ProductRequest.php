<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $productId = $this->route('product')?->id;

        return [
            'category_id'         => ['required', 'exists:categories,id'],
            'name'                => ['required', 'string', 'max:255'],
            'sku'                 => ['required', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($productId)],
            'description'         => ['nullable', 'string'],
            'selling_price'       => ['required', 'numeric', 'min:0'],
            'cost_price'          => ['required', 'numeric', 'min:0'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'is_active'           => ['nullable', 'boolean'],
            'initial_stock'       => ['nullable', 'integer', 'min:0'], // Used on create only
        ];
    }
}
