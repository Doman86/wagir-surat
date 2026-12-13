<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'is_active' => $this->is_active,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'role' => $this->whenLoaded('role', fn () => [
                'id' => $this->role->id,
                'name' => $this->role->name,
                'label' => $this->role->label,
            ]),
            'jabatan' => $this->whenLoaded('jabatan', fn () => $this->jabatan?->name),
            'bagian' => $this->whenLoaded('bagian', fn () => $this->bagian?->name),
            'permissions' => $this->whenLoaded('role', fn () => $this->role->permissions->pluck('name')->values()),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
