<?php

namespace App\Models;

use App\Enums\DocumentStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Document extends Model
{
    protected $guarded = ['id'];

    // Тяжёлые/служебные поля не уходят в JSON случайно
    protected $hidden = ['ocr_text', 'search_vector'];

    protected function casts(): array
    {
        return [
            'status' => DocumentStatus::class,
            'doc_date' => 'date',
            'deadline' => 'date',
            'registered_at' => 'datetime',
            'extracted' => 'array',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by')->without(['role', 'department']);
    }

    public function registrar(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by')->without(['role', 'department']);
    }

    public function files(): HasMany
    {
        return $this->hasMany(DocumentFile::class)->orderByDesc('version');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class);
    }

    /** Колонки для списков: без ocr_text и extracted */
    public static function listColumns(): array
    {
        return [
            'documents.id', 'number', 'direction', 'doc_type', 'subject', 'sender', 'doc_date', 'deadline',
            'documents.status', 'confidentiality', 'documents.department_id', 'topic', 'documents.priority',
            'ocr_status', 'documents.created_at', 'registered_at',
        ];
    }

    /**
     * Разграничение доступа: уровень конфиденциальности + отдел/участие в исполнении.
     * Руководство и канцелярия (documents.view_all) видят всё в пределах допуска.
     */
    public function scopeVisibleTo(Builder $q, User $u): Builder
    {
        $q->where('documents.confidentiality', '<=', $u->clearance);
        if ($u->hasPermission('documents.view_all')) {
            return $q;
        }

        return $q->where(function (Builder $w) use ($u) {
            $w->where('documents.department_id', $u->department_id)
                ->orWhere('documents.created_by', $u->id)
                ->orWhereExists(function ($s) use ($u) {
                    $s->selectRaw('1')->from('assignments')
                        ->whereColumn('assignments.document_id', 'documents.id')
                        ->where(function ($x) use ($u) {
                            $x->where('assignments.assignee_id', $u->id)
                                ->orWhere('assignments.created_by', $u->id)
                                ->orWhereExists(fn ($p) => $p->selectRaw('1')->from('assignment_participants')
                                    ->whereColumn('assignment_participants.assignment_id', 'assignments.id')
                                    ->where('assignment_participants.user_id', $u->id));
                        });
                });
        });
    }
}
