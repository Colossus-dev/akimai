<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

class DocumentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'direction' => $this->direction,
            'doc_type' => $this->doc_type,
            'subject' => $this->subject,
            'sender' => $this->sender,
            'recipient' => $this->recipient,
            'doc_date' => $this->doc_date?->toDateString(),
            'deadline' => $this->deadline?->toDateString(),
            'status' => $this->status->value,
            'confidentiality' => $this->confidentiality,
            'topic' => $this->topic,
            'priority' => $this->priority,
            'language' => $this->language,
            'ocr_status' => $this->ocr_status,
            'registered_at' => $this->registered_at,
            'created_at' => $this->created_at,
            'department' => $this->whenLoaded('department', fn () => $this->department?->only(['id', 'name', 'slug'])),
            'creator' => $this->whenLoaded('creator', fn () => $this->creator?->only(['id', 'name'])),
            'registrar' => $this->whenLoaded('registrar', fn () => $this->registrar?->only(['id', 'name'])),
            'files' => $this->whenLoaded('files', fn () => $this->files->map(fn ($f) => [
                'id' => $f->id, 'version' => $f->version, 'original_name' => $f->original_name,
                'mime_type' => $f->mime_type, 'size' => $f->size, 'checksum' => $f->checksum,
                'created_at' => $f->created_at, 'uploader' => $f->relationLoaded('uploader') ? $f->uploader?->only(['id', 'name']) : null,
            ])),
            'assignments' => AssignmentResource::collection($this->whenLoaded('assignments')),
            // детальная карточка: превью текста и сырой результат ML
            'ocr_excerpt' => $this->when($request->route('document') !== null, fn () => Str::limit((string) $this->ocr_text, 6000)),
            'extracted' => $this->when($request->route('document') !== null, $this->extracted),
        ];
    }
}
