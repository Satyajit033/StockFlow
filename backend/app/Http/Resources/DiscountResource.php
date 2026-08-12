<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DiscountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'name'             => $this->name,
            'code'             => $this->code,
            'type'             => $this->type,
            'value'            => (float) $this->value,
            'min_order_amount' => (float) $this->min_order_amount,
            'max_discount'     => $this->max_discount !== null ? (float) $this->max_discount : null,
            'starts_at'        => $this->starts_at?->toISOString(),
            'expires_at'       => $this->expires_at?->toISOString(),
            'usage_limit'      => $this->usage_limit,
            'used_count'       => (int) $this->used_count,
            'is_active'        => $this->is_active,
            'is_valid'         => $this->isCurrentlyValid(),
            'products'         => CategoryResource::collection($this->whenLoaded('products')),
            'categories'       => CategoryResource::collection($this->whenLoaded('categories')),
            'created_at'       => $this->created_at?->toISOString(),
            'updated_at'       => $this->updated_at?->toISOString(),
        ];
    }
}
