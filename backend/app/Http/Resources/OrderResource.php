<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'user'             => $this->whenLoaded('user', function () {
                return [
                    'id'    => $this->user->id,
                    'name'  => $this->user->name,
                    'email' => $this->user->email,
                    'phone' => $this->user->phone,
                ];
            }),
            'discount'         => $this->whenLoaded('discount', function () {
                return [
                    'id'   => $this->discount->id,
                    'name' => $this->discount->name,
                    'code' => $this->discount->code,
                    'type' => $this->discount->type,
                    'value'=> (float) $this->discount->value,
                ];
            }),
            'subtotal'         => (float) $this->subtotal,
            'discount_amount'  => (float) $this->discount_amount,
            'grand_total'      => (float) $this->grand_total,
            'payment_status'   => $this->payment_status,
            'order_status'     => $this->order_status,
            'shipping_name'    => $this->shipping_name,
            'shipping_phone'   => $this->shipping_phone,
            'shipping_address' => $this->shipping_address,
            'notes'            => $this->notes,
            'items'            => OrderItemResource::collection($this->whenLoaded('items')),
            'items_count'      => $this->whenCounted('items'),
            'is_cancellable'   => $this->isCancellable(),
            'created_at'       => $this->created_at?->toISOString(),
            'updated_at'       => $this->updated_at?->toISOString(),
        ];
    }
}
