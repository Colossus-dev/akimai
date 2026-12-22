<?php

namespace App\Jobs;

use App\Enums\DocumentStatus;
use App\Models\Document;
use App\Services\AuditLogger;
use App\Services\MlClient;
use App\Services\RoutingService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * OCR + реквизиты + классификация (фоновая задача, раздел 12 ТЗ: «тяжёлые операции — в фоне»).
 * Идемпотентна: unique по документу и пропуск OCR, если файл (checksum) уже распознан.
 */
class ProcessDocumentJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 300;

    public int $uniqueFor = 600;

    public function __construct(public int $documentId)
    {
        $this->onQueue('ocr');
    }

    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function uniqueId(): string
    {
        return (string) $this->documentId;
    }

    public function handle(MlClient $ml, RoutingService $routing): void
    {
        $doc = Document::with('files')->find($this->documentId);
        $file = $doc?->files->first();   // files отсортированы: последняя версия первой
        if (! $doc || ! $file) {
            return;
        }
        if ($doc->ocr_checksum === $file->checksum && $doc->ocr_status === 'done') {
            return;   // этот файл уже обработан
        }

        $contents = Storage::disk(config('filesystems.default'))->get($file->path);
        try {
            $res = $ml->analyze($contents, $file->original_name);
        } catch (RequestException $e) {
            // 413/415/422 — повтор не поможет: переводим на ручной ввод без ретраев
            if (in_array($e->response->status(), [413, 415, 422], true)) {
                $this->markFailed($doc, $e->response->json('detail') ?? 'Файл не удалось обработать');
                $this->delete();

                return;
            }
            throw $e;
        }

        $text = mb_substr((string) ($res['text'] ?? ''), 0, config('akimai.ocr_text_limit'));
        $cls = $res['classification'] ?? null;

        $doc->forceFill([
            'ocr_text' => $text,
            'ocr_status' => 'done',
            'ocr_checksum' => $file->checksum,
            'language' => $res['language'] ?? null,
            'extracted' => ['fields' => $res['fields'] ?? [], 'method' => $res['method'] ?? null,
                'pages' => $res['pages'] ?? null, 'warnings' => $res['warnings'] ?? []],
            'status' => in_array($doc->status, [DocumentStatus::Draft, DocumentStatus::Recognizing], true)
                ? DocumentStatus::AwaitingConfirmation : $doc->status,
        ])->save();

        if ($cls) {
            $routing->store($doc, $routing->enrich($cls));
        }
        AuditLogger::log('document', $doc->id, 'recognize', ['method' => $res['method'] ?? null, 'chars' => mb_strlen($text)], null);

        if ($text !== '') {
            IndexDocumentJob::dispatch($doc->id);
        }
    }

    public function failed(Throwable $e): void
    {
        if ($doc = Document::find($this->documentId)) {
            $this->markFailed($doc, $e->getMessage());
        }
    }

    private function markFailed(Document $doc, string $reason): void
    {
        $doc->forceFill([
            'ocr_status' => 'failed',
            'extracted' => ['error' => mb_substr($reason, 0, 300)],
            'status' => in_array($doc->status, [DocumentStatus::Draft, DocumentStatus::Recognizing], true)
                ? DocumentStatus::AwaitingConfirmation : $doc->status,
        ])->save();
    }
}
