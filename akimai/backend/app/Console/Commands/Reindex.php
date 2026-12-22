<?php

namespace App\Console\Commands;

use App\Jobs\IndexDocumentJob;
use App\Models\Document;
use Illuminate\Console\Command;

class Reindex extends Command
{
    protected $signature = 'akimai:reindex {--all : Переиндексировать все документы (например, после смены модели эмбеддингов)}';

    protected $description = 'Строит эмбеддинги для смыслового поиска (по умолчанию — только документы без индекса)';

    public function handle(): int
    {
        $n = 0;
        Document::query()->select('id')->whereNotNull('ocr_text')->where('ocr_text', '!=', '')
            ->when(! $this->option('all'), fn ($q) => $q->whereNotExists(fn ($s) => $s->selectRaw('1')->from('document_chunks')->whereColumn('document_chunks.document_id', 'documents.id')))
            ->chunkById(1000, function ($rows) use (&$n) {
                foreach ($rows as $d) {
                    IndexDocumentJob::dispatch($d->id);
                    $n++;
                }
            });
        $this->info("Поставлено в очередь индексации: {$n} (очередь index, следите на странице «Система»)");

        return self::SUCCESS;
    }
}
