<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, Notifiable;

    protected $fillable = [
        'name', 'email', 'password', 'position', 'department_id', 'role_id', 'clearance', 'status',
    ];

    protected $hidden = ['password'];

    // Роль и отдел нужны почти в каждом запросе (права, видимость) — грузим сразу, без N+1
    protected $with = ['role', 'department:id,name,slug'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function hasPermission(string $permission): bool
    {
        $perms = $this->role?->permissions ?? [];

        return in_array('*', $perms, true) || in_array($permission, $perms, true);
    }
}
