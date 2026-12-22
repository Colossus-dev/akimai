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
            'position' => $this->position,
            'clearance' => $this->clearance,
            'status' => $this->status,
            'department' => $this->department ? $this->department->only(['id', 'name', 'slug']) : null,
            'role' => ['id' => $this->role->id, 'slug' => $this->role->slug, 'name' => $this->role->name],
            'permissions' => $this->when($request->is('api/auth/*'), $this->role->permissions),
            'last_login_at' => $this->last_login_at,
        ];
    }
}
