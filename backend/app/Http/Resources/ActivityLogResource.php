<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'user'        => $this->user ? [
                'id'   => $this->user->id,
                'name' => $this->user->name,
                'role' => $this->user->role,
            ] : null,
            'action'      => $this->action,
            'module'      => $this->module,
            'record_id'   => $this->record_id,
            'record_type' => $this->record_type,
            'description' => $this->description,
            'created_at'  => $this->created_at?->toISOString(),
        ];
    }
}
