<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DiscountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        $discountId = $this->route('discount')?->id;

        return [
            'name'             => ['required', 'string', 'max:255'],
            'code'             => ['nullable', 'string', 'max:50', Rule::unique('discounts', 'code')->ignore($discountId)],
            'type'             => ['required', 'string', 'in:percentage,fixed_amount'],
            'value'            => ['required', 'numeric', 'min:0.01'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'max_discount'     => ['nullable', 'numeric', 'min:0'],
            'starts_at'        => ['nullable', 'date'],
            'expires_at'       => ['nullable', 'date', 'after_or_equal:starts_at'],
            'usage_limit'      => ['nullable', 'integer', 'min:1'],
            'is_active'        => ['nullable', 'boolean'],
            'product_ids'      => ['nullable', 'array'],
            'product_ids.*'    => ['exists:products,id'],
            'category_ids'     => ['nullable', 'array'],
            'category_ids.*'   => ['exists:categories,id'],
        ];
    }
}
