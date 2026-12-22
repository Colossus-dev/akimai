<?php

namespace App\Models;

use App\Enums\AssignmentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assignment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => AssignmentStatus::class,
            'completed_at' => 'datetime',
            'reminded_at' => 'datetime',
            'risk_score' => 'float',
            'risk_factors' => 'array',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id')->without(['role', 'department']);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->without(['role', 'department']);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function participants(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'assignment_participants')->without(['role', 'department']);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(AssignmentComment::class)->orderBy('id');
    }

    public function scopeOpen(Builder $q): Builder
    {
        return $q->whereIn('assignments.status', AssignmentStatus::open());
    }

    /** Исполнитель, соисполнитель или автор поручения */
    public function involves(User $u): bool
    {
        if ($this->assignee_id === $u->id || $this->created_by === $u->id) {
            return true;
        }

        return $this->relationLoaded('participants')
            ? $this->participants->contains('id', $u->id)
            : $this->participants()->whereKey($u->id)->exists();
    }
}
