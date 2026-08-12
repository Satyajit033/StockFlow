<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();
        $isStaffOrAdmin = $user && in_array($user->role, ['admin', 'staff']);

        return [
            'id'                  => $this->id,
            'category_id'         => $this->category_id,
            'name'                => $this->name,
            'sku'                 => $this->sku,
            'description'         => $this->description,
            'selling_price'       => (float) $this->selling_price,
            // SECURITY RULE: Cost price is internal and MUST NEVER be exposed to customers or public!
            'cost_price'          => $this->when($isStaffOrAdmin, (float) $this->cost_price),
            'low_stock_threshold' => $this->when($isStaffOrAdmin, (int) $this->low_stock_threshold),
            'is_active'           => $this->is_active,
            'stock_status'        => $this->stock_status,
            'primary_image_url'   => $this->primary_image_url,
            'category'            => new CategoryResource($this->whenLoaded('category')),
            'inventory'           => $this->whenLoaded('inventory', function () use ($isStaffOrAdmin) {
                return [
                    'quantity'           => $this->inventory->quantity,
                    'available_quantity' => $this->inventory->available_quantity,
                    'reserved_quantity'  => $this->when($isStaffOrAdmin, $this->inventory->reserved_quantity),
                ];
            }),
            'images'              => ProductImageResource::collection($this->whenLoaded('images')),
            'created_at'          => $this->created_at?->toISOString(),
            'updated_at'          => $this->updated_at?->toISOString(),
        ];
    }
}
