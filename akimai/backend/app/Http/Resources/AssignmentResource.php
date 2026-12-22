<?php

namespace App\Http\Resources;

use App\Enums\AssignmentStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssignmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $open = in_array($this->status->value, AssignmentStatus::open(), true);

        return [
            'id' => $this->id,
            'document_id' => $this->document_id,
            'status' => $this->status->value,
            'priority' => $this->priority,
            'due_date' => $this->due_date,
            'days_left' => $open ? (int) now()->startOfDay()->diffInDays(\Illuminate\Support\Carbon::parse($this->due_date), false) : null,
            'instructions' => $this->instructions,
            'result_text' => $this->result_text,
            'completed_at' => $this->completed_at,
            'created_at' => $this->created_at,
            'risk_score' => $this->risk_score,
            'risk_factors' => $this->risk_factors,
            'document' => $this->whenLoaded('document', fn () => $this->document?->only(['id', 'number', 'subject'])),
            'assignee' => $this->whenLoaded('assignee', fn () => $this->assignee?->only(['id', 'name', 'position'])),
            'creator' => $this->whenLoaded('creator', fn () => $this->creator?->only(['id', 'name'])),
            'department' => $this->whenLoaded('department', fn () => $this->department?->only(['id', 'name', 'slug'])),
            'participants' => $this->whenLoaded('participants', fn () => $this->participants->map->only(['id', 'name'])),
            'comments' => $this->whenLoaded('comments', fn () => $this->comments->map(fn ($c) => [
                'id' => $c->id, 'body' => $c->body, 'created_at' => $c->created_at, 'user' => $c->user?->only(['id', 'name', 'position']),
            ])),
        ];
    }
}
