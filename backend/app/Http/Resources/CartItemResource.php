<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'product'      => new ProductResource($this->whenLoaded('product')),
            'quantity'     => (int) $this->quantity,
            'line_total'   => round($this->line_total, 2),
            'stock_available' => $this->product?->inventory?->quantity ?? 0,
        ];
    }
}
