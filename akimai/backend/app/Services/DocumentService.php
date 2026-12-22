<?php

namespace App\Services;

use App\Enums\DocumentStatus;
use App\Jobs\ProcessDocumentJob;
use App\Models\Document;
use App\Models\DocumentFile;
use App\Models\MlPrediction;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class DocumentService
{
    public function __construct(
        private AntivirusScanner $antivirus,
        private DocumentNumberGenerator $numbers,
    ) {
    }

    public function create(User $user, array $data, UploadedFile $file): Document
    {
        $this->antivirus->assertClean($file->getRealPath());

        return DB::transaction(function () use ($user, $data, $file) {
            $doc = Document::create([
                'direction' => $data['direction'],
                'subject' => $data['subject'] ?? null,
                'status' => DocumentStatus::Recognizing,
                'ocr_status' => 'pending',
                'confidentiality' => min((int) ($data['confidentiality'] ?? 1), $user->clearance),
                'created_by' => $user->id,
            ]);
            $this->storeFile($doc, $user, $file, 1);
            AuditLogger::log('document', $doc->id, 'create', ['direction' => $doc->direction, 'file' => $file->getClientOriginalName()], $user);
            ProcessDocumentJob::dispatch($doc->id)->afterCommit();

            return $doc;
        });
    }

    public function addVersion(Document $doc, User $user, UploadedFile $file): DocumentFile
    {
        $this->antivirus->assertClean($file->getRealPath());

        return DB::transaction(function () use ($doc, $user, $file) {
            $version = (int) DocumentFile::where('document_id', $doc->id)->max('version') + 1;
            $stored = $this->storeFile($doc, $user, $file, $version);
            AuditLogger::log('document', $doc->id, 'new_version', ['version' => $version, 'file' => $stored->original_name], $user);
            ProcessDocumentJob::dispatch($doc->id)->afterCommit();

            return $stored;
        });
    }

    private function storeFile(Document $doc, User $user, UploadedFile $file, int $version): DocumentFile
    {
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $path = sprintf('documents/%s/%s/%s.%s', now()->format('Y'), now()->format('m'), Str::uuid(), $ext);

        $stream = fopen($file->getRealPath(), 'rb');
        $ok = Storage::disk(config('filesystems.default'))->put($path, $stream);
        is_resource($stream) && fclose($stream);
        if (! $ok) {
            throw new RuntimeException('Не удалось сохранить файл в хранилище.');
        }

        return DocumentFile::create([
            'document_id' => $doc->id,
            'version' => $version,
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 300),
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'checksum' => hash_file('sha256', $file->getRealPath()),
            'uploaded_by' => $user->id,
        ]);
    }

    /** Подтверждение реквизитов сотрудником канцелярии → регистрация (AK-001). */
    public function register(Document $document, User $user, array $data): Document
    {
        return DB::transaction(function () use ($document, $user, $data) {
            $doc = Document::whereKey($document->id)->lockForUpdate()->firstOrFail();
            if (in_array($doc->status, [DocumentStatus::Registered, DocumentStatus::InExecution, DocumentStatus::Closed], true)) {
                throw ValidationException::withMessages(['document' => 'Документ уже зарегистрирован.']);
            }

            $doc->fill([
                'doc_type' => $data['doc_type'] ?? null,
                'subject' => $data['subject'],
                'sender' => $data['sender'] ?? null,
                'recipient' => $data['recipient'] ?? null,
                'doc_date' => $data['doc_date'] ?? null,
                'deadline' => $data['deadline'] ?? null,
                'confidentiality' => min((int) ($data['confidentiality'] ?? $doc->confidentiality), $user->clearance),
                'department_id' => $data['department_id'],
                'topic' => $data['topic'] ?? null,
                'priority' => $data['priority'] ?? 'normal',
            ]);
            $doc->number ??= $this->numbers->next($doc->direction);
            $doc->status = DocumentStatus::Registered;
            $doc->registered_by = $user->id;
            $doc->registered_at = now();
            $doc->save();

            // Сохраняем решение человека рядом с рекомендацией модели — это и есть будущая обучающая выборка
            $pred = MlPrediction::where(['entity_type' => 'document', 'entity_id' => $doc->id, 'task' => 'classification'])
                ->whereNull('confirmed_at')->latest('id')->first();
            if ($pred) {
                $top = $pred->prediction['department'][0]['id'] ?? null;
                $pred->update([
                    'confirmed_value' => ['department_id' => $doc->department_id, 'doc_type' => $doc->doc_type, 'priority' => $doc->priority],
                    'is_correct' => $top !== null && (int) $top === (int) $doc->department_id,
                    'confirmed_by' => $user->id,
                    'confirmed_at' => now(),
                ]);
            }

            AuditLogger::log('document', $doc->id, 'register', ['number' => $doc->number, 'department_id' => $doc->department_id], $user);

            return $doc;
        });
    }
}
