<?php

namespace App\Http\Controllers;

use App\Enums\DocumentStatus;
use App\Http\Resources\DocumentResource;
use App\Jobs\ProcessDocumentJob;
use App\Models\ActionLog;
use App\Models\Document;
use App\Models\DocumentFile;
use App\Services\AuditLogger;
use App\Services\DocumentService;
use App\Services\RoutingService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    /** Реестр: keyset-пагинация (cursor) — стабильно быстрая и на миллионе записей, без COUNT(*). */
    public function index(Request $request)
    {
        $f = $request->validate([
            'q' => 'nullable|string|max:200', 'direction' => 'nullable|in:incoming,outgoing,internal',
            'status' => 'nullable|string|max:40', 'department_id' => 'nullable|integer',
            'doc_type' => 'nullable|string|max:40', 'date_from' => 'nullable|date', 'date_to' => 'nullable|date',
        ]);

        $q = Document::visibleTo($request->user())
            ->select(Document::listColumns())
            ->with('department:id,name,slug')
            ->when($f['q'] ?? null, fn ($b, $v) => $b->where(fn ($w) => $w
                ->where('documents.number', 'ilike', "%{$v}%")->orWhere('documents.subject', 'ilike', "%{$v}%")))
            ->when($f['direction'] ?? null, fn ($b, $v) => $b->where('documents.direction', $v))
            ->when($f['status'] ?? null, fn ($b, $v) => $b->whereIn('documents.status', explode(',', $v)))
            ->when($f['department_id'] ?? null, fn ($b, $v) => $b->where('documents.department_id', $v))
            ->when($f['doc_type'] ?? null, fn ($b, $v) => $b->where('documents.doc_type', $v))
            ->when($f['date_from'] ?? null, fn ($b, $v) => $b->where('documents.doc_date', '>=', $v))
            ->when($f['date_to'] ?? null, fn ($b, $v) => $b->where('documents.doc_date', '<=', $v))
            ->orderByDesc('documents.id');

        return DocumentResource::collection($q->cursorPaginate(30)->withQueryString());
    }

    public function store(Request $request, DocumentService $service)
    {
        $data = $request->validate([
            'direction' => 'required|in:incoming,outgoing,internal',
            'subject' => 'nullable|string|max:500',
            'confidentiality' => 'nullable|integer|between:0,3',
            'file' => ['required', 'file', 'max:'.config('akimai.uploads.max_kb'), 'mimes:'.implode(',', config('akimai.uploads.mimes'))],
        ]);
        $doc = $service->create($request->user(), $data, $request->file('file'));

        return (new DocumentResource($doc))->response()->setStatusCode(201);
    }

    public function show(Request $request, Document $document)
    {
        Gate::authorize('view', $document);

        $document->load([
            'department:id,name,slug', 'creator:id,name', 'registrar:id,name', 'files.uploader:id,name',
            'assignments' => fn ($q) => $q->with(['assignee:id,name,position', 'department:id,name', 'participants:id,name'])->orderBy('due_date'),
        ]);
        AuditLogger::log('document', $document->id, 'view', [], $request->user(), deferred: true);

        $history = ActionLog::where('entity_type', 'document')->where('entity_id', (string) $document->id)
            ->with('user')->orderByDesc('id')->limit(30)->get()
            ->map(fn ($l) => ['id' => $l->id, 'action' => $l->action, 'meta' => $l->meta, 'created_at' => $l->created_at, 'user' => $l->user?->only(['id', 'name'])]);

        return (new DocumentResource($document))->additional(['history' => $history]);
    }

    public function addVersion(Request $request, Document $document, DocumentService $service)
    {
        Gate::authorize('view', $document);
        $request->validate(['file' => ['required', 'file', 'max:'.config('akimai.uploads.max_kb'), 'mimes:'.implode(',', config('akimai.uploads.mimes'))]]);
        $service->addVersion($document, $request->user(), $request->file('file'));

        return response()->json(['message' => 'Новая версия загружена'], 201);
    }

    /** Повторный запуск OCR и извлечения реквизитов. */
    public function recognize(Request $request, Document $document)
    {
        Gate::authorize('view', $document);
        $document->forceFill(['ocr_status' => 'pending', 'ocr_checksum' => null])->save();
        if ($document->status === DocumentStatus::AwaitingConfirmation) {
            $document->update(['status' => DocumentStatus::Recognizing]);
        }
        ProcessDocumentJob::dispatch($document->id);
        AuditLogger::log('document', $document->id, 'recognize_requested', [], $request->user());

        return response()->json(['status' => $document->status->value, 'ocr_status' => 'pending'], 202);
    }

    /** Рекомендация отдела/исполнителя. Ничего не назначает — решение за человеком. */
    public function route(Request $request, Document $document, RoutingService $routing)
    {
        Gate::authorize('view', $document);
        try {
            $suggestion = $routing->suggest($document, $request->boolean('refresh'));
        } catch (ConnectionException) {
            return response()->json(['message' => 'ML-сервис недоступен. Выберите отдел вручную.'], 503);
        }
        if (! $suggestion) {
            return response()->json(['message' => 'Недостаточно текста для рекомендации.'], 422);
        }
        AuditLogger::log('document', $document->id, 'route_suggested', ['prediction_id' => $suggestion['prediction_id']], $request->user(), deferred: true);

        return response()->json($suggestion);
    }

    public function register(Request $request, Document $document, DocumentService $service)
    {
        Gate::authorize('view', $document);
        $data = $request->validate([
            'subject' => 'required|string|max:500',
            'department_id' => 'required|integer|exists:departments,id',
            'doc_type' => ['nullable', 'string', 'max:40'],
            'sender' => 'nullable|string|max:300', 'recipient' => 'nullable|string|max:300',
            'doc_date' => 'nullable|date', 'deadline' => 'nullable|date',
            'confidentiality' => 'nullable|integer|between:0,3',
            'topic' => 'nullable|string|max:120',
            'priority' => ['nullable', Rule::in(['low', 'normal', 'high', 'urgent'])],
        ]);
        $doc = $service->register($document, $request->user(), $data);

        return new DocumentResource($doc->load('department:id,name,slug'));
    }

    public function download(Request $request, Document $document, DocumentFile $file)
    {
        Gate::authorize('view', $document);
        AuditLogger::log('document', $document->id, 'download', ['file_id' => $file->id, 'name' => $file->original_name], $request->user());

        return Storage::disk(config('filesystems.default'))->download($file->path, $file->original_name, ['Content-Type' => $file->mime_type ?: 'application/octet-stream']);
    }
}
