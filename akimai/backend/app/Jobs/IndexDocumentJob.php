<?php

namespace App\Jobs;

use App\Models\Document;
use App\Services\MlClient;
use App\Services\TextChunker;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

/** Нарезка текста на фрагменты и сохранение эмбеддингов в pgvector. Полностью заменяет прежние фрагменты документа. */
class IndexDocumentJob implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 240;

    public int $uniqueFor = 300;

    public function __construct(public int $documentId)
    {
        $this->onQueue('index');
    }

    public function backoff(): array
    {
        return [20, 90, 240];
    }

    public function uniqueId(): string
    {
        return (string) $this->documentId;
    }

    public function handle(MlClient $ml): void
    {
        $doc = Document::select('id', 'number', 'subject', 'ocr_text')->find($this->documentId);
        if (! $doc) {
            return;
        }

        $chunks = TextChunker::split((string) $doc->ocr_text);
        $title = trim(($doc->number ?? '').' '.($doc->subject ?? ''));
        if ($title !== '') {
            array_unshift($chunks, mb_substr($title, 0, 500));
        }
        if (! $chunks) {
            DB::table('document_chunks')->where('document_id', $doc->id)->delete();

            return;
        }

        $rows = [];
        foreach (array_chunk($chunks, 32, true) as $batch) {
            $res = $ml->embed(array_values($batch), 'passage');
            foreach (array_values($batch) as $i => $content) {
                $idx = array_keys($batch)[$i];
                $rows[] = [$idx, $content, '['.implode(',', $res['vectors'][$i]).']', $res['model']];
            }
        }

        DB::transaction(function () use ($doc, $rows) {
            DB::table('document_chunks')->where('document_id', $doc->id)->delete();
            foreach (array_chunk($rows, 50) as $part) {
                $ph = implode(',', array_fill(0, count($part), '(?, ?, ?, ?::vector, ?)'));
                $bind = [];
                foreach ($part as [$idx, $content, $vec, $model]) {
                    array_push($bind, $doc->id, $idx, $content, $vec, $model);
                }
                DB::insert("INSERT INTO document_chunks (document_id, chunk_index, content, embedding, model) VALUES $ph", $bind);
            }
        });
    }
}
