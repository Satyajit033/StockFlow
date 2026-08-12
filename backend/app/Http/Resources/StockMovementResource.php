<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockMovementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'product_id'     => $this->product_id,
            'product_name'   => $this->product?->name,
            'product_sku'    => $this->product?->sku,
            'user'           => $this->user ? [
                'id'   => $this->user->id,
                'name' => $this->user->name,
                'role' => $this->user->role,
            ] : null,
            'type'           => $this->type,
            'quantity'       => $this->quantity,
            'previous_stock' => $this->previous_stock,
            'new_stock'      => $this->new_stock,
            'reference'      => $this->reference,
            'note'           => $this->note,
            'created_at'     => $this->created_at?->toISOString(),
        ];
    }
}
